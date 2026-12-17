<?php
require __DIR__ . '/../lib.php';
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
$upload = __DIR__ . '/../uploads/';
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$csrf = $_SESSION['csrf'];
$isLocal = in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
$hash = settings()['admin_hash'] ?? '';
$msg = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

function back(string $msg): void
{
    $_SESSION['flash'] = $msg;
    header('Location: index.php');
    exit;
}

/** Validates and stores an uploaded image, shrinking large ones. Returns the new file name or null. */
function store_image(string $tmp, string $dir): ?string
{
    $info = $tmp !== '' ? @getimagesize($tmp) : false;
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    if (!$info || !isset($types[$info[2]]) || !is_uploaded_file($tmp)) return null;
    $ext = $types[$info[2]];
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    [$w, $h] = $info;
    // Re-encoding a JPEG drops its rotation tag, so only do it when that tag can be read.
    $canResize = max($w, $h) > 1800 && $w * $h < 40e6 && ($ext !== 'jpg' || function_exists('exif_read_data'));
    if (!$canResize) return move_uploaded_file($tmp, $dir . $name) ? $name : null;

    ini_set('memory_limit', '512M');
    $src = @imagecreatefromstring(file_get_contents($tmp));
    if (!$src) return null;
    if ($ext === 'jpg') {
        $angle = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($tmp)['Orientation'] ?? 1] ?? 0;
        if ($angle) $src = imagerotate($src, $angle, 0);
    }
    $w = imagesx($src);
    $h = imagesy($src);
    $ratio = 1800 / max($w, $h);
    $dst = imagecreatetruecolor((int) ($w * $ratio), (int) ($h * $ratio));
    imagealphablending($dst, false);
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0, 0, 0, imagesx($dst), imagesy($dst), $w, $h);
    if ($ext === 'png') $ok = imagepng($dst, $dir . $name);
    elseif ($ext === 'webp') $ok = imagewebp($dst, $dir . $name, 85);
    else $ok = imagejpeg($dst, $dir . $name, 85);
    return $ok ? $name : null;
}

