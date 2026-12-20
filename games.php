<?php
include "config.php";
$user = current_user();

// ---------- Add to Cart ----------
if (isset($_GET['add']) && $user) {
    $gid = (int)$_GET['add'];
    $uid = (int)$user['id'];

    // Already in library → redirect to library
    if (is_in_library($uid, $gid)) {
        header("Location: library.php");
        exit();
    }

    $conn->query("INSERT IGNORE INTO cart (user_id, game_id) VALUES ($uid, $gid)");
    header("Location: cart.php");
    exit();
}

// ---------- Add to Wishlist ----------
if (isset($_GET['wish']) && $user) {
    $gid = (int)$_GET['wish'];
    $uid = (int)$user['id'];
    $conn->query("INSERT IGNORE INTO wishlist (user_id, game_id) VALUES ($uid, $gid)");
    header("Location: wishlist.php");
    exit();
}

// ---------- Filters ----------
$cat = isset($_GET['cat']) ? $conn->real_escape_string(trim($_GET['cat'])) : '';
$q   = isset($_GET['q'])   ? $conn->real_escape_string(trim($_GET['q']))   : '';

// Build games query — ONLY approved games
$sql = "SELECT * FROM games WHERE status = 'approved'";

// Filter by category
if ($cat !== '') {
    $sql .= " AND FIND_IN_SET('$cat', REPLACE(category, ' ', ''))";
}

if ($q !== '') {
    $sql .= " AND (name LIKE '%$q%' OR description LIKE '%$q%')";
}

$sql .= " ORDER BY id DESC";
$games = $conn->query($sql);

// ---------- Categories from dedicated table ----------
$cats = $conn->query("SELECT name FROM categories WHERE name IS NOT NULL AND name != '' ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Games | GamePoint</title>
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
    img { max-width: 100%; display: block; }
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
      width: 36px;
      height: 36px;
      background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple));
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 1.1rem;
    }
    .nav-links {
      display: flex;
      align-items: center;
      gap: 1.5rem;
      flex-wrap: wrap;
    }
    .nav-links a {
      color: var(--text-secondary);
      font-size: 0.95rem;
      font-weight: 500;
    }
    .nav-links a:hover,
    .nav-links a.active { color: var(--accent-cyan); }
    .nav-actions {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      position: relative;
      z-index: 10;
    }
    .nav-icon {
      width: 40px;
      height: 40px;
      border-radius: 10px;
      background: var(--bg-card);
      display: flex;
      align-items: center;
      justify-content: center;
      color: var(--text-secondary);
      position: relative;
    }
    .nav-icon:hover {
      background: var(--bg-card-hover);
      color: var(--accent-cyan);
    }
    .badge {
      position: absolute;
      top: -4px;
      right: -4px;
      background: var(--accent-pink);
      color: white;
      font-size: 0.65rem;
      font-weight: 700;
      width: 18px;
      height: 18px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .user-avatar {
      width: 40px;
      height: 40px;
      border-radius: 50%;
      background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink));
      display: flex;
      align-items: center;
      justify-content: center;
      font-weight: 600;
      font-size: 0.9rem;
    }
    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
      padding: 0.7rem 1.4rem;
      border-radius: var(--radius-sm);
      font-weight: 600;
      font-size: 0.95rem;
    }
    .btn-primary {
      background: linear-gradient(135deg, var(--accent-cyan), #00b8d4);
      color: #0a0e1a;
    }
    .btn-primary:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(0,229,255,0.35);
    }
    .btn-secondary {
      background: var(--bg-card);
      color: var(--text-primary);
      border: 1px solid var(--border);
    }
    .btn-secondary:hover {
      background: var(--bg-card-hover);
      border-color: var(--accent-cyan);
    }
    .btn-danger { background: var(--danger); color: white; }
    .btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
    .container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 1.5rem;
    }
    .page {
      padding: 2rem 0 4rem;
      min-height: calc(100vh - 140px);
    }
    .section-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 1.25rem;
    }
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
    .game-body {
      padding: 1.1rem;
      flex: 1;
      display: flex;
      flex-direction: column;
    }
    .game-body h3 {
      font-size: 1.05rem;
      margin-bottom: 0.35rem;
      white-space: nowrap;
      overflow: hidden;
      text-overflow: ellipsis;
    }
    .game-meta {
      color: var(--text-muted);
      font-size: 0.85rem;
      margin-bottom: 0.6rem;
    }
    .game-price {
      color: var(--accent-cyan);
      font-weight: 700;
      font-size: 1.1rem;
    }
    .game-price.free { color: var(--success); }
    .game-actions {
      display: flex;
      gap: 0.5rem;
      margin-top: auto;
      padding-top: 0.85rem;
      flex-wrap: wrap;
    }
    .price-offer {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      flex-wrap: wrap;
      margin-bottom: 0.3rem;
    }
    .original-price {
      color: var(--text-muted);
      text-decoration: line-through;
      font-size: 0.9rem;
      font-weight: 500;
    }
    .discount-badge {
      background: var(--accent-pink);
      color: white;
      font-size: 0.7rem;
      font-weight: 700;
      padding: 0.15rem 0.45rem;
      border-radius: 999px;
    }
    .form-control {
      width: 100%;
      padding: 0.8rem 1rem;
      background: var(--bg-input);
      border: 1px solid var(--border);
      border-radius: var(--radius-sm);
      color: var(--text-primary);
      font-size: 0.95rem;
      transition: var(--transition);
    }
    .form-control:focus {
      outline: none;
      border-color: var(--accent-cyan);
      box-shadow: 0 0 0 3px rgba(0,229,255,0.15);
    }
    .filters {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-bottom: 1.5rem;
    }
    .chip {
      padding: 0.45rem 1rem;
      background: var(--bg-card);
      border: 1px solid var(--border);
      border-radius: 999px;
      font-size: 0.875rem;
      color: var(--text-secondary);
    }
    .chip:hover,
    .chip.active {
      background: var(--accent-cyan);
      color: #0a0e1a;
      border-color: var(--accent-cyan);
    }
    .footer {
      border-top: 1px solid var(--border);
      padding: 1.5rem;
      text-align: center;
      color: var(--text-muted);
      font-size: 0.9rem;
    }
    .text-muted { color: var(--text-muted); }
    .mb-3 { margin-bottom: 1.5rem; }
    .flex { display: flex; }
    .gap-1 { gap: 0.5rem; }
    @media (max-width: 768px) {
      .nav-links { display: none; }
    }
  </style>
