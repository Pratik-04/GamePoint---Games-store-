<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Sales & Earnings | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-nav:#0d1220;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--success:#10b981;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1.25rem;flex-wrap:wrap}.nav-links a{color:var(--text-secondary);font-size:.9rem;font-weight:500}.nav-links a:hover,.nav-links a.active{color:var(--accent-cyan)}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .container{max-width:1280px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}.section-title{font-size:1.5rem;font-weight:700;margin-bottom:1.25rem}
    .stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1.25rem;margin-bottom:2rem}.stat-card{background:var(--bg-card);border-radius:var(--radius);padding:1.5rem;border:1px solid var(--border)}.stat-card .label{color:var(--text-muted);font-size:.875rem;margin-bottom:.4rem}.stat-card .value{font-size:1.75rem;font-weight:800}.stat-card .value.cyan{color:var(--accent-cyan)}.stat-card .value.purple{color:var(--accent-purple)}.stat-card .value.pink{color:var(--accent-pink)}.stat-card .value.green{color:var(--success)}
    .card{background:var(--bg-card);border-radius:var(--radius);padding:1.75rem;border:1px solid var(--border)}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border)}th{color:var(--text-muted);font-weight:500;font-size:.85rem;text-transform:uppercase}td{font-size:.95rem}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
  </style>
</head>
<body>
  <nav class="navbar"><div class="nav-container">
    <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
    <div class="nav-links" id="navLinks">
      <a href="dev-dashboard.php">Dashboard</a>
      <a href="dev-manage-games.php">Manage Games</a>
      <a href="dev-add-game.php">Add Game</a>
      <a href="dev-sales.php" class="active">Sales & Earnings</a>
      <a href="dev-payout.php">Payouts</a>
      <a href="dev-profile.php">Profile</a>
    </div>
    <div class="nav-actions"><a href="dev-profile.php" class="user-avatar">D</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="section-title"><h2>Sales & Earnings</h2></div>
    <div class="stats-grid">
      <div class="stat-card"><div class="label">Total Revenue</div><div class="value cyan">Rs 4,86,200</div></div>
      <div class="stat-card"><div class="label">This Month</div><div class="value purple">Rs 96,400</div></div>
      <div class="stat-card"><div class="label">Total Sales</div><div class="value pink">2,482</div></div>
      <div class="stat-card"><div class="label">Avg. per Game</div><div class="value green">Rs 40,516</div></div>
    </div>
    <div class="card">
      <h3 style="margin-bottom:1.25rem">Sales by Game</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Game</th><th>Units Sold</th><th>Revenue</th><th>Last Sale</th></tr></thead>
          <tbody>
            <tr><td>Neon Racer X</td><td>842</td><td>Rs 1,26,300</td><td>28 Nov 2026</td></tr>
            <tr><td>Cyber Siege</td><td>621</td><td>Rs 1,17,900</td><td>27 Nov 2026</td></tr>
            <tr><td>Shadow Realm</td><td>410</td><td>Rs 53,200</td><td>25 Nov 2026</td></tr>
            <tr><td>Dragon's Ascent</td><td>189</td><td>Rs 30,200</td><td>20 Nov 2026</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}});</script>
</body>
</html>
