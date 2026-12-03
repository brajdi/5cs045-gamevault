<?php
// Reset a forgotten password with the recovery code
require __DIR__ . '/includes/init.php';

$username = '';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $username = trim((string) ($_POST['username'] ?? ''));
    $code     = clean_recovery_code((string) ($_POST['code'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm  = (string) ($_POST['confirm'] ?? '');

    if (!captcha_ok()) {
        $errors[] = 'The answer to the question is wrong. Try the new question.';
    }
    $errors = array_merge($errors, password_errors($password, $confirm));

    // Check the username and recovery code together, same message for both
    if (!$errors) {
        $stmt = $pdo->prepare('SELECT member_id, username, recovery_hash FROM gv_members WHERE username = ?');
        $stmt->execute([$username]);
        $member = $stmt->fetch();
        if (!$member || !$member['recovery_hash'] || !password_verify($code, $member['recovery_hash'])) {
            $errors[] = 'Wrong username or recovery code.';
        }
    }
    // Save the new password and a new recovery code, then log them in
    if (!$errors) {
        $newCode = new_recovery_code();
        $stmt = $pdo->prepare('UPDATE gv_members SET password_hash = ?, recovery_hash = ? WHERE member_id = ?');
        $stmt->execute([password_hash($password, PASSWORD_DEFAULT),
                        password_hash(clean_recovery_code($newCode), PASSWORD_DEFAULT), $member['member_id']]);
        session_regenerate_id(true);
        $_SESSION['member_id'] = (int) $member['member_id'];
        $_SESSION['username'] = $member['username'];
        render('recovery_code.html.twig', ['code' => $newCode, 'heading' => 'Password changed']);
    }
}
render('forgot.html.twig', ['username' => $username, 'errors' => $errors, 'captcha' => new_captcha()]);
