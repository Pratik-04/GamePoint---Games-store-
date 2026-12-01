<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Settings | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-nav:#0d1220;--bg-input:#0f1424;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1rem;flex-wrap:wrap}.nav-links a{color:var(--text-secondary);font-size:.85rem;font-weight:500}.nav-links a:hover,.nav-links a.active{color:var(--accent-cyan)}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}.btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}.btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,229,255,.35)}.btn-purple{background:linear-gradient(135deg,var(--accent-purple),#6d28d9);color:#fff}
    .container{max-width:800px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}.section-title{font-size:1.5rem;font-weight:700;margin-bottom:1.25rem}
    .form-card{background:var(--bg-card);border-radius:var(--radius);padding:2rem;border:1px solid var(--border);margin-bottom:1.5rem}.form-card h3{margin-bottom:1.25rem;font-size:1.15rem}.form-group{margin-bottom:1.15rem}.form-group label{display:block;margin-bottom:.4rem;font-size:.875rem;color:var(--text-secondary);font-weight:500}.form-group input,.form-group select{width:100%;background:var(--bg-input);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;color:var(--text-primary);font-size:.95rem}.form-group input:focus,.form-group select:focus{outline:none;border-color:var(--accent-cyan)}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .toggle-row{display:flex;align-items:center;justify-content:space-between;padding:.75rem 0;border-bottom:1px solid var(--border)}.toggle-row:last-child{border-bottom:none}.toggle{width:48px;height:26px;background:var(--border);border-radius:50px;position:relative;cursor:pointer}.toggle.on{background:var(--accent-cyan)}.toggle::after{content:'';position:absolute;width:20px;height:20px;background:#fff;border-radius:50%;top:3px;left:3px;transition:.2s}.toggle.on::after{left:25px}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.form-row{grid-template-columns:1fr}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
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
      <a href="admin-settings.php" class="active">Settings</a>
    </div>
    <div class="nav-actions"><a href="admin-settings.php" class="user-avatar">AD</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="section-title"><h2>Admin Settings</h2></div>
    <div class="form-card">
      <h3>Platform Settings</h3>
      <div class="form-group"><label>Site Name</label><input type="text" value="GamePoint"></div>
      <div class="form-group"><label>Support Email</label><input type="email" value="support@gamepoint.com"></div>
      <div class="form-row">
        <div class="form-group"><label>Currency</label><select><option>INR (Rs)</option><option>USD ($)</option></select></div>
        <div class="form-group"><label>Commission %</label><input type="number" value="15"></div>
      </div>
      <button class="btn btn-primary">Save Settings</button>
    </div>
    <div class="form-card">
      <h3>Permissions</h3>
      <div class="toggle-row"><span>Allow new developer registrations</span><div class="toggle on"></div></div>
      <div class="toggle-row"><span>Require game approval before publish</span><div class="toggle on"></div></div>
      <div class="toggle-row"><span>Enable user reviews</span><div class="toggle on"></div></div>
      <div class="toggle-row"><span>Maintenance mode</span><div class="toggle"></div></div>
    </div>
    <div class="form-card">
      <h3>Admin Profile</h3>
      <div class="form-group"><label>Name</label><input type="text" value="Admin User"></div>
      <div class="form-group"><label>Email</label><input type="email" value="admin@gamepoint.com"></div>
      <div class="form-group"><label>Change Password</label><input type="password" placeholder="New password"></div>
      <button class="btn btn-purple">Update Profile</button>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>
    document.addEventListener('DOMContentLoaded',()=>{
      const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');
      if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}
      document.querySelectorAll('.toggle').forEach(el=>el.addEventListener('click',()=>el.classList.toggle('on')));
    });
  </script>
</body>
</html>
