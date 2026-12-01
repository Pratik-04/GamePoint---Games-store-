<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Order Confirmed | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-card-hover:#1a2038;--bg-nav:#0d1220;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--success:#10b981;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1.75rem}.nav-links a{color:var(--text-secondary);font-size:.95rem;font-weight:500}.nav-links a:hover{color:var(--accent-cyan)}.nav-actions{display:flex;align-items:center;gap:.85rem}.nav-icon{width:40px;height:40px;border-radius:10px;background:var(--bg-card);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);position:relative}.badge{position:absolute;top:-4px;right:-4px;background:var(--accent-pink);color:#fff;font-size:.65rem;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}.btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}.btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,229,255,.35)}.btn-secondary{background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border)}.btn-lg{padding:.9rem 1.8rem;font-size:1.05rem}
    .container{max-width:1280px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}
    .success-box{text-align:center;max-width:480px;margin:3rem auto;background:var(--bg-card);border-radius:var(--radius);padding:3rem 2rem;border:1px solid var(--border)}.success-icon{width:80px;height:80px;background:rgba(16,185,129,.15);border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1.5rem;font-size:2.5rem;color:var(--success)}.success-box h2{margin-bottom:.5rem}.success-box p{color:var(--text-secondary);margin-bottom:1.75rem}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
  </style>
</head>
<body>
  <nav class="navbar"><div class="nav-container">
    <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
    <div class="nav-links" id="navLinks"><a href="index.php">Home</a><a href="games.php">Games</a><a href="library.php">My Library</a><a href="wishlist.php">Wishlist</a><a href="cart.php">Cart</a><a href="profile.php">Profile</a></div>
    <div class="nav-actions"><a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i><span class="badge">3</span></a><a href="wishlist.php" class="nav-icon"><i class="fas fa-heart"></i></a><a href="profile.php" class="user-avatar">PT</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="success-box">
      <div class="success-icon"><i class="fas fa-check"></i></div>
      <h2>Order Confirmed!</h2>
      <p>Your order has been placed successfully. You can now download your games from My Library.</p>
      <p style="color:var(--accent-cyan);font-weight:600;margin-bottom:1.5rem">Order #GP-2026-8491 • Rs 4,997</p>
      <a href="library.php" class="btn btn-primary btn-lg"><i class="fas fa-download"></i> Go to My Library</a><br><br>
      <a href="index.php" class="btn btn-secondary">Back to Home</a>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}});</script>
</body>
</html>