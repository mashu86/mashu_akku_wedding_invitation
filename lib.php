<?php
require __DIR__ . '/config.php';

const DEFAULTS = [
    'groom'         => 'Mahshook',
    'bride'         => 'Akarsha',
    'top_line'      => 'Together with our families',
    'tagline'       => 'Request the pleasure of your company',
    'intro'         => 'With hearts full of joy, we invite you to celebrate the beginning of our forever. Your presence and blessings will make our day complete.',
    'wedding_date'  => '',
    'wedding_time'  => '',
    'venue_name'    => 'Venue to be announced',
    'venue_address' => 'Kerala, India',
    'map_link'      => '',
    'groom_parents' => '',
    'bride_parents' => '',
    'hero_photo'    => '',
    'music'         => '',
    'hero_focus'    => 'center',
    'story_text'    => 'What began as a simple hello grew into a friendship, and that friendship into a promise. Today, with the blessings of our families, we begin our forever together.',
    'story_photo'   => '',
    'schedule'      => "After Asr | Nikah Ceremony\nAfter Nikah - 9:00 PM | Wedding Reception",
    'schedule_photo'=> '',
    'song'          => '',
    'song_url'      => '',
    'song_credit'   => '',
    'song_link'     => '',
    'seal_photo'    => '',
    'seal_left_photo'  => '',
    'seal_right_photo' => '',
    'groom_photo'   => '',
    'bride_photo'   => '',
    'venue_photo'   => '',
    'letter_note'   => 'Nikah & Reception',
    'groom_address' => '',
    'bride_address' => '',
    'map_place'     => '',
    'map_point'     => '',
    'map_theme'     => 'royal',
    'reception_title'    => '',
    'reception_date'     => '',
    'reception_schedule' => '',
    'reception_place'    => '',
    'reception_address'  => '',
    'closing_sign'  => '',
    'closing_text'  => "We can't wait to celebrate with you.",
    'closing_note'  => '',
    'story_text_ml' => '', 'story_text_kn' => '', 'reception_title_ml' => '', 'reception_title_kn' => '',
    'groom_ml' => '', 'bride_ml' => '', 'groom_parents_ml' => '', 'bride_parents_ml' => '', 'groom_address_ml' => '', 'bride_address_ml' => '',
    'venue_name_ml' => '', 'venue_address_ml' => '', 'reception_place_ml' => '', 'reception_address_ml' => '',
    'groom_kn' => '', 'bride_kn' => '', 'groom_parents_kn' => '', 'bride_parents_kn' => '', 'groom_address_kn' => '', 'bride_address_kn' => '',
    'venue_name_kn' => '', 'venue_address_kn' => '', 'reception_place_kn' => '', 'reception_address_kn' => '',
];

/** Details that also have a Malayalam (_ml) and Kannada (_kn) version. */
const TRANSLATED = [
    'groom' => 'Groom name', 'bride' => 'Bride name',
    'groom_parents' => "Groom's parents", 'bride_parents' => "Bride's parents",
    'groom_address' => "Groom's address", 'bride_address' => "Bride's address",
    'venue_name' => 'Venue name', 'venue_address' => 'Venue address',
    'reception_title' => 'Bride side reception: title', 'reception_place' => 'Bride side reception: place', 'reception_address' => 'Bride side reception: address',
];

/** Pictures that can be replaced from the admin page. */
// Address of the invitation page; .htaccess sends the site's root here
const PAGE_NAME = 'wedding_invitation_akarsha_mahshook';

/**
 * A 1200x630 JPEG of the main photo for link previews, under 300 KB so WhatsApp shows it.
 * Made again whenever the main photo changes. Returns its path, or '' if it cannot be made.
 */
