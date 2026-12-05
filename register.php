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

    // Address validation (now required)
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
    :root{--bg-dark:#0a0e1a;--bg-card:#12172b;--bg-nav:#0d1220;--bg-input:#0f1424;--accent-cyan:#00e5ff;--accent-purple:#7c3aed;--accent-pink:#ec4899;--text-primary:#fff;--text-secondary:#94a3b8;--text-muted:#64748b;--border:#1e293b;--radius:12px;--radius-sm:8px;--transition:all .25s ease}
    *{margin:0;padding:0;box-sizing:border-box}
    body{font-family:'Segoe UI',system-ui,sans-serif;background:var(--bg-dark);color:var(--text-primary);line-height:1.5;min-height:100vh}
    a{text-decoration:none;color:inherit;transition:var(--transition)}
    button,.btn{cursor:pointer;border:none;font-family:inherit;transition:var(--transition)}

    .navbar{background:var(--bg-nav);border-bottom:1px solid var(--border);padding:.85rem 0;position:sticky;top:0;z-index:1000}
    .nav-container{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;align-items:center;justify-content:space-between;gap:1.5rem}
    .logo{display:flex;align-items:center;gap:.6rem;font-weight:700;font-size:1.35rem}
    .logo-icon{width:36px;height:36px;background:linear-gradient(135deg,var(--accent-cyan),var(--accent-purple));border-radius:10px;display:flex;align-items:center;justify-content:center}
    .nav-links{display:flex;align-items:center;gap:1.75rem}
    .nav-links a{color:var(--text-secondary);font-size:.95rem;font-weight:500}
    .nav-links a:hover{color:var(--accent-cyan)}
    .nav-actions{display:flex;align-items:center;gap:.85rem}
    .nav-icon{width:40px;height:40px;border-radius:10px;background:var(--bg-card);display:flex;align-items:center;justify-content:center;color:var(--text-secondary);position:relative}
    .badge{position:absolute;top:-4px;right:-4px;background:var(--accent-pink);color:#fff;font-size:.65rem;font-weight:700;width:18px;height:18px;border-radius:50%;display:flex;align-items:center;justify-content:center}
    .user-avatar{width:40px;height:40px;border-radius:50%;background:linear-gradient(135deg,var(--accent-purple),var(--accent-pink));display:flex;align-items:center;justify-content:center;font-weight:600}
    .mobile-toggle{display:none;background:none;color:var(--text-primary);font-size:1.5rem}

    .btn{display:inline-flex;align-items:center;justify-content:center;gap:.5rem;padding:.7rem 1.4rem;border-radius:var(--radius-sm);font-weight:600;font-size:.95rem}
    .btn-primary{background:linear-gradient(135deg,var(--accent-cyan),#00b8d4);color:#0a0e1a}
    .btn-primary:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,229,255,.35)}
    .btn-block{width:100%}
    .btn-lg{padding:.9rem 1.8rem;font-size:1.05rem}

    .auth-page{min-height:calc(100vh - 140px);display:flex;align-items:center;justify-content:center;padding:2rem 1rem}
    .form-card{background:var(--bg-card);border-radius:var(--radius);padding:2rem;border:1px solid var(--border);max-width:480px;width:100%}
    .form-card h2{text-align:center;margin-bottom:.5rem;font-size:1.6rem}
    .form-card .subtitle{text-align:center;color:var(--text-secondary);margin-bottom:1.75rem;font-size:.95rem}
    .form-group{margin-bottom:1.15rem}
    .form-group label{display:block;margin-bottom:.4rem;font-size:.875rem;color:var(--text-secondary);font-weight:500}
    .form-group input,.form-group select{width:100%;background:var(--bg-input);border:1px solid var(--border);border-radius:var(--radius-sm);padding:.75rem 1rem;color:var(--text-primary);font-size:.95rem}
    .form-group input:focus,.form-group select:focus{outline:none;border-color:var(--accent-cyan);box-shadow:0 0 0 3px rgba(0,229,255,.15)}
    .form-group input.is-invalid,.form-group select.is-invalid{border-color:#ef4444 !important;box-shadow:0 0 0 3px rgba(239,68,68,.2) !important;background:rgba(239,68,68,.06)}
    .field-error{color:#fca5a5;font-size:.8rem;margin-top:.35rem;display:flex;align-items:center;gap:.35rem}
    .form-footer{text-align:center;margin-top:1.25rem;color:var(--text-secondary);font-size:.9rem}
    .form-footer a{color:var(--accent-cyan);font-weight:500}
    .footer{background:var(--bg-nav);border-top:1px solid var(--border);padding:1.5rem 0}
    .footer-content{max-width:1280px;margin:0 auto;padding:0 1.5rem;display:flex;justify-content:space-between;align-items:center;color:var(--text-muted);font-size:.875rem}
    .footer-links{display:flex;gap:1.5rem}

    @media(max-width:768px){
      .nav-links{display:none;position:absolute;top:100%;left:0;right:0;background:var(--bg-nav);flex-direction:column;padding:1rem;border-bottom:1px solid var(--border);gap:.5rem}
      .nav-links.open{display:flex}
      .mobile-toggle{display:block}
      .footer-content{flex-direction:column;gap:1rem;text-align:center}
    }
  </style>
</head>
<body>
  <nav class="navbar">
    <div class="nav-container">
      <a href="index.php" class="logo">
        <div class="logo-icon"><i class="fas fa-gamepad"></i></div>
        GamePoint
      </a>
      <div class="nav-links" id="navLinks">
        <a href="index.php">Home</a>
        <a href="games.php">Games</a>
        <a href="library.php">My Library</a>
        <a href="wishlist.php">Wishlist</a>
        <a href="cart.php">Cart</a>
        <a href="profile.php">Profile</a>
      </div>
      <div class="nav-actions">
        <a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i></a>
        <a href="login.php" class="btn btn-primary" style="padding:.5rem 1rem;font-size:.85rem">Login</a>
        <button class="mobile-toggle" id="mobileToggle"><i class="fas fa-bars"></i></button>
      </div>
    </div>
  </nav>

  <main class="auth-page">
    <div class="form-card">
      <h2>Create Account</h2>
      <p class="subtitle">Join GamePoint and start playing</p>

      <?php if (isset($field_errors['form'])): ?>
        <div class="field-error" style="margin-bottom:1rem;justify-content:center">
          <?= htmlspecialchars($field_errors['form']) ?>
        </div>
      <?php endif; ?>

      <form method="POST" id="registerForm" novalidate>
        <div class="form-group">
          <label>Full Name</label>
          <input type="text" name="name" id="name" class="<?= fc('name',$field_errors) ?>"
                 placeholder="Your name" value="<?= htmlspecialchars($old['name']) ?>">
          <?php if (isset($field_errors['name'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['name']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Email</label>
          <input type="email" name="email" id="email" class="<?= fc('email',$field_errors) ?>"
                 placeholder="you@example.com" value="<?= htmlspecialchars($old['email']) ?>">
          <?php if (isset($field_errors['email'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['email']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Phone (must start with 97 or 98)</label>
          <input type="text" name="phone" id="phone" class="<?= fc('phone',$field_errors) ?>"
                 placeholder="98XXXXXXXX" maxlength="10"
                 value="<?= htmlspecialchars($old['phone']) ?>"
                 onkeypress="return event.charCode >= 48 && event.charCode <= 57">
          <?php if (isset($field_errors['phone'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['phone']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Address</label>
          <input type="text" name="address" id="address" class="<?= fc('address',$field_errors) ?>"
                 placeholder="City, Street, Area" value="<?= htmlspecialchars($old['address']) ?>">
          <?php if (isset($field_errors['address'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['address']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Account Type</label>
          <select name="role">
            <option value="user" <?= $old['role']==='user' ? 'selected' : '' ?>>User / Player</option>
            <option value="developer" <?= $old['role']==='developer' ? 'selected' : '' ?>>Developer</option>
          </select>
        </div>

        <div class="form-group">
          <label>Password</label>
          <input type="password" name="password" id="password" class="<?= fc('password',$field_errors) ?>"
                 placeholder="••••••••">
          <?php if (isset($field_errors['password'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['password']) ?></div>
          <?php endif; ?>
        </div>

        <div class="form-group">
          <label>Confirm Password</label>
          <input type="password" name="confirm_password" id="confirm_password" class="<?= fc('confirm_password',$field_errors) ?>"
                 placeholder="••••••••">
          <?php if (isset($field_errors['confirm_password'])): ?>
            <div class="field-error"><i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($field_errors['confirm_password']) ?></div>
          <?php endif; ?>
        </div>

        <button type="submit" name="register" class="btn btn-primary btn-block btn-lg">Register</button>
      </form>

      <div class="form-footer">
        Already have an account? <a href="login.php">Login</a>
      </div>
    </div>
  </main>

  <footer class="footer">
    <div class="footer-content">
      <p>&copy; 2026 GamePoint. All rights reserved.</p>
      <div class="footer-links">
        <a href="#">Terms</a>
        <a href="#">Privacy</a>
        <a href="#">Support</a>
      </div>
    </div>
  </footer>

  <script>
  document.addEventListener('DOMContentLoaded', () => {
    // Mobile nav toggle
    const t = document.getElementById('mobileToggle');
    const n = document.getElementById('navLinks');
    if (t && n) {
      t.addEventListener('click', () => {
        n.classList.toggle('open');
        t.querySelector('i').classList.toggle('fa-bars');
        t.querySelector('i').classList.toggle('fa-times');
      });
    }

    // Client-side validation
    const form = document.getElementById('registerForm');

    form.addEventListener('submit', function(e) {
      let hasError = false;

      // Clear previous client errors
      document.querySelectorAll('.field-error.client').forEach(el => el.remove());

      // Helper to show error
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
      if (!name.value.trim()) {
        showError(name, 'Name is required.');
      } else if (/^[0-9]/.test(name.value.trim())) {
        showError(name, 'Name cannot start with a number.');
      } else if (name.value.trim().length < 2) {
        showError(name, 'Name must be at least 2 characters.');
      } else {
        name.classList.remove('is-invalid');
      }

      // Email
      if (!email.value.trim()) {
        showError(email, 'Email is required.');
      } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
        showError(email, 'Enter a valid email address.');
      } else {
        email.classList.remove('is-invalid');
      }

      // Phone - must start with 97 or 98
      if (!phone.value.trim()) {
        showError(phone, 'Phone is required.');
      } else if (!/^(97|98)[0-9]{8}$/.test(phone.value.trim())) {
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