function drop_file(string $dir, string $file): void
{
    if ($file !== '' && is_file($dir . basename($file))) unlink($dir . basename($file));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$_POST) back('Upload too large. Choose fewer or smaller files.');
    if (!hash_equals($csrf, (string) ($_POST['csrf'] ?? ''))) back('Session expired, please try again.');
    $action = $_POST['action'] ?? '';
    $password = (string) ($_POST['password'] ?? '');

    if ($action === 'setup' && ADMIN_PASSWORD === '' && $hash === '' && $isLocal) {
        if (strlen($password) < 6) back('Password needs at least 6 characters.');
        save_setting('admin_hash', password_hash($password, PASSWORD_DEFAULT));
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        back('Password created.');
    }
    if ($action === 'login') {
        $ok = $hash !== '' ? password_verify($password, $hash) : ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, $password);
        if (!$ok) { sleep(2); back('Wrong password.'); }
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        back('Welcome!');
    }
    if (empty($_SESSION['admin'])) back('Please log in.');

    $id = (int) ($_POST['id'] ?? 0);
    switch ($action) {
        case 'logout':
            session_destroy();
            header('Location: index.php');
            exit;
        case 'details':
            $texts = array_diff(array_keys(DEFAULTS), array_merge(PICTURES, ['music', 'song', 'song_url', 'song_credit', 'song_link']));
            foreach ($texts as $key) {
                if (!isset($_POST[$key])) continue;
                $value = mb_substr(trim((string) $_POST[$key]), 0, 2000);
                if ($key === 'map_link') $value = expand_map_link($value);
                save_setting($key, $value);
            }
            back('Changes saved.');
        case 'map_theme':
            $theme = (string) ($_POST['map_theme'] ?? '');
            if (!isset(MAP_THEMES[$theme])) back('Please choose a map design.');
            save_setting('map_theme', $theme);
            back('Map design saved: ' . MAP_THEMES[$theme][0] . '.');
        case 'song':
            $song = (string) ($_POST['song'] ?? '');
            if (!in_array($song, ['nikah', 'celebration', 'romantic', 'file'], true)) back('Please choose a song.');
            save_setting('song', $song);
            back('Song selected.');
        case 'song_online':
            $url = (string) ($_POST['url'] ?? '');
            if (!str_starts($url, 'https://') || strlen($url) > 600 || !filter_var($url, FILTER_VALIDATE_URL)) back('That song link cannot be used.');
            save_setting('song', 'online');
            save_setting('song_url', $url);
            save_setting('song_credit', mb_substr(trim((string) ($_POST['credit'] ?? '')), 0, 200));
            back('Online song selected.');
        case 'song_link':
            $link = trim((string) ($_POST['link'] ?? ''));
            if (strlen($link) > 600 || !($found = song_embed($link))) back('Please paste a YouTube link. Instagram does not let a website start its songs; find the same song on YouTube.');
            $q = db()->prepare('SELECT link FROM songs WHERE video = ?');
            $q->execute([$found[0]]);
            if ($saved = $q->fetchColumn()) {
                // Already in the list: not saved twice, just selected
                save_setting('song_link', $saved);
                save_setting('song', 'link');
                back('This song is already in your list. It is now selected.');
            }
            db()->prepare('INSERT INTO songs (video, link, title) VALUES (?, ?, ?)')->execute([$found[0], $link, youtube_title($link)]);
            save_setting('song_link', $link);
            save_setting('song', 'link');
            back('Song saved to your list and selected.');
        case 'select_song':
            $q = db()->prepare('SELECT link FROM songs WHERE id = ?');
            $q->execute([$id]);
            if (!($link = $q->fetchColumn())) back('That song is no longer in the list.');
            save_setting('song_link', $link);
            save_setting('song', 'link');
            back('Song selected.');
        case 'delete_song':
            $q = db()->prepare('SELECT link FROM songs WHERE id = ?');
            $q->execute([$id]);
            $link = (string) $q->fetchColumn();
            db()->prepare('DELETE FROM songs WHERE id = ?')->execute([$id]);
            if ($link !== '' && settings()['song_link'] === $link) {
                // The playing song was deleted: fall back to the built-in tune
                save_setting('song_link', '');
                if (settings()['song'] === 'link') save_setting('song', 'nikah');
                back('Song deleted. The built-in Nikah tune plays now.');
            }
            back('Song deleted.');
        case 'photos':
            $added = $failed = 0;
            foreach ($_FILES['photos']['tmp_name'] ?? [] as $tmp) {
                $name = store_image($tmp, $upload);
                if ($name) {
                    db()->prepare('INSERT INTO photos (file, caption, position) SELECT ?, ?, COALESCE(MAX(position), 0) + 1 FROM photos')
                        ->execute([$name, mb_substr(trim($_POST['caption'] ?? ''), 0, 150)]);
                    $added++;
                } else {
                    $failed++;
                }
            }
            back("$added photo(s) added." . ($failed ? " $failed failed (use JPG, PNG or WEBP under the size limit)." : ''));
        case 'image':
        case 'remove_image':
            $key = (string) ($_POST['key'] ?? '');
            if (!in_array($key, PICTURES, true)) back('Unknown picture.');
            $name = '';
            if ($action === 'image') {
                $name = store_image($_FILES['file']['tmp_name'] ?? '', $upload);
                if (!$name) back('Could not upload that image.');
            }
            drop_file($upload, settings()[$key]);
            save_setting($key, $name);
            back($name ? 'Picture updated.' : 'Picture removed.');
        case 'music':
            $f = $_FILES['file'] ?? null;
            if (!$f || $f['error'] !== UPLOAD_ERR_OK || strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'mp3') back('Please choose an MP3 file within the size limit.');
            $name = bin2hex(random_bytes(8)) . '.mp3';
            if (!move_uploaded_file($f['tmp_name'], $upload . $name)) back('Could not save the file.');
            drop_file($upload, settings()['music']);
            save_setting('music', $name);
            save_setting('song', 'file');
            back('Your song is uploaded and selected.');
        case 'remove_music':
            drop_file($upload, settings()['music']);
            save_setting('music', '');
            if (settings()['song'] === 'file') save_setting('song', 'nikah');
            back('Uploaded song removed.');
        case 'change_password':
            $current = (string) ($_POST['current'] ?? '');
            $ok = $hash !== '' ? password_verify($current, $hash) : ADMIN_PASSWORD !== '' && hash_equals(ADMIN_PASSWORD, $current);
            if (!$ok) { sleep(2); back('Current password is wrong.'); }
            $new = (string) ($_POST['new'] ?? '');
            if (mb_strlen($new) < 8) back('New password needs at least 8 characters.');
            if ($new !== (string) ($_POST['repeat'] ?? '')) back('The two new passwords are not the same.');
            save_setting('admin_hash', password_hash($new, PASSWORD_DEFAULT));
            back('Password changed. It is saved encrypted in the database.');
        case 'save_order':
            // The full list of photo ids, in the new order
            $order = array_map('intval', explode(',', (string) ($_POST['ids'] ?? '')));
            $ids = array_map('intval', db()->query('SELECT id FROM photos')->fetchAll(PDO::FETCH_COLUMN));
            $check = $order; sort($check); sort($ids);
            if ($check !== $ids) back('The photo list changed meanwhile. Please arrange again.');
            $q = db()->prepare('UPDATE photos SET position = ? WHERE id = ?');
            foreach ($order as $i => $photo) $q->execute([$i + 1, $photo]);
            back('Photo order updated.');
        case 'toggle_photo':
            db()->prepare('UPDATE photos SET hidden = 1 - hidden WHERE id = ?')->execute([$id]);
            back('Photo updated.');
        case 'delete_photo':
            $q = db()->prepare('SELECT file FROM photos WHERE id = ?');
            $q->execute([$id]);
            drop_file($upload, (string) $q->fetchColumn());
            db()->prepare('DELETE FROM photos WHERE id = ?')->execute([$id]);
            back('Photo deleted.');
        case 'toggle_wish':
            db()->prepare('UPDATE wishes SET approved = 1 - approved WHERE id = ?')->execute([$id]);
            back('Wish updated.');
        case 'edit_wish':
            $name = mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80);
            $message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 600);
            if ($name === '' || $message === '') back('Name and wish cannot be empty.');
            db()->prepare('UPDATE wishes SET name = ?, message = ? WHERE id = ?')->execute([$name, $message, $id]);
            back('Wish saved.');
        case 'delete_wish':
            db()->prepare('DELETE FROM wishes WHERE id = ?')->execute([$id]);
            back('Wish deleted.');
        case 'delete_rsvp':
            db()->prepare('DELETE FROM rsvps WHERE id = ?')->execute([$id]);
            back('RSVP deleted.');
    }
    back('');
}

