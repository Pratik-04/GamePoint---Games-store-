<?php
include "config.php";
if (current_user()) { redirect_by_role(); }

$field_errors = [];
$old = ['name'=>'','email'=>'','phone'=>'','address'=>'','role'=>'user'];

if (isset($_POST['register'])) {
    $name             = trim($_POST['name'] ?? '');
    $email            = trim($_POST['email'] ?? '');
    $phone            = trim($_POST['phone'] ?? '');
    $address          = trim($_POST['address'] ?? '');
    $password         = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $role             = in_array($_POST['role'] ?? '', ['user','developer']) ? $_POST['role'] : 'user';
    $old = compact('name','email','phone','address','role');

    // Name validation
    if ($name === '') {
        $field_errors['name'] = "Name is required.";
    } elseif (strlen($name) < 2) {
        $field_errors['name'] = "Name must be at least 2 characters.";
    } elseif (preg_match('/^[0-9]/', $name)) {
        $field_errors['name'] = "Name cannot start with a number.";
    } elseif (!preg_match("/^[a-zA-Z\s.'-]+$/", $name)) {
        $field_errors['name'] = "Name can only contain letters, spaces, and .' -";
    }

    // Email validation
    if ($email === '') {
        $field_errors['email'] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $field_errors['email'] = "Enter a valid email address.";
    }

    // Phone validation - must start with 97 or 98 and be 10 digits
    if ($phone === '') {
        $field_errors['phone'] = "Phone is required.";
    } elseif (!preg_match('/^(97|98)[0-9]{8}$/', $phone)) {
        $field_errors['phone'] = "Phone must start with 97 or 98 and be 10 digits.";
    }

    // Address validation
    if ($address === '') {
        $field_errors['address'] = "Address is required.";
    }

    // Password validation
    if ($password === '') {
        $field_errors['password'] = "Password is required.";
    } elseif (strlen($password) < 6) {
        $field_errors['password'] = "Password must be at least 6 characters.";
    }

    // Confirm password
    if ($confirm_password === '') {
        $field_errors['confirm_password'] = "Confirm your password.";
    } elseif ($password !== $confirm_password) {
        $field_errors['confirm_password'] = "Passwords do not match.";
    }

    // Check for existing email / phone
    if (empty($field_errors)) {
        $chk = $conn->prepare("SELECT id, email, phone FROM users WHERE email=? OR phone=? LIMIT 1");
        $chk->bind_param("ss", $email, $phone);
        $chk->execute();
        $res = $chk->get_result();
        if ($res && $res->num_rows > 0) {
            $row = $res->fetch_assoc();
            if (strcasecmp($row['email'], $email) === 0) $field_errors['email'] = "Email already registered.";
            if ($row['phone'] === $phone) $field_errors['phone'] = "Phone already registered.";
        }
        $chk->close();
    }

    // Insert if no errors
    if (empty($field_errors)) {
        $stmt = $conn->prepare("INSERT INTO users (name,email,password,phone,address,role,admin) VALUES (?,?,?,?,?,?,0)");
        $stmt->bind_param("ssssss", $name, $email, $password, $phone, $address, $role);
        if ($stmt->execute()) {
            header("Location: login.php?registered=1");
            exit();
        }
        $field_errors['form'] = "Registration failed. Try again.";
        $stmt->close();
    }
}

function fc($n, $fe) {
    return isset($fe[$n]) ? 'is-invalid' : '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create Account | GamePoint</title>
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

/* Navbar - same as login */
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

/* Buttons */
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

/* Auth box (same style as login) */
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
  max-width: 480px;
}
.auth-box h1 { text-align: center; margin-bottom: 0.5rem; font-size: 1.6rem; }
.auth-box .subtitle { text-align: center; color: var(--text-secondary); margin-bottom: 1.75rem; font-size: 0.95rem; }

/* Forms */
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
.form-control.is-invalid {
  border-color: #ef4444 !important;
  box-shadow: 0 0 0 3px rgba(239,68,68,0.2) !important;
  background: rgba(239,68,68,0.06);
}
select.form-control { cursor: pointer; }

.field-error {
  color: #fca5a5;
  font-size: 0.8rem;
  margin-top: 0.35rem;
  display: flex;
  align-items: center;
  gap: 0.35rem;
}

/* Alerts */
.alert {
  padding: 0.85rem 1.1rem;
  border-radius: var(--radius-sm);
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}
.alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); }

