<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Payment | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-card-hover:#1a2038;--bg-nav:#0d1220;--bg-input:#0f1424;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}a{text-decoration:none;color:inherit;transition:var(--transition)}button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}
    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}.nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}.logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}.logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}.nav-links{display:flex;align-items:center;gap:1.75rem}.nav-links a{color:var(--text-secondary);font-size:.95rem;font-weight:500}.nav-links a:hover,.nav-links a.active{color:var(--accent-cyan)}.nav-actions{display:flex;align-items:center;gap:.85rem}.nav-icon{width:40px;height:40px;border-radius:10px;background:var(--bg-card);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);position:relative}.nav-icon:hover{background:var(--bg-card-hover);color:var(--accent-cyan)}.badge{position:absolute;top:-4px;right:-4px;background:var(--accent-pink);color:#fff;font-size:.65rem;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center}.user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}.mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}
    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}.btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}.btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,229,255,.35)}.btn-secondary{background:var(--bg-card);color:var(--text-primary);border:1px solid var(--border)}.btn-block{width:100%}.btn-lg{padding:.9rem 1.8rem;font-size:1.05rem}
    .container{max-width:1280px;margin:0 auto;padding:0 1.5rem}.page{padding:2rem 0 4rem;min-height:calc(100vh - 140px)}.section-title{font-size:1.5rem;font-weight:700;margin-bottom:1.25rem}
    .cart-layout{display:grid;grid-template-columns:1fr 340px;gap:2rem}
    .form-card{background:var(--bg-card);border-radius:var(--radius);padding:2rem;border:1px solid var(--border)}.form-group{margin-bottom:1.15rem}.form-group label{display:block;margin-bottom:.4rem;font-size:.875rem;color:var(--text-secondary);font-weight:500}.form-group input{width:100%;background:var(--bg-input);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;color:var(--text-primary);font-size:.95rem}.form-group input:focus{outline:none;border-color:var(--accent-cyan);box-shadow:0 0 0 3px rgba(0,229,255,.15)}.form-row{display:grid;grid-template-columns:1fr 1fr;gap:1rem}
    .order-summary{background:var(--bg-card);border-radius:var(--radius);padding:1.5rem;border:1px solid var(--border);height:fit-content;position:sticky;top:90px}.order-summary h3{margin-bottom:1.25rem;font-size:1.15rem}.summary-row{display:flex;justify-content:space-between;margin-bottom:.75rem;color:var(--text-secondary);font-size:.95rem}.summary-row.total{border-top:1px solid var(--border);padding-top:.85rem;margin-top:.5rem;font-size:1.15rem;font-weight:700;color:var(--text-primary)}.summary-row.total span:last-child{color:var(--accent-cyan)}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}.footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}.footer-links{display:flex;gap:1.5rem}.footer-links a:hover{color:var(--accent-cyan)}
    @media(max-width:992px){.cart-layout{grid-template-columns:1fr}.order-summary{position:static}}
    @media(max-width:768px){.nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}.nav-links.open{display:flex}.mobile-toggle{display:block}.form-row{grid-template-columns:1fr}.footer-content{flex-direction:column;gap:1rem;text-align:center}}
  </style>
</head>
<body>
  <nav class="navbar"><div class="nav-container">
    <a href="index.php" class="logo"><div class="logo-icon"><i class="fas fa-gamepad"></i></div>GamePoint</a>
    <div class="nav-links" id="navLinks"><a href="index.php">Home</a><a href="games.php">Games</a><a href="library.php">My Library</a><a href="wishlist.php">Wishlist</a><a href="cart.php">Cart</a><a href="profile.php">Profile</a></div>
    <div class="nav-actions"><a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i><span class="badge">3</span></a><a href="wishlist.php" class="nav-icon"><i class="fas fa-heart"></i></a><a href="profile.php" class="user-avatar">PT</a><button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button></div>
  </div></nav>
  <main class="page"><div class="container">
    <div class="section-title"><h2>Payment</h2></div>
    <div class="cart-layout">
      <div class="form-card">
        <h2 style="margin-bottom:1.5rem;font-size:1.3rem">Payment Method</h2>
        <div class="form-group"><label>Card Number</label><input type="text" placeholder="ACCT-000035"></div>
        <div class="form-row"><div class="form-group"><label>Expiry Date</label><input type="text" placeholder="MM/YY"></div><div class="form-group"><label>CVV</label><input type="text" placeholder="123"></div></div>
        <div class="form-group"><label>Cardholder Name</label><input type="text" placeholder="Name on card"></div>
        <div class="form-group"><label>Billing Email</label><input type="email" placeholder="you@example.com"></div>
        <a href="order-confirmed.php" class="btn btn-primary btn-block btn-lg" style="margin-top:1rem">Pay Rs 4,997</a>
      </div>
      <div class="order-summary">
        <h3>Order Summary</h3>
        <div class="summary-row"><span>Neon Racer X</span><span>Rs 1,499</span></div>
        <div class="summary-row"><span>Cyber Siege</span><span>Rs 1,899</span></div>
        <div class="summary-row"><span>Dragon's Ascent</span><span>Rs 1,599</span></div>
        <div class="summary-row total"><span>Total</span><span>Rs 4,997</span></div>
      </div>
    </div>
  </div></main>
  <footer class="footer"><div class="footer-content"><p>&copy; 2026 GamePoint. All rights reserved.</p><div class="footer-links"><a href="#">Terms</a><a href="#">Privacy</a><a href="#">Support</a></div></div></footer>
  <script>document.addEventListener('DOMContentLoaded',()=>{const t=document.getElementById('mobileToggle'),n=document.getElementById('navLinks');if(t&&n){t.addEventListener('click',()=>{n.classList.toggle('open');t.querySelector('i').classList.toggle('fa-bars');t.querySelector('i').classList.toggle('fa-times')})}});</script>
</body>
</html>