<?php
// Shows the details of one game
require __DIR__ . '/includes/init.php';

/* FIND THE GAME */
// Find the game and who added it
$id = get_id();
$game = null;
if ($id !== null) {
    $stmt = $pdo->prepare(
        'SELECT g.*, m.username AS added_by_name
         FROM videogames g LEFT JOIN gv_members m ON m.member_id = g.added_by
         WHERE g.game_id = ?'
    );
    $stmt->execute([$id]);
    $game = $stmt->fetch();
}
// No game found, show a 404 page
if (!$game) {
    render('error.html.twig', ['title' => 'Game not found', 'message' => 'There is no game with that number.'], 404);
}
render('game.html.twig', ['game' => $game]);
