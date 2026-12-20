<?php
require __DIR__ . '/config.php';

if (empty($_SESSION['user_id'])) out(false, 'Not logged in.');

// The game sends only its short name ('fighter', 'froza'). The real game_id comes from config.php.
$game = $_POST['game'] ?? '';
if (!isset($GAMES[$game])) out(false, 'Unknown game.');
$GAME_ID = (int)$GAMES[$game];
if ($GAME_ID <= 0) out(false, "Server setup: set the game id for '$game' in game_api/config.php");

$user_id = (int)$_SESSION['user_id'];

try {
    $pdo = db();

    // CHECK 1: is there a product key in the database for this user + this game?
    $stmt = $pdo->prepare('SELECT product_key FROM library WHERE user_id = ? AND game_id = ? LIMIT 1');
    $stmt->execute([$user_id, $GAME_ID]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row || $row['product_key'] === '') {
        out(false, 'No product key found for your account. Please buy the game or contact support.');
    }

    // CHECK 2: does that key belong to THIS user for THIS game? (all three must match)
    $stmt = $pdo->prepare('SELECT id FROM library WHERE product_key = ? AND user_id = ? AND game_id = ? LIMIT 1');
    $stmt->execute([$row['product_key'], $user_id, $GAME_ID]);
    if (!$stmt->fetch()) {
        out(false, 'This product key does not belong to your account.');
    }

    out(true, 'Game unlocked!');
} catch (Exception $e) {
    out(false, 'Database error during verification.');
}