$logged = !empty($_SESSION['admin']);
$s = settings();
$hidden = fn(string $action, int $id = 0) => '<input type="hidden" name="csrf" value="' . e($csrf) . '"><input type="hidden" name="action" value="' . $action . '"><input type="hidden" name="id" value="' . $id . '">';
$button = fn(string $action, int $id, string $text, bool $ask = true) => '<form method="post" class="inline"' . ($ask ? ' onsubmit="return confirm(\'Are you sure?\')"' : '') . '>' . $hidden($action, $id) . '<button class="small">' . $text . '</button></form>';
$mark = mb_strtoupper(mb_substr($s['groom'], 0, 1) . '&' . mb_substr($s['bride'], 0, 1));
if ($logged) {
    $photos = db()->query('SELECT * FROM photos ORDER BY position, id')->fetchAll();
    $rsvps = db()->query('SELECT * FROM rsvps ORDER BY id DESC')->fetchAll();
    $wishes = db()->query('SELECT * FROM wishes ORDER BY id DESC')->fetchAll();
    $coming = (int) array_sum(array_column($rsvps, 'guests'));
    $declined = count(array_filter($rsvps, fn($r) => !$r['attending']));
    $pending = count(array_filter($wishes, fn($w) => !$w['approved']));
    $daysLeft = $s['wedding_date'] ? max(0, (int) ceil((strtotime($s['wedding_date']) - time()) / 86400)) : '—';
    $tabs = ['dashboard' => ['Dashboard', 0], 'details' => ['Wedding details', 0], 'photos' => ['Photos', count($photos)], 'story' => ['Story & schedule', 0], 'media' => ['Cover & portraits', 0], 'map' => ['Venue map', 0], 'music' => ['Song', 0], 'rsvps' => ['RSVPs', count($rsvps)], 'wishes' => ['Wishes', $pending]];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Wedding Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="admin.css?v=<?= (int) filemtime(__DIR__ . '/admin.css') ?>">
<link rel="icon" type="image/png" href="../assets/icons/icon-32.png">
</head>
<?php if (!$logged):
    $needsSetup = ADMIN_PASSWORD === '' && $hash === ''; ?>
<body class="login">
<div class="card">
  <div class="mark"><?= e($mark) ?></div>
  <h1>Wedding Admin</h1>
  <p class="hint"><?= e($s['groom'] . ' & ' . $s['bride']) ?></p>
  <?php if ($msg): ?><p class="msg" style="margin:16px 0 0"><?= e($msg) ?></p><?php endif ?>
  <?php if ($needsSetup && !$isLocal): ?>
  <p class="actions">Set <code>ADMIN_PASSWORD</code> in config.php to use the admin panel.</p>
  <?php else: ?>
  <form method="post">
    <?= $hidden($needsSetup ? 'setup' : 'login') ?>
    <label><?= $needsSetup ? 'Create a password (6+ characters)' : 'Password' ?><input type="password" name="password" required autofocus></label>
    <button class="btn"><?= $needsSetup ? 'Create account' : 'Sign in' ?></button>
  </form>
  <?php endif ?>
</div>
<script>
document.querySelectorAll('input[type=password]').forEach((input) => {
  const box = document.createElement('span');
  box.className = 'pass';
  input.replaceWith(box);
  const eye = Object.assign(document.createElement('button'), { type: 'button', className: 'eye', title: 'Show password' });
  eye.setAttribute('aria-label', 'Show password');
  eye.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>';
  eye.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.classList.toggle('on', show);
    eye.title = show ? 'Hide password' : 'Show password';
    eye.setAttribute('aria-label', eye.title);
    input.focus();
  });
  box.append(input, eye);
});
</script>
</body>
<?php else: ?>
<body>
<aside class="side">
  <div class="brand"><span class="mark"><?= e($mark) ?></span><span><?= e($s['groom'] . ' & ' . $s['bride']) ?><small>Admin panel</small></span></div>
  <nav role="tablist">
    <?php foreach ($tabs as $key => [$label, $count]): ?>
    <button type="button" role="tab" data-tab="<?= $key ?>"><?= e($label) ?><?php if ($count): ?><span class="badge"><?= $count ?></span><?php endif ?></button>
    <?php endforeach ?>
  </nav>
  <div class="foot">
    <a class="btn ghost" href="../" target="_blank">View invitation</a>
    <form method="post"><?= $hidden('logout') ?><button class="btn ghost">Log out</button></form>
  </div>
</aside>

<div class="main">
<?php if ($msg): ?><p class="msg" role="status"><?= e($msg) ?></p><?php endif ?>

<div class="panel" id="dashboard">
  <div class="top"><h1>Dashboard</h1></div>
  <div class="stats">
    <div class="stat"><span>Days to go</span><b><?= $daysLeft ?></b></div>
    <div class="stat"><span>Guests coming</span><b><?= $coming ?></b></div>
    <div class="stat"><span>Replies</span><b><?= count($rsvps) ?></b></div>
    <div class="stat"><span>Not coming</span><b><?= $declined ?></b></div>
    <div class="stat"><span>Hidden wishes</span><b><?= $pending ?></b></div>
    <div class="stat"><span>Photos</span><b><?= count($photos) ?></b></div>
  </div>
  <div class="card">
    <h2>Event</h2>
    <p><?= e($s['wedding_date'] ? date('l, j F Y', strtotime($s['wedding_date'])) : 'Date not set') ?><?= $s['wedding_time'] ? ' · ' . e(date('g:i A', strtotime($s['wedding_time']))) : '' ?></p>
    <p class="hint"><?= e($s['venue_name']) ?>, <?= e($s['venue_address']) ?></p>
  </div>
  <form method="post" class="card stack password-card">
    <h2>Change password</h2>
    <?= $hidden('change_password') ?>
    <label>Current password<input type="password" name="current" required autocomplete="current-password"></label>
    <label>New password (8+ characters)<input type="password" name="new" minlength="8" required autocomplete="new-password"></label>
    <label>New password again<input type="password" name="repeat" minlength="8" required autocomplete="new-password"></label>
    <p class="hint">Saved encrypted in the database. After this, the password in config.live.php is no longer used.</p>
    <button class="btn">Change password</button>
  </form>