/* Utilities */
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
    <h1>Create Account</h1>
    <p class="subtitle">Join GamePoint and start playing</p>

    <?php if (isset($field_errors['form'])): ?>
      <div class="alert alert-error"><?= htmlspecialchars($field_errors['form']) ?></div>
    <?php endif; ?>

    <form method="POST" id="registerForm" novalidate>
      <div class="form-group">
        <label>Full Name</label>
        <input type="text" name="name" id="name" class="form-control <?= fc('name',$field_errors) ?>"
               placeholder="Your name" value="<?= htmlspecialchars($old['name']) ?>">
        <?php if (isset($field_errors['name'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['name']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Email</label>
        <input type="email" name="email" id="email" class="form-control <?= fc('email',$field_errors) ?>"
               placeholder="you@example.com" value="<?= htmlspecialchars($old['email']) ?>">
        <?php if (isset($field_errors['email'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['email']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Phone (must start with 97 or 98)</label>
        <input type="text" name="phone" id="phone" class="form-control <?= fc('phone',$field_errors) ?>"
               placeholder="98XXXXXXXX" maxlength="10"
               value="<?= htmlspecialchars($old['phone']) ?>"
               onkeypress="return event.charCode >= 48 && event.charCode <= 57">
        <?php if (isset($field_errors['phone'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['phone']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Address</label>
        <input type="text" name="address" id="address" class="form-control <?= fc('address',$field_errors) ?>"
               placeholder="City, Street, Area" value="<?= htmlspecialchars($old['address']) ?>">
        <?php if (isset($field_errors['address'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['address']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Account Type</label>
        <select name="role" class="form-control">
          <option value="user" <?= $old['role']==='user' ? 'selected' : '' ?>>User / Player</option>
          <option value="developer" <?= $old['role']==='developer' ? 'selected' : '' ?>>Developer</option>
        </select>
      </div>

      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" id="password" class="form-control <?= fc('password',$field_errors) ?>"
               placeholder="••••••••">
        <?php if (isset($field_errors['password'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['password']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-group">
        <label>Confirm Password</label>
        <input type="password" name="confirm_password" id="confirm_password" class="form-control <?= fc('confirm_password',$field_errors) ?>"
               placeholder="••••••••">
        <?php if (isset($field_errors['confirm_password'])): ?>
          <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['confirm_password']) ?></div>
        <?php endif; ?>
      </div>

      <button type="submit" name="register" class="btn btn-primary btn-block btn-lg">Register</button>
    </form>

    <p class="text-center mt-3 text-secondary">
      Already have an account? <a href="login.php" class="text-cyan">Login</a>
    </p>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('registerForm');

  form.addEventListener('submit', function(e) {
    let hasError = false;

    // Clear previous client errors
    document.querySelectorAll('.field-error.client').forEach(el => el.remove());

    function showError(input, message) {
      input.classList.add('is-invalid');
      const div = document.createElement('div');
      div.className = 'field-error client';
      div.innerHTML = `<i class="fas fa-exclamation-circle"></i> ${message}`;
      input.parentNode.appendChild(div);
      hasError = true;
    }

    const name     = document.getElementById('name');
    const email    = document.getElementById('email');
    const phone    = document.getElementById('phone');
    const address  = document.getElementById('address');
    const password = document.getElementById('password');
    const confirm  = document.getElementById('confirm_password');

    // Name
    const nameVal = name.value.trim();
    if (!nameVal) {
      showError(name, 'Name is required.');
    } else if (/^[0-9]/.test(nameVal)) {
      showError(name, 'Name cannot start with a number.');
    } else if (nameVal.length < 2) {
      showError(name, 'Name must be at least 2 characters.');
    } else if (!/^[a-zA-Z\s.'-]+$/.test(nameVal)) {
      showError(name, "Name can only contain letters, spaces, and .' -");
    } else {
      name.classList.remove('is-invalid');
    }

    // Email
    const emailVal = email.value.trim();
    if (!emailVal) {
      showError(email, 'Email is required.');
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(emailVal)) {
      showError(email, 'Enter a valid email address.');
    } else {
      email.classList.remove('is-invalid');
    }

    // Phone
    const phoneVal = phone.value.trim();
    if (!phoneVal) {
      showError(phone, 'Phone is required.');
    } else if (!/^(97|98)[0-9]{8}$/.test(phoneVal)) {
      showError(phone, 'Phone must start with 97 or 98 and be 10 digits.');
    } else {
      phone.classList.remove('is-invalid');
    }

    // Address
    if (!address.value.trim()) {
      showError(address, 'Address is required.');
    } else {
      address.classList.remove('is-invalid');
    }

    // Password
    if (!password.value) {
      showError(password, 'Password is required.');
    } else if (password.value.length < 6) {
      showError(password, 'Password must be at least 6 characters.');
    } else {
      password.classList.remove('is-invalid');
    }

    // Confirm Password
    if (!confirm.value) {
      showError(confirm, 'Confirm your password.');
    } else if (password.value && password.value !== confirm.value) {
      showError(confirm, 'Passwords do not match.');
    } else {
      confirm.classList.remove('is-invalid');
    }

    if (hasError) {
      e.preventDefault();
    }
  });

  // Remove red border when user starts typing
  ['name','email','phone','address','password','confirm_password'].forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    el.addEventListener('input', function() {
      if (this.value.trim()) {
        this.classList.remove('is-invalid');
        const err = this.parentNode.querySelector('.field-error.client');
        if (err) err.remove();
      }
    });
  });
});
</script>
</body>
</html>