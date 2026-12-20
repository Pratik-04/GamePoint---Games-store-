<?php
include "config.php";
$user = current_user();
$id = (int)($_GET['id'] ?? 0);

$res = $conn->query("SELECT g.*, u.name AS dev_name FROM games g LEFT JOIN users u ON g.developer_id=u.id WHERE g.id=$id");
if (!$res || $res->num_rows == 0) {
    header("Location: games.php");
    exit();
}
$g = $res->fetch_assoc();

$owned = false;
$in_cart = false;
$in_wish = false;
$user_review = null;

if ($user) {
    $uid = (int)$user['id'];
    $owned = $conn->query("SELECT id FROM library WHERE user_id=$uid AND game_id=$id")->num_rows > 0;
    $in_cart = $conn->query("SELECT id FROM cart WHERE user_id=$uid AND game_id=$id")->num_rows > 0;
    $in_wish = $conn->query("SELECT id FROM wishlist WHERE user_id=$uid AND game_id=$id")->num_rows > 0;

    // Check if user already reviewed this game
    $rv = $conn->query("SELECT * FROM reviews WHERE user_id=$uid AND game_id=$id LIMIT 1");
    if ($rv && $rv->num_rows > 0) {
        $user_review = $rv->fetch_assoc();
    }
}

// ============ HANDLE REVIEW SUBMIT ============
$review_msg = '';
$review_error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_review']) && $user) {
    $uid = (int)$user['id'];
    $rating = (int)($_POST['rating'] ?? 0);
    $comment = trim($_POST['comment'] ?? '');

    if ($rating < 1 || $rating > 5) {
        $review_error = "Please select a rating between 1 and 5.";
    } elseif (empty($comment)) {
        $review_error = "Please write a short comment.";
    } else {
        // Optional: only allow review if user owns the game
        // Remove this block if you want anyone logged-in to review
        if (!$owned) {
            $review_error = "You must own this game to leave a review.";
        } else {
            if ($user_review) {
                // Update existing review
                $stmt = $conn->prepare("UPDATE reviews SET rating=?, comment=?, created_at=NOW() WHERE id=?");
                $stmt->bind_param("isi", $rating, $comment, $user_review['id']);
                $stmt->execute();
                $review_msg = "Your review has been updated!";
            } else {
                // Insert new review
                $stmt = $conn->prepare("INSERT INTO reviews (user_id, game_id, rating, comment) VALUES (?,?,?,?)");
                $stmt->bind_param("iiis", $uid, $id, $rating, $comment);
                $stmt->execute();
                $review_msg = "Thank you for your review!";
            }
            // Refresh user review data
            $rv = $conn->query("SELECT * FROM reviews WHERE user_id=$uid AND game_id=$id LIMIT 1");
            $user_review = $rv->fetch_assoc();
        }
    }
}

// ============ FETCH ALL REVIEWS + AVERAGE ============
$reviews = [];
$avg_rating = 0;
$total_reviews = 0;

