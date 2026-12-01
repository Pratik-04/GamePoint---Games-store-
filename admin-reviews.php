<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reviews & Reports | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-nav:#0d1220;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--success:#10b981;--warning:#f59e0b;--danger:#ef4444;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}.nav-links a{color:var(--text-secondary);font-size:.85rem;font-weight:500}.nav-links a:hover,.nav-links a.active{color:var(--accent-cyan)}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}.btn-sm{padding:.4rem .8rem;font-size:.8rem}.btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}.btn-secondary{background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border)}.btn-danger{background:rgba(239,68,68,.15);color:var(--danger);border:1px solid rgba(239,68,68,.3)}
    .container{max-width:1280px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}.section-title{font-size:1.5rem;font-weight:700;margin-bottom:1.25rem}
    .card{background:var(--bg-card);border-radius:var(--radius);padding:1.75rem;border:1px solid var(--border);margin-bottom:1.5rem}.table-wrap{overflow-x:auto}table{width:100%;border-collapse:collapse}th,td{padding:.9rem 1rem;text-align:left;border-bottom:1px solid var(--border)}th{color:var(--text-muted);font-weight:500;font-size:.85rem;text-transform:uppercase}td{font-size:.95rem}.status{display:inline-block;padding:.25rem .65rem;border-radius:50px;font-size:.8rem;font-weight:600}.status.pending{background:rgba(245,158,11,.15);color:var(--warning)}.status.resolved{background:rgba(16,185,129,.15);color:var(--success)}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
  </style>
</head>
<body>
  <nav class="navbar"><div class="nav-container">
    <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
    <div class="nav-links" id="navLinks">
      <a href="admin-dashboard.php">Dashboard</a>
      <a href="admin-users.php">Users</a>
      <a href="admin-developers.php">Developers</a>
      <a href="admin-games.php">Games</a>
      <a href="admin-orders.php">Orders</a>
      <a href="admin-categories.php">Categories</a>
      <a href="admin-reviews.php" class="active">Reviews</a>
      <a href="admin-settings.php">Settings</a>
    </div>
    <div class="nav-actions"><a href="admin-settings.php" class="user-avatar">AD</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="section-title"><h2>Reviews & Reports</h2></div>
    <div class="card">
      <h3 style="margin-bottom:1.25rem">Recent Reviews</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Game</th><th>User</th><th>Rating</th><th>Review</th><th>Date</th><th>Action</th></tr></thead>
          <tbody>
            <tr><td>Neon Racer X</td><td>Aarav S.</td><td>★★★★★</td><td>Amazing graphics and smooth gameplay!</td><td>28 Nov</td><td><button class="btn btn-sm btn-secondary">View</button></td></tr>
            <tr><td>Cyber Siege</td><td>Priya P.</td><td>★★★★☆</td><td>Great combat system, some bugs.</td><td>27 Nov</td><td><button class="btn btn-sm btn-secondary">View</button></td></tr>
            <tr><td>Shadow Realm</td><td>Rohan M.</td><td>★★★☆☆</td><td>Story is good but too repetitive.</td><td>26 Nov</td><td><button class="btn btn-sm btn-secondary">View</button></td></tr>
          </tbody>
        </table>
      </div>
    </div>
    <div class="card">
      <h3 style="margin-bottom:1.25rem">Reported Content</h3>
      <div class="table-wrap">
        <table>
          <thead><tr><th>Type</th><th>Reported By</th><th>Target</th><th>Reason</th><th>Status</th><th>Action</th></tr></thead>
          <tbody>
            <tr><td>Review</td><td>User#4421</td><td>Spam review on Blade Chronicles</td><td>Spam</td><td><span class="status pending">Pending</span></td><td><button class="btn btn-sm btn-primary">Resolve</button> <button class="btn btn-sm btn-danger">Delete</button></td></tr>
            <tr><td>Game</td><td>User#1892</td><td>Inappropriate content in Survival Island</td><td>Content</td><td><span class="status pending">Pending</span></td><td><button class="btn btn-sm btn-primary">Resolve</button> <button class="btn btn-sm btn-danger">Remove</button></td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}});</script>
</body>
</html>
