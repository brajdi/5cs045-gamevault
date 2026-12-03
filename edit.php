<?php
// Form to change a game
require __DIR__ . '/includes/init.php';
require_login();

/* LOAD THE GAME */
// Load the game, 404 if it doesn't exist
$id = get_id();
$stmt = $pdo->prepare('SELECT * FROM videogames WHERE game_id = ?');
$stmt->execute([$id ?? 0]);
$game = $stmt->fetch();
if (!$game) {
    render('error.html.twig', ['title' => 'Game not found', 'message' => 'There is no game with that number.'], 404);
}

$errors = [];
/* SAVE THE CHANGES */
// Form was sent: check it, then update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    [$changed, $errors] = read_game_form();
    $game = $changed + $game;
    [$coverType, $coverError] = check_cover();
    if ($coverError) {
        $errors[] = $coverError;
    }
    if (!$errors) {
        // Keep, replace or remove the cover
        $oldCover = $game['cover_image'];
        $cover = $oldCover;
        if ($coverType) {
            $cover = save_cover($coverType);
        } elseif (isset($_POST['remove_cover'])) {
            $cover = null;
        }
        // Update the game
        $stmt = $pdo->prepare(
            'UPDATE videogames
             SET game_name = ?, game_description = ?, released_date = ?, rating = ?,
                 genre = ?, platform = ?, price = ?, developer = ?, cover_image = ?, steam_appid = ?, trailer_id = ?
             WHERE game_id = ?'
        );
        $stmt->execute([$changed['game_name'], $changed['game_description'], $changed['released_date'],
                        $changed['rating'], $changed['genre'], $changed['platform'], $changed['price'],
                        $changed['developer'], $cover, $changed['steam_appid'], $changed['trailer_id'], $id]);
        // Delete the old cover file if it changed
        if ($cover !== $oldCover) {
            delete_cover($oldCover);
        }
        redirect('game.php?id=' . $id, 'Game updated.');
    }
}
render('game_form.html.twig', ['game' => $game, 'errors' => $errors, 'mode' => 'edit']);