$rev_res = $conn->query("
    SELECT r.*, u.name AS user_name 
    FROM reviews r 
    JOIN users u ON r.user_id = u.id 
    WHERE r.game_id = $id 
    ORDER BY r.created_at DESC
");

if ($rev_res) {
    while ($row = $rev_res->fetch_assoc()) {
        $reviews[] = $row;
    }
    $total_reviews = count($reviews);
    if ($total_reviews > 0) {
        $sum = array_sum(array_column($reviews, 'rating'));
        $avg_rating = round($sum / $total_reviews, 1);
    }
}

function stars($rating) {
    $full = floor($rating);
    $half = ($rating - $full) >= 0.5 ? 1 : 0;
    $empty = 5 - $full - $half;
    $html = '';
    for ($i = 0; $i < $full; $i++) $html .= '<i class="fas fa-star" style="color:#f59e0b;"></i>';
    if ($half) $html .= '<i class="fas fa-star-half-alt" style="color:#f59e0b;"></i>';
    for ($i = 0; $i < $empty; $i++) $html .= '<i class="far fa-star" style="color:#64748b;"></i>';
    return $html;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($g['name']) ?> | GamePoint</title>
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
.btn-danger { background: var(--danger); color: white; }
.btn-success { background: var(--success); color: white; }
.btn-sm { padding: 0.45rem 1rem; font-size: 0.85rem; }
.btn-lg { padding: 0.9rem 1.8rem; font-size: 1.05rem; }
.btn-block { width: 100%; }

/* Layout */
.container { max-width: 1280px; margin: 0 auto; padding: 0 1.5rem; }
.page { padding: 2rem 0 4rem; min-height: calc(100vh - 140px); }
.section-title { font-size: 1.5rem; font-weight: 700; margin-bottom: 1.25rem; }
.card {
  background: var(--bg-card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 1.5rem;
}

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
textarea.form-control { min-height: 100px; resize: vertical; }

/* Alerts */
.alert {
  padding: 0.85rem 1.1rem;
  border-radius: var(--radius-sm);
  margin-bottom: 1.25rem;
  font-size: 0.9rem;
}
.alert-error { background: rgba(239,68,68,0.15); color: #fca5a5; border: 1px solid rgba(239,68,68,0.3); }
.alert-success { background: rgba(34,197,94,0.15); color: #86efac; border: 1px solid rgba(34,197,94,0.3); }

/* Review specific */
.rating-stars { display: flex; gap: 0.35rem; font-size: 1.4rem; }
.rating-stars input { display: none; }
.rating-stars label { cursor: pointer; color: #64748b; transition: 0.2s; }
.rating-stars label:hover,
.rating-stars label:hover ~ label,
.rating-stars input:checked ~ label { color: #f59e0b; }

.review-item {
  border-bottom: 1px solid var(--border);
  padding: 1.25rem 0;
}
.review-item:last-child { border-bottom: none; }
.review-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 0.4rem;
  flex-wrap: wrap;
  gap: 0.5rem;
}
.review-user {
  font-weight: 600;
  color: var(--accent-cyan);
}
.review-date {
  font-size: 0.85rem;
  color: var(--text-muted);
}
.avg-box {
  display: flex;
  align-items: center;
  gap: 1rem;
  margin-bottom: 1.5rem;
  flex-wrap: wrap;
}
.avg-score {
  font-size: 2.5rem;
  font-weight: 700;
  color: var(--accent-cyan);
  line-height: 1;
}
.avg-stars { font-size: 1.2rem; }

/* Footer */
.footer {
  border-top: 1px solid var(--border);
  padding: 1.5rem;
  text-align: center;
  color: var(--text-muted);
  font-size: 0.9rem;
}

.text-center { text-align: center; }
.text-muted { color: var(--text-muted); }
.text-secondary { color: var(--text-secondary); }
.text-cyan { color: var(--accent-cyan); }
.text-success { color: var(--success); }
.text-danger { color: var(--danger); }
.mt-1 { margin-top: 0.5rem; }
.mt-2 { margin-top: 1rem; }
.mt-3 { margin-top: 1.5rem; }
.mb-2 { margin-bottom: 1rem; }
.mb-3 { margin-bottom: 1.5rem; }
.flex { display: flex; }
.flex-between { display: flex; justify-content: space-between; align-items: center; }
.gap-1 { gap: 0.5rem; }
.gap-2 { gap: 1rem; }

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

<div class="container page">
  <a href="games.php" class="text-cyan mb-2" style="display:inline-block">&larr; Back to Games</a>

  <!-- GAME DETAIL CARD -->
  <div class="card" style="display:flex; gap:2rem; flex-wrap:wrap; align-items:stretch;">
    
    <!-- Left: Tall vertical image -->
    <div style="width:280px; max-width:100%; flex-shrink:0;">
      <div class="game-cover" style="height:100%; min-height:380px; border-radius:var(--radius); overflow:hidden;">
        <img src="uploads/<?= e($g['image']) ?>" 
             onerror="this.style.display='none';this.parentElement.innerHTML='🎮';" 
             style="width:100%; height:100%; object-fit:cover; border-radius:var(--radius);">
      </div>
    </div>

    <!-- Right: Game info -->
    <div style="flex:1; min-width:260px; display:flex; flex-direction:column;">
      <h1 style="margin-bottom:0.25rem;"><?= e($g['name']) ?></h1>

      <?php if ($g['dev_name']): ?>
        <p class="text-secondary" style="margin-bottom:0.75rem;">
          <i class="fas fa-code"></i>
          <a href="dev-all-games.php?id=<?= (int)$g['developer_id'] ?>" 
             class="text-cyan" 
             style="text-decoration:underline;">
            <?= e($g['dev_name']) ?>
          </a>
        </p>
      <?php endif; ?>

      <!-- Average Rating under title -->
      <?php if ($total_reviews > 0): ?>
        <div style="display:flex; align-items:center; gap:0.6rem; margin-bottom:0.75rem;">
          <span style="font-size:1.15rem;"><?= stars($avg_rating) ?></span>
          <span class="text-secondary"><?= $avg_rating ?> (<?= $total_reviews ?> review<?= $total_reviews > 1 ? 's' : '' ?>)</span>
        </div>
      <?php else: ?>
        <p class="text-muted" style="margin-bottom:0.75rem; font-size:0.9rem;">No reviews yet</p>
      <?php endif; ?>

      <p class="game-price <?= $g['price']==0?'free':'' ?>" style="font-size:1.5rem; margin:0.5rem 0;">
        <?= $g['price']==0 ? 'FREE' : 'Rs. '.number_format($g['price'],2) ?>
      </p>

      <p class="text-secondary mb-2">
        <i class="fas fa-tag"></i> <?= e($g['category']) ?>
      </p>

      <p class="text-secondary" style="line-height:1.7; margin:1rem 0; flex:1;">
        <?= e($g['description'] ?: 'No description available.') ?>
      </p>

      <div class="flex gap-1 mt-3" style="flex-wrap:wrap;">
        <?php if ($user): ?>
          <?php if ($owned): ?>
            <a href="library.php" class="btn btn-success"><i class="fas fa-check"></i> In Library</a>
          <?php elseif ($in_cart): ?>
            <a href="cart.php" class="btn btn-primary">In Cart – Checkout</a>
          <?php else: ?>
            <a href="games.php?add=<?= $g['id'] ?>" class="btn btn-primary"><i class="fas fa-cart-plus"></i> Add to Cart</a>
          <?php endif; ?>

          <?php if (!$in_wish && !$owned): ?>
            <a href="games.php?wish=<?= $g['id'] ?>" class="btn btn-secondary"><i class="fas fa-heart"></i> Wishlist</a>
          <?php endif; ?>
        <?php else: ?>
          <a href="login.php" class="btn btn-primary">Login to Buy</a>
        <?php endif; ?>
      </div>
    </div>
  </div>

  <!-- ===================== REVIEWS SECTION ===================== -->
  <div class="card mt-3">
    <h2 class="section-title">
      <i class="fas fa-star" style="color:var(--warning);"></i> 
      Player Reviews
    </h2>

    <!-- Average Rating Box -->
    <?php if ($total_reviews > 0): ?>
      <div class="avg-box">
        <div class="avg-score"><?= $avg_rating ?></div>
        <div>
          <div class="avg-stars"><?= stars($avg_rating) ?></div>
          <p class="text-secondary" style="margin-top:0.25rem;">Based on <?= $total_reviews ?> review<?= $total_reviews > 1 ? 's' : '' ?></p>
        </div>
      </div>
    <?php endif; ?>

    <!-- Messages -->
    <?php if ($review_msg): ?>
      <div class="alert alert-success"><?= e($review_msg) ?></div>
    <?php endif; ?>
    <?php if ($review_error): ?>
      <div class="alert alert-error"><?= e($review_error) ?></div>
    <?php endif; ?>

    <!-- Review Form (only for logged-in users) -->
    <?php if ($user): ?>
      <div style="background:var(--bg-input); border:1px solid var(--border); border-radius:var(--radius); padding:1.5rem; margin-bottom:2rem;">
        <h3 style="margin-bottom:1rem; font-size:1.15rem;">
          <?= $user_review ? 'Update Your Review' : 'Write a Review' ?>
        </h3>

        <?php if (!$owned): ?>
          <p class="text-secondary mb-2">
            <i class="fas fa-info-circle"></i> You need to own this game to leave a review.
          </p>
        <?php else: ?>
          <form method="POST">
            <div class="form-group">
              <label>Your Rating</label>
              <div class="rating-stars" style="flex-direction:row-reverse; justify-content:flex-end;">
                <?php for ($i = 5; $i >= 1; $i--): ?>
                  <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" 
                         <?= ($user_review && (int)$user_review['rating'] === $i) ? 'checked' : '' ?> required>
                  <label for="star<?= $i ?>"><i class="fas fa-star"></i></label>
                <?php endfor; ?>
              </div>
            </div>

            <div class="form-group">
              <label for="comment">Your Comment</label>
              <textarea name="comment" id="comment" class="form-control" rows="4" 
                        placeholder="Share your experience with this game..." required><?= $user_review ? e($user_review['comment']) : '' ?></textarea>
            </div>

            <button type="submit" name="submit_review" class="btn btn-primary">
              <i class="fas fa-paper-plane"></i> 
              <?= $user_review ? 'Update Review' : 'Submit Review' ?>
            </button>
          </form>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div class="alert" style="background:rgba(0,229,255,0.08); border:1px solid rgba(0,229,255,0.2); color:var(--accent-cyan);">
        <a href="login.php" class="text-cyan" style="text-decoration:underline;">Login</a> to write a review.
      </div>
    <?php endif; ?>

    <!-- List of Reviews -->
    <?php if (empty($reviews)): ?>
      <p class="text-muted text-center" style="padding:2rem 0;">No reviews yet. Be the first to share your thoughts!</p>
    <?php else: ?>
      <?php foreach ($reviews as $rev): ?>
        <div class="review-item">
          <div class="review-header">
            <div>
              <span class="review-user"><?= e($rev['user_name']) ?></span>
              <span style="margin-left:0.6rem;"><?= stars($rev['rating']) ?></span>
            </div>
            <span class="review-date"><?= date('M d, Y', strtotime($rev['created_at'])) ?></span>
          </div>
          <p style="color:var(--text-secondary); line-height:1.6;"><?= nl2br(e($rev['comment'])) ?></p>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
</div>

<footer class="footer">&copy; <?= date('Y') ?> GamePoint</footer>
</body>
</html>