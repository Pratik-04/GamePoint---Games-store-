<?php
include "config.php";
include "algorithm.php";

$user   = current_user();
$_role  = user_role();
$_cc    = cart_count();
$_page  = basename($_SERVER['PHP_SELF']);

// Get recommendations + scores (top 5)
$result = hybrid_recommendations($user ? $user['id'] : null, null, 5, true);

$recommended = $result['games'] ?? $result;
$scores      = $result['scores'] ?? [];

// Keep only approved games
$recommended = array_filter($recommended, function($g) {
    return ($g['status'] ?? '') === 'approved';
});
$recommended = array_values($recommended);

// Build name + score list for console
$scoreList = [];
foreach ($recommended as $g) {
    $gid = $g['id'];
    $scoreList[] = [
        'name'  => $g['name'],
        'score' => $scores[$gid] ?? 0
    ];
}

// Sort by score high → low
usort($scoreList, function($a, $b) {
    return $b['score'] <=> $a['score'];
});

// Keep only top 5
$scoreList = array_slice($scoreList, 0, 5);

// Popular / Trending games (only approved)
$popular = get_popular_games(8);
$popular = array_filter($popular, function($g) {
    return ($g['status'] ?? '') === 'approved';
});
$popular = array_values($popular);

// Latest games (only approved)
$latest_stmt = $conn->query("SELECT * FROM games WHERE status = 'approved' ORDER BY id DESC LIMIT 8");
$latest = $latest_stmt ? $latest_stmt->fetch_all(MYSQLI_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>GamePoint — Discover & Play</title>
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
.nav-actions { display: flex; align-items: center; gap: 0.75rem; position: relative; z-index: 10; }
.nav-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--bg-card); display: flex; align-items: center; justify-content: center; color: var(--text-secondary); position: relative; }
.nav-icon:hover { background: var(--bg-card-hover); color: var(--accent-cyan); }
.badge { position: absolute; top: -4px; right: -4px; background: var(--accent-pink); color: white; font-size: 0.65rem; font-weight: 700; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.user-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink)); display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
.btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
.btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }

.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }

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

