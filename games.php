<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>All Games | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220;
      --bg-input: #0f1424; --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
      --text-primary: #ffffff; --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
      --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); line-height: 1.5; min-height: 100vh; }
    a { text-decoration: none; color: inherit; transition: var(--transition); }
    button, .btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); }
    .navbar { background: var(--bg-nav); border-bottom: 1px solid var(--border); padding: 0.85rem 0; position: sticky; top: 0; z-index: 1000; }
    .nav-container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; }
    .logo { display: flex; align-items: center; gap: 0.6rem; font-weight: 700; font-size: 1.35rem; }
    .logo-icon { width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple)); border-radius: 10px; display: flex; align-items: center; justify-content: center; }
    .nav-links { display: flex; align-items: center; gap: 1.75rem; }
    .nav-links a { color: var(--text-secondary); font-size: 0.95rem; font-weight: 500; }
    .nav-links a:hover, .nav-links a.active { color: var(--accent-cyan); }
    .nav-actions { display: flex; align-items: center; gap: 0.85rem; }
    .nav-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--bg-card); display: flex; align-items: center; justify-content: center; color: var(--text-secondary); position: relative; }
    .nav-icon:hover { background: var(--bg-card-hover); color: var(--accent-cyan); }
    .badge { position: absolute; top: -4px; right: -4px; background: var(--accent-pink); color: white; font-size: 0.65rem; font-weight: 700; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
    .user-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink)); display: flex; align-items: center; justify-content: center; font-weight: 600; }
    .mobile-toggle { display: none; background: none; color: var(--text-primary); font-size: 1.5rem; }
    .btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
    .btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
    .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
    .btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
    .btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
    .btn-sm { padding: 0.45rem 0.9rem; font-size: 0.85rem; }
    .container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
    .page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
    .section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
    .filters { display: flex; flex-wrap: wrap; gap: 0.75rem; margin-bottom: 1.75rem; align-items: center; }
    .filter-btn { padding: 0.45rem 1rem; border-radius: 50px; background: var(--bg-card); border: 1px solid var(--border); color: var(--text-secondary); font-size: 0.875rem; font-weight: 500; }
    .filter-btn:hover, .filter-btn.active { background: rgba(0,229,255,0.15); border-color: var(--accent-cyan); color: var(--accent-cyan); }
    .search-box { margin-left: auto; position: relative; }
    .search-box input { background: var(--bg-input); border: 1px solid var(--border); border-radius: 50px; padding: 0.55rem 1rem 0.55rem 2.5rem; color: var(--text-primary); width: 240px; font-size: 0.9rem; }
    .search-box input:focus { outline: none; border-color: var(--accent-cyan); }
    .search-box i { position: absolute; left: 0.9rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); }
    .games-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 1.4rem; }
    .game-card { background: var(--bg-card); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border); transition: var(--transition); }
    .game-card:hover { transform: translateY(-6px); border-color: rgba(0,229,255,0.3); box-shadow: 0 12px 30px rgba(0,0,0,0.5); }
    .game-cover { height: 140px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; }
    .game-cover.neon { background: linear-gradient(135deg, #0f172a, #1e3a5f, #0ea5e9); }
    .game-cover.shadow { background: linear-gradient(135deg, #1a0a2e, #4a1c6b, #7c3aed); }
    .game-cover.cyber { background: linear-gradient(135deg, #0a1a1a, #0d4f4f, #14b8a6); }
    .game-cover.dragon { background: linear-gradient(135deg, #1a0a0a, #7f1d1d, #dc2626); }
    .game-cover.galaxy { background: linear-gradient(135deg, #0c0a1f, #1e1b4b, #6366f1); }
    .game-cover.blade { background: linear-gradient(135deg, #0a0a0a, #1f2937, #64748b); }
    .game-cover.football { background: linear-gradient(135deg, #052e16, #166534, #22c55e); }
    .game-cover.survival { background: linear-gradient(135deg, #1c1917, #44403c, #a8a29e); }
    .game-info { padding: 1rem; }
    .game-title { font-weight: 600; font-size: 0.95rem; margin-bottom: 0.35rem; }
    .game-meta { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.85rem; }
    .game-price { font-weight: 700; color: var(--accent-cyan); }
    .game-genre { font-size: 0.75rem; color: var(--text-muted); background: rgba(148,163,184,0.1); padding: 0.2rem 0.5rem; border-radius: 4px; }
    .game-actions { display: flex; gap: 0.5rem; }
    .game-actions .btn { flex: 1; padding: 0.5rem; font-size: 0.85rem; }
    .footer { background: var(--bg-nav); border-top: 1px solid var(--border); padding: 1.5rem 0; }
    .footer-content { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; display: flex; justify-content: space-between; align-items: center; color: var(--text-muted); font-size: 0.875rem; }
    .footer-links { display: flex; gap: 1.5rem; }
    .footer-links a:hover { color: var(--accent-cyan); }
    @media (max-width: 768px) {
      .nav-links { display: none; position: absolute; top: 100%; left: 0; right: 0; background: var(--bg-nav); flex-direction: column; padding: 1rem; border-bottom: 1px solid var(--border); gap: 0.5rem; }
      .nav-links.open { display: flex; }
      .mobile-toggle { display: block; }
      .search-box { margin-left: 0; width: 100%; }
      .search-box input { width: 100%; }
      .filters { flex-direction: column; align-items: stretch; }
      .games-grid { grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); }
      .footer-content { flex-direction: column; gap: 1rem; text-align: center; }
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="nav-container">
      <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
      <div class="nav-links" id="navLinks">
        <a href="index.php">Home</a>
        <a href="games.php" class="active">Games</a>
        <a href="library.php">My Library</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="cart.php">Cart</a>
        <a href="profile.php">Profile</a>
      </div>
      <div class="nav-actions">
        <a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i><span class="badge">3</span></a>
        <a href="wishlist.php" class="nav-icon"><i class="fas fa-heart"></i></a>
        <a href="profile.php" class="user-avatar">PT</a>
        <button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button>
      </div>
    </div>
  </nav>

  <main class="page">
    <div class="container">
      <div class="section-title"><h2>All Games</h2></div>
      <div class="filters">
        <button class="filter-btn active">All</button>
        <button class="filter-btn">Action</button>
        <button class="filter-btn">RPG</button>
        <button class="filter-btn">Racing</button>
        <button class="filter-btn">Sports</button>
        <button class="filter-btn">Strategy</button>
        <div class="search-box"><i class="fas fa-search"></i><input type="text" placeholder="Search games..."></div>
      </div>
      <div class="games-grid">
        <div class="game-card"><a href="game-detail.php"><div class="game-cover neon">🏎️</div></a><div class="game-info"><div class="game-title">Neon Racer X</div><div class="game-meta"><span class="game-price">Rs 1,499</span><span class="game-genre">Racing</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover shadow">🌑</div></a><div class="game-info"><div class="game-title">Shadow Realm</div><div class="game-meta"><span class="game-price">Rs 1,299</span><span class="game-genre">RPG</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover cyber">🤖</div></a><div class="game-info"><div class="game-title">Cyber Siege</div><div class="game-meta"><span class="game-price">Rs 1,899</span><span class="game-genre">Action</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover dragon">🐉</div></a><div class="game-info"><div class="game-title">Dragon's Ascent</div><div class="game-meta"><span class="game-price">Rs 1,599</span><span class="game-genre">Adventure</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover galaxy">🌌</div></a><div class="game-info"><div class="game-title">Galaxy Wars</div><div class="game-meta"><span class="game-price">Rs 1,199</span><span class="game-genre">Strategy</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover blade">⚔️</div></a><div class="game-info"><div class="game-title">Blade Chronicles</div><div class="game-meta"><span class="game-price">Rs 999</span><span class="game-genre">Action</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover football">⚽</div></a><div class="game-info"><div class="game-title">Football Pro 26</div><div class="game-meta"><span class="game-price">Rs 2,499</span><span class="game-genre">Sports</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
        <div class="game-card"><a href="game-detail.php"><div class="game-cover survival">🏕️</div></a><div class="game-info"><div class="game-title">Survival Island</div><div class="game-meta"><span class="game-price">Rs 1,099</span><span class="game-genre">Survival</span></div><div class="game-actions"><a href="game-detail.php" class="btn btn-primary btn-sm">Buy Now</a><button class="btn btn-secondary btn-sm"><i class="fas fa-heart"></i></button></div></div></div>
      </div>
    </div>
  </main>

  <footer class="footer">
    <div class="footer-content">
      <p>&copy; 2026 GamePoint. All rights reserved.</p>
      <div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div>
    </div>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', () => {
      const toggle = document.getElementById('mobileToggle');
      const navLinks = document.getElementById('navLinks');
      if (toggle && navLinks) {
        toggle.addEventListener('click', () => {
          navLinks.classList.toggle('open');
          toggle.querySelector('i').classList.toggle('fa-bars');
          toggle.querySelector('i').classList.toggle('fa-times');
        });
      }
      document.querySelectorAll('.filter-btn').forEach(btn => {
        btn.addEventListener('click', () => {
          document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
          btn.classList.add('active');
        });
      });
    });
  </script>
</body>
</html>