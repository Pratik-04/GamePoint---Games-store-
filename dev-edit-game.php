<?php
include "config.php";
require_developer();

$uid = (int)$_SESSION['user_id'];
$id  = (int)($_GET['id'] ?? 0);

// Fetch game (only if it belongs to this developer)
$stmt = $conn->prepare("SELECT * FROM games WHERE id = ? AND developer_id = ? LIMIT 1");
$stmt->bind_param("ii", $id, $uid);
$stmt->execute();
$game = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$game) {
    header("Location: dev-manage-games.php");
    exit();
}

$msg = "";
$err = "";

// ========== Load ALL categories from database ==========
$all_categories = [];
$cat_result = $conn->query("SELECT name FROM categories WHERE name IS NOT NULL AND name != '' ORDER BY name ASC");
if ($cat_result) {
    while ($row = $cat_result->fetch_assoc()) {
        $all_categories[] = $row['name'];
    }
}

$selected_cats = array_filter(array_map('trim', explode(',', $game['category'] ?? '')));

if (isset($_POST['update'])) {
    $name  = trim($_POST['name'] ?? '');
    $desc  = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price'] ?? 0);
    $cats  = $_POST['categories'] ?? [];
    $cat   = is_array($cats) ? implode(',', array_map('trim', $cats)) : '';
    $img   = $game['image'];          // keep old image by default
    $game_folder = $game['game_folder'] ?? null; // keep old ZIP by default

    if (!$name) {
        $err = "Name is required.";
    } elseif (empty($cats)) {
        $err = "Please select at least one category.";
    } else {
        // ===== New Cover Image? =====
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $img = uniqid('g_') . '.' . $ext;
                if (!is_dir(__DIR__ . '/uploads')) {
                    mkdir(__DIR__ . '/uploads', 0755, true);
                }
                move_uploaded_file($_FILES['image']['tmp_name'], __DIR__ . '/uploads/' . $img);
            }
        }

        // ===== New Game Folder ZIP? =====
        if (isset($_FILES['game_folder']) && $_FILES['game_folder']['error'] === 0) {
            $ext = strtolower(pathinfo($_FILES['game_folder']['name'], PATHINFO_EXTENSION));
            if ($ext === 'zip') {
                $game_folder = uniqid('game_') . '.zip';
                if (!is_dir(__DIR__ . '/game_uploads')) {
                    mkdir(__DIR__ . '/game_uploads', 0755, true);
                }
                move_uploaded_file($_FILES['game_folder']['tmp_name'], __DIR__ . '/game_uploads/' . $game_folder);
            } else {
                $err = "Game folder must be a .zip file.";
            }
        }

        if (empty($err)) {
            $stmt = $conn->prepare("UPDATE games SET name=?, description=?, price=?, image=?, game_folder=?, category=? WHERE id=? AND developer_id=?");
            $stmt->bind_param("ssdsssii", $name, $desc, $price, $img, $game_folder, $cat, $id, $uid);

            if ($stmt->execute()) {
                $msg = "Game updated successfully!";
                // Refresh game data
                $game['name']        = $name;
                $game['description'] = $desc;
                $game['price']       = $price;
                $game['image']       = $img;
                $game['game_folder'] = $game_folder;
                $game['category']    = $cat;
                $selected_cats       = $cats;
            } else {
                $err = "Failed to update game.";
            }
            $stmt->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Edit Game | Dev</title>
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

/* Navbar */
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

/* Layout */
.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.75rem;
}

/* Form layout */
.form-layout {
  display: grid;
  grid-template-columns: 1fr 320px;
  gap: 2rem;
  align-items: start;
}

/* Forms */
.form-group { margin-bottom: 1.15rem; }
.form-group label {
  display: block;
  margin-bottom: 0.4rem;
  color: var(--text-secondary);
  font-size: 0.9rem;
  font-weight: 500;
}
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
.form-control:focus {
  outline: none;
  border-color: var(--accent-cyan);
  box-shadow: 0 0 0 3px rgba(0,229,255,0.15);
}
textarea.form-control { min-height: 110px; resize: vertical; }