.game-body { padding: 1.1rem; flex: 1; display: flex; flex-direction: column; }
.game-body h3 { font-size: 1.05rem; margin-bottom: 0.35rem; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.game-meta { color: var(--text-muted); font-size: 0.85rem; margin-bottom: 0.6rem; }
.game-price { color: var(--accent-cyan); font-weight: 700; font-size: 1.1rem; }
.game-price.free { color: var(--success); }
.game-actions { display: flex; gap: 0.5rem; margin-top: auto; padding-top: 0.85rem; flex-wrap: wrap; }

.price-offer { display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.3rem; }
.original-price { color: var(--text-muted); text-decoration: line-through; font-size: 0.9rem; font-weight: 500; }
.discount-badge { background: var(--accent-pink); color: white; font-size: 0.7rem; font-weight: 700; padding: 0.15rem 0.45rem; border-radius: 999px; }

.footer { border-top: 1px solid var(--border); padding: 1.5rem; text-align: center; color: var(--text-muted); font-size: 0.9rem; }
.text-muted { color: var(--text-muted); }
.text-cyan { color: var(--accent-cyan); }
.mb-4 { margin-bottom: 2.5rem; }

.hero {
  background: linear-gradient(135deg, #0d1220 0%, #12172b 50%, #1a1040 100%);
  border: 1px solid var(--border);
  border-radius: 16px;
  padding: 3.5rem 2.5rem;
  margin-bottom: 3rem;
  position: relative;
  overflow: hidden;
}
.hero::before {
  content: '';
  position: absolute;
  top: -50%;
  right: -20%;
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(0,229,255,0.12) 0%, transparent 70%);
  pointer-events: none;
}
.hero-content { position: relative; z-index: 1; max-width: 640px; }
.hero h1 {
  font-size: 2.6rem;
  font-weight: 800;
  line-height: 1.2;
  margin-bottom: 1rem;
  background: linear-gradient(135deg, #fff 30%, var(--accent-cyan));
  -webkit-background-clip: text;
  -webkit-text-fill-color: transparent;
  background-clip: text;
}
.hero p {
  color: var(--text-secondary);
  font-size: 1.15rem;
  margin-bottom: 1.75rem;
  line-height: 1.6;
}
.hero-actions { display: flex; gap: 1rem; flex-wrap: wrap; }

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
  gap: 1rem;
}
.section-header h2 {
  font-size: 1.45rem;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 0.6rem;
}

@media (max-width: 768px) {
  .nav-links { display: none; }
  .hero { padding: 2.2rem 1.5rem; }
  .hero h1 { font-size: 1.9rem; }
}
  </style>
</head>
<body>

<nav class="navbar">
  <div class="nav-container">
    <a href="<?= $user ? role_home() : 'index.php' ?>" class="logo">
      <div class="logo-icon">🎮</div> GamePoint
    </a>
    <div class="nav-links">
      <?php if ($_role === 'admin'): ?>
        <a href="admin-dashboard.php">Dashboard</a>
        <a href="admin-games.php">Games</a>
        <a href="admin-users.php">Users</a>
        <a href="admin-orders.php">Orders</a>
        <a href="admin-categories.php">Categories</a>
        <a href="index.php" class="active">Store</a>
      <?php elseif ($_role === 'developer'): ?>
        <a href="dev-dashboard.php">Dashboard</a>
        <a href="dev-add-game.php">Add Game</a>
        <a href="dev-manage-games.php">My Games</a>
        <a href="dev-sales.php">Sales</a>
        <a href="index.php" class="active">Store</a>
       
      <?php elseif ($_role === 'user'): ?>
        <a href="index.php" class="active">Home</a>
        <a href="games.php">Games</a>
        <a href="library.php">Library</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="orders.php">Orders</a>
        <a href="profile.php">Profile</a>
      <?php else: ?>
        <a href="index.php" class="active">Home</a>
        <a href="games.php">Games</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($user): ?>
        <?php if ($_role === 'user' || $_role === 'developer'): ?>
          <a href="cart.php" class="nav-icon" title="Cart">
            <i class="fas fa-shopping-cart"></i>
            <?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?>
          </a>
          <a href="wishlist.php" class="nav-icon" title="Wishlist">
            <i class="fas fa-heart"></i>
          </a>
        <?php endif; ?>
        <a href="profile.php" class="user-avatar" title="<?= e($user['name']) ?>"><?= e(initials($user['name'])) ?></a>
        <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
      <?php else: ?>
        <a href="login.php" class="btn btn-secondary btn-sm">Login</a>
        <a href="register.php" class="btn btn-primary btn-sm">Register</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container page">

  <section class="hero">
    <div class="hero-content">
      <h1>Discover Your Next Favorite Game</h1>
      <p>
        Explore a wide collection of games and find something you'll love to play.
      </p>
      <div class="hero-actions">
        <a href="games.php" class="btn btn-primary btn-lg">
          <i class="fas fa-gamepad"></i> Browse All Games
        </a>
      </div>
    </div>
  </section>

  <?php if (is_array($recommended) && count($recommended) > 0): ?>
    <div class="section-header">
      <h2>
        <?= $user ? '🎯 Recommended For You' : '🔗 Related Games' ?>
      </h2>
      <a href="games.php" class="text-cyan">View all →</a>
    </div>
    <div class="grid mb-4">
      <?php foreach (array_slice($recommended, 0, 4) as $g): ?>
        <?php render_game_card($g, $user); ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($popular)): ?>
    <div class="section-header">
      <h2>📈 Trending Now</h2>
      <a href="games.php" class="text-cyan">View all →</a>
    </div>
    <div class="grid mb-4">
      <?php foreach (array_slice($popular, 0, 4) as $g): ?>
        <?php render_game_card($g, $user); ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (!empty($latest)): ?>
    <div class="section-header">
      <h2>🆕 New Releases</h2>
      <a href="games.php" class="text-cyan">View all →</a>
    </div>
    <div class="grid mb-4">
      <?php foreach (array_slice($latest, 0, 4) as $g): ?>
        <?php render_game_card($g, $user); ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div style="background: var(--bg-card); border: 1px solid var(--border); border-radius: 16px; padding: 2.5rem; text-align: center; margin-top: 1rem;">
    <h2 style="font-size: 1.6rem; margin-bottom: 0.75rem;">Ready to explore more?</h2>
    <p class="text-muted" style="margin-bottom: 1.5rem; max-width: 500px; margin-left: auto; margin-right: auto;">
      Browse the full catalog and find your next favorite game.
    </p>
    <a href="games.php" class="btn btn-primary btn-lg">
      <i class="fas fa-search"></i> Explore All Games
    </a>
  </div>

</div>

<footer class="footer">
  &copy; <?= date('Y') ?> GamePoint — 6th Sem Project
</footer>

<script>
  const topScores = <?= json_encode($scoreList, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?>;
  console.log("%c🎯 Top 5 Recommended Games (by Similarity Score)", "color: #00e5ff; font-weight: bold; font-size: 14px;");
  console.table(topScores);
  console.log("Higher score = better match");
</script>

</body>
</html>