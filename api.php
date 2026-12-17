<?php
require __DIR__ . '/lib.php';
session_start();
header('Content-Type: application/json; charset=utf-8');

function reply(bool $ok, string $msg, int $code = 200): void
{
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg]);
    exit;
}

function field(string $key, int $max): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

// Approved wishes for the pop-up
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['type'] ?? '') === 'wishes') {
    header('Cache-Control: no-store');
    echo json_encode(['ok' => true, 'wishes' => db()->query('SELECT name, message FROM wishes WHERE approved = 1 ORDER BY id DESC')->fetchAll()]);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') reply(false, 'Invalid request.', 405);
if (field('website', 50) !== '') reply(true, 'Thank you!'); // spam trap

$type = field('type', 10) === 'wish' ? 'wish' : 'rsvp';
if (time() - ($_SESSION['last_' . $type] ?? 0) < 10) reply(false, 'Please wait a few seconds and try again.', 429);

$name = field('name', 80);
if ($name === '') reply(false, 'Please enter your name.', 422);

try {
    if ($type === 'wish') {
        $message = field('message', 600);
        if ($message === '') reply(false, 'Please write your wish.', 422);
        db()->prepare('INSERT INTO wishes (name, message, approved) VALUES (?, ?, 1)')->execute([$name, $message]);
        $done = 'Your wish has been sent. Thank you for your blessings!';
    } else {
        $attending = field('attending', 1) === '1' ? 1 : 0;
        $guests = $attending ? max(1, min(20, (int) field('guests', 3))) : 0;
        db()->prepare('INSERT INTO rsvps (name, phone, attending, guests) VALUES (?, ?, ?, ?)')
            ->execute([$name, field('phone', 20), $attending, $guests]);
        $done = $attending ? 'Wonderful! We look forward to seeing you.' : 'Thank you for letting us know.';
    }
} catch (Throwable $ex) {
    error_log($ex->getMessage());
    reply(false, 'Something went wrong. Please try again.', 500);
}
$_SESSION['last_' . $type] = time();
reply(true, $done);
