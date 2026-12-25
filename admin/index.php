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

const PLAN_STATUS = ['todo' => 'Not started', 'doing' => 'In progress', 'done' => 'Done / Ready'];
const PAY_KIND = ['advance' => 'Advance', 'payment' => 'Payment'];

/** Trimmed posted text, at most $max characters. */
function posted(string $key, int $max): string
{
    return mb_substr(trim((string) ($_POST[$key] ?? '')), 0, $max);
}

/** A posted amount in rupees (commas allowed), or null if it is not a valid amount. */
function posted_amount(string $key): ?float
{
    $v = str_replace([',', '₹', ' '], '', trim((string) ($_POST[$key] ?? '')));
    if ($v === '' || !is_numeric($v)) return null;
    $n = round((float) $v, 2);
    return $n >= 0 && $n < 1e10 ? $n : null;
}

/** A posted YYYY-MM-DD date, or null. */
function posted_date(string $key): ?string
{
    $d = (string) ($_POST[$key] ?? '');
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d) ? $d : null;
}

/** Rupees with Indian grouping: ₹1,25,000. */
function inr(float $n): string
{
    $s = (string) (int) round(abs($n));
    if (strlen($s) > 3) $s = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', substr($s, 0, -3)) . ',' . substr($s, -3);
    return ($n < 0 ? '-' : '') . '₹' . $s;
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

        // Event timeline: rows of time + event, stored as "time | event" lines
        case 'timeline':
            $key = (string) ($_POST['key'] ?? '');
            if (!in_array($key, ['schedule', 'reception_schedule'], true)) back('Unknown timeline.');
            $clean = fn($v) => mb_substr(trim(str_replace(['|', "\r", "\n"], ['/', ' ', ' '], (string) $v)), 0, 120);
            $times = (array) ($_POST['time'] ?? []);
            $lines = [];
            foreach ((array) ($_POST['event'] ?? []) as $i => $event) {
                $event = $clean($event);
                $time = $clean($times[$i] ?? '');
                if ($event !== '') $lines[] = $time === '' ? $event : "$time | $event";
            }
            save_setting($key, implode("\n", array_slice($lines, 0, 30)));
            back(count($lines) . ' event(s) saved.');

        // Wedding plan
        case 'plan_save':
            $title = posted('title', 150);
            if ($title === '') back('Please write what needs to be done.');
            $status = (string) ($_POST['status'] ?? 'todo');
            if (!isset(PLAN_STATUS[$status])) $status = 'todo';
            $row = [$title, posted('notes', 600), posted_date('due_date'), $status];
            if ($id) db()->prepare('UPDATE plan_items SET title = ?, notes = ?, due_date = ?, status = ? WHERE id = ?')->execute([...$row, $id]);
            else db()->prepare('INSERT INTO plan_items (title, notes, due_date, status) VALUES (?, ?, ?, ?)')->execute($row);
            back($id ? 'Plan item saved.' : 'Plan item added.');
        case 'plan_status':
            $status = (string) ($_POST['status'] ?? '');
            if (!isset(PLAN_STATUS[$status])) back('Unknown status.');
            db()->prepare('UPDATE plan_items SET status = ? WHERE id = ?')->execute([$status, $id]);
            back('Status updated: ' . PLAN_STATUS[$status] . '.');
        case 'plan_delete':
            db()->prepare('DELETE FROM plan_items WHERE id = ?')->execute([$id]);
            back('Plan item deleted.');

        // Money in hand
        case 'fund_save':
            $amount = posted_amount('amount');
            if (!$amount) back('Please enter the amount.');
            $row = [posted('source', 150) ?: 'Money in hand', $amount, posted_date('received_on'), posted('note', 300)];
            if ($id) db()->prepare('UPDATE funds SET source = ?, amount = ?, received_on = ?, note = ? WHERE id = ?')->execute([...$row, $id]);
            else db()->prepare('INSERT INTO funds (source, amount, received_on, note) VALUES (?, ?, ?, ?)')->execute($row);
            back($id ? 'Money entry saved.' : inr($amount) . ' added to money in hand.');
        case 'fund_delete':
            db()->prepare('DELETE FROM funds WHERE id = ?')->execute([$id]);
            back('Money entry deleted.');

        // Expenses and their payments
        case 'expense_save':
            $title = posted('title', 150);
            $total = posted_amount('total');
            if ($title === '' || $total === null) back('Please enter the expense name and total amount.');
            $row = [$title, posted('vendor', 150), $total, posted_date('due_date'), posted('notes', 600)];
            if ($id) {
                $q = db()->prepare('SELECT COALESCE(SUM(amount), 0) FROM expense_payments WHERE expense_id = ?');
                $q->execute([$id]);
                $paid = (float) $q->fetchColumn();
                if ($total < $paid) back('The total cannot be less than what is already paid (' . inr($paid) . ').');
                db()->prepare('UPDATE expenses SET title = ?, vendor = ?, total = ?, due_date = ?, notes = ? WHERE id = ?')->execute([...$row, $id]);
                back('Expense saved.');
            }
            $advance = posted_amount('advance') ?? 0;
            if ($advance > $total) back('The advance cannot be more than the total.');
            db()->prepare('INSERT INTO expenses (title, vendor, total, due_date, notes) VALUES (?, ?, ?, ?, ?)')->execute($row);
            if ($advance > 0) {
                db()->prepare("INSERT INTO expense_payments (expense_id, amount, kind, paid_on) VALUES (?, ?, 'advance', CURDATE())")->execute([db()->lastInsertId(), $advance]);
            }
            back('Expense added.');
        case 'expense_delete':
            db()->prepare('DELETE FROM expense_payments WHERE expense_id = ?')->execute([$id]);
            db()->prepare('DELETE FROM expenses WHERE id = ?')->execute([$id]);
            back('Expense deleted.');
        case 'payment_add':
            $q = db()->prepare('SELECT e.total, COALESCE(SUM(p.amount), 0) FROM expenses e LEFT JOIN expense_payments p ON p.expense_id = e.id WHERE e.id = ? GROUP BY e.id');
            $q->execute([$id]);
            if (!($found = $q->fetch(PDO::FETCH_NUM))) back('That expense is no longer in the list.');
            $pending = (float) $found[0] - (float) $found[1];
            $amount = posted_amount('amount');
            if (!$amount) back('Please enter the amount paid.');
            if ($amount > $pending + 0.001) back('That is more than the pending amount (' . inr($pending) . '). Edit the expense total first if it went up.');
            $kind = isset(PAY_KIND[$_POST['kind'] ?? '']) ? $_POST['kind'] : 'payment';
            db()->prepare('INSERT INTO expense_payments (expense_id, amount, kind, paid_on, note) VALUES (?, ?, ?, ?, ?)')
                ->execute([$id, $amount, $kind, posted_date('paid_on') ?? date('Y-m-d'), posted('note', 300)]);
            back(inr($amount) . ' payment saved.');
        case 'payment_delete':
            db()->prepare('DELETE FROM expense_payments WHERE id = ?')->execute([$id]);
            back('Payment deleted.');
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
    $plan = db()->query("SELECT * FROM plan_items ORDER BY status = 'done', due_date IS NULL, due_date, id")->fetchAll();
    $funds = db()->query('SELECT * FROM funds ORDER BY received_on IS NULL, received_on DESC, id DESC')->fetchAll();
    $expenses = db()->query("SELECT e.*, COALESCE(SUM(p.amount), 0) AS paid, COALESCE(SUM(CASE WHEN p.kind = 'advance' THEN p.amount END), 0) AS advance, COUNT(p.id) AS payments FROM expenses e LEFT JOIN expense_payments p ON p.expense_id = e.id GROUP BY e.id ORDER BY (e.total - COALESCE(SUM(p.amount), 0)) = 0, e.due_date IS NULL, e.due_date, e.id DESC")->fetchAll();
    $payments = db()->query('SELECT expense_id, p.* FROM expense_payments p ORDER BY paid_on DESC, id DESC')->fetchAll(PDO::FETCH_GROUP);
    $planCount = array_count_values(array_column($plan, 'status')) + ['todo' => 0, 'doing' => 0, 'done' => 0];
    $money = ['in' => (float) array_sum(array_column($funds, 'amount')), 'total' => (float) array_sum(array_column($expenses, 'total')), 'paid' => (float) array_sum(array_column($expenses, 'paid')), 'advance' => (float) array_sum(array_column($expenses, 'advance'))];
    $money['pending'] = $money['total'] - $money['paid'];
    $money['left'] = $money['in'] - $money['paid'];
    $money['need'] = max(0, $money['pending'] - $money['left']);
    $tabs = ['dashboard' => ['Dashboard', 0], 'events' => ['Event map', 0], 'expenses' => ['Wedding expenses', $planCount['todo'] + $planCount['doing']],'details' => ['Wedding details', 0], 'photos' => ['Photos', count($photos)], 'story' => ['Love story', 0], 'media' => ['Cover & portraits', 0], 'map' => ['Venue & map', 0], 'music' => ['Song', 0], 'rsvps' => ['RSVPs', count($rsvps)], 'wishes' => ['Wishes', $pending]];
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

<?php
$today = date('Y-m-d');
$day = fn(?string $d) => $d ? date('j M Y', strtotime($d)) : '';
$planForm = function (array $p = []) use ($hidden) { ?>
  <form method="post" class="stack">
    <?= $hidden('plan_save', (int) ($p['id'] ?? 0)) ?>
    <div class="fields">
      <label class="wide">What needs to be done<input name="title" list="planIdeas" maxlength="150" required value="<?= e($p['title'] ?? '') ?>" placeholder="e.g. Book the bus"></label>
      <label>Finish by (optional)<input type="date" name="due_date" value="<?= e($p['due_date'] ?? '') ?>"></label>
      <label>Status<select name="status"><?php foreach (PLAN_STATUS as $k => $l): ?><option value="<?= $k ?>"<?= ($p['status'] ?? 'todo') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
      <label class="wide">Notes (optional)<textarea name="notes" rows="2" maxlength="600" placeholder="Phone number, who is in charge…"><?= e($p['notes'] ?? '') ?></textarea></label>
    </div>
    <button class="btn"><?= $p ? 'Save' : 'Add to plan' ?></button>
  </form>
<?php };
$fundForm = function (array $f = []) use ($hidden, $today) { ?>
  <form method="post" class="stack">
    <?= $hidden('fund_save', (int) ($f['id'] ?? 0)) ?>
    <div class="fields">
      <label>From<input name="source" maxlength="150" value="<?= e($f['source'] ?? '') ?>" placeholder="e.g. Savings, Father, Loan"></label>
      <label>Amount (₹)<input name="amount" inputmode="decimal" required value="<?= isset($f['amount']) ? (float) $f['amount'] : '' ?>" placeholder="50000"></label>
      <label>Date<input type="date" name="received_on" value="<?= e($f['received_on'] ?? $today) ?>"></label>
      <label>Note (optional)<input name="note" maxlength="300" value="<?= e($f['note'] ?? '') ?>"></label>
    </div>
    <button class="btn"><?= $f ? 'Save' : 'Add money' ?></button>
  </form>
<?php };
$expenseForm = function (array $x = []) use ($hidden) { ?>
  <form method="post" class="stack">
    <?= $hidden('expense_save', (int) ($x['id'] ?? 0)) ?>
    <div class="fields">
      <label>Expense<input name="title" list="planIdeas" maxlength="150" required value="<?= e($x['title'] ?? '') ?>" placeholder="e.g. Stage decoration"></label>
      <label>Paid to (optional)<input name="vendor" maxlength="150" value="<?= e($x['vendor'] ?? '') ?>" placeholder="Shop or person"></label>
      <label>Total amount (₹)<input name="total" inputmode="decimal" required value="<?= isset($x['total']) ? (float) $x['total'] : '' ?>" placeholder="25000"></label>
      <?php if (!$x): ?><label>Advance paid now (₹, optional)<input name="advance" inputmode="decimal" placeholder="0"></label><?php endif ?>
      <label>Pay by (optional)<input type="date" name="due_date" value="<?= e($x['due_date'] ?? '') ?>"></label>
      <label class="wide">Notes (optional)<textarea name="notes" rows="2" maxlength="600"><?= e($x['notes'] ?? '') ?></textarea></label>
    </div>
    <button class="btn"><?= $x ? 'Save' : 'Add expense' ?></button>
  </form>
<?php };
?>
<div class="panel" id="events">
  <div class="top"><h1>Event map</h1><span class="hint">Shown on the invitation in this order. The venue address is in <b>Venue &amp; map</b>.</span></div>
  <?php foreach (['schedule' => ['Event timeline', 'e.g. 4:00 PM', 'e.g. Nikah'], 'reception_schedule' => ['Bride side reception timeline', 'e.g. 4:00 PM', 'e.g. Reception']] as $key => [$title, $timeHint, $eventHint]): ?>
  <form method="post" class="card timeline-form">
    <h2><?= $title ?></h2>
    <?= $hidden('timeline') ?><input type="hidden" name="key" value="<?= $key ?>">
    <div class="tl-head" aria-hidden="true"><span>Time</span><span>Event</span></div>
    <div class="tl-rows">
      <?php foreach ([...schedule_items($s[$key]), ['', '']] as [$time, $event]): ?>
      <div class="tl-row">
        <input name="time[]" value="<?= e($time) ?>" maxlength="120" placeholder="<?= $timeHint ?>" aria-label="Time">
        <input name="event[]" value="<?= e($event) ?>" maxlength="120" placeholder="<?= $eventHint ?>" aria-label="Event">
        <span class="tl-tools">
          <button type="button" class="small" data-move="-1" title="Move up" aria-label="Move up">&uarr;</button>
          <button type="button" class="small" data-move="1" title="Move down" aria-label="Move down">&darr;</button>
          <button type="button" class="small" data-remove title="Remove" aria-label="Remove">&times;</button>
        </span>
      </div>
      <?php endforeach ?>
    </div>
    <p class="hint">An event with an empty name is left out. Leave the time empty if there is none.</p>
    <div class="row-actions"><button type="button" class="small" data-add>+ Add event</button><button class="btn">Save timeline</button></div>
  </form>
  <?php endforeach ?>

</div>

<datalist id="planIdeas"><?php foreach (['Bus / vehicles', 'Stage decoration', 'Hall booking', 'Catering / food', 'Photographer & video', 'Invitation cards', 'Wedding dress', 'Jewellery', 'Makeup', 'Sound & lights', 'Mehendi', 'Gifts', 'Flowers', 'Return gifts'] as $idea): ?><option value="<?= $idea ?>"><?php endforeach ?></datalist>

<div class="panel" id="expenses">
  <div class="top"><h1>Wedding expenses</h1></div>
  <div class="subnav" role="tablist">
    <button type="button" role="tab" data-sub="plan">Wedding plan <span class="badge"><?= $planCount['done'] ?>/<?= count($plan) ?></span></button>
    <button type="button" role="tab" data-sub="money">Expenses <span class="badge"><?= inr($money['pending']) ?> due</span></button>
  </div>

  <section class="sub" id="sub-plan">
    <?php $pct = $plan ? round($planCount['done'] / count($plan) * 100) : 0; ?>
    <div class="card">
      <div class="progress"><i style="width:<?= $pct ?>%"></i></div>
      <p class="hint"><b><?= $planCount['done'] ?></b> of <?= count($plan) ?> ready (<?= $pct ?>%) · <?= $planCount['doing'] ?> in progress · <?= $planCount['todo'] ?> not started</p>
    </div>
    <details class="card add"<?= $plan ? '' : ' open' ?>>
      <summary>+ Add plan item</summary>
      <?php $planForm() ?>
    </details>
    <div class="items">
      <?php foreach ($plan as $p): $late = $p['due_date'] && $p['due_date'] < $today && $p['status'] !== 'done'; ?>
      <div class="item st-<?= e($p['status']) ?>">
        <div class="item-head">
          <strong><?= e($p['title']) ?></strong>
          <span class="tag st"><?= PLAN_STATUS[$p['status']] ?? e($p['status']) ?></span>
        </div>
        <?php if ($p['due_date'] || $p['notes']): ?>
        <p class="hint"><?php if ($p['due_date']): ?><span class="<?= $late ? 'late' : '' ?>">Finish by <?= $day($p['due_date']) ?><?= $late ? ' (late)' : '' ?></span><?php endif ?><?= $p['due_date'] && $p['notes'] ? ' · ' : '' ?><?= nl2br(e($p['notes'])) ?></p>
        <?php endif ?>
        <form method="post" class="seg" aria-label="Change status">
          <?= $hidden('plan_status', (int) $p['id']) ?>
          <?php foreach (PLAN_STATUS as $k => $l): ?><button name="status" value="<?= $k ?>" class="<?= $p['status'] === $k ? 'on' : '' ?>"<?= $p['status'] === $k ? ' aria-pressed="true" disabled' : '' ?>><?= $l ?></button><?php endforeach ?>
        </form>
        <div class="item-foot">
          <details class="edit"><summary>Edit</summary><?php $planForm($p) ?></details>
          <?= $button('plan_delete', (int) $p['id'], 'Delete') ?>
        </div>
      </div>
      <?php endforeach ?>
    </div>
    <?php if (!$plan): ?><p class="empty">Nothing in the plan yet. Add things like bus, decoration, catering.</p><?php endif ?>
  </section>

  <section class="sub" id="sub-money">
    <div class="stats money">
      <div class="stat"><span>Money in hand (added)</span><b><?= inr($money['in']) ?></b></div>
      <div class="stat"><span>Total expenses</span><b><?= inr($money['total']) ?></b></div>
      <div class="stat good"><span>Paid so far</span><b><?= inr($money['paid']) ?></b><small>Advance <?= inr($money['advance']) ?></small></div>
      <div class="stat warn"><span>Still to pay</span><b><?= inr($money['pending']) ?></b></div>
      <div class="stat"><span>Balance in hand</span><b><?= inr($money['left']) ?></b></div>
      <div class="stat <?= $money['need'] > 0 ? 'bad' : 'good' ?>"><span><?= $money['need'] > 0 ? 'Need more money' : 'Enough money' ?></span><b><?= $money['need'] > 0 ? inr($money['need']) : '✓' ?></b></div>
    </div>

    <div class="card">
      <h2>Money in hand</h2>
      <details class="add"><summary>+ Add money</summary><?php $fundForm() ?></details>
      <?php if ($funds): ?>
      <div class="rows">
        <?php foreach ($funds as $f): ?>
        <div class="row-item">
          <div class="grow"><strong><?= e($f['source']) ?></strong><span class="hint"><?= $day($f['received_on']) ?><?= $f['note'] !== '' ? ' · ' . e($f['note']) : '' ?></span></div>
          <b class="amt"><?= inr((float) $f['amount']) ?></b>
          <div class="item-foot">
            <details class="edit"><summary>Edit</summary><?php $fundForm($f) ?></details>
            <?= $button('fund_delete', (int) $f['id'], 'Delete') ?>
          </div>
        </div>
        <?php endforeach ?>
      </div>
      <?php else: ?><p class="empty">Add the money you have for the wedding.</p><?php endif ?>
    </div>

    <div class="card">
      <h2>Expenses</h2>
      <details class="add"<?= $expenses ? '' : ' open' ?>><summary>+ Add expense</summary><?php $expenseForm() ?></details>
      <div class="items">
        <?php foreach ($expenses as $x):
            $total = (float) $x['total']; $paid = (float) $x['paid']; $due = $total - $paid;
            [$cls, $label] = $due <= 0 ? ['ok', 'Fully paid'] : ($paid > 0 ? ['part', 'Partly paid'] : ['no', 'Not paid']);
            $late = $due > 0 && $x['due_date'] && $x['due_date'] < $today; ?>
        <div class="item">
          <div class="item-head">
            <div><strong><?= e($x['title']) ?></strong><?php if ($x['vendor'] !== ''): ?><span class="hint"> · <?= e($x['vendor']) ?></span><?php endif ?></div>
            <span class="tag <?= $cls ?>"><?= $label ?></span>
          </div>
          <div class="figures">
            <div><span>Total</span><b><?= inr($total) ?></b></div>
            <div><span>Paid</span><b class="paid"><?= inr($paid) ?></b><?php if ((float) $x['advance'] > 0): ?><small>Advance <?= inr((float) $x['advance']) ?></small><?php endif ?></div>
            <div><span>To pay</span><b class="due"><?= inr($due) ?></b></div>
          </div>
          <div class="progress"><i style="width:<?= $total > 0 ? round($paid / $total * 100) : 100 ?>%"></i></div>
          <?php if ($x['due_date'] || $x['notes'] !== ''): ?>
          <p class="hint"><?php if ($x['due_date']): ?><span class="<?= $late ? 'late' : '' ?>">Pay by <?= $day($x['due_date']) ?><?= $late ? ' (late)' : '' ?></span><?php endif ?><?= $x['due_date'] && $x['notes'] !== '' ? ' · ' : '' ?><?= nl2br(e($x['notes'])) ?></p>
          <?php endif ?>
          <?php if ($due > 0): ?>
          <details class="add pay"><summary>+ Add payment</summary>
            <form method="post" class="stack">
              <?= $hidden('payment_add', (int) $x['id']) ?>
              <div class="fields">
                <label>Amount (₹)<input name="amount" inputmode="decimal" required value="<?= round($due, 2) ?>"></label>
                <label>Type<select name="kind"><?php foreach (PAY_KIND as $k => $l): ?><option value="<?= $k ?>"<?= $k === ($paid > 0 ? 'payment' : 'advance') ? ' selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></label>
                <label>Date<input type="date" name="paid_on" value="<?= $today ?>"></label>
                <label>Note (optional)<input name="note" maxlength="300" placeholder="Cash, GPay…"></label>
              </div>
              <button class="btn">Save payment</button>
            </form>
          </details>
          <?php endif ?>
          <?php if (!empty($payments[$x['id']])): ?>
          <details class="edit"><summary>Payments (<?= count($payments[$x['id']]) ?>)</summary>
            <div class="rows">
              <?php foreach ($payments[$x['id']] as $pay): ?>
              <div class="row-item">
                <div class="grow"><strong><?= PAY_KIND[$pay['kind']] ?? e($pay['kind']) ?></strong><span class="hint"><?= $day($pay['paid_on']) ?><?= $pay['note'] !== '' ? ' · ' . e($pay['note']) : '' ?></span></div>
                <b class="amt"><?= inr((float) $pay['amount']) ?></b>
                <?= $button('payment_delete', (int) $pay['id'], 'Delete') ?>
              </div>
              <?php endforeach ?>
            </div>
          </details>
          <?php endif ?>
          <div class="item-foot">
            <details class="edit"><summary>Edit</summary><?php $expenseForm($x) ?></details>
            <form method="post" class="inline" onsubmit="return confirm('Delete this expense and all its payments?')"><?= $hidden('expense_delete', (int) $x['id']) ?><button class="small">Delete</button></form>
          </div>
        </div>
        <?php endforeach ?>
      </div>
    </div>
  </section>
</div>

<div class="panel" id="map">
  <div class="top"><h1>Venue &amp; map</h1></div>
  <form method="post" class="card">
    <h2>The venue</h2>
    <p class="hint">Shown under <b>Find your way / The Venue</b> on the invitation.</p>
    <?= $hidden('details') ?>
    <div class="fields">
      <label class="wide">Venue name<input name="venue_name" value="<?= e($s['venue_name']) ?>"></label>
      <label class="wide">Venue address<input name="venue_address" value="<?= e($s['venue_address']) ?>"></label>
      <label class="wide">Venue name in Malayalam<input name="venue_name_ml" value="<?= e($s['venue_name_ml']) ?>"></label>
      <label class="wide">Venue address in Malayalam<input name="venue_address_ml" value="<?= e($s['venue_address_ml']) ?>"></label>
      <label class="wide">Venue name in Kannada<input name="venue_name_kn" value="<?= e($s['venue_name_kn']) ?>"></label>
      <label class="wide">Venue address in Kannada<input name="venue_address_kn" value="<?= e($s['venue_address_kn']) ?>"></label>
      <label class="wide">Exact location: paste the Google Maps share link, or coordinates like 12.4567, 75.0123<input name="map_link" value="<?= e($s['map_link']) ?>"></label>
      <label class="wide">Map pin: coordinates like 12.4627, 75.0249 (in Google Maps, press and hold the place to see them)<input name="map_point" value="<?= e($s['map_point']) ?>"></label>
      <label class="wide">Place name to search on the map (used when there are no coordinates)<input name="map_place" value="<?= e($s['map_place']) ?>"></label>
    </div>
    <button class="btn">Save venue</button>
  </form>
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
        'Date (the venue is in Venue & map)' => ['wedding_date' => 'Wedding date', 'wedding_time' => 'Countdown ends at'],
        'Bride side reception (leave the title empty to hide it)' => ['reception_title' => 'Title', 'reception_date' => 'Date', 'reception_place' => 'Place', 'reception_address' => 'Address'],
        'Invitation text' => ['top_line' => 'Top line', 'tagline' => 'Tagline', 'intro' => 'Invitation message', 'letter_note' => 'Line under the date on the letter', 'closing_sign' => 'Closing signature (name ❤ name)', 'closing_text' => 'Closing message', 'closing_note' => 'Closing welcome line'],
    ];
    foreach (['ml' => 'Malayalam', 'kn' => 'Kannada'] as $code => $language) {
        foreach (array_diff_key(TRANSLATED, array_flip(['venue_name', 'venue_address'])) as $key => $label) $groups[$language][$key . '_' . $code] = $label;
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
    <p class="hint">The event times are in <b>Event map</b>, the venue in <b>Venue &amp; map</b>.</p>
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

// Event timeline rows: add, move, remove (saved only with "Save timeline")
document.querySelectorAll('.timeline-form').forEach((form) => {
  const rows = form.querySelector('.tl-rows');
  let changed = false;
  const mark = () => { changed = true; };
  form.addEventListener('input', mark);
  form.addEventListener('submit', () => { changed = false; });
  addEventListener('beforeunload', (e) => { if (changed) e.preventDefault(); });
  form.querySelector('[data-add]').addEventListener('click', () => {
    const row = rows.lastElementChild.cloneNode(true);
    row.querySelectorAll('input').forEach((i) => { i.value = ''; });
    rows.append(row);
    row.querySelector('input').focus();
    mark();
  });
  rows.addEventListener('click', (e) => {
    const btn = e.target.closest('button');
    if (!btn) return;
    const row = btn.closest('.tl-row');
    if (btn.hasAttribute('data-remove')) {
      if (rows.children.length > 1) row.remove(); else row.querySelectorAll('input').forEach((i) => { i.value = ''; });
    } else if (btn.dataset.move === '-1' && row.previousElementSibling) row.previousElementSibling.before(row);
    else if (btn.dataset.move === '1' && row.nextElementSibling) row.nextElementSibling.after(row);
    else return;
    mark();
  });
});

// Wedding expenses: Plan / Expenses sub menu
const subs = [...document.querySelectorAll('[data-sub]')];
function openSub(name) {
  if (!document.getElementById('sub-' + name)) name = 'plan';
  subs.forEach((b) => b.setAttribute('aria-selected', b.dataset.sub === name));
  document.querySelectorAll('.sub').forEach((s) => s.classList.toggle('on', s.id === 'sub-' + name));
  sessionStorage.setItem('sub', name);
}
subs.forEach((b) => b.addEventListener('click', () => openSub(b.dataset.sub)));
openSub(sessionStorage.getItem('sub') || 'plan');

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
