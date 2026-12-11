<?php
include "config.php";
if (current_user()) { redirect_by_role(); }

$error = "";
$old_email = '';

if (isset($_POST['login'])) {
    $email    = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $old_email = $email;

    if ($email === '' || $password === '') {
        $error = "Email and password are required.";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res && $res->num_rows > 0) {
            $u = $res->fetch_assoc();

            // Support both hashed (new) and plain-text (old) passwords during transition
            $valid = false;
            if (password_verify($password, $u['password'])) {
                $valid = true;
            } elseif ($u['password'] === $password) {
                // Legacy plain-text match — re-hash and update
                $valid = true;
                $new_hash = password_hash($password, PASSWORD_DEFAULT);
                $upd = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
                $upd->bind_param("si", $new_hash, $u['id']);
                $upd->execute();
                $upd->close();
            }

            if ($valid) {
                $_SESSION['user_id'] = $u['id'];
                $_SESSION['name']    = $u['name'];
                $_SESSION['role']    = $u['role'];
                $_SESSION['admin']   = $u['admin'];
                redirect_by_role();
            } else {
                $error = "Wrong password.";
            }
        } else {
            $error = "Email not found.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login | GamePoint</title>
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
  --warning: #f59e0b;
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
  width: 36px; height: 36px;
  background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple));
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  font-size: 1.1rem;
}
.nav-links { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
.nav-links a { color: var(--text-secondary); font-size: 0.95rem; font-weight: 500; }
.nav-links a:hover, .nav-links a.active { color: var(--accent-cyan); }
.nav-actions { display: flex; align-items: center; gap: 0.75rem; }
.nav-icon {
  width: 40px; height: 40px; border-radius: 10px;
  background: var(--bg-card); display: flex; align-items: center; justify-content: center;
  color: var(--text-secondary); position: relative;
}
.nav-icon:hover { background: var(--bg-card-hover); color: var(--accent-cyan); }
.badge {
  position: absolute; top: -4px; right: -4px;
  background: var(--accent-pink); color: white;
  font-size: 0.65rem; font-weight: 700;
  width: 18px; height: 18px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
}
.user-avatar {
  width: 40px; height: 40px; border-radius: 50%;
  background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink));
  display: flex; align-items: center; justify-content: center;
  font-weight: 600; font-size: 0.9rem;
}

.btn {
  display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem;
  padding: 0.7rem 1.4rem; border-radius: var(--radius-sm);
  font-weight: 600; font-size: 0.95rem;
}
.btn-primary {
  background: linear-gradient(135deg, var(--accent-cyan), #00b8d4);
  color: #0a0e1a;
}
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary {
  background: var(--bg-card); color: var(--text-primary);
  border: 1px solid var(--border);
}
.btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }
.btn-block { width: 100%; }

.auth-wrapper {
  min-height: calc(100vh - 80px);
  display: flex; align-items: center; justify-content: center;
  padding: 2rem 1rem;
}
.auth-box {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 2.5rem;
  width: 100%;
  max-width: 420px;
}
.auth-box h1 { text-align: center; margin-bottom: 0.5rem; font-size: 1.6rem; }
.auth-box .subtitle { text-align: center; color: var(--text-secondary); margin-bottom: 1.75rem; font-size: 0.95rem; }

.form-group { margin-bottom: 1.1rem; }
.form-group label { display: block; margin-bottom: 0.4rem; color: var(--text-secondary); font-size: 0.9rem; font-weight: 500; }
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
.form-control:focus { outline: none; border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0,229,255,0.15); }

/* Password field with eye toggle */
.password-wrapper {
  position: relative;
}
.password-wrapper .form-control {
  padding-right: 2.8rem;
}
.password-toggle {
  position: absolute;
  right: 0.85rem;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  color: var(--text-muted);
  cursor: pointer;
  padding: 0.25rem;
  font-size: 1rem;
  line-height: 1;
  transition: color 0.2s ease;
}
.password-toggle:hover {
  color: var(--accent-cyan);
}

.alert {
  padding: 0.85rem 1.1rem;
  border-radius: var(--radius-sm);
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}
.alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); }
.alert-success { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }

.text-center { text-align: center; }
.text-secondary { color: var(--text-secondary); }
.text-cyan { color: var(--accent-cyan); }
.mt-3 { margin-top: 1.5rem; }

@media (max-width: 768px) {
  .nav-links { display: none; }
}
  </style>
</head>
<body>
<?php
$_u = current_user();
$_role = user_role();
$_cc = cart_count();
$_page = basename($_SERVER['PHP_SELF']);
?>
<nav class="navbar">
  <div class="nav-container">
    <a href="<?= $_u ? role_home() : 'index.php' ?>" class="logo">
      <div class="logo-icon">🎮</div>
      GamePoint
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

<div class="auth-wrapper">
  <div class="auth-box">
    <h1>Welcome Back</h1>
    <p class="subtitle">Login to continue gaming</p>

    <?php if ($error): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (isset($_GET['registered'])): ?>
      <div class="alert alert-success">Account created! Please login.</div>
    <?php endif; ?>

    <form method="POST" id="loginForm" novalidate>
      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" id="email" class="form-control"
               placeholder="you@example.com"
               value="<?= htmlspecialchars($old_email) ?>" required>
      </div>

      <div class="form-group">
        <label>Password</label>
        <div class="password-wrapper">
          <input type="password" name="password" id="password" class="form-control"
                 placeholder="••••••••" required>
          <button type="button" class="password-toggle" id="togglePassword" aria-label="Show password">
            <i class="fas fa-eye" id="toggleIcon"></i>
          </button>
        </div>
      </div>

      <button type="submit" name="login" class="btn btn-primary btn-block btn-lg">Login</button>
    </form>

    <p class="text-center mt-3 text-secondary">
      No account? <a href="register.php" class="text-cyan">Register</a>
    </p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.getElementById('togglePassword');
  const passwordInput = document.getElementById('password');
  const toggleIcon = document.getElementById('toggleIcon');

  if (toggleBtn && passwordInput && toggleIcon) {
    toggleBtn.addEventListener('click', function () {
      const isPassword = passwordInput.type === 'password';
      passwordInput.type = isPassword ? 'text' : 'password';
      toggleIcon.classList.toggle('fa-eye', !isPassword);
      toggleIcon.classList.toggle('fa-eye-slash', isPassword);
      toggleBtn.setAttribute('aria-label', isPassword ? 'Hide password' : 'Show password');
    });
  }
});
</script>
</body>
</html>