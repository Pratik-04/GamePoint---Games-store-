<?php
require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'POST only.');

$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
if ($email === '' || $password === '') out(false, 'Enter email and password.');

try {
    $stmt = db()->prepare('SELECT id, name, password FROM users WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    out(false, 'Database error. Is MySQL running in XAMPP?');
}

// Assumes passwords were saved with PHP password_hash()
if (!$user || !password_verify($password, $user['password'])) {
    out(false, 'Wrong email or password.');
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
out(true, 'Login OK.', ['user_id' => (int)$user['id'], 'name' => $user['name']]);
