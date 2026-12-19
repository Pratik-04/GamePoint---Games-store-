<?php
include "config.php";
require_login();
$user = current_user();
$uid = (int)$user['id'];
// Include product_key so we can show status if needed
$games = $conn->query("
  SELECT g.*, l.purchased_at, l.product_key
  FROM library l
  JOIN games g ON l.game_id = g.id
  WHERE l.user_id = $uid
  ORDER BY l.purchased_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Library | GamePoint</title>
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
  --warning: #f59e0b;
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
img { max-width: 100%; display: block; }

/* Navbar */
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

/* Buttons */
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
.btn-danger { background: var(--danger); color: white; }
.btn-success { background: var(--success); color: white; }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }
.btn-block { width: 100%; }
.btn:disabled, .btn.disabled {
  opacity: 0.55;
  cursor: not-allowed;
  pointer-events: none;
}

/* Layout */
.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.5rem;
}
.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 1.5rem;
}

/* Game card */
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
  transform: translateY(-6px);
  border-color: var(--accent-cyan);
  box-shadow: 0 12px 30px rgba(0,229,255,0.12);
}

/* ===== COVER - FULL IMAGE + GOOD SIZE ===== */
.game-cover {
  height: 220px;
  width: 100%;
  background: #0f1424;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
  border-radius: var(--radius) var(--radius) 0 0;
}
.game-cover img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;
  display: block;
}
/* ========================================= */

.game-body { padding: 1.1rem; flex: 1; display: flex; flex-direction: column; }
.game-body h3 { font-size: 1.05rem; margin-bottom: 0.35rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.game-meta { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 0.6rem; }
.game-price { color: var(--accent-cyan); font-weight: 700; font-size: 1.1rem; }
.game-price.free { color: var(--success); }
.game-actions { display: flex; gap: 0.5rem; margin-top: auto; padding-top: 0.85rem; flex-wrap: wrap; }

/* Footer */
.footer {
  border-top: 1px solid var(--border);
  padding: 1.5rem;
  text-align: center;
  color: var(--text-muted);
  font-size: 0.9rem;
}

/* Utilities */
.text-center { text-align: center; }
.text-muted { color: var(--text-muted); }
.text-secondary { color: var(--text-secondary); }
.text-cyan { color: var(--accent-cyan); }
.text-success { color: var(--success); }
.text-danger { color: var(--danger); }
.mt-1 { margin-top: 0.5rem; }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.mb-2 { margin-bottom: 1rem; }
.mb-3 { margin-bottom: 1.5rem; }
.flex { display: flex; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }
.gap-1 { gap: 0.5rem; }
.gap-2 { gap: 1rem; }

@media (max-width: 768px) {
  .nav-links { display: none; }
}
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
  <h1 class="section-title"><i class="fas fa-book"></i> My Library</h1>

  <?php if ($games && $games->num_rows): ?>
  <div class="grid">
    <?php while ($g = $games->fetch_assoc()): ?>
      <div class="game-card">
        <div class="game-cover">
          <img src="uploads/<?= e($g['image']) ?>" alt="<?= e($g['name']) ?>"
               onerror="this.style.display='none';this.parentElement.innerHTML='🎮';">
        </div>
        <div class="game-body">
          <h3><?= e($g['name']) ?></h3>
          <p class="game-meta">Purchased <?= date('d M Y', strtotime($g['purchased_at'])) ?></p>
          <?php if (!empty($g['product_key'])): ?>
            <p class="game-meta text-cyan" style="font-size:0.8rem">
              Key: <?= e(substr($g['product_key'], 0, 4) . '••••' . substr($g['product_key'], -4)) ?>
            </p>
          <?php endif; ?>

          <div class="game-actions">
            <?php if (!empty($g['game_folder'])): ?>
              <!-- Personalized install: credentials injected from DB into the ZIP -->
              <a href="download.php?id=<?= (int)$g['id'] ?>"
                 class="btn btn-success btn-sm">
                <i class="fas fa-download"></i> Install
              </a>
            <?php else: ?>
              <button class="btn btn-secondary btn-sm" disabled>
                <i class="fas fa-ban"></i> Not Available
              </button>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endwhile; ?>
  </div>
  <?php else: ?>
    <div class="card text-center" style="padding:3rem">
      <p class="text-muted mb-2">Library is empty.</p>
      <a href="games.php" class="btn btn-primary">Browse Games</a>
    </div>
  <?php endif; ?>
</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint</footer>
</body>
</html>
