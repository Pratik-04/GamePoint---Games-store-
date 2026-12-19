<?php
include "config.php";
include "algorithm.php";
require_login();

$user = current_user();
$uid  = (int)$user['id'];

$txn = $_GET['txn'] ?? '';

if (empty($txn)) {
    header("Location: library.php");
    exit();
}

// Get payment info
$stmt = $conn->prepare("SELECT * FROM payments WHERE transaction_uuid = ? AND user_id = ? AND status = 'COMPLETED'");
$stmt->bind_param("si", $txn, $uid);
$stmt->execute();
$payment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$payment) {
    header("Location: library.php");
    exit();
}

// Get purchased games
$purchased = [];
$purchased_ids = [];
$game_names = [];

$res = $conn->query("
    SELECT g.*, pi.price AS paid_price
    FROM payment_items pi
    JOIN games g ON g.id = pi.game_id
    WHERE pi.payment_id = " . (int)$payment['id']
);

while ($row = $res->fetch_assoc()) {
    $purchased[] = $row;
    $purchased_ids[] = (int)$row['id'];
    $game_names[] = $row['name'];
}

// Build nice message with game name(s)
if (count($game_names) === 1) {
    $added_message = e($game_names[0]) . " has been added to your library.";
} elseif (count($game_names) === 2) {
    $added_message = e($game_names[0]) . " and " . e($game_names[1]) . " have been added to your library.";
} else {
    $last = array_pop($game_names);
    $added_message = e(implode(', ', $game_names)) . " and " . e($last) . " have been added to your library.";
}

// ========== YOU MAY LIKE (based on purchased games) ==========
$related = [];

