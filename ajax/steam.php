<?php
// Live Steam price and Metascore for one game, saved for 6 hours
require __DIR__ . '/../includes/init.php';
// Free the session so other pages don't wait while Steam answers
session_write_close();
header('Content-Type: application/json; charset=utf-8');

$stmt = $pdo->prepare('SELECT steam_appid FROM videogames WHERE game_id = ?');
$stmt->execute([get_id() ?? 0]);
$appid = (int) $stmt->fetchColumn();
if ($appid < 1) {
    echo 'null';
    exit;
}

/* SAVED ANSWER */
// Use the saved answer if it is less than 6 hours old
$stmt = $pdo->prepare('SELECT data, fetched_at > NOW() - INTERVAL 6 HOUR AS fresh FROM steam_cache WHERE appid = ?');
$stmt->execute([$appid]);
$cached = $stmt->fetch();
if ($cached && $cached['fresh']) {
    echo $cached['data'];
    exit;
}

/* ASK STEAM */
// Ask the Steam store API, give up after 4 seconds
$url = 'https://store.steampowered.com/api/appdetails?appids=' . $appid . '&cc=ie&filters=basic,price_overview,metacritic';
$context = stream_context_create(['http' => ['timeout' => 4, 'header' => "User-Agent: GameVault\r\n"]]);
$reply = json_decode((string) @file_get_contents($url, false, $context), true);
$game = ($reply[$appid]['success'] ?? false) ? $reply[$appid]['data'] : null;

// Steam is down, use the old answer or nothing
if (!is_array($game)) {
    echo $cached ? $cached['data'] : 'null';
    exit;
}

$price = $game['price_overview']['final_formatted'] ?? null;
$info = json_encode([
    'price'    => !empty($game['is_free']) ? 'Free to play' : ($price ? mb_substr((string) $price, 0, 20) : 'Not for sale'),
    'discount' => (int) ($game['price_overview']['discount_percent'] ?? 0),
    'score'    => isset($game['metacritic']['score']) ? (int) $game['metacritic']['score'] : null,
    'url'      => 'https://store.steampowered.com/app/' . $appid . '/',
]);

$stmt = $pdo->prepare('REPLACE INTO steam_cache (appid, data, fetched_at) VALUES (?, ?, NOW())');
$stmt->execute([$appid, $info]);
echo $info;
