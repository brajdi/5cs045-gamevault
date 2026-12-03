<?php
// Pretend checkout, layout based on Bootstrap's Checkout example, nothing is charged
require __DIR__ . '/includes/init.php';

const COUNTRIES = ['United Kingdom', 'Ireland', 'France', 'Germany', 'Italy', 'Spain', 'Netherlands', 'United States', 'Other'];

$billing = ['first_name' => '', 'last_name' => '', 'email' => '', 'address' => '', 'address2' => '', 'country' => '', 'postcode' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($billing as $key => $value) {
        $billing[$key] = trim((string) ($_POST[$key] ?? ''));
    }

    // Check the billing details
    $text = fn(string $key, int $max): bool => $billing[$key] !== '' && mb_strlen($billing[$key]) <= $max;
    if (!$text('first_name', 50) || !$text('last_name', 50)) {
        $errors[] = 'First and last name are required.';
    }
    if (mb_strlen($billing['email']) > 120 || !filter_var($billing['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!$text('address', 120) || mb_strlen($billing['address2']) > 120) {
        $errors[] = 'Address is required.';
    }
    if (!in_array($billing['country'], COUNTRIES, true)) {
        $errors[] = 'Choose a country from the list.';
    }
    if (!preg_match('/^[A-Za-z0-9 -]{2,12}$/', $billing['postcode'])) {
        $errors[] = 'Enter a valid postcode.';
    }

    // Read the cart sent by app.js, only game ids and quantities are trusted
    $wanted = [];
    $sent = json_decode(mb_substr((string) ($_POST['items'] ?? ''), 0, 5000), true);
    foreach (is_array($sent) ? array_slice($sent, 0, 50) : [] as $line) {
        $id = filter_var($line['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $qty = filter_var($line['qty'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($id && $qty) {
            $wanted[$id] = $qty;
        }
    }

    // Prices always come from the database, never from the browser
    $lines = [];
    $total = 0;
    if ($wanted) {
        $marks = implode(',', array_fill(0, count($wanted), '?'));
        $stmt = $pdo->prepare("SELECT game_id, game_name, platform, price FROM videogames WHERE game_id IN ($marks)");
        $stmt->execute(array_keys($wanted));
        foreach ($stmt as $game) {
            $qty = $wanted[$game['game_id']];
            $subtotal = $game['price'] * $qty;
            $total += $subtotal;
            $lines[] = ['name' => $game['game_name'] . ' (' . $game['platform'] . ')', 'qty' => $qty, 'subtotal' => $subtotal];
        }
    }
    if (!$lines) {
        $errors[] = 'Your cart is empty.';
    }

    // Show the order, nothing is saved or charged
    if (!$errors) {
        render('order_placed.html.twig', [
            'order_number' => 'GV-' . strtoupper(bin2hex(random_bytes(4))),
            'lines'        => $lines,
            'total'        => $total,
            'billing'      => $billing,
        ]);
    }
}
render('checkout.html.twig', ['billing' => $billing, 'errors' => $errors, 'countries' => COUNTRIES]);
