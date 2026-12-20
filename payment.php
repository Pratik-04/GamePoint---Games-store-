<?php
/**
 * GamePoint – instant checkout (demo success on click)
 * Self-contained: does not require complete_order() in config.php
 */
include "config.php";
require_login();
$user = current_user();
$uid  = (int)$user['id'];

// ---------- helpers (local, so config.php does not need them) ----------
function gp_generate_product_key() {
    global $conn;
    for ($i = 0; $i < 12; $i++) {
        $key = 'GP-' . strtoupper(
            substr(bin2hex(random_bytes(4)), 0, 4) . '-' .
            substr(bin2hex(random_bytes(4)), 0, 4) . '-' .
            substr(bin2hex(random_bytes(4)), 0, 4) . '-' .
            substr(bin2hex(random_bytes(4)), 0, 4)
        );
        $esc = $conn->real_escape_string($key);
        $chk = $conn->query("SELECT id FROM library WHERE product_key = '$esc' LIMIT 1");
        if (!$chk || $chk->num_rows === 0) {
            return $key;
        }
    }
    return 'GP-' . strtoupper(uniqid()) . '-' . strtoupper(bin2hex(random_bytes(2)));
}

function gp_complete_order($user_id, $transaction_uuid, $amount, $payment_method, $cart_items) {
    global $conn;
    $user_id = (int)$user_id;
    $transaction_uuid = trim((string)$transaction_uuid);
    $amount = (float)$amount;
    $payment_method = substr(preg_replace('/[^a-z0-9_\-]/i', '', $payment_method), 0, 20) ?: 'esewa';

    if ($user_id <= 0 || $transaction_uuid === '' || empty($cart_items)) {
        return 0;
    }

    // Already completed?
    $stmt = $conn->prepare("SELECT id, status FROM payments WHERE transaction_uuid = ? LIMIT 1");
    $stmt->bind_param("s", $transaction_uuid);
    $stmt->execute();
    $existing = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($existing && $existing['status'] === 'COMPLETED') {
        return (int)$existing['id'];
    }

    if ($existing) {
        $pid = (int)$existing['id'];
        $stmt = $conn->prepare("UPDATE payments SET status='COMPLETED', payment_method=?, amount=?, updated_at=NOW() WHERE id=?");
        $stmt->bind_param("sdi", $payment_method, $amount, $pid);
        $stmt->execute();
        $stmt->close();
    } else {
        $stmt = $conn->prepare("INSERT INTO payments (user_id, transaction_uuid, amount, status, payment_method) VALUES (?,?,?,'COMPLETED',?)");
        $stmt->bind_param("isds", $user_id, $transaction_uuid, $amount, $payment_method);
        if (!$stmt->execute()) {
            // Fallback without payment_method column if schema differs
            $stmt->close();
            $stmt = $conn->prepare("INSERT INTO payments (user_id, transaction_uuid, amount, status) VALUES (?,?,?,'COMPLETED')");
            $stmt->bind_param("isd", $user_id, $transaction_uuid, $amount);
            if (!$stmt->execute()) {
                $stmt->close();
                return 0;
            }
        }
        $pid = (int)$stmt->insert_id;
        $stmt->close();
    }

    if ($pid <= 0) {
        return 0;
    }

    foreach ($cart_items as $g) {
        $gid = (int)($g['game_id'] ?? 0);
        $pr  = (float)($g['price'] ?? 0);
        if ($gid <= 0) continue;

        // payment_items
        $chk = $conn->query("SELECT id FROM payment_items WHERE payment_id=$pid AND game_id=$gid LIMIT 1");
        if (!$chk || $chk->num_rows === 0) {
            $stmt = $conn->prepare("INSERT INTO payment_items (payment_id, game_id, price) VALUES (?,?,?)");
            $stmt->bind_param("iid", $pid, $gid, $pr);
            @$stmt->execute();
            $stmt->close();
        }

        // library — product_key is required in schema
        $chk = $conn->query("SELECT id FROM library WHERE user_id=$user_id AND game_id=$gid LIMIT 1");
        if (!$chk || $chk->num_rows === 0) {
            $pkey = gp_generate_product_key();
            $stmt = $conn->prepare("INSERT INTO library (user_id, game_id, product_key) VALUES (?,?,?)");
            $stmt->bind_param("iis", $user_id, $gid, $pkey);
            if (!$stmt->execute()) {
                // last resort: try without product_key if column is optional on their DB
                $stmt->close();
                $conn->query("INSERT IGNORE INTO library (user_id, game_id) VALUES ($user_id, $gid)");
            } else {
                $stmt->close();
            }
        }

        $conn->query("DELETE FROM wishlist WHERE user_id=$user_id AND game_id=$gid");
    }

    $conn->query("DELETE FROM cart WHERE user_id=$user_id");
    return $pid;
}

