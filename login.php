<?php
// Log in page
require __DIR__ . '/includes/init.php';

$username = '';
$error = null;

/* CHECK THE LOGIN */
// Form was sent: check captcha, then username and password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (!captcha_ok()) {
        $error = 'The answer to the question is wrong. Try the new question.';
    } else {
        $stmt = $pdo->prepare('SELECT member_id, username, password_hash FROM gv_members WHERE username = ?');
        $stmt->execute([$username]);
        $member = $stmt->fetch();
        if ($member && password_verify($password, $member['password_hash'])) {
            // New session id stops session fixation
            session_regenerate_id(true);
            $_SESSION['member_id'] = (int) $member['member_id'];
            $_SESSION['username'] = $member['username'];
            redirect('index.php', 'You are logged in as ' . $member['username'] . '.');
        }
        $error = 'Wrong username or password.';
    }
}
render('login.html.twig', ['username' => $username, 'error' => $error, 'captcha' => new_captcha()]);
