<?php
// Create a new account
require __DIR__ . '/includes/init.php';

$username = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    // Check captcha, username and password rules
    if (!captcha_ok()) {
        $errors[] = 'The answer to the question is wrong. Try the new question.';
    }
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors[] = 'Username: 3 to 30 letters, numbers or _.';
    }
    $errors = array_merge($errors, password_errors($password, $confirm));
    // Check the username isn't taken
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT 1 FROM gv_members WHERE username = ?');
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            $errors[] = 'That username is taken.';
        }
    }
    // Save the member with a hashed password and recovery code, then log them in
    if (!$errors) {
        $code = new_recovery_code();
        $stmt = $pdo->prepare('INSERT INTO gv_members (username, password_hash, recovery_hash) VALUES (?, ?, ?)');
        $stmt->execute([$username, password_hash($password, PASSWORD_DEFAULT),
                        password_hash(clean_recovery_code($code), PASSWORD_DEFAULT)]);
        session_regenerate_id(true);
        $_SESSION['member_id'] = (int) $pdo->lastInsertId();
        $_SESSION['username'] = $username;
        // Show the recovery code once
        render('recovery_code.html.twig', ['code' => $code, 'heading' => 'Welcome, ' . $username . '!']);
    }
}
render('register.html.twig', ['username' => $username, 'errors' => $errors, 'captcha' => new_captcha()]);