if (!empty($purchased_ids)) {
    $seed_id = $purchased_ids[0];
    $related = get_related_games($seed_id, $uid, 8);

    if (count($related) < 4 && count($purchased_ids) > 1) {
        foreach (array_slice($purchased_ids, 1) as $gid) {
            $extra = get_related_games($gid, $uid, 4);
            foreach ($extra as $g) {
                $already = false;
                foreach ($related as $r) {
                    if ($r['id'] == $g['id']) {
                        $already = true;
                        break;
                    }
                }
                if (!$already && !in_array($g['id'], $purchased_ids)) {
                    $related[] = $g;
                }
                if (count($related) >= 4) break 2;
            }
        }
    }

    $final_related = [];
    foreach ($related as $g) {
        if (!in_array($g['id'], $purchased_ids)) {
            $final_related[] = $g;
        }
        if (count($final_related) >= 4) break;
    }
    $related = $final_related;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Confirmed | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220;
      --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
      --text-primary: #ffffff; --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
      --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease;
      --success: #22c55e;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); line-height: 1.5; min-height: 100vh; }
    a { text-decoration: none; color: inherit; transition: var(--transition); }
    .btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
    .btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
    .btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
    .btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
    .btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }

    .navbar { background: var(--bg-nav); border-bottom: 1px solid var(--border); padding: 0.85rem 0; position: sticky; top: 0; z-index: 1000; }
    .nav-container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; }
    .logo { display: flex; align-items: center; gap: 0.6rem; font-weight: 700; font-size: 1.35rem; }
    .logo-icon { width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
    .nav-links { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
    .nav-links a { color: var(--text-secondary); font-size: 0.95rem; font-weight: 500; }
    .nav-links a:hover, .nav-links a.active { color: var(--accent-cyan); }
    .nav-actions { display: flex; align-items: center; gap: 0.75rem; }
    .nav-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--bg-card); display: flex; align-items: center; justify-content: center; color: var(--text-secondary); position: relative; }
    .nav-icon:hover { background: var(--bg-card-hover); color: var(--accent-cyan); }
    .badge { position: absolute; top: -4px; right: -4px; background: var(--accent-pink); color: white; font-size: 0.65rem; font-weight: 700; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
    .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink)); display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem; }

    .container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
    .page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
    .section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }

    .success-box {
      background: linear-gradient(135deg, rgba(34,197,94,0.12), rgba(0,229,255,0.08));
      border: 1px solid rgba(34,197,94,0.35);
      border-radius: var(--radius);
      padding: 2.5rem 2rem;
      text-align: center;
      margin-bottom: 2.5rem;
    }
    .success-box .icon {
      width: 80px; height: 80px;
      background: var(--success);
      border-radius: 50%;
      display: flex; align-items: center; justify-content: center;
      font-size: 2.2rem; color: white;
      margin: 0 auto 1.25rem;
    }
    .success-box h1 { font-size: 1.8rem; margin-bottom: 0.5rem; }
    .success-box p { color: var(--text-secondary); margin-bottom: 0.4rem; }
    .txn-id { font-family: monospace; background: var(--bg-dark); padding: 0.35rem 0.8rem; border-radius: 6px; color: var(--accent-cyan); font-size: 0.95rem; }

    .grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
      gap: 1.25rem;
    }
    .game-card {
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      overflow: hidden;
      transition: var(--transition);
      display: flex;
      flex-direction: column;
    }
    .game-card:hover {
      transform: translateY(-5px);
      border-color: var(--accent-cyan);
      box-shadow: 0 10px 25px rgba(0,229,255,0.12);
    }
    .game-cover {
      height: 180px;
      background: #0f1424;
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
    }
    .game-cover img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }
    .game-body { padding: 1rem; flex: 1; display: flex; flex-direction: column; }
    .game-body h3 { font-size: 1rem; margin-bottom: 0.3rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .game-meta { color: var(--text-muted); font-size: 0.8rem; margin-bottom: 0.5rem; }
    .game-price { color: var(--accent-cyan); font-weight: 700; }
    .game-actions { margin-top: auto; padding-top: 0.6rem; }

    .footer { border-top: 1px solid var(--border); padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.9rem; }
    .text-muted { color: var(--text-muted); }
    .text-cyan { color: var(--accent-cyan); }
    .mt-3 { margin-top: 1.5rem; }
    .mt-4 { margin-top: 2.5rem; }
    .mb-3 { margin-bottom: 1.5rem; }
    .flex-between { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; }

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
      <div class="logo-icon">🎮</div> GamePoint
    </a>
    <div class="nav-links">
      <?php if ($_role === 'admin'): ?>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="admin-games.php">Games</a>
        <a href="admin-users.php">Users</a>
        <a href="admin-orders.php">Orders</a>
        <a href="index.php">Store</a>
      <?php elseif ($_role === 'developer'): ?>
        <a href="dev-dashboard.php">Dashboard</a>
        <a href="dev-add-game.php">Add Game</a>
        <a href="dev-manage-games.php">My Games</a>
        <a href="index.php">Store</a>
        <a href="library.php">Library</a>
      <?php else: ?>
        <a href="index.php">Home</a>
        <a href="games.php">Games</a>
        <a href="library.php">Library</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="orders.php">Orders</a>
        <a href="profile.php">Profile</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($_u): ?>
        <a href="cart.php" class="nav-icon" title="Cart">
          <i class="fas fa-shopping-cart"></i>
          <?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?>
        </a>
        <a href="wishlist.php" class="nav-icon" title="Wishlist"><i class="fas fa-heart"></i></a>
        <a href="profile.php" class="user-avatar" title="<?= e($_u['name']) ?>"><?= e(initials($_u['name'])) ?></a>
        <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container page">

  <!-- Success Message -->
  <div class="success-box">
    <div class="icon"><i class="fas fa-check"></i></div>
    <h1>Payment Successful!</h1>
    <p><?= $added_message ?></p>
    <p class="mt-3">Transaction ID: <span class="txn-id"><?= e($txn) ?></span></p>
    <p>Amount Paid: <strong class="text-cyan">Rs. <?= number_format($payment['amount'], 2) ?></strong></p>
  </div>

  <!-- ========== YOU MAY LIKE ========== -->
  <?php if (!empty($related)): ?>
    <div class="mt-4">
      <h2 class="section-title" style="font-size:1.3rem;">
        <i class="fas fa-heart"></i> Games You May Like
      </h2>
      <p class="text-muted mb-3">Based on the games you just purchased</p>

      <div class="grid">
        <?php foreach ($related as $g): ?>
          <?php
            if (function_exists('render_game_card')) {
                render_game_card($g, $user);
            } else {
                $price_info = get_game_price($g['price'], $g['id']);
          ?>
            <div class="game-card">
              <div class="game-cover">
                <?php if (!empty($g['cover'])): ?>
                  <img src="<?= e($g['cover']) ?>" alt="<?= e($g['name']) ?>">
                <?php else: ?>
                  <i class="fas fa-gamepad" style="font-size:2.5rem;color:var(--text-muted)"></i>
                <?php endif; ?>
              </div>
              <div class="game-body">
                <h3><?= e($g['name']) ?></h3>
                <div class="game-meta"><?= e($g['category'] ?? '') ?></div>
                <div class="game-price">
                  <?= $price_info['final'] == 0 ? 'FREE' : 'Rs. ' . number_format($price_info['final'], 2) ?>
                </div>
                <div class="game-actions">
                  <a href="game.php?id=<?= $g['id'] ?>" class="btn btn-primary btn-sm">View</a>
                </div>
              </div>
            </div>
          <?php } ?>
        <?php endforeach; ?>
      </div>
    </div>
  <?php endif; ?>

  <div class="flex-between mt-4">
    <a href="library.php" class="btn btn-primary btn-lg">
      <i class="fas fa-book"></i> Go to My Library
    </a>
    <a href="games.php" class="btn btn-secondary btn-lg">Continue Shopping</a>
  </div>

</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint</footer>
</body>
</html>