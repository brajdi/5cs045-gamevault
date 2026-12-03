<?php
// Returns up to 8 matching games as JSON
require __DIR__ . '/../includes/init.php';
header('Content-Type: application/json; charset=utf-8');

$q = trim((string) filter_input(INPUT_GET, 'q'));
// Need at least 2 letters
if (mb_strlen($q) < 2) {
    echo '[]';
    exit;
}
$stmt = $pdo->prepare(
    'SELECT game_id, game_name, platform, YEAR(released_date) AS year
     FROM videogames WHERE game_name LIKE ? ORDER BY game_name LIMIT 8'
);
$stmt->execute(['%' . mb_substr($q, 0, 100) . '%']);
echo json_encode($stmt->fetchAll());
