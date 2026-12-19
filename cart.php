<?php
include "config.php";
include "algorithm.php";   // needed for recommendations
require_login();
$user = current_user();
$uid  = (int)$user['id'];

if (isset($_GET['remove'])) {
    $cid = (int)$_GET['remove'];
    $conn->query("DELETE FROM cart WHERE id = $cid AND user_id = $uid");
    header("Location: cart.php");
    exit();
}

// Auto-remove games that are already in library
$conn->query("
    DELETE c FROM cart c
    INNER JOIN library l ON c.user_id = l.user_id AND c.game_id = l.game_id
    WHERE c.user_id = $uid
");

$items = $conn->query("
    SELECT c.id AS cart_id, g.* 
    FROM cart c 
    JOIN games g ON c.game_id = g.id 
    WHERE c.user_id = $uid
");

$cart  = [];
$total = 0;
$cart_game_ids = [];

while ($row = $items->fetch_assoc()) {
    $p = get_game_price($row['price'], $row['id']);
    $row['final_price'] = $p['final'];
    $row['has_offer']   = $p['has_offer'];
    $row['original']    = $p['original'];
    $row['discount']    = $p['discount'];
    $cart[] = $row;
    $total += $p['final'];
    $cart_game_ids[] = (int)$row['id'];
}

// ========== YOU MAY LIKE (4 related games) ==========
$related = [];

if (!empty($cart_game_ids)) {
    // Use the first game in cart as main seed (best for series)
    $seed_id = $cart_game_ids[0];

    // Get related games (series + category)
    $related = get_related_games($seed_id, $uid, 8);

    // Also try other games in cart if we need more variety
    if (count($related) < 4 && count($cart_game_ids) > 1) {
        foreach (array_slice($cart_game_ids, 1) as $gid) {
            $extra = get_related_games($gid, $uid, 4);
            foreach ($extra as $g) {
                $already = false;
                foreach ($related as $r) {
                    if ($r['id'] == $g['id']) { $already = true; break; }
                }
                if (!$already && !in_array($g['id'], $cart_game_ids)) {
                    $related[] = $g;
                }
                if (count($related) >= 4) break 2;
            }
        }
    }

    // Final filter: remove anything already in cart and limit to 4
    $final_related = [];
    foreach ($related as $g) {
        if (!in_array($g['id'], $cart_game_ids)) {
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
  <title>Cart | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220;
  --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
  --text-primary: #ffffff; --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
  --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease;
  --success: #22c55e; --danger: #ef4444;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); line-height: 1.5; min-height: 100vh; }
a { text-decoration: none; color: inherit; transition: var(--transition); }
.btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
.btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
.btn-danger { background: var(--danger); color: white; }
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
.card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.5rem; }

.table-wrap { overflow-x: auto; border-radius: var(--radius); border: 1px solid var(--border); }
table { width: 100%; border-collapse: collapse; background: var(--bg-card); }
th, td { padding: 0.95rem 1.1rem; text-align: left; border-bottom: 1px solid var(--border); }
th { background: var(--bg-nav); color: var(--accent-cyan); font-weight: 600; font-size: 0.9rem; }
tr:last-child td { border-bottom: none; }
tr:hover td { background: var(--bg-card-hover); }

.price-offer { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; }
.original-price { color: var(--text-muted); text-decoration: line-through; font-size: 0.9rem; font-weight: 500; }
.discount-badge { background: var(--accent-pink); color: white; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 999px; }
.game-price { color: var(--accent-cyan); font-weight: 700; }

/* Grid for related games */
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
.game-actions { margin-top: auto; padding-top: 0.6rem; }

.footer { border-top: 1px solid var(--border); padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.9rem; }
.text-center { text-align: center; }
.text-muted { color: var(--text-muted); }
.text-cyan { color: var(--accent-cyan); }
.mt-3 { margin-top: 1.5rem; }
.mt-4 { margin-top: 2.5rem; }
.mb-3 { margin-bottom: 1.5rem; }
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
      <div class="logo-icon">🎮</div> GamePoint
    </a>
    <div class="nav-links">
      <?php if ($_role === 'admin'): ?>
        <a href="admin-dashboard.php" class="<?= $_page=='admin-dashboard.php'?'active':'' ?>">Dashboard</a>
        <a href="admin-games.php" class="<?= $_page=='admin-games.php'?'active':'' ?>">Games</a>
        <a href="admin-users.php" class="<?= $_page=='admin-users.php'?'active':'' ?>">Users</a>
        <a href="admin-orders.php" class="<?= $_page=='admin-orders.php'?'active':'' ?>">Orders</a>
        <a href="admin-categories.php" class="<?= $_page=='admin-categories.php'?'active':'' ?>">Categories</a>
        <a href="index.php">Store</a>
      <?php elseif ($_role === 'developer'): ?>
        <a href="dev-dashboard.php" class="<?= $_page=='dev-dashboard.php'?'active':'' ?>">Dashboard</a>
        <a href="dev-add-game.php" class="<?= $_page=='dev-add-game.php'?'active':'' ?>">Add Game</a>
        <a href="dev-manage-games.php" class="<?= $_page=='dev-manage-games.php'?'active':'' ?>">My Games</a>
        <a href="dev-sales.php" class="<?= $_page=='dev-sales.php'?'active':'' ?>">Sales</a>
        <a href="index.php">Store</a>
        <a href="library.php">Library</a>
      <?php elseif ($_role === 'user'): ?>
        <a href="index.php" class="<?= $_page=='index.php'?'active':'' ?>">Home</a>
        <a href="games.php" class="<?= $_page=='games.php'?'active':'' ?>">Games</a>
        <a href="library.php" class="<?= $_page=='library.php'?'active':'' ?>">Library</a>
        <a href="wishlist.php" class="<?= $_page=='wishlist.php'?'active':'' ?>">Wishlist</a>
        <a href="orders.php" class="<?= $_page=='orders.php'?'active':'' ?>">Orders</a>
        <a href="profile.php" class="<?= $_page=='profile.php'?'active':'' ?>">Profile</a>
      <?php else: ?>
        <a href="index.php" class="<?= $_page=='index.php'?'active':'' ?>">Home</a>
        <a href="games.php" class="<?= $_page=='games.php'?'active':'' ?>">Games</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($_u): ?>
        <?php if ($_role === 'user' || $_role === 'developer'): ?>
          <a href="cart.php" class="nav-icon" title="Cart">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?>
          </a>
          <a href="wishlist.php" class="nav-icon" title="Wishlist"><i class="fas fa-heart"></i></a>
        <?php endif; ?>
        <a href="profile.php" class="user-avatar" title="<?= e($_u['name']) ?>"><?= e(initials($_u['name'])) ?></a>
        <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-secondary btn-sm">Login</a>
        <a href="register.php" class="btn btn-primary btn-sm">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container page">
  <h1 class="section-title"><i class="fas fa-shopping-cart"></i> My Cart</h1>

  <?php if (empty($cart)): ?>
    <div class="card text-center" style="padding:3rem">
      <p class="text-muted mb-3">Your cart is empty.</p>
      <a href="games.php" class="btn btn-primary">Browse Games</a>
    </div>
  <?php else: ?>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Game</th>
            <th>Category</th>
            <th>Price</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($cart as $g): ?>
          <tr>
            <td><?= e($g['name']) ?></td>
            <td><?= e($g['category']) ?></td>
            <td>
              <?php if ($g['has_offer']): ?>
                <div class="price-offer">
                  <span class="original-price">Rs. <?= number_format($g['original'], 2) ?></span>
                  <span class="game-price">Rs. <?= number_format($g['final_price'], 2) ?></span>
                  <span class="discount-badge">-<?= $g['discount'] ?>%</span>
                </div>
              <?php else: ?>
                <span class="game-price"><?= $g['final_price']==0 ? 'FREE' : 'Rs. '.number_format($g['final_price'], 2) ?></span>
              <?php endif; ?>
            </td>
            <td>
              <a href="cart.php?remove=<?= $g['cart_id'] ?>" class="btn btn-danger btn-sm">Remove</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="flex-between mt-3">
      <h3>Total: <span class="text-cyan">Rs. <?= number_format($total, 2) ?></span></h3>
      <a href="payment.php" class="btn btn-primary btn-lg">Proceed to Payment</a>
    </div>

    <!-- ========== YOU MAY LIKE ========== -->
    <?php if (!empty($related)): ?>
      <div class="mt-4">
        <h2 class="section-title" style="font-size:1.3rem;">
          <i class="fas fa-heart"></i> You May Like
        </h2>
        <div class="grid">
          <?php foreach ($related as $g): ?>
            <?php
              // Use your existing card renderer if available
              if (function_exists('render_game_card')) {
                  render_game_card($g, $user);
              } else {
                  // Fallback simple card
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
                  <div class="game-meta"><?= e($g['category']) ?></div>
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

  <?php endif; ?>
</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint</footer>
</body>
</html>