<?php
/**
 * eSewa success callback – ePay v2
 * Decodes ?data=, verifies status, completes order + product keys
 */
include "config.php";
require_login();

$user = current_user();
$uid  = (int)$user['id'];

$product_code = 'EPAYTEST';
$secret_key   = '8gBm/:&EnhH.1/q';
$status_api   = 'https://rc.esewa.com.np/api/epay/transaction/status/';

$transaction_uuid = null;
$cart   = [];
$total  = 0.0;
$extra  = [];
$status_ok = false;

// 1) eSewa returns ?data=BASE64_JSON
if (!empty($_GET['data'])) {
    $raw = base64_decode($_GET['data'], true);
    if ($raw !== false) {
        $payload = json_decode($raw, true);
        if (is_array($payload)) {
            $transaction_uuid = $payload['transaction_uuid'] ?? null;
            $st = strtoupper((string)($payload['status'] ?? ''));
            $total = (float)($payload['total_amount'] ?? $payload['amount'] ?? 0);
            $extra['transaction_code'] = $payload['transaction_code'] ?? null;
            $extra['ref_id'] = $payload['ref_id'] ?? null;
            $extra['response_data'] = $payload;
            $status_ok = in_array($st, ['COMPLETE', 'COMPLETED', 'SUCCESS'], true);

            // Optional: confirm with status API (ignore failures if sandbox is flaky)
            if ($transaction_uuid && $total > 0) {
                $q = http_build_query([
                    'product_code'      => $product_code,
                    'total_amount'      => number_format($total, 2, '.', ''),
                    'transaction_uuid'  => $transaction_uuid,
                ]);
                $ctx = stream_context_create(['http' => ['timeout' => 8]]);
                $json = @file_get_contents($status_api . '?' . $q, false, $ctx);
                if ($json !== false) {
                    $chk = json_decode($json, true);
                    if (is_array($chk)) {
                        $extra['status_api'] = $chk;
                        $apiSt = strtoupper((string)($chk['status'] ?? ''));
                        if (in_array($apiSt, ['COMPLETE', 'COMPLETED'], true)) {
                            $status_ok = true;
                        }
                    }
                }
            }
        }
    }
}

// 2) Session
if (!$transaction_uuid && !empty($_SESSION['esewa_pending']['transaction_uuid'])) {
    $data = $_SESSION['esewa_pending'];
    $transaction_uuid = $data['transaction_uuid'];
    $cart  = $data['cart'] ?? [];
    $total = (float)($data['total'] ?? 0);
    if (empty($_GET['data'])) {
        // Arrived without eSewa data — do not auto-complete
        $status_ok = false;
    }
}

// 3) DB pending
if ($transaction_uuid) {
    $stmt = $conn->prepare("SELECT * FROM payments WHERE transaction_uuid = ? AND user_id = ? LIMIT 1");
    $stmt->bind_param("si", $transaction_uuid, $uid);
    $stmt->execute();
    $payRow = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($payRow) {
        if ($total <= 0) $total = (float)$payRow['amount'];
        if (empty($cart) && !empty($payRow['response_data'])) {
            $snap = json_decode($payRow['response_data'], true);
            if (!empty($snap['cart'])) $cart = $snap['cart'];
        }
        if ($payRow['status'] === 'COMPLETED') {
            unset($_SESSION['esewa_pending']);
            header("Location: order-confirmed.php?txn=" . urlencode($transaction_uuid));
            exit();
        }
    }
}

if (empty($cart)) {
    $res = $conn->query("
        SELECT g.id AS game_id, g.price, g.name FROM cart c
        JOIN games g ON g.id = c.game_id WHERE c.user_id = $uid
    ");
    while ($r = $res->fetch_assoc()) {
        $p = get_game_price($r['price'], (int)$r['game_id']);
        $cart[] = ['game_id' => (int)$r['game_id'], 'price' => (float)$p['final'], 'name' => $r['name']];
    }
    if ($total <= 0 && $cart) {
        foreach ($cart as $c) $total += $c['price'];
    }
}

if (!$transaction_uuid || empty($cart)) {
    header("Location: cart.php");
    exit();
}

if (!empty($_GET['data']) && !$status_ok) {
    $stmt = $conn->prepare("UPDATE payments SET status='FAILED', response_data=?, updated_at=NOW() WHERE transaction_uuid=? AND user_id=?");
    $resp = json_encode($extra['response_data'] ?? $_GET);
    $stmt->bind_param("ssi", $resp, $transaction_uuid, $uid);
    $stmt->execute();
    $stmt->close();
    unset($_SESSION['esewa_pending']);
    header("Location: payment-failure.php");
    exit();
}

if (!$status_ok) {
    // No proof of payment
    header("Location: payment-failure.php");
    exit();
}

$pid = complete_order($uid, $transaction_uuid, $total, 'esewa', $cart, $extra);
unset($_SESSION['esewa_pending']);

if (!$pid) {
    header("Location: payment-failure.php");
    exit();
}

header("Location: order-confirmed.php?txn=" . urlencode($transaction_uuid));
exit();
