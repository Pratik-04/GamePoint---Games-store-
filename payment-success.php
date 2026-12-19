<?php
// esewa-success.php (or whatever your success file is named)
include "config.php";
require_login();

if (!isset($_SESSION['esewa_pending'])) {
    header("Location: cart.php");
    exit();
}

$data  = $_SESSION['esewa_pending'];
$uid   = (int)$data['user_id'];
$cart  = $data['cart'] ?? [];
$total = (float)$data['total'];
$uuid  = $data['transaction_uuid'] ?? uniqid('txn_');

if (empty($cart)) {
    header("Location: cart.php");
    exit();
}

// Save payment
$stmt = $conn->prepare("INSERT INTO payments (user_id, transaction_uuid, amount, status, payment_method) VALUES (?,?,?,'COMPLETED','esewa')");
$stmt->bind_param("isd", $uid, $uuid, $total);
$stmt->execute();
$pid = $stmt->insert_id;
$stmt->close();

$purchased_ids = [];

foreach ($cart as $g) {
    $gid = (int)$g['game_id'];
    $pr  = $g['price'];

    $conn->query("INSERT IGNORE INTO library (user_id, game_id) VALUES ($uid, $gid)");
    $conn->query("INSERT INTO payment_items (payment_id, game_id, price) VALUES ($pid, $gid, $pr)");
    $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND game_id=$gid");

    $purchased_ids[] = $gid;
}

$conn->query("DELETE FROM cart WHERE user_id=$uid");

// Clear session
unset($_SESSION['esewa_pending']);

// Redirect with transaction + purchased game ids (for recommendations)
$ids_param = implode(',', $purchased_ids);
header("Location: order-confirmed.php?txn=" . urlencode($uuid) . "&games=" . urlencode($ids_param));
exit();