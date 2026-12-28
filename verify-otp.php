<?php
include "config.php";
require_once "mail_config.php";

if (current_user()) { redirect_by_role(); }

if (empty($_SESSION['pending_register'])) {
    header("Location: register.php");
    exit();
}

$pending = $_SESSION['pending_register'];
$error = '';
$success = '';

// Resend OTP
if (isset($_POST['resend'])) {
    $otp = (string) random_int(100000, 999999);
    $_SESSION['pending_register']['otp'] = $otp;
    $_SESSION['pending_register']['expires'] = time() + 600;

    if (send_otp_email($pending['email'], $pending['name'], $otp)) {
        $success = "A new OTP has been sent to your email.";
    } else {
        $error = "Failed to resend OTP. Try again.";
    }
    $pending = $_SESSION['pending_register'];
}

// Verify OTP
if (isset($_POST['verify'])) {
    $entered = trim($_POST['otp'] ?? '');

    if ($entered === '') {
        $error = "Please enter the OTP.";
    } elseif (time() > (int)$pending['expires']) {
        $error = "OTP has expired. Please resend.";
        unset($_SESSION['pending_register']);
    } elseif ($entered !== $pending['otp']) {
        $error = "Invalid OTP. Try again.";
    } else {
        // Create account
        $stmt = $conn->prepare("INSERT INTO users (name,email,password,phone,address,role,admin) VALUES (?,?,?,?,?,?,0)");
        $stmt->bind_param(
            "ssssss",
            $pending['name'],
            $pending['email'],
            $pending['password'],
            $pending['phone'],
            $pending['address'],
            $pending['role']
        );

        if ($stmt->execute()) {
            unset($_SESSION['pending_register']);
            header("Location: login.php?registered=1");
            exit();
        }
        $error = "Registration failed. Try again.";
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Verify OTP | GamePoint</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-nav: #0d1220; --bg-input: #0f1424;
  --accent-cyan: #00e5ff; --accent-purple: #7c3aed;
  --text-primary: #ffffff; --text-secondary: #94a3b8; --border: #1e293b;
  --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); min-height: 100vh; }
a { text-decoration: none; color: inherit; }
.btn { cursor: pointer; border: none; font-family: inherit; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; transition: var(--transition); }
.btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; width: 100%; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); width: 100%; margin-top: 0.75rem; }
.btn-secondary:hover { border-color: var(--accent-cyan); }

.auth-wrapper { min-height: 100vh; display: flex; align-items: center; justify-content: center; padding: 2rem 1rem; }
.auth-box { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 2.5rem; width: 100%; max-width: 420px; text-align: center; }
.auth-box h1 { margin-bottom: 0.5rem; font-size: 1.5rem; }
.subtitle { color: var(--text-secondary); margin-bottom: 1.5rem; font-size: 0.95rem; }
.form-control { width: 100%; padding: 0.9rem 1rem; background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 1.4rem; letter-spacing: 0.4rem; text-align: center; margin-bottom: 1rem; }
.form-control:focus { outline: none; border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0,229,255,0.15); }
.alert { padding: 0.85rem 1.1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; font-size: 0.9rem; text-align: left; }
.alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); }
.alert-success { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }
.text-cyan { color: var(--accent-cyan); }
.email-hint { color: var(--accent-cyan); font-weight: 600; word-break: break-all; }
  </style>
</head>
<body>
<div class="auth-wrapper">
  <div class="auth-box">
    <h1>Verify Email</h1>
    <p class="subtitle">
      We sent a 6-digit code to<br>
      <span class="email-hint"><?= htmlspecialchars($pending['email']) ?></span>
    </p>

    <?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
    <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

    <form method="POST">
      <input type="text" name="otp" class="form-control" maxlength="6" placeholder="••••••" autofocus required
             pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code">
      <button type="submit" name="verify" class="btn btn-primary">
        <i class="fas fa-check"></i> Verify & Create Account
      </button>
    </form>

    <form method="POST">
      <button type="submit" name="resend" class="btn btn-secondary">
        <i class="fas fa-redo"></i> Resend OTP
      </button>
    </form>

    <p style="margin-top:1.5rem;color:#64748b;font-size:0.9rem;">
      <a href="register.php" class="text-cyan">← Back to Register</a>
    </p>
  </div>
</div>
</body>
</html>