</head>
<body>

<?php
$_u    = current_user();
$_role = user_role();
$_cc   = cart_count();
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
  <h1 class="section-title">All Games</h1>

  <!-- Search -->
  <form method="GET" class="flex gap-1 mb-3" style="max-width:480px" id="searchForm">
    <input type="text" 
           name="q" 
           id="searchInput" 
           class="form-control" 
           placeholder="Search games..." 
           value="<?= e($q) ?>" 
           autocomplete="off">
    <?php if ($cat): ?>
      <input type="hidden" name="cat" value="<?= e($cat) ?>">
    <?php endif; ?>
    <button class="btn btn-primary" type="submit"><i class="fas fa-search"></i></button>
  </form>

  <!-- Category chips -->
  <div class="filters">
    <a href="games.php<?= $q ? '?q='.urlencode($q) : '' ?>" class="chip <?= $cat === '' ? 'active' : '' ?>">All</a>
    <?php if ($cats && $cats->num_rows): while ($c = $cats->fetch_assoc()): ?>
      <a href="games.php?cat=<?= urlencode($c['name']) ?><?= $q ? '&q='.urlencode($q) : '' ?>"
         class="chip <?= $cat === $c['name'] ? 'active' : '' ?>">
        <?= e($c['name']) ?>
      </a>
    <?php endwhile; endif; ?>
  </div>

  <!-- Games Grid -->
  <div class="grid" id="gamesGrid">
    <?php if ($games && $games->num_rows): while ($g = $games->fetch_assoc()): ?>
      <div class="game-card" 
           data-name="<?= e(strtolower($g['name'])) ?>" 
           data-category="<?= e(strtolower($g['category'] ?? '')) ?>"
           data-description="<?= e(strtolower($g['description'] ?? '')) ?>">
        <a href="game-detail.php?id=<?= $g['id'] ?>">
          <div class="game-cover">
            <img src="uploads/<?= e($g['image']) ?>"
                 alt="<?= e($g['name']) ?>"
                 onerror="this.style.display='none'; this.parentElement.innerHTML='🎮';">
          </div>
        </a>
        <div class="game-body">
          <h3><?= e($g['name']) ?></h3>
          <p class="game-meta"><?= e($g['category']) ?></p>
          <?= price_html($g['price'], $g['id']) ?>
          <div class="game-actions">
            <a href="game-detail.php?id=<?= $g['id'] ?>" class="btn btn-primary btn-sm">Details</a>
            <?php if ($user): ?>
              <?php if (is_in_library($user['id'], $g['id'])): ?>
                <span class="btn btn-secondary btn-sm" style="opacity:0.7;cursor:default;">In Library</span>
              <?php else: ?>
                <a href="games.php?add=<?= $g['id'] ?>" class="btn btn-secondary btn-sm">+ Cart</a>
                <a href="games.php?wish=<?= $g['id'] ?>" class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></a>
              <?php endif; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    <?php endwhile; else: ?>
      <p class="text-muted" id="noGamesMsg">No games found.</p>
    <?php endif; ?>
  </div>

  <!-- Live search "no results" message -->
  <p class="text-muted" id="liveNoResults" style="display:none; margin-top:1.5rem;">No games match your search.</p>
</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const searchInput   = document.getElementById('searchInput');
  const cards         = document.querySelectorAll('#gamesGrid .game-card');
  const liveNoResults = document.getElementById('liveNoResults');
  const serverNoMsg   = document.getElementById('noGamesMsg');

  if (!searchInput) return;

  searchInput.addEventListener('input', function () {
    const query = this.value.trim().toLowerCase();
    let visibleCount = 0;

    cards.forEach(card => {
      const name        = card.dataset.name || '';
      const category    = card.dataset.category || '';
      const description = card.dataset.description || '';

      const match = name.includes(query) || 
                    category.includes(query) || 
                    description.includes(query);

      card.style.display = match ? '' : 'none';
      if (match) visibleCount++;
    });

    if (liveNoResults) {
      liveNoResults.style.display = (visibleCount === 0 && query !== '') ? 'block' : 'none';
    }

    if (serverNoMsg) {
      serverNoMsg.style.display = (query !== '') ? 'none' : '';
    }
  });
});
</script>

</body>
</html>