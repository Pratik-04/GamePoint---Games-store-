<?php
// ===== EDIT THESE 5 LINES ONLY =====
$DB_HOST = 'localhost';
$DB_NAME = 'gamepoint_db';
$DB_USER = 'root';      // XAMPP default
$DB_PASS = '';          // XAMPP default (empty)
$GAME_ID = 8;           // <-- put the games.id of THIS fighting game here
// ===================================

header('Content-Type: application/json');
session_start();

function db() {
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    return $pdo;
}

function out($ok, $message, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}
