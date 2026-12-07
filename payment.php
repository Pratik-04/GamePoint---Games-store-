<?php
include "config.php";
require_login();
$user = current_user();
$uid = (int)$user['id'];

$items = $conn->query("SELECT c.id AS cart_id, g.id AS game_id, g.name, g.price FROM cart c JOIN games g ON c.game_id=g.id WHERE c.user_id=$uid");
$cart = []; $total = 0;
while ($r = $items->fetch_assoc()) { $cart[] = $r; $total += $r['price']; }
if (empty($cart)) { header("Location: cart.php"); exit(); }

// Demo payment for non-eSewa methods
if (isset($_POST['pay']) && ($_POST['method'] ?? '') !== 'esewa') {
    $uuid = uniqid('txn_', true);
    $method = $_POST['method'] ?? 'card';
    $stmt = $conn->prepare("INSERT INTO payments (user_id, transaction_uuid, amount, status, payment_method) VALUES (?,?,?,'COMPLETED',?)");
    $stmt->bind_param("isds", $uid, $uuid, $total, $method);
    $stmt->execute();
    $pid = $stmt->insert_id;
    $stmt->close();
    foreach ($cart as $g) {
        $gid = (int)$g['game_id']; $pr = $g['price'];
        $conn->query("INSERT IGNORE INTO library (user_id, game_id) VALUES ($uid, $gid)");
        $conn->query("INSERT INTO payment_items (payment_id, game_id, price) VALUES ($pid, $gid, $pr)");
        $conn->query("DELETE FROM wishlist WHERE user_id=$uid AND game_id=$gid");
    }
    $conn->query("DELETE FROM cart WHERE user_id=$uid");
    header("Location: order-confirmed.php?txn=".urlencode($uuid));
    exit();
}

/* ========== eSewa Sandbox Config ========== */
$product_code = 'EPAYTEST';
$secret_key   = '8gBm/:&EnhH.1/q';
$esewa_url    = 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';

$transaction_uuid = 'GP-' . strtoupper(uniqid());
$total_str = number_format($total, 2, '.', '');

$base_url    = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'] . dirname($_SERVER['SCRIPT_NAME']);
$base_url    = rtrim($base_url, '/\\');
$success_url = $base_url . '/payment-success.php';
$failure_url = $base_url . '/payment-failure.php';

// Signature
$message   = "total_amount=$total_str,transaction_uuid=$transaction_uuid,product_code=$product_code";
$signature = base64_encode(hash_hmac('sha256', $message, $secret_key, true));

// Store pending payment in session
$_SESSION['esewa_pending'] = [
    'user_id'          => $uid,
    'cart'             => $cart,
    'total'            => $total,
    'total_str'        => $total_str,
    'transaction_uuid' => $transaction_uuid
];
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
  --bg-dark: #0a0e1a;
  --bg-card: #12172b;
  --bg-card-hover: #1a2038;
  --bg-nav: #0d1220;
  --bg-input: #0f1424;
  --accent-cyan: #00e5ff;
  --accent-purple: #7c3aed;
  --accent-pink: #ec4899;
  --text-primary: #ffffff;
  --text-secondary: #94a3b8;
  --text-muted: #64748b;
  --border: #1e293b;
  --radius: 12px;
  --radius-sm: 8px;
  --transition: all 0.25s ease;
  --success: #22c55e;
  --danger: #ef4444;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body {
  font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
  background: var(--bg-dark);
  color: var(--text-primary);
  line-height: 1.5;
  min-height: 100vh;
}
a { text-decoration: none; color: inherit; transition: var(--transition); }
button, .btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); }
.navbar {
  background: var(--bg-nav);
  border-bottom: 1px solid var(--border);
  padding: 0.85rem 0;
  position: sticky;
  top: 0;
  z-index: 1000;
}
.nav-container {
  max-width: 1280px;
  margin: 0 auto;
  padding: 0 1.5rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 1.5rem;
}
.logo {
  display: flex;
  align-items: center;
  gap: 0.6rem;
  font-weight: 700;
  font-size: 1.35rem;
}
.logo-icon {
  width: 36px; height: 36px;
  background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple));
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem;
}
.nav-links { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
.nav-links a { color: var(--text-secondary); font-size: 0.95rem; font-weight: 500; }
.nav-links a:hover, .nav-links a.active { color: var(--accent-cyan); }
.nav-actions { display: flex; align-items: center; gap: 0.75rem; }
.nav-icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: var(--bg-card); display: flex; align-items: center; justify-content: center;
  color: var(--text-secondary); position: relative;
}
.nav-icon:hover { background: var(--bg-card-hover); color: var(--accent-cyan); }
.badge {
  position: absolute; top: -4px; right: -4px;
  background: var(--accent-pink); color: white;
  font-size: 0.65rem; font-weight: 700;
  width: 18px; height: 18px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
}
.user-avatar {
  width: 40px; height: 40px; border-radius: 50%;
  background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink));
  display: flex; align-items: center; justify-content: center;
  font-weight: 600; font-size: 0.9rem;
}
.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
  padding: 0.7rem 1.4rem; border-radius: var(--radius-sm);
  font-weight: 600; font-size: 0.95rem;
}
.btn-primary {
  background: linear-gradient(135deg, var(--accent-cyan), #00b8d4);
  color: #0a0e1a;
}
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary {
  background: var(--bg-card); color: var(--text-primary);
  border: 1px solid var(--border);
}
.btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }
.btn-block { width: 100%; }
.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.5rem;
}
.form-group { margin-bottom: 1.1rem; }
.form-group label { display: block; margin-bottom: 0.4rem; color: var(--text-secondary); font-size: 0.9rem; font-weight: 500; }
.form-control {
  width: 100%;
  padding: 0.8rem 1rem;
  background: var(--bg-input);
  border: 1px solid var(--border);
  border-radius: var(--radius-sm);
  color: var(--text-primary);
  font-size: 0.95rem;
}
.form-control:focus { outline: none; border-color: var(--accent-cyan); }
.text-cyan { color: var(--accent-cyan); }
.text-muted { color: var(--text-muted); }
.text-secondary { color: var(--text-secondary); }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }
@media (max-width: 768px) { .nav-links { display: none; } }
  </style>