function share_image(string $source): string
{
    $out = 'uploads/share.jpg';
    $src = __DIR__ . '/' . $source;
    $dst = __DIR__ . '/' . $out;
    if (!is_file($src)) return '';
    if (is_file($dst) && filemtime($dst) >= filemtime($src) && filesize($dst) > 0) return $out . '?v=' . filemtime($dst);
    if (!function_exists('imagecreatefromstring') || !($img = @imagecreatefromstring((string) file_get_contents($src)))) return '';
    [$w, $h] = [imagesx($img), imagesy($img)];
    $card = imagecreatetruecolor(1200, 630);
    // Background: the same photo filling the card, blurred and tinted wine red
    $scale = max(1200 / $w, 630 / $h);
    [$cw, $ch] = [(int) round(1200 / $scale), (int) round(630 / $scale)];
    $small = imagecreatetruecolor(300, 158);
    imagecopyresampled($small, $img, 0, 0, (int) (($w - $cw) / 2), (int) (($h - $ch) / 2), 300, 158, $cw, $ch);
    for ($i = 0; $i < 40; $i++) imagefilter($small, IMG_FILTER_GAUSSIAN_BLUR);
    imagecopyresampled($card, $small, 0, 0, 0, 0, 1200, 630, 300, 158);
    imagefilledrectangle($card, 0, 0, 1199, 629, imagecolorallocatealpha($card, 40, 2, 10, 40));
    // Front: the whole photo, fitted to the card's height, in a thin gold frame
    $fit = min(570 / $h, 1100 / $w);
    [$fw, $fh] = [(int) round($w * $fit), (int) round($h * $fit)];
    [$fx, $fy] = [(int) ((1200 - $fw) / 2), (int) ((630 - $fh) / 2)];
    imagefilledrectangle($card, $fx - 4, $fy - 4, $fx + $fw + 3, $fy + $fh + 3, imagecolorallocate($card, 212, 168, 87));
    imagecopyresampled($card, $img, $fx, $fy, 0, 0, $fw, $fh, $w, $h);
    $ok = false;
    foreach ([82, 72, 62] as $q) {
        if (!($ok = @imagejpeg($card, $dst, $q))) break;
        clearstatcache(true, $dst);
        if (filesize($dst) < 300000) break;
    }
    return $ok ? $out . '?v=' . filemtime($dst) : '';
}

