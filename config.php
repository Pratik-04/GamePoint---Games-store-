<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . "/db.php";

function current_user() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return null;
    $id = (int)$_SESSION['user_id'];
    $res = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    return ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
}

/** Get role string: 'admin' | 'developer' | 'user' | null */
function user_role() {
    $u = current_user();
    if (!$u) return null;
    if ((int)$u['admin'] === 1) return 'admin';
    if ($u['role'] === 'developer') return 'developer';
    return 'user';
}

/** Home page for each role */
function role_home() {
    $role = user_role();
    if ($role === 'admin') return 'admin-dashboard.php';
    if ($role === 'developer') return 'dev-dashboard.php';
    if ($role === 'user') return 'index.php';
    return 'login.php';
}

/** Redirect logged-in user to their dashboard */
function redirect_by_role() {
    header("Location: " . role_home());
    exit();
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/** Only admin can access */
function require_admin() {
    require_login();
    if (user_role() !== 'admin') {
        header("Location: " . role_home());
        exit();
    }
}

/** Developer or admin can access */
function require_developer() {
    require_login();
    $r = user_role();
    if ($r !== 'developer' && $r !== 'admin') {
        header("Location: " . role_home());
        exit();
    }
}

/** Normal user pages - any logged-in user (user/dev/admin) can view store */
function require_user() {
    require_login();
}

function is_admin() {
    return user_role() === 'admin';
}

function is_developer() {
    $r = user_role();
    return $r === 'developer' || $r === 'admin';
}

function is_user() {
    return user_role() === 'user';
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function cart_count() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return 0;
    $uid = (int)$_SESSION['user_id'];
    $r = $conn->query("SELECT COUNT(*) AS c FROM cart WHERE user_id = $uid");
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}

function initials($name) {
    $parts = explode(' ', trim($name));
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (isset($parts[1])) $ini .= strtoupper(substr($parts[1], 0, 1));
    return $ini;
}


?>
