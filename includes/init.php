<?php
// Shared setup and helper functions used by every page
declare(strict_types=1);

/* SETUP */
// Load Twig and the database settings
require __DIR__ . '/../vendor/autoload.php';
$config = require __DIR__ . '/../config.php';

// Only show errors on screen when debug is on
error_reporting(E_ALL);
ini_set('display_errors', $config['debug'] ? '1' : '0');

/* SECURITY HEADERS */
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; script-src 'self' https://cdn.jsdelivr.net; "
    . "style-src 'self' https://cdn.jsdelivr.net; font-src https://cdn.jsdelivr.net; img-src 'self' data: https://i.ytimg.com; connect-src 'self'; "
    . "frame-src https://www.youtube-nocookie.com; "
    . "form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');

/* SESSION */
// Session cookie that JavaScript can't read
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Set up Twig with auto-escaping
$twig = new \Twig\Environment(
    new \Twig\Loader\FilesystemLoader(__DIR__ . '/../templates'),
    ['autoescape' => 'html', 'cache' => false]
);

/* ERROR PAGE */
// Any error we didn't expect goes to the log and shows a friendly page instead of a blank one
set_exception_handler(function (Throwable $e) use ($twig): void {
    error_log('Unexpected error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    http_response_code(500);
    echo $twig->render('error.html.twig', ['title' => 'Something went wrong',
        'message' => 'Something went wrong on our side. Please try again later.']);
});

/* DATABASE */
// Connect to the database, show a friendly page if it fails
try {
    $pdo = new PDO($config['dsn'], $config['user'], $config['password'], [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    echo $twig->render('error.html.twig', ['title' => 'Database unavailable',
        'message' => 'The database is not available. Please try again later.']);
    exit;
}

/* WHITELISTS */
// Allowed genres and platforms
const GENRES = ['Action', 'Adventure', 'Horror', 'Party', 'Puzzle', 'Racing', 'RPG',
                'Shooter', 'Simulation', 'Sports', 'Strategy'];
const PLATFORMS = ['PC', 'PS5', 'Xbox', 'Switch', 'Mobile'];

/* PAGE HELPERS */
// Shows a template and stops the script
function render(string $template, array $vars = [], int $status = 200): void
{
    global $twig;
    http_response_code($status);
    $flash = $_SESSION['flash'] ?? null;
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

// Sends the user to another page, with an optional message
function redirect(string $page, ?string $flash = null): void
{
    if ($flash !== null) {
        $_SESSION['flash'] = $flash;
    }
    header('Location: ' . $page);
    exit;
}

// Stops guests and returns the logged-in member id
function require_login(): int
{
    if (!isset($_SESSION['member_id'])) {
        redirect('login.php', 'Please log in first.');
    }
    return (int) $_SESSION['member_id'];
}

/* CSRF PROTECTION */
// Makes a random token once per session to protect forms
function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

// Checks the form token matches the session one
function check_csrf(): void
{
    if (!hash_equals(csrf_token(), (string) ($_POST['csrf'] ?? ''))) {
        render('error.html.twig', ['title' => 'Form expired',
            'message' => 'The form expired or did not come from this site. Please try again.'], 400);
    }
}

/* CAPTCHA */
// Makes a simple sum question for the captcha
function new_captcha(): string
{
    $a = random_int(1, 9);
    $b = random_int(1, 9);
    $_SESSION['captcha'] = $a + $b;
    return "What is $a + $b?";
}

// Checks the captcha answer and that the hidden trap field is empty
function captcha_ok(): bool
{
    $expected = $_SESSION['captcha'] ?? null;
    unset($_SESSION['captcha']);
    $answer = filter_input(INPUT_POST, 'captcha', FILTER_VALIDATE_INT);
    $honeypot = (string) ($_POST['website'] ?? '');
    return $expected !== null && $answer === $expected && $honeypot === '';
}

/* FORM HELPERS */
// Reads a positive whole number id from the URL
function get_id(string $name = 'id'): ?int
{
    $id = filter_input(INPUT_GET, $name, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $id === false || $id === null ? null : $id;
}

// Reads the add/edit game form and checks every field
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
        'steam_appid'      => $text('steam_appid'),
        'trailer_id'       => $text('trailer_id'),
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
    if ($game['steam_appid'] === '') {
        $game['steam_appid'] = null;
    } elseif (filter_var($game['steam_appid'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99999999]]) === false) {
        $errors[] = 'Steam app ID must be a whole number.';
    }
    if ($game['trailer_id'] === '') {
        $game['trailer_id'] = null;
    } elseif (($id = youtube_id($game['trailer_id'])) === null) {
        $errors[] = 'Trailer must be a YouTube link or video ID.';
    } else {
        $game['trailer_id'] = $id;
    }
    return [$game, $errors];
}

/* COVER UPLOADS */
const COVER_DIR       = __DIR__ . '/../uploads/covers/';
const COVER_TYPES     = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
const COVER_MAX_BYTES = 2 * 1024 * 1024;

// Checks the uploaded cover: size, real image type and dimensions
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
    $type = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $size = @getimagesize($file['tmp_name']);
    if (!isset(COVER_TYPES[$type]) || !$size || $size[0] > 4000 || $size[1] > 4000) {
        return [null, 'The cover must be a JPG, PNG or WebP picture (4000 x 4000 pixels max).'];
    }
    return [COVER_TYPES[$type], null];
}

// Saves the cover with a random file name
function save_cover(string $extension): string
{
    $name = bin2hex(random_bytes(16)) . '.' . $extension;
    if (!move_uploaded_file($_FILES['cover']['tmp_name'], COVER_DIR . $name)) {
        throw new RuntimeException('Could not save the cover image.');
    }
    return $name;
}

// Deletes an old cover file
function delete_cover(?string $name): void
{
    if ($name !== null && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name)) {
        @unlink(COVER_DIR . $name);
    }
}

/* PASSWORDS AND RECOVERY CODES */
// Checks the password rules, gives back a list of problems
function password_errors(string $password, string $confirm): array
{
    $errors = [];
    if (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors[] = 'Password: at least 8 characters, with letters and numbers.';
    }
    if ($password !== $confirm) {
        $errors[] = 'The two passwords are not the same.';
    }
    return $errors;
}

// Makes a random recovery code like 3F9A-0C1B-77D2-E4A8
function new_recovery_code(): string
{
    return implode('-', str_split(strtoupper(bin2hex(random_bytes(8))), 4));
}

// Turns what the user typed into the same form as the saved code
function clean_recovery_code(string $code): string
{
    return preg_replace('/[^A-F0-9]/', '', strtoupper($code));
}

/* YOUTUBE TRAILERS */
// Gets the 11 character video ID from a YouTube link, or null if it isn't one
function youtube_id(string $text): ?string
{
    if (preg_match('~^[A-Za-z0-9_-]{11}$~', $text)) {
        return $text;
    }
    $pattern = '~^https?://(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})(?:[?&#].*)?$~';
    return preg_match($pattern, $text, $m) ? $m[1] : null;
}