// Designs for the venue map: key => [name, description, tile address]
const MAP_THEMES = [
    'royal'     => ['Royal gold', 'Warm sepia map in the invitation colours, gold pin.', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
    'night'     => ['Night', 'Dark map with a glowing gold pin.', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
    'classic'   => ['Classic', 'Clean, light map in natural colours.', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
    'satellite' => ['Satellite', 'Real aerial picture of the venue.', 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}'],
    'postcard'  => ['Postcard', 'Big venue photo with a round map stamp.', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
    'vintage'   => ['Vintage', 'Old paper map with a compass.', 'https://tile.openstreetmap.org/{z}/{x}/{y}.png'],
];

/** The map tile holding a point, and where the point sits on it (0-1), for small previews. */
function map_tile(string $point, int $zoom = 16): ?array
{
    [$lat, $lng] = array_map('floatval', explode(',', $point) + [0, 0]);
    if (!$lat && !$lng) return null;
    $n = 2 ** $zoom;
    $fx = ($lng + 180) / 360 * $n;
    $r = deg2rad($lat);
    $fy = (1 - log(tan($r) + 1 / cos($r)) / M_PI) / 2 * $n;
    return ['z' => $zoom, 'x' => (int) $fx, 'y' => (int) $fy, 'left' => $fx - (int) $fx, 'top' => $fy - (int) $fy];
}

const PICTURES = ['hero_photo', 'story_photo', 'schedule_photo', 'seal_photo', 'seal_left_photo', 'seal_right_photo', 'groom_photo', 'bride_photo', 'venue_photo'];

function db(): PDO
{
    static $pdo;
    if ($pdo) return $pdo;
    $opt = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false];
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opt);
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? $e->getCode()) != 1049) throw $e; // 1049 = database missing
        $root = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, $opt);
        $root->exec('CREATE DATABASE `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $opt);
    }
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (name VARCHAR(50) PRIMARY KEY, value TEXT NOT NULL) CHARACTER SET utf8mb4');
    $pdo->exec("CREATE TABLE IF NOT EXISTS photos (id INT AUTO_INCREMENT PRIMARY KEY, file VARCHAR(100) NOT NULL, caption VARCHAR(150) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec('CREATE TABLE IF NOT EXISTS wishes (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, message VARCHAR(600) NOT NULL, approved TINYINT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4');
    $pdo->exec("CREATE TABLE IF NOT EXISTS rsvps (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(80) NOT NULL, phone VARCHAR(20) NOT NULL DEFAULT '', attending TINYINT NOT NULL, guests INT NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    // Saved YouTube songs; the one in the song_link setting is the one that plays
    if (!$pdo->query("SHOW TABLES LIKE 'songs'")->fetch()) {
        $pdo->exec("CREATE TABLE songs (id INT AUTO_INCREMENT PRIMARY KEY, video VARCHAR(11) NOT NULL UNIQUE, link VARCHAR(600) NOT NULL, title VARCHAR(200) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
        $current = $pdo->query("SELECT value FROM settings WHERE name = 'song_link'")->fetchColumn();
        if ($current && ($found = song_embed($current))) $pdo->prepare('INSERT INTO songs (video, link, title) VALUES (?, ?, ?)')->execute([$found[0], $current, youtube_title($current)]);
        $pdo->exec('ALTER TABLE wishes ALTER approved SET DEFAULT 1'); // wishes show at once; admin can hide them
    }
    if (!$pdo->query("SHOW COLUMNS FROM photos LIKE 'hidden'")->fetch()) $pdo->exec('ALTER TABLE photos ADD hidden TINYINT NOT NULL DEFAULT 0');
    if (!$pdo->query("SHOW COLUMNS FROM photos LIKE 'position'")->fetch()) {
        $pdo->exec('ALTER TABLE photos ADD position INT NOT NULL DEFAULT 0');
        $pdo->exec('UPDATE photos SET position = id');
    }
    // Wedding plan and expenses (admin only)
    $pdo->exec("CREATE TABLE IF NOT EXISTS plan_items (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, notes VARCHAR(600) NOT NULL DEFAULT '', due_date DATE NULL, status VARCHAR(10) NOT NULL DEFAULT 'todo', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS funds (id INT AUTO_INCREMENT PRIMARY KEY, source VARCHAR(150) NOT NULL, amount DECIMAL(12,2) NOT NULL, received_on DATE NULL, note VARCHAR(300) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS expenses (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(150) NOT NULL, vendor VARCHAR(150) NOT NULL DEFAULT '', total DECIMAL(12,2) NOT NULL, due_date DATE NULL, notes VARCHAR(600) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) CHARACTER SET utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS expense_payments (id INT AUTO_INCREMENT PRIMARY KEY, expense_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL, kind VARCHAR(10) NOT NULL DEFAULT 'payment', paid_on DATE NULL, note VARCHAR(300) NOT NULL DEFAULT '', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (expense_id)) CHARACTER SET utf8mb4");
    return $pdo;
}

function settings(): array
{
    return array_merge(DEFAULTS, db()->query('SELECT name, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR));
}

function save_setting(string $name, string $value): void
{
    db()->prepare('REPLACE INTO settings (name, value) VALUES (?, ?)')->execute([$name, $value]);
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

/** PHP 7 stand-in for str_starts_with. */
function str_starts(string $text, string $start): bool
{
    return strncmp($text, $start, strlen($start)) === 0;
}

/** "time | title" lines into pairs. */
function schedule_items(string $text): array
{
    $items = [];
    foreach (preg_split('/\R/', trim($text)) as $line) {
        if (trim($line) === '') continue;
        $parts = array_map('trim', explode('|', $line, 2));
        $items[] = count($parts) === 2 ? $parts : ['', $parts[0]];
    }
    return $items;
}

/** A detail that script.js swaps when the guest changes the language. */
function detail(array $s, string $key): string
{
    return '<span data-detail data-en="' . e($s[$key]) . '" data-ml="' . e($s[$key . '_ml'] ?: $s[$key]) . '" data-kn="' . e($s[$key . '_kn'] ?: $s[$key]) . '">' . e($s[$key]) . '</span>';
}

/** Plain text to paragraphs; a blank line starts a new one and **text** is bold. */
function paragraphs(string $text): string
{
    $html = '';
    foreach (preg_split('/\R\s*\R/', trim($text)) as $part) {
        $html .= '<p>' . nl2br(preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', e($part))) . '</p>';
    }
    return $html;
}

/** [video id, start second] of a YouTube link, or null for any other link. */
function song_embed(string $link): ?array
{
    if (!preg_match('~^https://(?:(?:www\.|m\.|music\.)?youtube\.com/(?:watch\?(?:[^#]*&)?v=|shorts/|embed/)|youtu\.be/)([\w-]{11})(?![\w-])~', $link, $m)) return null;
    return [$m[1], preg_match('/[?&](?:t|start)=(\d+)/', $link, $t) ? (int) $t[1] : 0];
}

/** A YouTube video's title, or '' if YouTube cannot be reached. */
function youtube_title(string $link): string
{
    $ctx = stream_context_create(['http' => ['timeout' => 5, 'ignore_errors' => true, 'header' => "User-Agent: Mozilla/5.0\r\n"]]);
    $json = @file_get_contents('https://www.youtube.com/oembed?format=json&url=' . rawurlencode($link), false, $ctx);
    $data = $json ? json_decode($json, true) : null;
    return is_array($data) ? mb_substr(trim((string) ($data['title'] ?? '')), 0, 200) : '';
}

/** Latitude,longitude found in coordinates or a long Google Maps URL, else ''. */
function map_point(string $text): string
{
    $number = '(-?\d{1,3}\.\d+)';
    $patterns = ["/!3d$number!4d$number/", "/^\s*$number\s*,\s*$number\s*$/", "/[?&](?:q|query|ll|destination)=$number(?:,|%2C)\+?$number/i", "#/(?:search|place|dir)/$number,\+?$number#", "/@$number,$number/"];
    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $text, $m)) return $m[1] . ',' . $m[2];
    }
    return '';
}

/** Follows a Google Maps short link to the full address. Only Google's short-link hosts are contacted. */
function expand_map_link(string $link): string
{
    if (!preg_match('#^https://(maps\.app\.goo\.gl|goo\.gl/maps)[/\w?=&.-]*$#', $link)) return $link;
    $context = stream_context_create(['http' => ['follow_location' => 0, 'timeout' => 6]]);
    $headers = @get_headers($link, 1, $context);
    $location = $headers ? (array) ($headers['Location'] ?? $headers['location'] ?? []) : [];
    return $location ? (string) end($location) : $link;
}

/** [embed address, directions link] for the venue. */
function map_urls(array $s): array
{
    $input = trim($s['map_link']);
    $search = 'https://www.google.com/maps/search/?api=1&query=';
    $query = rawurlencode($s['map_place'] ?: $s['venue_name'] . ', ' . $s['venue_address']);

    // "Embed a map" code copied from Google Maps
    if (preg_match('#https://www\.google\.com/maps/embed\?[^"\'\s<>]+#', $input, $m)) {
        return [html_entity_decode($m[0]), $search . $query];
    }
    $point = map_point($input);
    if ($point === '' && str_starts($input, 'https://')) {
        // A link without coordinates may still name the place
        if (preg_match('#/place/([^/@?]+)#', $input, $m) || preg_match('#[?&]q=([^&]+)#', $input, $m)) {
            $query = rawurlencode(urldecode($m[1]));
        }
    }
    $target = $point !== '' ? $point : $query;
    $link = str_starts($input, 'https://') || str_starts($input, 'http://') ? $input : $search . $target;
    return ["https://maps.google.com/maps?q=$target&z=16&output=embed", $link];
}