/* Category chips */
.category-chips {
  display: flex;
  flex-wrap: wrap;
  gap: 0.55rem;
  margin-top: 0.35rem;
}
.category-chips input[type="checkbox"] { display: none; }
.category-chips label {
  display: inline-flex;
  align-items: center;
  padding: 0.45rem 1rem;
  background: var(--bg-input);
  border: 1px solid var(--border);
  border-radius: 999px;
  font-size: 0.875rem;
  color: var(--text-secondary);
  cursor: pointer;
  transition: var(--transition);
  user-select: none;
  margin: 0;
}
.category-chips label:hover {
  border-color: var(--accent-cyan);
  color: var(--accent-cyan);
}
.category-chips input[type="checkbox"]:checked + label {
  background: linear-gradient(135deg, var(--accent-cyan), #00b8d4);
  color: #0a0e1a;
  border-color: transparent;
  font-weight: 600;
  box-shadow: 0 4px 12px rgba(0,229,255,0.25);
}

/* Image preview */
.image-preview-box {
  background: var(--bg-input);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.25rem;
  text-align: center;
  position: sticky;
  top: 90px;
}
.image-preview-box h4 {
  font-size: 0.95rem;
  color: var(--text-secondary);
  margin-bottom: 1rem;
  font-weight: 500;
}
.preview-frame {
  width: 100%;
  height: 280px;
  background: linear-gradient(135deg, #1a2038, #0f1424);
  border-radius: var(--radius-sm);
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
  border: 1px dashed var(--border);
}
.preview-frame img {
  width: 100%;
  height: 100%;
  object-fit: contain;
  background: #0f1424;
}
.preview-frame .placeholder {
  color: var(--text-muted);
  font-size: 0.9rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.6rem;
}
.preview-frame .placeholder i {
  font-size: 2.8rem;
  opacity: 0.45;
}
.preview-filename {
  margin-top: 0.9rem;
  font-size: 0.82rem;
  color: var(--text-muted);
  word-break: break-all;
}

/* Alerts */
.alert {
  padding: 0.85rem 1.1rem;
  border-radius: var(--radius-sm);
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}
.alert-error {
  background: rgba(239,68,68,0.15);
  color: #fca5a5;
  border: 1px solid rgba(239,68,68,0.3);
}
.alert-success {
  background: rgba(34,197,94,0.15);
  color: #86efac;
  border: 1px solid rgba(34,197,94,0.3);
}

@media (max-width: 900px) {
  .form-layout { grid-template-columns: 1fr; }
  .image-preview-box { position: static; order: -1; }
  .preview-frame { height: 240px; }
}
@media (max-width: 768px) {
  .nav-links { display: none; }
}
  </style>
</head>
<body>
<?php
$_u    = current_user();
$_role = user_role();
$_cc   = cart_count();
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
        <a href="cart.php" class="nav-icon">
          <i class="fas fa-shopping-cart"></i>
          <?php if ($_cc > 0): ?><span class="badge"><?= $_cc ?></span><?php endif; ?>
        </a>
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
      <h1 class="section-title" style="margin-bottom:0;">Edit Game</h1>
      <a href="dev-manage-games.php" class="btn btn-secondary btn-sm">
        <i class="fas fa-arrow-left"></i> Back to My Games
      </a>
    </div>

    <?php if ($msg): ?><div class="alert alert-success"><?= e($msg) ?></div><?php endif; ?>
    <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>

    <div class="card" style="max-width:980px;margin:0 auto;">
      <form method="POST" enctype="multipart/form-data">
        <div class="form-layout">
          
          <!-- LEFT: Form -->
          <div>
            <div class="form-group">
              <label>Game Name</label>
              <input type="text" name="name" class="form-control" value="<?= e($game['name']) ?>" required>
            </div>

            <div class="form-group">
              <label>Description</label>
              <textarea name="description" class="form-control"><?= e($game['description']) ?></textarea>
            </div>

            <div class="form-group">
              <label>Price (0 = free)</label>
              <input type="number" name="price" class="form-control" step="0.01" min="0" value="<?= e($game['price']) ?>">
            </div>

            <div class="form-group">
              <label>Categories <span style="color:var(--text-muted);font-weight:400">(select one or more)</span></label>
              <div class="category-chips">
                <?php if (empty($all_categories)): ?>
                  <span style="color:var(--text-muted);font-size:0.9rem;">No categories found. Please add some in Admin → Categories.</span>
                <?php else: ?>
                  <?php foreach ($all_categories as $c): ?>
                    <input type="checkbox"
                           name="categories[]"
                           id="cat_<?= htmlspecialchars(strtolower(str_replace(' ', '_', $c))) ?>"
                           value="<?= e($c) ?>"
                           <?= in_array($c, $selected_cats) ? 'checked' : '' ?>>
                    <label for="cat_<?= htmlspecialchars(strtolower(str_replace(' ', '_', $c))) ?>">
                      <?= e($c) ?>
                    </label>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="form-group">
              <label>Cover Image <span style="color:var(--text-muted);font-weight:400">(leave empty to keep current)</span></label>
              <input type="file" name="image" id="imageInput" class="form-control" accept="image/*">
            </div>

            <!-- NEW: Game Folder ZIP -->
            <div class="form-group">
              <label>Game Folder (ZIP) <span style="color:var(--text-muted);font-weight:400">(leave empty to keep current)</span></label>
              <input type="file" name="game_folder" class="form-control" accept=".zip,application/zip">
              
              <?php if (!empty($game['game_folder'])): ?>
                <div style="margin-top:0.5rem; font-size:0.85rem; color:var(--accent-cyan);">
                  <i class="fas fa-file-archive"></i> Current: <strong><?= e($game['game_folder']) ?></strong>
                </div>
              <?php else: ?>
                <div style="margin-top:0.5rem; font-size:0.85rem; color:var(--text-muted);">
                  No game folder uploaded yet.
                </div>
              <?php endif; ?>
            </div>

            <button type="submit" name="update" class="btn btn-primary">Update Game</button>
          </div>

          <!-- RIGHT: Image Preview -->
          <div class="image-preview-box">
            <h4>Cover Preview</h4>
            <div class="preview-frame">
              <?php if (!empty($game['image']) && $game['image'] !== 'default.jpg'): ?>
                <img id="previewImg" src="uploads/<?= e($game['image']) ?>" alt="Current cover" style="display:block;">
                <div class="placeholder" id="previewPlaceholder" style="display:none;">
                  <i class="fas fa-image"></i>
                  <span>No image</span>
                </div>
              <?php else: ?>
                <img id="previewImg" src="" alt="Preview" style="display:none;">
                <div class="placeholder" id="previewPlaceholder">
                  <i class="fas fa-image"></i>
                  <span>No image selected</span>
                </div>
              <?php endif; ?>
            </div>
            <div class="preview-filename" id="previewFilename">
              <?= e($game['image'] ?? '') ?>
            </div>
          </div>

        </div>
      </form>
    </div>
  </main>
</div>

<script>
document.getElementById('imageInput').addEventListener('change', function(e) {
  const file = e.target.files[0];
  const img = document.getElementById('previewImg');
  const placeholder = document.getElementById('previewPlaceholder');
  const filename = document.getElementById('previewFilename');

  if (file && file.type.startsWith('image/')) {
    const reader = new FileReader();
    reader.onload = function(ev) {
      img.src = ev.target.result;
      img.style.display = 'block';
      placeholder.style.display = 'none';
      filename.textContent = file.name;
    };
    reader.readAsDataURL(file);
  }
});
</script>
</body>
</html>