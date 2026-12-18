<?php
require __DIR__ . '/lib.php';
$s = settings();
$photos = db()->query('SELECT file, caption FROM photos WHERE hidden = 0 ORDER BY position, id')->fetchAll();
$wishCount = (int) db()->query('SELECT COUNT(*) FROM wishes WHERE approved = 1')->fetchColumn();

$day = $s['wedding_date'] ? strtotime($s['wedding_date']) : false;
$dateText = $day ? date('l, j F Y', $day) : 'Date to be announced';
$target = $day ? $s['wedding_date'] . 'T' . ($s['wedding_time'] ?: '00:00') . ':00+05:30' : '';
$couple = $s['groom'] . ' & ' . $s['bride'];
$gi = mb_strtoupper(mb_substr($s['groom'], 0, 1));
$bi = mb_strtoupper(mb_substr($s['bride'], 0, 1));
[$mapSrc, $mapLink] = map_urls($s);
$mapPoint = map_point($s['map_point']) ?: map_point($s['map_link']);
// Venue map design; ?map_theme= shows another design, for the admin's Preview links
$mapTheme = $_GET['map_theme'] ?? $s['map_theme'];
if (!isset(MAP_THEMES[$mapTheme])) $mapTheme = 'royal';
// Google Maps: the venue pin, and turn-by-turn directions (these open the Maps app on phones)
$where = rawurlencode($mapPoint ? str_replace(' ', '', $mapPoint) : ($s['map_place'] ?: $s['venue_name'] . ', ' . $s['venue_address']));
$googleMap = 'https://www.google.com/maps/search/?api=1&query=' . $where;
$googleRoute = 'https://www.google.com/maps/dir/?api=1&destination=' . $where;
$schedule = schedule_items($s['schedule']);
$v = fn(string $f) => e($f) . '?v=' . (int) @filemtime(__DIR__ . '/' . $f);
$picture = fn(string $key, string $demo) => $s[$key] ? 'uploads/' . $s[$key] : $demo;

$gallery = array_map(fn($p) => ['src' => 'uploads/' . $p['file'], 'caption' => $p['caption']], $photos);
if (!$gallery) {
    foreach (['couple', 'table', 'bride', 'decor'] as $demo) $gallery[] = ['src' => "assets/demo/$demo.jpg", 'caption' => ''];
}

// Bride side reception
$receptionDay = $s['reception_date'] ? strtotime($s['reception_date']) : false;

$timeline = function (array $items): void { ?>
    <ol class="timeline">
      <?php foreach ($items as [$time, $title]): ?>
      <li><time><?= e($time) ?></time><i aria-hidden="true"></i><span><?= e($title) ?></span></li>
      <?php endforeach ?>
    </ol>
<?php };

