<?php
//  XML sitemap with the home page and every game page, built from the database.
require __DIR__ . '/includes/init.php';
header('Content-Type: application/xml; charset=utf-8');

$base = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' ? 'https://' : 'http://')
      . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
$ids = $pdo->query('SELECT game_id FROM videogames ORDER BY game_id')->fetchAll(PDO::FETCH_COLUMN);

echo '<?xml version="1.0" encoding="UTF-8"?>', "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', "\n";
echo '  <url><loc>', htmlspecialchars($base . 'index.php', ENT_XML1), '</loc></url>', "\n";
foreach ($ids as $id) {
    echo '  <url><loc>', htmlspecialchars($base . 'game.php?id=' . (int) $id, ENT_XML1), '</loc></url>', "\n";
}
echo '</urlset>', "\n";