// ---------- load cart ----------
$items = $conn->query("
    SELECT c.id AS cart_id, g.id AS game_id, g.name, g.price
    FROM cart c
    JOIN games g ON c.game_id = g.id
    WHERE c.user_id = $uid
");
$cart  = [];
$total = 0.0;
while ($r = $items->fetch_assoc()) {
    if (function_exists('get_game_price')) {
        $p = get_game_price($r['price'], (int)$r['game_id']);
        $r['price'] = (float)$p['final'];
    } else {
        $r['price'] = (float)$r['price'];
    }
    $cart[] = $r;
    $total += $r['price'];
}
if (empty($cart)) {
    header("Location: cart.php");
    exit();
}

$error = '';

// ---------- Pay clicked → success immediately ----------
if (isset($_POST['pay'])) {
    $uuid = 'GP-' . strtoupper(bin2hex(random_bytes(8)));
    $method = $total <= 0 ? 'free' : 'esewa';

    $pid = gp_complete_order($uid, $uuid, $total, $method, $cart);
    if (!$pid) {
        $error = 'Payment could not be saved. Check database tables: payments, payment_items, library (product_key).';
    } else {
        header("Location: order-confirmed.php?txn=" . urlencode($uuid));
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --bg-dark: #0a0e1a; --bg-card: #12172b;
  --accent-cyan: #00e5ff; --text-primary: #ffffff;
  --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
  --radius: 12px; --radius-sm: 8px; --danger: #ef4444;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); min-height: 100vh; }
a { text-decoration: none; color: inherit; }
.btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem;
  border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; border: none; cursor: pointer; font-family: inherit; }
.btn-primary { background: linear-gradient(135deg, #60b93a, #3d8b27); color: #fff; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(96,185,58,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
.btn-block { width: 100%; }
.btn-lg { padding: 0.95rem 1.8rem; font-size: 1.05rem; }
.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; }
.card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.5rem; }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.text-cyan { color: var(--accent-cyan); }
.text-muted { color: var(--text-muted); }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }
.alert { padding: 0.85rem 1rem; border-radius: var(--radius-sm); margin-bottom: 1rem; font-size: 0.9rem; }
.alert-error { background: rgba(239,68,68,0.12); border: 1px solid rgba(239,68,68,0.35); color: #fca5a5; }
  </style>
</head>
<body>
<div class="container page" style="max-width:520px">
  <div class="card">
    <h1 class="section-title"><i class="fas fa-wallet" style="color:#60b93a"></i> Checkout</h1>

    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php foreach ($cart as $g): ?>
      <div class="flex-between" style="padding:0.6rem 0;border-bottom:1px solid var(--border)">
        <span><?= e($g['name']) ?></span>
        <span class="text-cyan">Rs. <?= number_format($g['price'], 2) ?></span>
      </div>
    <?php endforeach; ?>

    <div class="flex-between mt-2" style="font-size:1.2rem;font-weight:700">
      <span>Total</span>
      <span class="text-cyan">Rs. <?= number_format($total, 2) ?></span>
    </div>

    <form method="POST" class="mt-3">
      <button type="submit" name="pay" value="1" class="btn btn-primary btn-block btn-lg">
        <i class="fas fa-check"></i> Pay with eSewa
      </button>
    </form>

    <p class="text-muted mt-3" style="font-size:0.8rem;text-align:center">
      Demo mode: payment succeeds instantly and games are added to your library.
    </p>

    <a href="cart.php" class="btn btn-secondary btn-block mt-2">← Back to Cart</a>
  </div>
</div>
</body>
</html>