// Link preview for WhatsApp and other apps: needs full addresses
$base = (($_SERVER['HTTPS'] ?? '') === 'on' || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' ? 'https' : 'http')
    . '://' . $_SERVER['HTTP_HOST'] . str_replace('%2F', '/', rawurlencode(rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\'))) . '/';
$pageUrl = $base . PAGE_NAME;
$share = share_image($s['hero_photo'] ? 'uploads/' . $s['hero_photo'] : 'assets/demo/couple.jpg');
$shareTitle = $couple . ' Wedding Invitation';
$shareText = 'You are invited to our wedding' . ($day ? ' · ' . $dateText : '');

// Which song plays
$song = $s['song'] ?: ($s['music'] ? 'file' : 'nikah');
$audioSrc = '';
if ($song === 'file' && $s['music']) $audioSrc = 'uploads/' . $s['music'];
$embed = $song === 'link' ? song_embed($s['song_link']) : null;
if ($song === 'link' && !$embed) $song = 'nikah';
if ($song === 'online' && str_starts($s['song_url'], 'https://')) $audioSrc = $s['song_url'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title><?= e($shareTitle) ?></title>
<meta name="description" content="<?= e($shareText) ?>">
<link rel="canonical" href="<?= e($pageUrl) ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e($shareTitle) ?>">
<meta property="og:url" content="<?= e($pageUrl) ?>">
<meta property="og:title" content="<?= e($shareTitle) ?>">
<meta property="og:description" content="<?= e($shareText) ?>">
<?php if ($share): ?>
<meta property="og:image" content="<?= e($base . $share) ?>">
<meta property="og:image:secure_url" content="<?= e($base . $share) ?>">
<meta property="og:image:type" content="image/jpeg">
<meta property="og:image:width" content="1200">
<meta property="og:image:height" content="630">
<meta property="og:image:alt" content="<?= e($couple) ?>">
<meta name="twitter:image" content="<?= e($base . $share) ?>">
<?php endif ?>
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="<?= e($shareTitle) ?>">
<meta name="twitter:description" content="<?= e($shareText) ?>">
<meta name="theme-color" content="#150206">
<link rel="icon" type="image/png" sizes="32x32" href="<?= $v('assets/icons/icon-32.png') ?>">
<link rel="icon" type="image/png" sizes="192x192" href="<?= $v('assets/icons/icon-192.png') ?>">
<link rel="apple-touch-icon" href="<?= $v('assets/icons/icon-180.png') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri&family=Cinzel:wght@400;600&family=Cormorant+Garamond:ital,wght@0,400;0,500;1,400&family=Great+Vibes&family=Imperial+Script&family=Noto+Serif+Malayalam:wght@400;600&family=Noto+Serif+Kannada:wght@400;600&display=swap" rel="stylesheet">
<?php if ($mapPoint): ?><link rel="stylesheet" href="<?= $v('assets/leaflet/leaflet.css') ?>"><?php endif ?>

<link rel="stylesheet" href="<?= $v('assets/style.css') ?>">
</head>
<body class="locked">

<label class="language-control"><select id="languageSelect" aria-label="Language" autocomplete="off"><option value="en">English</option><option value="ml">മലയാളം</option><option value="kn">ಕನ್ನಡ</option></select></label>

<div id="gate" role="dialog" aria-modal="true" aria-label="Wedding invitation">
  <p class="gate-top" data-i18n="gateTitle">The Wedding Invitation</p>
  <div class="envelope">
    <div class="env-back"></div>
    <div class="letter">
      <span class="ar" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</span>
      <small>The wedding of</small>
      <b><?= detail($s, 'groom') ?> <i>&amp;</i> <?= detail($s, 'bride') ?></b>
      <?php if ($day): ?>
      <time datetime="<?= e($s['wedding_date']) ?>"><span><?= date('l', $day) ?></span><strong><?= date('M j', $day) ?></strong><span><?= date('Y', $day) ?></span></time>
      <?php else: ?><time><?= e($dateText) ?></time><?php endif ?>
      <?php if ($s['letter_note']): ?><em><?= e($s['letter_note']) ?></em><?php endif ?>
    </div>
    <svg class="pocket" viewBox="0 0 300 200" preserveAspectRatio="none" aria-hidden="true">
      <polygon fill="#3d050e" points="0,0 150,110 0,200"/>
      <polygon fill="#38040c" points="300,0 150,110 300,200"/>
      <polygon fill="#2c030a" points="0,200 150,92 300,200"/>
    </svg>
    <div class="flap">
      <svg viewBox="0 0 300 116" preserveAspectRatio="none" aria-hidden="true"><polygon fill="#560914" points="0,0 300,0 150,116"/></svg>
    </div>
    <?php $halves = $s['seal_left_photo'] && $s['seal_right_photo']; if ($halves): ?>
    <svg class="half left" viewBox="0 0 50 90" aria-hidden="true"><clipPath id="half-left"><path d="M50 88C36 80 2 62 2 27C2 11 13 2 26 2C37 2 46 8 50 18Z"/></clipPath><image href="<?= $v('uploads/' . $s['seal_left_photo']) ?>" x="0" y="0" width="50" height="90" preserveAspectRatio="xMidYMin slice" clip-path="url(#half-left)"/><path class="rim" d="M50 88C36 80 2 62 2 27C2 11 13 2 26 2C37 2 46 8 50 18Z"/><path class="shine" pathLength="100" d="M50 88C36 80 2 62 2 27C2 11 13 2 26 2C37 2 46 8 50 18"/></svg>
    <svg class="half right" viewBox="50 0 50 90" aria-hidden="true"><clipPath id="half-right"><path d="M50 88C64 80 98 62 98 27C98 11 87 2 74 2C63 2 54 8 50 18Z"/></clipPath><image href="<?= $v('uploads/' . $s['seal_right_photo']) ?>" x="50" y="0" width="50" height="90" preserveAspectRatio="xMidYMin slice" clip-path="url(#half-right)"/><path class="rim" d="M50 88C64 80 98 62 98 27C98 11 87 2 74 2C63 2 54 8 50 18Z"/><path class="shine" pathLength="100" d="M50 88C64 80 98 62 98 27C98 11 87 2 74 2C63 2 54 8 50 18"/></svg>
    <button class="seal love" type="button" aria-label="Open invitation">
      <svg viewBox="0 0 100 90" aria-hidden="true"><defs><linearGradient id="gold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#fff0c4"/><stop offset=".5" stop-color="#d4a857"/><stop offset="1" stop-color="#80591d"/></linearGradient></defs><path d="M50 88C22 66 2 48 2 26C2 11 13 2 26 2C37 2 46 8 50 18C54 8 63 2 74 2C87 2 98 11 98 26C98 48 78 66 50 88Z"/></svg>
      <span class="seal-mono"><?= e($bi) ?><i>&amp;</i><?= e($gi) ?></span>
    </button>
    <?php else: ?>
    <button class="seal<?= $s['seal_photo'] ? ' has-photo' : '' ?>" type="button" aria-label="Open invitation">
      <?php if ($s['seal_photo']): ?><span class="seal-photo"><img src="<?= $v('uploads/' . $s['seal_photo']) ?>" alt=""><span class="seal-names"><?= e($bi) ?><i>&#10084;</i><?= e($gi) ?></span></span>
      <?php else: ?><span class="seal-mono"><?= e($bi) ?><i>&amp;</i><?= e($gi) ?></span><?php endif ?>
    </button>
    <?php endif ?>
    <span class="tap-ring" aria-hidden="true"></span>
    <svg class="tap-hand" viewBox="0 0 64 64" aria-hidden="true"><path d="M22 6c3 0 5 2 5 5v17l2-1c3-1 6 0 7 2l1 1 2-1c3-1 6 0 7 3l2-1c3-1 6 1 6 4v12c0 9-6 16-15 16h-5c-5 0-9-2-12-6L11 42c-2-3-1-6 1-7 3-2 6-1 8 1l-3-3V11c0-3 2-5 5-5Z"/></svg>
  </div>
  <button id="openBtn" class="open-btn" type="button" data-i18n="tapOpen">&#9993;&nbsp; Tap to open</button>
  <p class="tap-hint" data-i18n="tapHint">Tap the heart to open your invitation</p>
</div>

<canvas id="petals" aria-hidden="true"></canvas>

<div class="page">
<header class="hero<?= $s['hero_photo'] ? ' with-photo' : '' ?>">
  <div class="hero-bg<?= $s['hero_photo'] ? ' graded' : '' ?>" style="background-image:url('<?= e($picture('hero_photo', 'assets/couple.svg')) ?>');background-position:center <?= in_array($s['hero_focus'], ['top', 'bottom'], true) ? $s['hero_focus'] : 'center' ?>"></div>
  <div class="bismillah rise" style="--d:.2s">
    <p class="ar" lang="ar" dir="rtl">بِسْمِ اللَّهِ الرَّحْمَٰنِ الرَّحِيمِ</p>
  <p class="meaning" data-i18n="bismillahMeaning">In the name of Allah, the Most Gracious, the Most Merciful</p>
  </div>
  <div class="divider rise" style="--d:.45s"></div>
  <p class="eyebrow rise" style="--d:.6s" data-i18n="invitation">Wedding Invitation</p>
  <h1 class="rise" style="--d:.85s">
    <?= detail($s, 'groom') ?>

    <em>&amp;</em>
    <?= detail($s, 'bride') ?>

  </h1>
  <p class="hero-date rise" style="--d:1.2s"><?= e($day ? date('l · jS F Y', $day) : $dateText) ?></p>
  <a href="#invite" class="scroll-cue" data-i18n="scroll">Scroll</a>
</header>

<main>
  <section id="invite" class="reveal">
    <div class="ornament"></div>
    <p class="eyebrow"><?= e($s['top_line']) ?></p>
    <p class="tagline"><?= e($s['tagline']) ?></p>
    <figure class="verse">
      <p class="ar" lang="ar" dir="rtl">وَخَلَقْنَاكُمْ أَزْوَاجًا</p>
      <blockquote data-i18n="verse">&ldquo;And We created you in pairs.&rdquo;</blockquote>
      <figcaption data-i18n="verseRef">Surah An-Naba 78:8</figcaption>
    </figure>
    <p class="intro"><?= nl2br(e($s['intro'])) ?></p>
    <div class="couple">
      <div class="person">
        <?php if ($s['groom_photo']): ?><img class="portrait" src="<?= $v('uploads/' . $s['groom_photo']) ?>" alt="<?= e($s['groom']) ?>" loading="lazy"><?php endif ?>
        <h3><?= detail($s, 'groom') ?></h3>
        <?php if ($s['groom_parents']): ?><small data-i18n="sonOf">Son of</small><p class="parents"><?= detail($s, 'groom_parents') ?></p><?php else: ?><p data-i18n="groom">The Groom</p><?php endif ?>
        <?php if ($s['groom_address']): ?><p class="home"><?= detail($s, 'groom_address') ?></p><?php endif ?>
      </div>
      <span class="heart">&#10084;</span>
      <div class="person">
        <?php if ($s['bride_photo']): ?><img class="portrait" src="<?= $v('uploads/' . $s['bride_photo']) ?>" alt="<?= e($s['bride']) ?>" loading="lazy"><?php endif ?>
        <h3><?= detail($s, 'bride') ?></h3>
        <?php if ($s['bride_parents']): ?><small data-i18n="daughterOf">Daughter of</small><p class="parents"><?= detail($s, 'bride_parents') ?></p><?php else: ?><p data-i18n="bride">The Bride</p><?php endif ?>
        <?php if ($s['bride_address']): ?><p class="home"><?= detail($s, 'bride_address') ?></p><?php endif ?>
      </div>
    </div>
  </section>

  <section class="reveal story">
    <p class="eyebrow" data-i18n="howBegan">How it began</p>
    <h2 class="stacked" data-i18n="loveStory">Our Love Story</h2>
    <figure class="photo"><img src="<?= e($picture('story_photo', 'assets/demo/couple.jpg')) ?>" alt="<?= e($couple) ?>" loading="lazy"></figure>
    <?php foreach (['en' => 'story_text', 'ml' => 'story_text_ml', 'kn' => 'story_text_kn'] as $code => $key): ?>
    <div class="intro story-text" lang="<?= $code ?>" data-story="<?= $code ?>"<?= $code === 'en' ? '' : ' hidden' ?>><?= paragraphs($s[$key] ?: $s['story_text']) ?></div>
    <?php endforeach ?>
  </section>

  <?php if ($day):
      $first = strtotime(date('Y-m-01', $day));
      $calendar = 'https://calendar.google.com/calendar/render?action=TEMPLATE&text=' . rawurlencode("Wedding of $couple")
          . '&dates=' . date('Ymd', $day) . '/' . date('Ymd', strtotime('+1 day', $day))
          . '&location=' . rawurlencode($s['venue_name'] . ', ' . $s['venue_address']);
  ?>
  <section class="reveal">
    <p class="eyebrow" data-i18n="markCalendar">Mark your calendar</p>
    <h2 data-i18n="saveDate">Save the Date</h2>
    <div class="card calendar">
      <h4><?= date('F Y', $day) ?></h4>
      <div class="month">
        <?php foreach (['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] as $name): ?><small><?= $name ?></small><?php endforeach ?>
        <?php for ($i = 0; $i < (int) date('w', $first); $i++): ?><span></span><?php endfor ?>
        <?php for ($d = 1; $d <= (int) date('t', $day); $d++): ?>
          <?php if ($d === (int) date('j', $day)): ?>
          <span class="the-day" aria-label="Wedding day"><svg viewBox="0 0 32 29" aria-hidden="true"><path d="M16 28C6 20 1 15 1 8.5 1 4 4.500 1 8.500 1c3 0 6 2 7.5 5 1.500-3 4.500-5 7.500-5 4 0 7.500 3 7.500 7.500C31 15 26 20 16 28Z"/></svg><b><?= $d ?></b></span>
          <?php else: ?><span><?= $d ?></span><?php endif ?>
        <?php endfor ?>
      </div>
      <a class="btn" href="<?= e($calendar) ?>" target="_blank" rel="noopener" data-i18n="addCalendar">Add to my calendar</a>
    </div>
    <div id="countdown" data-target="<?= e($target) ?>">
      <div><b data-u="d">00</b><small data-i18n="days">Days</small></div>
      <div><b data-u="h">00</b><small data-i18n="hours">Hours</small></div>
      <div><b data-u="m">00</b><small data-i18n="mins">Mins</small></div>
      <div><b data-u="s">00</b><small data-i18n="secs">Secs</small></div>
    </div>
  </section>
  <?php endif ?>

  <section class="reveal">
    <p class="eyebrow" data-i18n="orderDay">The order of the day</p>
    <div class="stage">
    <div class="parchment">
      <h2 data-i18n="schedule">Event Timeline</h2>
      <div class="flourish" aria-hidden="true"></div>
      <div class="flight">
        <?php $timeline($schedule) ?>
        <svg class="dove" viewBox="-36 -36 72 60" aria-hidden="true">
          <path class="wing" d="M8-4C9-17 14-26 25-32C23-27 24-24 25-22C21-21 21-18 22-15C18-14 16-8 11-2Z"/>
          <path d="M29-4L23-7C21-13 13-14 10-8C5-2-6-1-14 2L-33-1L-28 4L-34 8L-26 10L-30 15L-16 11C-6 16 8 14 14 5C17 1 20-1 23-3Z"/>
          <path class="wing" d="M7-3C5-18-4-29-20-34C-18-29-20-27-23-26C-18-23-19-21-22-19C-16-17-17-14-20-12C-13-9-9 0-4 5C2 6 8 3 7-3Z"/>
          <circle class="eye" cx="17.500" cy="-7" r="1.200"/>
        </svg>
      </div>
    </div>
    </div>
    <?php if ($s['schedule_photo']): ?><figure class="photo"><img src="uploads/<?= e($s['schedule_photo']) ?>" alt="Celebration" loading="lazy"></figure><?php endif ?>

  </section>

  <section class="reveal" id="venue">
    <p class="eyebrow" data-i18n="findWay">Find your way</p>
    <h2 data-i18n="venue">The Venue</h2>
    <div class="card map theme-<?= $mapTheme ?><?= $s['venue_photo'] ? ' has-photo' : '' ?>" data-theme="<?= $mapTheme ?>">
      <?php if ($s['venue_photo']): ?><img class="venue-photo" src="<?= $v('uploads/' . $s['venue_photo']) ?>" alt="<?= e($s['venue_name']) ?>" loading="lazy"><?php endif ?>

      <h4><?= detail($s, 'venue_name') ?></h4>
      <p class="address"><?= detail($s, 'venue_address') ?></p>
      <?php if ($mapPoint): ?><div class="map-box" id="venueMap" data-point="<?= e($mapPoint) ?>" role="img" aria-label="Map of <?= e($s['venue_name']) ?>"><?php if ($mapTheme === 'vintage'): ?><svg class="compass" viewBox="0 0 60 60" aria-hidden="true"><circle cx="30" cy="30" r="27"/><circle cx="30" cy="30" r="21"/><path d="M30 5l5 25-5 25-5-25Z"/><path class="half" d="M30 5l5 25h-10Z"/><path d="M5 30l25-4 25 4-25 4Z"/><text x="30" y="15">N</text></svg><?php endif ?></div>
      <?php else: ?><div class="map-box"><iframe title="Venue map" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade" src="<?= e($mapSrc) ?>"></iframe></div><?php endif ?>
      <div class="map-actions">
        <a class="btn" href="<?= e($googleMap) ?>" target="_blank" rel="noopener" data-i18n="openMaps">Open Google Maps</a>
        <a class="btn line" href="<?= e($googleRoute) ?>" target="_blank" rel="noopener" data-i18n="directions">Get directions</a>
      </div>
    </div>
  </section>

  <?php if ($s['reception_title']): ?>
  <section class="reveal">
    <p class="eyebrow">The celebration continues</p>
    <h2><?= detail($s, 'reception_title') ?></h2>
    <div class="card reception">
      <?php if ($s['bride_photo']): ?><img class="round" src="<?= $v('uploads/' . $s['bride_photo']) ?>" alt="<?= e($s['bride']) ?>" loading="lazy"><?php endif ?>
      <?php if ($receptionDay): ?><p class="big-date"><span><?= date('l', $receptionDay) ?></span><strong><?= date('M j', $receptionDay) ?></strong><span><?= date('Y', $receptionDay) ?></span></p><?php endif ?>

      <ul class="moments">
        <?php foreach (schedule_items($s['reception_schedule']) as [$time, $title]): ?><li><time><?= e($time) ?></time><span><?= e($title) ?></span></li><?php endforeach ?>
      </ul>
      <h4><?= detail($s, 'reception_place') ?></h4>
      <p class="address"><?= detail($s, 'reception_address') ?></p>
    </div>
  </section>
  <?php endif ?>

  <section class="reveal">
    <p class="eyebrow" data-i18n="moments">Captured moments</p>
    <h2 data-i18n="pictures">Our Pictures</h2>
    <div class="gallery">
      <?php foreach ($gallery as $p): $size = @getimagesize(__DIR__ . '/' . $p['src']) ?: [4, 5]; ?>
      <figure tabindex="0"<?= $size[0] >= $size[1] ? ' class="wide"' : '' ?>>
        <img src="<?= e($p['src']) ?>" width="<?= $size[0] ?>" height="<?= $size[1] ?>" alt="<?= e($p['caption'] ?: $couple) ?>" loading="lazy">
        <?php if ($p['caption'] !== ''): ?><figcaption><?= e($p['caption']) ?></figcaption><?php endif ?>

      </figure>
      <?php endforeach ?>
    </div>
  </section>

  <section class="reveal">
    <p class="eyebrow" data-i18n="blessCouple">Bless the couple</p>
    <h2 data-i18n="wishingBox">Wishing Box</h2>
    <form class="card ajax">
      <input type="hidden" name="type" value="wish">
      <input class="trap" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">
      <label><span data-i18n="yourName">Your name</span><input name="name" maxlength="80" required></label>
      <label><span data-i18n="yourWish">Your wish</span><textarea name="message" rows="4" maxlength="600" required></textarea></label>
      <button class="btn" type="submit" data-i18n="sendWishes">Send Wishes</button>
      <p class="status" aria-live="polite"></p>
    </form>
    <button class="btn wishes-open" type="button" data-wishes-open aria-haspopup="dialog" aria-controls="wishesPanel"><span data-i18n="viewWishes">View all wishes</span> (<span data-wishes-count><?= $wishCount ?></span>)</button>
  </section>
</main>

<footer class="reveal">
  <div class="ornament"></div>
  <h2 data-i18n="thankYou">Thank You</h2>
  <?php $sign = preg_split('/\s*❤\x{FE0F}?\s*/u', $s['closing_sign'], 2); ?>
  <?php if (count($sign) === 2): ?><p class="sign stepped"><span><?= e($sign[0]) ?></span><i>&#10084;</i><span><?= e($sign[1]) ?></span></p>
  <?php else: ?><p class="sign"><?= e($s['closing_sign'] ?: $couple) ?></p><?php endif ?>

  <p><?= e($s['closing_text']) ?></p>
  <?php if ($s['closing_note']): ?><p class="closing-note"><?= e($s['closing_note']) ?></p><?php endif ?>

  <?php if ($song === 'online' && $s['song_credit']): ?><p class="credit">Music: <?= e($s['song_credit']) ?></p><?php endif ?>
</footer>
</div>

<?php if ($audioSrc): ?><audio id="music" src="<?= e($audioSrc) ?>" loop preload="auto"></audio><?php endif ?>
<?php if ($embed): ?><div class="unseen" aria-hidden="true" inert><div id="ytPlayer" data-video="<?= e($embed[0]) ?>" data-start="<?= $embed[1] ?>"></div></div><?php endif ?>

<button id="musicBtn" type="button" aria-label="Turn the music on" aria-pressed="false" data-song="<?= e($song) ?>">&#9835;</button>

<div id="lightbox" hidden>
  <button type="button" data-act="close" aria-label="Close">&times;</button>
  <button type="button" data-act="prev" aria-label="Previous photo">&#8249;</button>
  <img alt="">
  <button type="button" data-act="next" aria-label="Next photo">&#8250;</button>
</div>

<div class="wishes-overlay" data-wishes-close hidden></div>
<aside class="wishes-panel" id="wishesPanel" role="dialog" aria-modal="true" aria-labelledby="wishesTitle" aria-hidden="true" tabindex="-1">
  <div class="wishes-panel-head">
    <div><p class="eyebrow" data-i18n="blessings">Blessings from your loved ones</p><h2 id="wishesTitle" data-i18n="allWishes">All Wishes</h2></div>
    <button class="wishes-close" type="button" data-wishes-close aria-label="Close wishes" data-i18n-aria="closeWishes">&times;</button>
  </div>
  <div class="wishes-list" aria-live="polite"></div>
</aside>

<?php if ($mapPoint): ?><script src="<?= $v('assets/leaflet/leaflet.js') ?>"></script><?php endif ?>

<script src="<?= $v('assets/melody.js') ?>"></script>
<script src="<?= $v('assets/script.js') ?>"></script>
</body>
</html>
