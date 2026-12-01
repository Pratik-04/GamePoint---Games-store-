<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Neon Racer X | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root {
      --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220;
      --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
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
    .container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
    .page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
    .game-detail { display: grid; grid-template-columns: 1fr 340px; gap: 2rem; }
    .detail-main { background: var(--bg-card); border-radius: var(--radius); overflow: hidden; border: 1px solid var(--border); }
    .detail-banner { height: 280px; background: linear-gradient(135deg, #0f172a, #1e3a5f, #0ea5e9); display: flex; align-items: center; justify-content: center; font-size: 5rem; }
    .detail-content { padding: 1.75rem; }
    .detail-content h1 { font-size: 1.9rem; margin-bottom: 0.5rem; }
    .detail-meta { display: flex; gap: 1rem; color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.25rem; }
    .detail-desc { color: var(--text-secondary); line-height: 1.7; margin-bottom: 1.5rem; }
    .screenshots { display: grid; grid-template-columns: repeat(4, 1fr); gap: 0.75rem; }
    .screenshot { height: 80px; border-radius: 8px; }
    .detail-sidebar { display: flex; flex-direction: column; gap: 1.25rem; }
    .price-card { background: var(--bg-card); border-radius: var(--radius); padding: 1.5rem; border: 1px solid var(--border); }
    .price-card .price { font-size: 2rem; font-weight: 800; color: var(--accent-cyan); margin-bottom: 1rem; }
    .price-card .btn { width: 100%; margin-bottom: 0.6rem; }
    .system-req { background: var(--bg-card); border-radius: var(--radius); padding: 1.5rem; border: 1px solid var(--border); }
    .system-req h3 { font-size: 1rem; margin-bottom: 1rem; color: var(--text-secondary); }
    .system-req ul li { font-size: 0.875rem; color: var(--text-muted); margin-bottom: 0.4rem; display: flex; justify-content: space-between; }
    .footer { background: var(--bg-nav); border-top: 1px solid var(--border); padding: 1.5rem 0; }
    .footer-content { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; display: flex; justify-content: space-between; align-items: center; color: var(--text-muted); font-size: 0.875rem; }
    .footer-links { display: flex; gap: 1.5rem; }
    .footer-links a:hover { color: var(--accent-cyan); }
    @media (max-width: 992px) { .game-detail { grid-template-columns: 1fr; } .screenshots { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 768px) {
      .nav-links { display: none; position: absolute; top: 100%; left: 0; right: 0; background: var(--bg-nav); flex-direction: column; padding: 1rem; border-bottom: 1px solid var(--border); gap: 0.5rem; }
      .nav-links.open { display: flex; }
      .mobile-toggle { display: block; }
      .footer-content { flex-direction: column; gap: 1rem; text-align: center; }
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="nav-container">
      <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
      <div class="nav-links" id="navLinks">
        <a href="index.php">Home</a><a href="games.php">Games</a><a href="library.php">My Library</a>
        <a href="wishlist.php">Wishlist</a><a href="cart.php">Cart</a><a href="profile.php">Profile</a>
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
      <div class="game-detail">
        <div class="detail-main">
          <div class="detail-banner">🏎️</div>
          <div class="detail-content">
            <h1>Neon Racer X</h1>
            <div class="detail-meta">
              <span><i class="fas fa-tag"></i> Racing</span>
              <span><i class="fas fa-star"></i> 4.8</span>
              <span><i class="fas fa-download"></i> 12.4k downloads</span>
            </div>
            <p class="detail-desc">Experience the ultimate futuristic racing experience. Neon Racer X brings high-speed action, stunning neon cityscapes, and intense multiplayer competition. Customize your ride, climb the ranks, and become the champion of the neon underworld.</p>
            <h3 style="margin-bottom:0.75rem;font-size:1.1rem;">Screenshots</h3>
            <div class="screenshots">
              <div class="screenshot" style="background:linear-gradient(135deg,#0f172a,#1e3a5f);"></div>
              <div class="screenshot" style="background:linear-gradient(135deg,#1e1b4b,#312e81);"></div>
              <div class="screenshot" style="background:linear-gradient(135deg,#0c4a6e,#0369a1);"></div>
              <div class="screenshot" style="background:linear-gradient(135deg,#164e63,#0e7490);"></div>
            </div>
          </div>
        </div>
        <div class="detail-sidebar">
          <div class="price-card">
            <div class="price">Rs 1,499</div>
            <a href="cart.php" class="btn btn-primary"><i class="fas fa-shopping-cart"></i> Add to Cart</a>
            <a href="wishlist.php" class="btn btn-secondary"><i class="fas fa-heart"></i> Add to Wishlist</a>
          </div>
          <div class="system-req">
            <h3>System Requirements</h3>
            <ul>
              <li><span>OS</span><span>Windows 10/11</span></li>
              <li><span>Processor</span><span>Intel i5 / Ryzen 5</span></li>
              <li><span>Memory</span><span>8 GB RAM</span></li>
              <li><span>Graphics</span><span>GTX 1060 / RX 580</span></li>
              <li><span>Storage</span><span>25 GB</span></li>
            </ul>
          </div>
        </div>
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
    });
  </script>
</body>
</html>