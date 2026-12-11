<?php
include "config.php";
$user = current_user();
$games = $conn->query("SELECT * FROM games ORDER BY id DESC LIMIT 8");
?><!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Home | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220; --bg-input: #0f1424;
  --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
  --text-primary: #ffffff; --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
  --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease;
  --success: #22c55e; --danger: #ef4444; --warning: #f59e0b;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; background: var(--bg-dark); color: var(--text-primary); line-height: 1.5; min-height: 100vh; }
a { text-decoration: none; color: inherit; transition: var(--transition); }
button, .btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); }
img { max-width: 100%; display: block; }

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

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
.btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
.btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
.btn-danger { background: var(--danger); color: white; }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }

.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }

.grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
  gap: 1.5rem;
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
  transform: translateY(-6px);
  border-color: var(--accent-cyan);
  box-shadow: 0 12px 30px rgba(0,229,255,0.12);
}

/* ===== COVER - FULL IMAGE VISIBLE + GOOD SIZE ===== */
.game-cover {
  height: 220px;                          /* taller so image looks bigger */
  width: 100%;
  background: #0f1424;
  display: flex;
  align-items: center;
  justify-content: center;
  position: relative;
  overflow: hidden;
  border-radius: var(--radius) var(--radius) 0 0;  /* curved edges */
}

.game-cover img {
  max-width: 100%;
  max-height: 100%;
  width: auto;
  height: auto;
  object-fit: contain;                    /* shows the FULL image */
  display: block;
}
/* ================================================= */

.game-body { padding: 1.1rem; flex: 1; display: flex; flex-direction: column; }
.game-body h3 { font-size: 1.05rem; margin-bottom: 0.35rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.game-meta { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 0.6rem; }
.game-price { color: var(--accent-cyan); font-weight: 700; font-size: 1.1rem; }
.game-price.free { color: var(--success); }
.game-actions { display: flex; gap: 0.5rem; margin-top: auto; padding-top: 0.85rem; flex-wrap: wrap; }

.price-offer { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.3rem; }
.original-price { color: var(--text-muted); text-decoration: line-through; font-size: 0.9rem; font-weight: 500; }
.discount-badge { background: var(--accent-pink); color: white; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 999px; }

.hero { text-align: center; padding: 4.5rem 1.5rem 3.5rem; background: radial-gradient(ellipse at top, rgba(124,58,237,0.15), transparent 60%); }
.hero h1 { font-size: clamp(2rem, 5vw, 3rem); margin-bottom: 1rem; background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple)); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; }
.hero p { color: var(--text-secondary); max-width: 560px; margin: 0 auto 1.75rem; font-size: 1.1rem; }
.hero-actions { display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap; }

.footer { border-top: 1px solid var(--border); padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.9rem; }
.text-muted { color: var(--text-muted); }
.text-cyan { color: var(--accent-cyan); }
.mb-3 { margin-bottom: 1.5rem; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }

@media (max-width: 768px) { .nav-links { display: none; } .hero { padding: 3rem 1rem; } }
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

<section class="hero">
  <h1>Discover. Buy. Play.</h1>
  <p>Your ultimate digital games store. Explore top titles, build your library, and level up your gaming.</p>
  <div class="hero-actions">
    <a href="games.php" class="btn btn-primary btn-lg"><i class="fas fa-gamepad"></i> Explore Games</a>
    <?php if (!$user): ?>
      <a href="register.php" class="btn btn-secondary btn-lg">Join Free</a>
    <?php endif; ?>
  </div>
</section>

<div class="container page">
  <div class="flex-between mb-3">
    <h2 class="section-title" style="margin:0">🔥 Popular Games</h2>
    <a href="games.php" class="text-cyan">View All →</a>
  </div>

  <div class="grid">
    <?php if ($games && $games->num_rows > 0): while ($g = $games->fetch_assoc()): ?>
      <div class="game-card">
        <a href="game-detail.php?id=<?= $g['id'] ?>">
          <div class="game-cover">
            <img src="uploads/<?= e($g['image']) ?>" alt="<?= e($g['name']) ?>"
                 onerror="this.style.display='none'; this.parentElement.innerHTML='🎮';">
          </div>
        </a>
        <div class="game-body">
          <h3><?= e($g['name']) ?></h3>
          <p class="game-meta"><?= e($g['category']) ?></p>
          <?= price_html($g['price'], $g['id']) ?>
          <div class="game-actions">
            <a href="game-detail.php?id=<?= $g['id'] ?>" class="btn btn-primary btn-sm">View</a>
            <?php if ($user): ?>
              <?php if (is_in_library($user['id'], $g['id'])): ?>
                <span class="btn btn-secondary btn-sm" style="opacity:0.7;cursor:default;">In Library</span>
              <?php else: ?>
                <a href="games.php?add=<?= $g['id'] ?>" class="btn btn-secondary btn-sm">+ Cart</a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endwhile; else: ?>
      <p class="text-muted">No games yet. Import database.sql first.</p>
    <?php endif; ?>
  </div>
</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint — 6th Sem Project</footer>
</body>
</html>