</head>
<body>
<?php
$_u = current_user();
$_role = user_role();
$_cc = cart_count();
$_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
  <div class="nav-container">
    <a href="<?= $_u ? role_home() : 'index.php' ?>" class="logo">
      <div class="logo-icon">🎮</div>
      GamePoint
    </a>
    <div class="nav-links">
      <?php if ($_role === 'admin'): ?>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="admin-games.php">Games</a>
        <a href="index.php">Store</a>
      <?php elseif ($_role === 'developer'): ?>
        <a href="dev-dashboard.php">Dashboard</a>
        <a href="index.php">Store</a>
        <a href="library.php">Library</a>
      <?php elseif ($_role === 'user'): ?>
        <a href="index.php">Home</a>
        <a href="games.php">Games</a>
        <a href="library.php">Library</a>
        <a href="cart.php">Cart</a>
      <?php else: ?>
        <a href="index.php">Home</a>
        <a href="games.php">Games</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($_u): ?>
        <a href="cart.php" class="nav-icon" title="Cart">
          <i class="fas fa-shopping-cart"></i>
          <?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?>
        </a>
        <a href="profile.php" class="user-avatar"><?= e(initials($_u['name'])) ?></a>
        <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container page" style="max-width:520px">
  <div class="card">
    <h1 class="section-title">Checkout</h1>

    <?php foreach ($cart as $g): ?>
      <div class="flex-between" style="padding:0.6rem 0;border-bottom:1px solid var(--border)">
        <span><?= e($g['name']) ?></span>
        <span class="text-cyan">Rs. <?= number_format($g['price'],2) ?></span>
      </div>
    <?php endforeach; ?>

    <div class="flex-between mt-2" style="font-size:1.2rem;font-weight:700">
      <span>Total</span>
      <span class="text-cyan">Rs. <?= number_format($total,2) ?></span>
    </div>

    <!-- Payment Method Selection -->
    <form method="POST" class="mt-3" id="payForm">
      <div class="form-group">
        <label>Payment Method</label>
        <select name="method" id="method" class="form-control">
          <option value="esewa">eSewa (Sandbox)</option>
          <option value="khalti">Khalti (Demo)</option>
          <option value="card">Card (Demo)</option>
          <option value="cod">Cash on Delivery (Demo)</option>
        </select>
      </div>

      <!-- Demo Pay Button (for non-eSewa) -->
      <button type="submit" name="pay" id="demoPayBtn" class="btn btn-primary btn-block btn-lg" style="display:none;">
        Pay Now (Demo)
      </button>
    </form>

    <!-- eSewa Form (real sandbox) -->
    <form action="<?= $esewa_url ?>" method="POST" id="esewaForm" class="mt-2">
      <input type="hidden" name="amount" value="<?= $total_str ?>">
      <input type="hidden" name="tax_amount" value="0">
      <input type="hidden" name="total_amount" value="<?= $total_str ?>">
      <input type="hidden" name="transaction_uuid" value="<?= $transaction_uuid ?>">
      <input type="hidden" name="product_code" value="<?= $product_code ?>">
      <input type="hidden" name="product_service_charge" value="0">
      <input type="hidden" name="product_delivery_charge" value="0">
      <input type="hidden" name="success_url" value="<?= $success_url ?>">
      <input type="hidden" name="failure_url" value="<?= $failure_url ?>">
      <input type="hidden" name="signed_field_names" value="total_amount,transaction_uuid,product_code">
      <input type="hidden" name="signature" value="<?= $signature ?>">

      <button type="submit" class="btn btn-primary btn-block btn-lg" id="esewaBtn">
        <i class="fas fa-wallet"></i> Pay with eSewa
      </button>
    </form>

    <p class="text-muted text-center mt-2" style="font-size:0.85rem">
      eSewa uses official sandbox. Other methods are demo only.
    </p>
  </div>
</div>

<script>
const methodSelect = document.getElementById('method');
const esewaForm = document.getElementById('esewaForm');
const demoBtn = document.getElementById('demoPayBtn');
const esewaBtn = document.getElementById('esewaBtn');

function togglePay() {
  if (methodSelect.value === 'esewa') {
    esewaForm.style.display = 'block';
    demoBtn.style.display = 'none';
  } else {
    esewaForm.style.display = 'none';
    demoBtn.style.display = 'block';
  }
}
methodSelect.addEventListener('change', togglePay);
togglePay();
</script>
</body>
</html>