</div>

<div class="panel" id="map">
  <div class="top"><h1>Venue map design</h1></div>
  <?php $point = map_point($s['map_point']) ?: map_point($s['map_link']); $tile = $point ? map_tile($point) : null; ?>
  <form method="post" class="card">
    <?= $hidden('map_theme') ?>
    <p class="hint">Choose how the venue map looks on the invitation. <b>Preview</b> opens the invitation with that design, without saving it.<?= $tile ? '' : ' Add the exact location in Wedding details to see the map in these pictures.' ?></p>
    <div class="themes">
      <?php foreach (MAP_THEMES as $key => [$name, $about, $url]): ?>
      <label class="theme-card">
        <input type="radio" name="map_theme" value="<?= $key ?>"<?= $s['map_theme'] === $key ? ' checked' : '' ?>>
        <span class="mini mini-<?= $key ?>">
          <?php if ($key === 'postcard' && $s['venue_photo']): ?><img class="mini-photo" src="../uploads/<?= e($s['venue_photo']) ?>" alt="" loading="lazy"><?php endif ?>
          <?php if ($tile): ?><span class="mini-map"><?php foreach ([-1, 0, 1] as $dy) foreach ([-1, 0, 1] as $dx): ?><img src="<?= e(strtr($url, ['{z}' => $tile['z'], '{x}' => $tile['x'] + $dx, '{y}' => $tile['y'] + $dy])) ?>" alt="" loading="lazy" style="left:calc(50% + <?= round(($dx - $tile['left']) * 256) ?>px);top:calc(50% + <?= round(($dy - $tile['top']) * 256) ?>px)"><?php endforeach ?><i></i></span><?php endif ?>
        </span>
        <b><?= e($name) ?></b>
        <small><?= e($about) ?></small>
        <a class="small-link" href="../<?= PAGE_NAME ?>?map_theme=<?= $key ?>#venue" target="_blank" rel="noopener">Preview</a>
      </label>
      <?php endforeach ?>
    </div>
    <button class="btn">Save map design</button>
  </form>
</div>

<div class="panel" id="details">
  <div class="top"><h1>Wedding details</h1></div>
  <form method="post">
    <?= $hidden('details') ?>
    <?php
    $groups = [
        'Couple' => ['groom' => 'Groom name', 'bride' => 'Bride name', 'groom_parents' => "Groom's parents", 'bride_parents' => "Bride's parents", 'groom_address' => "Groom's address", 'bride_address' => "Bride's address"],
        'Date and venue' => ['wedding_date' => 'Wedding date', 'wedding_time' => 'Countdown ends at', 'venue_name' => 'Venue name', 'venue_address' => 'Venue address', 'map_link' => 'Exact location: paste the Google Maps share link, or coordinates like 12.4567, 75.0123', 'map_point' => 'Map pin: coordinates like 12.4627, 75.0249 (in Google Maps, press and hold the place to see them)', 'map_place' => 'Place name to search on the map (used when there are no coordinates)'],
        'Bride side reception (leave the title empty to hide it)' => ['reception_title' => 'Title', 'reception_date' => 'Date', 'reception_place' => 'Place', 'reception_address' => 'Address'],
        'Invitation text' => ['top_line' => 'Top line', 'tagline' => 'Tagline', 'intro' => 'Invitation message', 'letter_note' => 'Line under the date on the letter', 'closing_sign' => 'Closing signature (name ❤ name)', 'closing_text' => 'Closing message', 'closing_note' => 'Closing welcome line'],
    ];
    foreach (['ml' => 'Malayalam', 'kn' => 'Kannada'] as $code => $language) {
        foreach (TRANSLATED as $key => $label) $groups[$language][$key . '_' . $code] = $label;
    }
    foreach ($groups as $title => $labels): ?>
    <div class="card">
      <h2><?= e($title) ?></h2>
      <div class="fields">
        <?php foreach ($labels as $key => $label): $type = ['wedding_date' => 'date', 'reception_date' => 'date', 'wedding_time' => 'time'][$key] ?? 'text'; ?>
        <label<?= in_array($key, ['map_link', 'map_point', 'map_place', 'intro'], true) ? ' class="wide"' : '' ?>><?= e($label) ?>
          <?php if ($key === 'intro'): ?><textarea name="intro" rows="4"><?= e($s[$key]) ?></textarea>
          <?php else: ?><input type="<?= $type ?>" name="<?= $key ?>" value="<?= e($s[$key]) ?>"><?php endif ?>
        </label>
        <?php endforeach ?>
      </div>
    </div>
    <?php endforeach ?>
    <button class="btn">Save changes</button>
  </form>
</div>

