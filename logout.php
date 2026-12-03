<?php
// Logs the member out
require __DIR__ . '/includes/init.php';

// Only log out from the button
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $_SESSION = [];
    session_destroy();
    session_start();
    redirect('index.php', 'You are logged out.');
}
redirect('index.php');
