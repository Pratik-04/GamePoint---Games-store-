<?php
include "config.php";
require_developer();

$uid     = (int)$_SESSION['user_id'];
$game_id = (int)($_GET['game_id'] ?? 0);

// Verify game belongs to this developer
$stmt = $conn->prepare("SELECT id, name, price FROM games WHERE id = ? AND developer_id = ? LIMIT 1");
$stmt->bind_param("ii", $game_id, $uid);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$game) {
    header("Location: dev-manage-games.php");
    exit();
}

$msg = "";
$err = "";

if (isset($_POST['add_offer'])) {
    $title            = trim($_POST['title'] ?? '');
    $discount_percent = (int)($_POST['discount_percent'] ?? 10);
    $expires_at       = trim($_POST['expires_at'] ?? '') ?: null;
    $active           = isset($_POST['active']) ? 1 : 0;

    if (!$title) {
        $err = "Offer title is required.";
    } elseif ($discount_percent < 1 || $discount_percent > 90) {
        $err = "Discount must be between 1% and 90%.";
    } else {
        $stmt = $conn->prepare("INSERT INTO offers (title, discount_percent, game_id, active, expires_at) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("siiis", $title, $discount_percent, $game_id, $active, $expires_at);
        if ($stmt->execute()) {
            $msg = "Offer created successfully!";
        } else {
            $err = "Failed to create offer.";
        }
        $stmt->close();
    }
}

// Fetch existing offers for this game
$offers = $conn->query("SELECT * FROM offers WHERE game_id = $game_id ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Add Offer | Dev</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <style>
:root {
  --bg-dark: #0a0e1a; --bg-card: #12172b; --bg-card-hover: #1a2038; --bg-nav: #0d1220;
  --bg-input: #0f1424; --accent-cyan: #00e5ff; --accent-purple: #7c3aed; --accent-pink: #ec4899;
  --text-primary: #ffffff; --text-secondary: #94a3b8; --text-muted: #64748b; --border: #1e293b;
  --radius: 12px; --radius-sm: 8px; --transition: all 0.25s ease; --success: #22c55e; --danger: #ef4444; --warning: #f59e0b;
}
* { margin: 0; padding: 0; box-sizing: border-box; }
body { font-family: 'Segoe UI', system-ui, sans-serif; background: var(--bg-dark); color: var(--text-primary); line-height: 1.5; min-height: 100vh; }
a { text-decoration: none; color: inherit; transition: var(--transition); }
button, .btn { cursor: pointer; border: none; font-family: inherit; transition: var(--transition); }

.navbar { background: var(--bg-nav); border-bottom: 1px solid var(--border); padding: 0.85rem 0; position: sticky; top: 0; z-index: 1000; }
.nav-container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; display: flex; align-items: center; justify-content: space-between; gap: 1.5rem; }
.logo { display: flex; align-items: center; gap: 0.6rem; font-weight: 700; font-size: 1.35rem; }
.logo-icon { width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent-cyan), var(--accent-purple)); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; }
.nav-links { display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
.nav-links a { color: var(--text-secondary); font-size: 0.95rem; font-weight: 500; }
.nav-links a:hover, .nav-links a.active { color: var(--accent-cyan); }
.nav-actions { display: flex; align-items: center; gap: 0.75rem; }
.nav-icon { width: 40px; height: 40px; border-radius: 10px; background: var(--bg-card); display: flex; align-items: center; justify-content: center; color: var(--text-secondary); position: relative; }
.badge { position: absolute; top: -4px; right: -4px; background: var(--accent-pink); color: white; font-size: 0.65rem; font-weight: 700; width: 18px; height: 18px; border-radius: 50%; display: flex; align-items: center; justify-content: center; }
.user-avatar { width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, var(--accent-purple), var(--accent-pink)); display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 0.9rem; }

.btn { display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; padding: 0.7rem 1.4rem; border-radius: var(--radius-sm); font-weight: 600; font-size: 0.95rem; }
.btn-primary { background: linear-gradient(135deg, var(--accent-cyan), #00b8d4); color: #0a0e1a; }
.btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(0,229,255,0.35); }
.btn-secondary { background: var(--bg-card); color: var(--text-primary); border: 1px solid var(--border); }
.btn-secondary:hover { background: var(--bg-card-hover); border-color: var(--accent-cyan); }
.btn-danger { background: var(--danger); color: white; }
.btn-sm { padding: 0.4rem 0.85rem; font-size: 0.82rem; }

.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.card { background: var(--bg-card); border: 1px solid var(--border); border-radius: var(--radius); padding: 1.75rem; }

.form-group { margin-bottom: 1.15rem; }
.form-group label { display: block; margin-bottom: 0.4rem; color: var(--text-secondary); font-size: 0.9rem; font-weight: 500; }
.form-control { width: 100%; padding: 0.8rem 1rem; background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); color: var(--text-primary); font-size: 0.95rem; transition: var(--transition); }
.form-control:focus { outline: none; border-color: var(--accent-cyan); box-shadow: 0 0 0 3px rgba(0,229,255,0.15); }

