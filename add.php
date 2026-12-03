<?php
// Form to add a new game
require __DIR__ . '/includes/init.php';
$memberId = require_login();

// Empty form to start with
$game = ['game_name' => '', 'game_description' => '', 'released_date' => '', 'rating' => '',
         'genre' => '', 'platform' => '', 'price' => '', 'developer' => '', 'steam_appid' => '', 'trailer_id' => ''];
$errors = [];

/* SAVE THE NEW GAME */
// Form was sent: check it, then save
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$game, $errors] = read_game_form();
    [$coverType, $coverError] = check_cover();
    if ($coverError) {
        $errors[] = $coverError;
    }
    if (!$errors) {
        // Save the cover and insert the game
        $cover = $coverType ? save_cover($coverType) : null;
        $stmt = $pdo->prepare(
            'INSERT INTO videogames (game_name, game_description, released_date, rating, genre, platform, price, developer, cover_image, steam_appid, trailer_id, added_by)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$game['game_name'], $game['game_description'], $game['released_date'], $game['rating'],
                        $game['genre'], $game['platform'], $game['price'], $game['developer'], $cover, $game['steam_appid'], $game['trailer_id'], $memberId]);
        redirect('game.php?id=' . $pdo->lastInsertId(), 'Game added.');
    }
}
/* SHOW THE FORM */
render('game_form.html.twig', ['game' => $game, 'errors' => $errors, 'mode' => 'add']);