<div class="panel" id="photos">
  <div class="top"><h1>Photos</h1></div>
  <form method="post" enctype="multipart/form-data" class="card stack">
    <?= $hidden('photos') ?>
    <label>Choose photos<input type="file" name="photos[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
    <p class="hint">JPG, PNG or WEBP. Up to <?= e(ini_get('upload_max_filesize')) ?>B each, <?= e(ini_get('post_max_size')) ?>B per upload.</p>
    <label>Caption (optional)<input name="caption" maxlength="150"></label>
    <button class="btn">Upload photos</button>
  </form>
  <?php if (count($photos) > 1): ?>
  <div class="order-bar" id="orderBar">
    <p class="hint">Drag a photo to a new place (on a phone, hold the <b>&#10303;</b> handle). Or press <b>Pick order</b> and tap the photos in the order you want: 1, 2, 3&hellip; Nothing changes on the invitation until you press <b>Update order</b>.</p>
    <div class="row">
      <button type="button" class="soft" id="pickBtn">Pick order 1, 2, 3&hellip;</button>
      <form method="post" id="orderForm"><?= $hidden('save_order') ?><input type="hidden" name="ids"><button class="btn" disabled>Update order</button></form>
      <button type="button" class="soft" id="cancelOrder" hidden>Cancel</button>
      <span class="unsaved" hidden>Not saved yet</span>
    </div>
  </div>
  <?php endif ?>
  <div class="gallery" id="photoGrid">
    <?php foreach ($photos as $i => $p): ?>
    <figure data-id="<?= (int) $p['id'] ?>"<?= $p['hidden'] ? ' class="is-hidden"' : '' ?>><img src="../uploads/<?= e($p['file']) ?>" alt="" loading="lazy" draggable="false"><span class="num"><?= $i + 1 ?></span><button type="button" class="grip" aria-label="Drag to move" title="Drag to move">&#10303;</button><span class="pick" aria-hidden="true"></span><?php if ($p['hidden']): ?><span class="tag">Hidden</span><?php endif ?><figcaption><span><?= e($p['caption']) ?></span><?= $button('toggle_photo', (int) $p['id'], $p['hidden'] ? 'Show' : 'Hide', false) ?><?= $button('delete_photo', (int) $p['id'], 'Delete') ?></figcaption></figure>
    <?php endforeach ?>
  </div>
  <?php if (!$photos): ?><p class="empty">No photos yet.</p><?php endif ?>
</div>

<?php
$picture = function (string $key, string $title, string $hint, string $demo = '') use ($s, $hidden) {
    $src = $s[$key] ? '../uploads/' . $s[$key] : $demo;
    echo '<div class="card stack"><h2>' . e($title) . '</h2><p class="hint">' . e($hint) . '</p>'
        . ($src ? '<img class="preview" src="' . e($src) . '" alt="Current picture">' : '');
    if ($s[$key]) echo '<form method="post" onsubmit="return confirm(\'Remove this picture?\')">' . $hidden('remove_image') . '<input type="hidden" name="key" value="' . $key . '"><button class="small">Remove this picture</button></form>';
    echo '<form method="post" enctype="multipart/form-data" class="stack">' . $hidden('image') . '<input type="hidden" name="key" value="' . $key . '">'
        . '<label>New picture<input type="file" name="file" accept="image/jpeg,image/png,image/webp" required></label><button class="btn">Upload</button></form></div>';
};
?>
<div class="panel" id="story">
  <div class="top"><h1>Story &amp; schedule</h1></div>
  <form method="post" class="card stack">
    <?= $hidden('details') ?>
    <label>Our love story (leave a blank line between paragraphs, **two stars** make bold text)<textarea name="story_text" rows="12"><?= e($s['story_text']) ?></textarea></label>
    <label>Our love story in Malayalam<textarea name="story_text_ml" rows="8"><?= e($s['story_text_ml']) ?></textarea></label>
    <label>Our love story in Kannada<textarea name="story_text_kn" rows="8"><?= e($s['story_text_kn']) ?></textarea></label>
    <label>Event schedule, one event per line, written as: time | event<textarea name="schedule" rows="6"><?= e($s['schedule']) ?></textarea></label>
    <label>Bride side reception, written the same way<textarea name="reception_schedule" rows="4"><?= e($s['reception_schedule']) ?></textarea></label>
    <button class="btn">Save changes</button>
  </form>
  <?php $picture('story_photo', 'Love story picture', 'Shown with your story.', '../assets/demo/couple.jpg'); ?>
  <?php $picture('schedule_photo', 'Schedule picture', 'Optional. Shown below the timeline.'); ?>
  <?php $picture('venue_photo', 'Venue picture', 'Shown above the venue name and map.'); ?>
</div>

<div class="panel" id="media">
  <div class="top"><h1>Cover &amp; portraits</h1></div>
  <?php $picture('hero_photo', 'Picture behind the names', 'A tall picture works best (about 1080 × 1920). It is fitted to the screen and tinted to match the red theme.', '../assets/couple.svg'); ?>
  <form method="post" class="card stack">
    <?= $hidden('details') ?>
    <label>Which part to keep when the screen crops it
      <select name="hero_focus">
        <?php foreach (['top' => 'Top', 'center' => 'Middle', 'bottom' => 'Bottom'] as $value => $label): ?>
        <option value="<?= $value ?>"<?= $s['hero_focus'] === $value ? ' selected' : '' ?>><?= $label ?></option>
        <?php endforeach ?>
      </select>
    </label>
    <button class="btn">Save</button>
  </form>
  <?php $picture('seal_left_photo', 'Envelope: left half of the heart', 'A tall face picture. The two halves join into one heart when the guest taps.'); ?>
  <?php $picture('seal_right_photo', 'Envelope: right half of the heart', 'A tall face picture.'); ?>
  <?php $picture('seal_photo', 'Envelope: single round seal', 'Used only when one of the two halves above is missing.'); ?>
  <?php $picture('groom_photo', 'Groom portrait', "Shown above the groom's name and parents."); ?>
  <?php $picture('bride_photo', 'Bride portrait', "Shown above the bride's name and parents."); ?>
</div>

<?php $song = $s['song'] ?: ($s['music'] ? 'file' : 'nikah'); ?>
<div class="panel" id="music">
  <div class="top"><h1>Song</h1><span class="hint">It starts when the guest opens the envelope.</span></div>
  <div class="card">
    <h2>Built-in instrumentals</h2>
    <?php foreach (['nikah' => ['Nikah', 'Calm, Arabic-style tune with a soft daff'], 'celebration' => ['Wedding celebration', 'Lively hand-drum rhythm'], 'romantic' => ['Romantic', 'Gentle arpeggio']] as $key => [$name, $about]): ?>
    <div class="song<?= $song === $key ? ' on' : '' ?>">
      <div><strong><?= $name ?></strong><span class="hint"><?= $about ?></span></div>
      <button type="button" class="small" data-play="<?= $key ?>">Listen</button>
      <form method="post"><?= $hidden('song') ?><input type="hidden" name="song" value="<?= $key ?>"><button class="small"><?= $song === $key ? 'Selected' : 'Select' ?></button></form>
    </div>
    <?php endforeach ?>
  </div>
  <div class="card stack">
    <h2>Your own MP3</h2>
    <?php if ($s['music']): ?>
    <div class="song<?= $song === 'file' ? ' on' : '' ?>">
      <audio controls preload="none" src="../uploads/<?= e($s['music']) ?>"></audio>
      <form method="post"><?= $hidden('song') ?><input type="hidden" name="song" value="file"><button class="small"><?= $song === 'file' ? 'Selected' : 'Select' ?></button></form>
      <?= $button('remove_music', 0, 'Remove') ?>
    </div>
    <?php endif ?>
    <form method="post" enctype="multipart/form-data" class="stack">
      <?= $hidden('music') ?>
      <label>Upload a nikah or wedding song (MP3, up to <?= e(ini_get('upload_max_filesize')) ?>B)<input type="file" name="file" accept=".mp3" required></label>
      <button class="btn">Upload and select</button>
    </form>
  </div>
  <div class="card stack">
    <h2>Trending song from a YouTube link</h2>
    <p class="hint">Find the song, press Share, copy the link and paste it here. It plays in the background when the envelope opens, and no player is shown. Add &amp;t=45 to the link to start at 45 seconds. If YouTube does not play on a guest's phone, the built-in Nikah tune plays instead. For an Instagram song, look up the same song on YouTube.</p>
    <p class="chips"><a class="small-link" href="https://www.youtube.com/results?search_query=trending+nikah+song" target="_blank" rel="noopener">Find on YouTube</a></p>
    <form method="post" class="stack">
      <?= $hidden('song_link') ?>
      <label>YouTube link<input type="url" name="link" placeholder="https://" required></label>
      <button class="btn">Save and play this song</button>
    </form>
    <?php $songs = db()->query('SELECT * FROM songs ORDER BY id DESC')->fetchAll(); ?>
    <?php if ($songs): ?>
    <h3 class="list-title">Your saved songs <span class="hint">Tick one to play it on the invitation.</span></h3>
    <div class="song-list">
      <?php foreach ($songs as $row): $on = $song === 'link' && $s['song_link'] === $row['link']; $at = song_embed($row['link'])[1] ?? 0; ?>
      <div class="saved-song<?= $on ? ' on' : '' ?>">
        <form method="post" class="tick-form"><?= $hidden('select_song', (int) $row['id']) ?><button class="tick" title="<?= $on ? 'Playing on the invitation' : 'Play this song' ?>" aria-label="<?= $on ? 'Selected' : 'Select this song' ?>" aria-pressed="<?= $on ? 'true' : 'false' ?>"<?= $on ? ' disabled' : '' ?>>&#10003;</button></form>
        <img src="https://i.ytimg.com/vi/<?= e($row['video']) ?>/mqdefault.jpg" alt="" loading="lazy">
        <div class="about">
          <strong><?= e($row['title'] ?: 'YouTube song') ?></strong>
          <a href="<?= e($row['link']) ?>" target="_blank" rel="noopener">Open on YouTube</a><?= $at ? ' · starts at ' . floor($at / 60) . ':' . str_pad((string) ($at % 60), 2, '0', STR_PAD_LEFT) : '' ?>
          <?php if ($on): ?><span class="tag ok">Playing on the invitation</span><?php endif ?>
        </div>
        <?= $button('delete_song', (int) $row['id'], 'Delete') ?>
      </div>
      <?php endforeach ?>
    </div>
    <?php endif ?>
  </div>
  <div class="card stack">
    <h2>Search free music online</h2>
    <p class="hint">Openly licensed tracks from Openverse. The artist's name is shown at the bottom of the invitation.</p>
    <?php if ($song === 'online'): ?><p><span class="tag ok">Selected</span> <?= e($s['song_credit']) ?></p><audio controls preload="none" src="<?= e($s['song_url']) ?>"></audio><?php endif ?>
    <form id="search" class="search"><input id="query" value="arabic oud" aria-label="Search words"><button class="btn">Search</button></form>
    <p class="chips"><?php foreach (['arabic oud', 'wedding', 'nasheed', 'romantic piano'] as $q): ?><button type="button" class="small" data-query="<?= $q ?>"><?= $q ?></button> <?php endforeach ?></p>
    <div id="results"></div>
    <form method="post" id="pick"><?= $hidden('song_online') ?><input type="hidden" name="url"><input type="hidden" name="credit"></form>
  </div>
</div>

<div class="panel" id="rsvps">
  <div class="top"><h1>RSVPs</h1><span class="hint"><?= $coming ?> guests coming</span></div>
  <div class="card table">
    <?php if ($rsvps): ?>
    <table>
      <tr><th>Name</th><th>Phone</th><th>Reply</th><th>Guests</th><th>Received</th><th></th></tr>
      <?php foreach ($rsvps as $r): ?>
      <tr><td><?= e($r['name']) ?></td><td><?= e($r['phone']) ?></td><td><span class="tag <?= $r['attending'] ? 'ok' : 'no' ?>"><?= $r['attending'] ? 'Coming' : 'Not coming' ?></span></td><td><?= (int) $r['guests'] ?></td><td><?= e(date('j M', strtotime($r['created_at']))) ?></td><td><?= $button('delete_rsvp', (int) $r['id'], 'Delete') ?></td></tr>
      <?php endforeach ?>
    </table>
    <?php else: ?><p class="empty">No replies yet.</p><?php endif ?>
  </div>
</div>

<div class="panel" id="wishes">
  <div class="top"><h1>Wishes</h1><span class="hint">New wishes show on the invitation at once, newest first. Hide any you do not want shown.</span></div>
  <div class="card table">
    <?php if ($wishes): ?>
    <table>
      <tr><th>Wish</th><th>Status</th><th></th></tr>
      <?php foreach ($wishes as $w): ?>
      <tr><td><strong><?= e($w['name']) ?></strong><br><?= nl2br(e($w['message'])) ?>
        <details class="edit-wish"><summary>Edit</summary><form method="post" class="stack"><?= $hidden('edit_wish', (int) $w['id']) ?><label>Name<input name="name" maxlength="80" required value="<?= e($w['name']) ?>"></label><label>Wish<textarea name="message" rows="3" maxlength="600" required><?= e($w['message']) ?></textarea></label><button class="small">Save</button></form></details></td><td><span class="tag<?= $w['approved'] ? ' ok' : '' ?>"><?= $w['approved'] ? 'Visible' : 'Hidden' ?></span><br><small class="hint"><?= e(date('j M, g:i A', strtotime($w['created_at']))) ?></small></td><td><?= $button('toggle_wish', (int) $w['id'], $w['approved'] ? 'Hide' : 'Show', false) ?> <?= $button('delete_wish', (int) $w['id'], 'Delete') ?></td></tr>
      <?php endforeach ?>
    </table>
    <?php else: ?><p class="empty">No wishes yet.</p><?php endif ?>
  </div>
</div>
</div>

<script src="../assets/melody.js"></script>
<script>
const tabs = [...document.querySelectorAll('[data-tab]')];
function open(name) {
  if (!document.getElementById(name)) name = 'dashboard';
  tabs.forEach((t) => t.setAttribute('aria-selected', t.dataset.tab === name));
  document.querySelectorAll('.panel').forEach((p) => p.classList.toggle('on', p.id === name));
  sessionStorage.setItem('tab', name);
}
tabs.forEach((t) => t.addEventListener('click', () => open(t.dataset.tab)));
open(sessionStorage.getItem('tab') || 'dashboard');

// Listen to the built-in tunes
let tune, playing;
document.querySelectorAll('[data-play]').forEach((btn) => btn.addEventListener('click', () => {
  const stop = playing === btn;
  if (tune) { tune.pause(); playing.textContent = 'Listen'; tune = playing = null; }
  if (stop) return;
  tune = createMelody(btn.dataset.play);
  playing = btn;
  btn.textContent = 'Stop';
  tune.play();
}));

// Free music search
const results = document.getElementById('results'), query = document.getElementById('query'), pick = document.getElementById('pick');
async function search() {
  results.textContent = 'Searching…';
  try {
    const res = await fetch('https://api.openverse.org/v1/audio/?page_size=10&license=cc0,pdm,by,by-sa&q=' + encodeURIComponent(query.value));
    if (!res.ok) throw new Error(res.status);
    const tracks = (await res.json()).results.filter((t) => t.url && t.url.startsWith('https://'));
    results.textContent = tracks.length ? '' : 'Nothing found. Try other words.';
    for (const t of tracks) {
      const credit = `${t.title || 'Untitled'} by ${t.creator || 'unknown'} (CC ${t.license.toUpperCase()})`;
      const row = document.createElement('div');
      row.className = 'song';
      const name = document.createElement('strong');
      name.textContent = credit;
      const audio = Object.assign(document.createElement('audio'), { controls: true, preload: 'none', src: t.url });
      const use = Object.assign(document.createElement('button'), { type: 'button', className: 'small', textContent: 'Select' });
      use.addEventListener('click', () => { pick.url.value = t.url; pick.credit.value = credit; pick.submit(); });
      row.append(name, audio, use);
      results.append(row);
    }
  } catch {
    results.textContent = 'Search is not available right now. Try again in a minute.';
  }
}
document.getElementById('search').addEventListener('submit', (ev) => { ev.preventDefault(); search(); });
document.querySelectorAll('[data-query]').forEach((b) => b.addEventListener('click', () => { query.value = b.dataset.query; search(); }));
</script>
<script>
// Arrange gallery photos: drag, or pick 1, 2, 3; saved only by "Update order"
(() => {
  const grid = document.getElementById('photoGrid'), bar = document.getElementById('orderBar');
  if (!grid || !bar) return;
  const form = document.getElementById('orderForm'), save = form.querySelector('button'), pickBtn = document.getElementById('pickBtn');
  const cancel = document.getElementById('cancelOrder'), note = bar.querySelector('.unsaved');
  const figures = () => [...grid.querySelectorAll('figure')];
  const start = figures().map((f) => f.dataset.id).join(',');
  let picking = false, picked = [];
  const refresh = () => {
    figures().forEach((f, i) => { f.querySelector('.num').textContent = i + 1; });
    const changed = figures().map((f) => f.dataset.id).join(',') !== start;
    save.disabled = !changed || picking;
    cancel.hidden = note.hidden = !changed && !picking;
    if (picking) note.hidden = true;
  };
  addEventListener('beforeunload', (e) => { if (!save.disabled) e.preventDefault(); });
  form.addEventListener('submit', () => {
    form.ids.value = figures().map((f) => f.dataset.id).join(',');
    save.disabled = true; // also lets the page leave without the warning
  });
  cancel.addEventListener('click', () => {
    const byId = Object.fromEntries(figures().map((f) => [f.dataset.id, f]));
    start.split(',').forEach((id) => grid.append(byId[id]));
    if (picking) stopPicking(false);
    refresh();
  });

  // Pick order: tap photos in the wanted order
  const showPicks = () => figures().forEach((f) => {
    const n = picked.indexOf(f.dataset.id);
    f.classList.toggle('picked', n >= 0);
    f.querySelector('.pick').textContent = n >= 0 ? n + 1 : '';
  });
  const stopPicking = (apply) => {
    if (apply && picked.length) {
      const byId = Object.fromEntries(figures().map((f) => [f.dataset.id, f]));
      const rest = figures().filter((f) => !picked.includes(f.dataset.id));
      [...picked.map((id) => byId[id]), ...rest].forEach((f) => grid.append(f));
    }
    picking = false; picked = [];
    grid.classList.remove('picking');
    pickBtn.textContent = 'Pick order 1, 2, 3\u2026';
    showPicks(); refresh();
  };
  pickBtn.addEventListener('click', () => {
    if (picking) return stopPicking(true);
    picking = true;
    grid.classList.add('picking');
    pickBtn.textContent = 'Done picking';
    refresh();
  });
  grid.addEventListener('click', (e) => {
    if (!picking) return;
    const f = e.target.closest('figure');
    if (!f) return;
    e.preventDefault();
    const n = picked.indexOf(f.dataset.id);
    if (n >= 0) picked.splice(n, 1); else picked.push(f.dataset.id);
    showPicks();
  }, true);

  // Drag: the whole photo with a mouse, the handle on touch screens
  grid.addEventListener('pointerdown', (e) => {
    const f = e.target.closest('figure');
    if (!f || picking || e.button) return;
    const onGrip = !!e.target.closest('.grip');
    if (!onGrip && (e.pointerType !== 'mouse' || e.target.closest('figcaption'))) return;
    const x0 = e.clientX, y0 = e.clientY;
    let moving = false;
    const move = (ev) => {
      if (!moving) {
        if (Math.hypot(ev.clientX - x0, ev.clientY - y0) < 6) return;
        moving = true;
        f.classList.add('dragging');
        grid.classList.add('sorting');
      }
      ev.preventDefault();
      const over = document.elementFromPoint(ev.clientX, ev.clientY)?.closest('#photoGrid figure');
      if (over && over !== f) {
        const r = over.getBoundingClientRect();
        over[ev.clientX > r.left + r.width / 2 ? 'after' : 'before'](f);
        refresh();
      }
      if (ev.clientY < 70) scrollBy(0, -14); else if (ev.clientY > innerHeight - 70) scrollBy(0, 14);
    };
    const end = () => {
      removeEventListener('pointermove', move);
      removeEventListener('pointerup', end);
      removeEventListener('pointercancel', end);
      f.classList.remove('dragging');
      grid.classList.remove('sorting');
    };
    addEventListener('pointermove', move, { passive: false });
    addEventListener('pointerup', end);
    addEventListener('pointercancel', end);
  });
  refresh();
})();
</script>
<script>
document.querySelectorAll('input[type=password]').forEach((input) => {
  const box = document.createElement('span');
  box.className = 'pass';
  input.replaceWith(box);
  const eye = Object.assign(document.createElement('button'), { type: 'button', className: 'eye', title: 'Show password' });
  eye.setAttribute('aria-label', 'Show password');
  eye.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/><path class="slash" d="M4 4l16 16"/></svg>';
  eye.addEventListener('click', () => {
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    eye.classList.toggle('on', show);
    eye.title = show ? 'Hide password' : 'Show password';
    eye.setAttribute('aria-label', eye.title);
    input.focus();
  });
  box.append(input, eye);
});
</script>
</body>
<?php endif ?>
</html>