.alert { padding: 0.85rem 1.1rem; border-radius: var(--radius-sm); margin-bottom: 1.25rem; font-size: 0.9rem; }
.alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); }
.alert-success { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }

.table-wrap { overflow-x: auto; border-radius: var(--radius); border: 1px solid var(--border); margin-top: 2rem; }
table { width: 100%; border-collapse: collapse; background: var(--bg-card); }
th, td { padding: 0.95rem 1.1rem; text-align: left; border-bottom: 1px solid var(--border); }
th { background: var(--bg-nav); color: var(--accent-cyan); font-weight: 600; font-size: 0.9rem; }
tr:last-child td { border-bottom: none; }
tr:hover td { background: var(--bg-card-hover); }

.status { display: inline-block; padding: 0.25rem 0.7rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; }
.status-active { background: rgba(34,197,94,0.15); color: #86efac; }
.status-inactive { background: rgba(239,68,68,0.15); color: #fca5a5; }

.game-info { background: var(--bg-input); border: 1px solid var(--border); border-radius: var(--radius-sm); padding: 1rem 1.25rem; margin-bottom: 1.5rem; }
.game-info strong { color: var(--accent-cyan); }

@media (max-width: 768px) { .nav-links { display: none; } }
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
      <div class="logo-icon">🎮</div> GamePoint
    </a>
    <div class="nav-links">
      <?php if ($_role === 'developer'): ?>
        <a href="dev-dashboard.php">Dashboard</a>
        <a href="dev-add-game.php">Add Game</a>
        <a href="dev-manage-games.php" class="active">My Games</a>
        <a href="dev-sales.php">Sales</a>
        <a href="index.php">Store</a>
        <a href="library.php">Library</a>
      <?php endif; ?>
    </div>
    <div class="nav-actions">
      <?php if ($_u): ?>
        <a href="cart.php" class="nav-icon"><i class="fas fa-shopping-cart"></i><?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?></a>
        <a href="wishlist.php" class="nav-icon"><i class="fas fa-heart"></i></a>
        <a href="profile.php" class="user-avatar"><?= e(initials($_u['name'])) ?></a>
        <a href="logout.php" class="btn btn-secondary btn-sm">Logout</a>
      <?php endif; ?>
    </div>
  </div>
</nav>

<div class="container page">
  <main>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1.25rem;flex-wrap:wrap;gap:1rem;">
      <h1 class="section-title" style="margin-bottom:0;">Add Offer / Discount</h1>
      <a href="dev-manage-games.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Back to My Games</a>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

    <div class="card" style="max-width:640px;">
      <div class="game-info">
        Creating offer for: <strong><?= e($game['name']) ?></strong>
        &nbsp;|&nbsp; Current Price: <strong>Rs.<?= number_format($game['price'], 2) ?></strong>
      </div>

      <form method="POST">
        <div class="form-group">
          <label>Offer Title</label>
          <input type="text" name="title" class="form-control" placeholder="e.g. Summer Sale, Weekend Deal" required>
        </div>

        <div class="form-group">
          <label>Discount Percent (1–90)</label>
          <input type="number" name="discount_percent" class="form-control" min="1" max="90" value="10" required>
        </div>

        <div class="form-group">
          <label>Expires At <span style="color:var(--text-muted);font-weight:400">(optional)</span></label>
          <input type="date" name="expires_at" class="form-control">
        </div>

        <div class="form-group">
          <label style="display:flex;align-items:center;gap:0.6rem;cursor:pointer;">
            <input type="checkbox" name="active" value="1" checked style="width:18px;height:18px;">
            Active (offer is live)
          </label>
        </div>

        <button type="submit" name="add_offer" class="btn btn-primary">
          <i class="fas fa-tags"></i> Create Offer
        </button>
      </form>
    </div>

    <!-- Existing Offers -->
    <h2 class="section-title" style="margin-top:2.5rem;font-size:1.25rem;">Existing Offers for this Game</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>ID</th>
            <th>Title</th>
            <th>Discount</th>
            <th>Expires</th>
            <th>Status</th>
            <th>Created</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($offers && $offers->num_rows): while ($o = $offers->fetch_assoc()): ?>
          <tr>
            <td><?= $o['id'] ?></td>
            <td><?= e($o['title']) ?></td>
            <td><strong><?= (int)$o['discount_percent'] ?>%</strong></td>
            <td><?= $o['expires_at'] ? e($o['expires_at']) : '—' ?></td>
            <td>
              <span class="status <?= $o['active'] ? 'status-active' : 'status-inactive' ?>">
                <?= $o['active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td><?= date('Y-m-d', strtotime($o['created_at'])) ?></td>
          </tr>
          <?php endwhile; else: ?>
          <tr>
            <td colspan="6" style="text-align:center;padding:2rem;color:var(--text-muted);">
              No offers yet for this game.
            </td>
          </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </main>
</div>
</body>
</html>