<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>My Profile | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-card-hover:#1a2038;--bg-nav:#0d1220;--bg-input:#0f1424;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1.75rem}.nav-links a{color:var(--text-secondary);font-size:.95rem;font-weight:500}.nav-links a:hover,.nav-links a.active{color:var(--accent-cyan)}.nav-actions{display:flex;align-items:center;gap:.85rem}.nav-icon{width:40px;height:40px;border-radius:10px;background:var(--bg-card);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);position:relative}.badge{position:absolute;top:-4px;right:-4px;background:var(--accent-pink);color:#fff;font-size:.65rem;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}.btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}.btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,229,255,.35)}.btn-purple{background:linear-gradient(135deg,var(--accent-purple),#6d28d9);color:#fff}
    .container{max-width:1280px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}
    .profile-layout{display:grid;grid-template-columns:280px 1fr;gap:2rem}.profile-sidebar{background:var(--bg-card);border-radius:var(--radius);padding:1.75rem;border:1px solid var(--border);height:fit-content}.profile-avatar{width:80px;height:80px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-size:1.8rem;font-weight:700;margin:0 auto 1rem}.profile-sidebar h3{text-align:center;margin-bottom:.25rem}.profile-sidebar p{text-align:center;color:var(--text-muted);font-size:.875rem;margin-bottom:1.5rem}.profile-menu a{display:block;padding:.7rem 1rem;border-radius:var(--radius-sm);color:var(--text-secondary);margin-bottom:.25rem;font-size:.95rem}.profile-menu a:hover,.profile-menu a.active{background:rgba(0,229,255,.1);color:var(--accent-cyan)}.profile-content{background:var(--bg-card);border-radius:var(--radius);padding:1.75rem;border:1px solid var(--border)}.profile-content h2{margin-bottom:1.5rem;font-size:1.3rem}.form-group{margin-bottom:1.15rem}.form-group label{display:block;margin-bottom:.4rem;font-size:.875rem;color:var(--text-secondary);font-weight:500}.form-group input{width:100%;background:var(--bg-input);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;color:var(--text-primary);font-size:.95rem}.form-group input:focus{outline:none;border-color:var(--accent-cyan)}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}
    @media(max-width:992px){.profile-layout{grid-template-columns:1fr}}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.form-row{grid-template-columns:1fr}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
  </style>
</head>
<body>
  <nav class="navbar"><div class="nav-container">
    <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
    <div class="nav-links" id="navLinks"><a href="index.php">Home</a><a href="games.php">Games</a><a href="library.php">My Library</a><a href="wishlist.php">Wishlist</a><a href="cart.php">Cart</a><a href="profile.php" class="active">Profile</a></div>
    <div class="nav-actions"><a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i><span class="badge">3</span></a><a href="wishlist.php" class="nav-icon"><i class="fas fa-heart"></i></a><a href="profile.php" class="user-avatar">PT</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="profile-layout">
      <div class="profile-sidebar">
        <div class="profile-avatar">PT</div>
        <h3>Prince Thakur</h3>
        <p>prince@email.com</p>
        <div class="profile-menu">
          <a href="profile.php" class="active"><i class="fas fa-user"></i> Profile Info</a>
          <a href="orders.php"><i class="fas fa-box"></i> My Orders</a>
          <a href="library.php"><i class="fas fa-book"></i> My Library</a>
          <a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a>
          <a href="login.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
      </div>
      <div class="profile-content">
        <h2>Profile Information</h2>
        <div class="form-group"><label>Full Name</label><input type="text" value="Prince Thakur"></div>
        <div class="form-group"><label>Email</label><input type="email" value="prince@email.com"></div>
        <div class="form-row"><div class="form-group"><label>Phone</label><input type="text" value="+91 98765 43210"></div><div class="form-group"><label>Country</label><input type="text" value="India"></div></div>
        <button class="btn btn-primary" style="margin-top:.5rem">Save Changes</button>
        <hr style="border-color:var(--border);margin:2rem 0">
        <h2 style="margin-bottom:1rem">Change Password</h2>
        <div class="form-group"><label>Current Password</label><input type="password" placeholder="••••••••"></div>
        <div class="form-group"><label>New Password</label><input type="password" placeholder="••••••••"></div>
        <div class="form-group"><label>Confirm New Password</label><input type="password" placeholder="••••••••"></div>
        <button class="btn btn-purple">Update Password</button>
      </div>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}});</script>
</body>
</html>
