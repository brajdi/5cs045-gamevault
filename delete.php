<?php
// Deletes a game
require __DIR__ . '/includes/init.php';
require_login();

/* CHECKS */
// Only allow the Delete button
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    render('error.html.twig', ['title' => 'Not allowed', 'message' => 'Use the Delete button on the game page.'], 405);
}
check_csrf();
$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
// Remember the cover so the file can be deleted too
$find = $pdo->prepare('SELECT cover_image FROM videogames WHERE game_id = ?');
$find->execute([$id ?: 0]);
$cover = $find->fetchColumn();
/* DELETE THE GAME */
$stmt = $pdo->prepare('DELETE FROM videogames WHERE game_id = ?');
$stmt->execute([$id ?: 0]);
if ($stmt->rowCount()) {
    delete_cover($cover ?: null);
}
redirect('index.php', $stmt->rowCount() ? 'Game deleted.' : 'That game was already deleted.');
