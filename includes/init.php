<?php
// Shared set-up for every page: security headers, session, database (PDO) and Twig.
// Author: Brajdi Lik-kola
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../config.php';

// Week 8 "minimise exposure": no PHP errors on screen on the live site.
error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');

// Security headers. The CSP only allows scripts/styles from this site and the CDN (Bootstrap, pixel font),
// so an injected <script> would not run even if escaping was missed somewhere.
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' https://cdn.jsdelivr.net; font-src https://cdn.jsdelivr.net; img-src 'self' data:; connect-src 'self'; "
    . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

// Session cookie: not readable by JavaScript, not sent by other sites, HTTPS-only when on HTTPS.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Twig (week 7). autoescape = every {{ value }} is HTML-escaped (output escaping, week 8).
$twig = new \Twig\Environment(
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates'),
    ['autoescape' => 'html', 'cache' => false]
);

// Database: PDO with real prepared statements (week 9: stops SQL injection).
try {
    $pdo = new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage()); // details go to the log, not the screen
    http_response_code(500);
    echo $twig->render('error.html.twig', ['title' => 'Database unavailable',
        'message' => 'The database is not available. Please try again later.']);
    exit;
}

// Allowed values for the drop-down lists (whitelist input filtering).
const GENRES = ['Action', 'Adventure', 'Horror', 'Party', 'Puzzle', 'Racing', 'RPG',
                'Shooter', 'Simulation', 'Sports', 'Strategy'];
const PLATFORMS = ['PC', 'PS5', 'Xbox', 'Switch', 'Mobile'];

/** Renders a Twig template with the values every page needs, then stops. */
function render(string $template, array $vars = [], int $status = 200): void // always ends the request (exit)
{
    global $twig;
    http_response_code($status);
    $flash = $_SESSION['flash'] ?? null;      // one-time message, e.g. "Game added."
    unset($_SESSION['flash']);
    echo $twig->render($template, $vars + [
        'current_user' => $_SESSION['username'] ?? null,
        'csrf_token'   => csrf_token(),
        'flash'        => $flash,
        'genres'       => GENRES,
        'platforms'    => PLATFORMS,
    ]);
    exit;
}

/** Redirects to a page on this site, with an optional one-time message. */
function redirect(string $page, ?string $flash = null): void // always ends the request (exit)
{
    if ($flash !== null) {
        $_SESSION['flash'] = $flash;
    }
    header('Location: ' . $page);
    exit;
}

/** Week 8: sensitive pages are protected with a session. Not logged in = go to the login page. */
function require_login(): int
{
    if (!isset($_SESSION['member_id'])) {
        redirect('login.php', 'Please log in first.');
    }
    return (int) $_SESSION['member_id'];
}

/** A secret token per session. Every POST form sends it back, so other sites cannot post for you (CSRF). */
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

/** Stops the request if the form did not come from this site. */
function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        render('error.html.twig', ['title' => 'Form expired',
            'message' => 'The form expired or did not come from this site. Please try again.'], 400);
    }
}

/** Week 8 captcha ("ask a simple question"): makes a new sum and keeps the answer in the session. */
function new_captcha(): string
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);
    $_SESSION['captcha'] = $a + $b;
    return "What is $a + $b?";
}

/** True if the captcha answer is right and the hidden "website" field (bot trap) is empty. One try per sum. */
function captcha_ok(): bool
{
    $expected = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);
    $answer = filter_input(INPUT_POST, 'captcha', FILTER_VALIDATE_INT);
    $honeypot = (string) ($_POST['website'] ?? '');
    return $expected !== null && $answer === $expected && $honeypot === '';
}

/** Reads a whole number from the URL (?id=5). Anything else (e.g. "5 UNION SELECT") gives null. */
function get_id(string $name = 'id'): ?int
{
    $id = filter_input(INPUT_GET, $name, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false || $id === null ? null : $id;
}

/**
 * Input filtering for the add/edit game form.
 * Returns [clean values, error messages]. Values stay as typed so the form can show them again.
 */
function read_game_form(): array
{
    $text = fn(string $k): string => trim((string) ($_POST[$k] ?? ''));
    $game = [
        'game_name'        => $text('game_name'),
        'game_description' => $text('game_description'),
        'released_date'    => $text('released_date'),
        'rating'           => $text('rating'),
        'genre'            => $text('genre'),
        'platform'         => $text('platform'),
        'price'            => $text('price'),
        'developer'        => $text('developer'),
    ];
    $errors = [];

    if ($game['game_name'] === '' || mb_strlen($game['game_name']) > 120) {
        $errors[] = 'Name is required (120 characters max).';
    }
    if ($game['game_description'] === '' || mb_strlen($game['game_description']) > 2000) {
        $errors[] = 'Description is required (2000 characters max).';
    }
    if ($game['developer'] === '' || mb_strlen($game['developer']) > 80) {
        $errors[] = 'Developer is required (80 characters max).';
    }
    $date = DateTime::createFromFormat('!Y-m-d', $game['released_date']);
    if (!$date || $date->format('Y-m-d') !== $game['released_date'] || $date->format('Y') < 1970) {
        $errors[] = 'Release date must be a real date (1970 or later).';
    }
    if (filter_var($game['rating'], FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0, 'max_range' => 10]]) === false) {
        $errors[] = 'Rating must be a number from 0 to 10.';
    }
    if (filter_var($game['price'], FILTER_VALIDATE_FLOAT, ['options' => ['min_range' => 0, 'max_range' => 9999]]) === false) {
        $errors[] = 'Price must be a number from 0 to 9999.';
    }
    if (!in_array($game['genre'], GENRES, true)) {
        $errors[] = 'Choose a genre from the list.';
    }
    if (!in_array($game['platform'], PLATFORMS, true)) {
        $errors[] = 'Choose a platform from the list.';
    }
    return [$game, $errors];
}

// Cover images (file upload). Files get a random name, so a user can never choose the name or overwrite
// another file, and the type is checked from the file's content, not from the name the browser sent.
const COVER_DIR       = __DIR__ . '/../uploads/covers/';
const COVER_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const COVER_MAX_BYTES = 2 * 1024 * 1024;   // 2 MB

/** Checks the optional "cover" upload. Returns [file extension, or null when no file was chosen; error or null]. */
function check_cover(): array
{
    $file = $_FILES['cover'] ?? null;
    if ($file === null || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }
    if (!is_int($file['error'])) {
        return [null, 'Upload one image only.'];
    }
    if (in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $file['size'] > COVER_MAX_BYTES) {
        return [null, 'The cover image must be 2 MB or smaller.'];
    }
    if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
        return [null, 'The cover image could not be uploaded. Please try again.'];
    }
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);   // real type from the file's bytes
    $size = @getimagesize($file['tmp_name']);                             // false if it is not a real picture
    if (!isset(COVER_TYPES[$type]) || !$size || $size[0] > 4000 || $size[1] > 4000) {
        return [null, 'The cover must be a JPG, PNG or WebP picture (4000 x 4000 pixels max).'];
    }
    return [COVER_TYPES[$type], null];
}

/** Moves the checked upload into uploads/covers with a random name and returns that name. */
function save_cover(string $extension): string
{
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($_FILES['cover']['tmp_name'], COVER_DIR . $name)) {
        throw new RuntimeException('Could not save the cover image.');
    }
    return $name;
}

/** Deletes an old cover file. The name is checked first, so it can only ever delete a cover. */
function delete_cover(?string $name): void
{
    if ($name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        @unlink(COVER_DIR . $name);
    }
}
