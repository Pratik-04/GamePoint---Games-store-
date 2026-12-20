<?php
// ===== EDIT THIS FILE ONCE - ONE API FOR ALL GAMES =====
$DB_HOST = 'localhost';
$DB_NAME = 'gamepoint_db';
$DB_USER = 'root';      // XAMPP default
$DB_PASS = '';          // XAMPP default (empty)

// game name used by the .exe  =>  games.id in your database  (0 = not set yet)
$GAMES = [
    'fighter' => 8,     // GamePoint Fighter
    'froza'   => 12,     // Froza Horaizon 6
    'streets' => 3,
    // add a new game later:  'mygame' => 7,
];
// ========================================================

header('Content-Type: application/json');
session_start();

function db() {
    global $DB_HOST, $DB_NAME, $DB_USER, $DB_PASS;
    return new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function out($ok, $message, $extra = []) {
    echo json_encode(array_merge(['ok' => $ok, 'message' => $message], $extra));
    exit;
}
