<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once __DIR__ . "/db.php";

function current_user() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return null;
    $id = (int)$_SESSION['user_id'];
    $res = $conn->query("SELECT * FROM users WHERE id = $id LIMIT 1");
    return ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
}

/** Get role string: 'admin' | 'developer' | 'user' | null */
function user_role() {
    $u = current_user();
    if (!$u) return null;
    if ((int)$u['admin'] === 1) return 'admin';
    if ($u['role'] === 'developer') return 'developer';
    return 'user';
}

/** Home page for each role */
function role_home() {
    $role = user_role();
    if ($role === 'admin') return 'admin-dashboard.php';
    if ($role === 'developer') return 'dev-dashboard.php';
    if ($role === 'user') return 'index.php';
    return 'login.php';
}

/** Redirect logged-in user to their dashboard */
function redirect_by_role() {
    header("Location: " . role_home());
    exit();
}

function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }
}

/** Only admin can access */
function require_admin() {
    require_login();
    if (user_role() !== 'admin') {
        header("Location: " . role_home());
        exit();
    }
}

/** Developer or admin can access */
function require_developer() {
    require_login();
    $r = user_role();
    if ($r !== 'developer' && $r !== 'admin') {
        header("Location: " . role_home());
        exit();
    }
}

/** Normal user pages - any logged-in user (user/dev/admin) can view store */
function require_user() {
    require_login();
}

function is_admin() {
    return user_role() === 'admin';
}

function is_developer() {
    $r = user_role();
    return $r === 'developer' || $r === 'admin';
}

function is_user() {
    return user_role() === 'user';
}

function e($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function cart_count() {
    global $conn;
    if (!isset($_SESSION['user_id'])) return 0;
    $uid = (int)$_SESSION['user_id'];
    $r = $conn->query("SELECT COUNT(*) AS c FROM cart WHERE user_id = $uid");
    return $r ? (int)$r->fetch_assoc()['c'] : 0;
}

function initials($name) {
    $parts = explode(' ', trim($name));
    $ini = strtoupper(substr($parts[0], 0, 1));
    if (isset($parts[1])) $ini .= strtoupper(substr($parts[1], 0, 1));
    return $ini;
}

// ===================== OFFER HELPERS =====================
function get_active_offer($game_id = null) {
    global $conn;
    $today = date('Y-m-d');

    // Prefer game-specific offer
    if ($game_id) {
        $stmt = $conn->prepare("
            SELECT * FROM offers 
            WHERE active = 1 
              AND (expires_at IS NULL OR expires_at >= ?) 
              AND game_id = ?
            ORDER BY discount_percent DESC 
            LIMIT 1
        ");
        $stmt->bind_param("si", $today, $game_id);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows) return $res->fetch_assoc();
    }

    // Fallback: global offer
    $stmt = $conn->prepare("
        SELECT * FROM offers 
        WHERE active = 1 
          AND (expires_at IS NULL OR expires_at >= ?) 
          AND game_id IS NULL
        ORDER BY discount_percent DESC 
        LIMIT 1
    ");
    $stmt->bind_param("s", $today);
    $stmt->execute();
    $res = $stmt->get_result();
    return $res->num_rows ? $res->fetch_assoc() : null;
}

function get_game_price($price, $game_id = null) {
    $offer = get_active_offer($game_id);
    $original = (float)$price;

    if ($offer) {
        $discount = (int)$offer['discount_percent'];
        $final = round($original * (1 - $discount / 100), 2);
        return [
            'original'  => $original,
            'final'     => $final,
            'discount'  => $discount,
            'has_offer' => true,
            'title'     => $offer['title']
        ];
    }

    return [
        'original'  => $original,
        'final'     => $original,
        'discount'  => null,
        'has_offer' => false,
        'title'     => null
    ];
}

function price_html($price, $game_id = null) {
    $p = get_game_price($price, $game_id);

    if ($p['final'] == 0) {
        return '<span class="game-price free">FREE</span>';
    }

    if ($p['has_offer']) {
        return '
            <div class="price-offer">
                <span class="original-price">Rs. ' . number_format($p['original'], 2) . '</span>
                <span class="game-price">Rs. ' . number_format($p['final'], 2) . '</span>
                <span class="discount-badge">-' . $p['discount'] . '%</span>
            </div>';
    }

    return '<span class="game-price">Rs. ' . number_format($p['final'], 2) . '</span>';
}


//game in lib or not 
function is_in_library($user_id, $game_id) {
    global $conn;
    $uid = (int)$user_id;
    $gid = (int)$game_id;
    $res = $conn->query("SELECT id FROM library WHERE user_id = $uid AND game_id = $gid LIMIT 1");
    return $res && $res->num_rows > 0;
}

/**
 * Render a single game card
 */
function render_game_card($game, $user = null) {
    $is_owned = false;
    if ($user) {
        $is_owned = is_in_library($user['id'], $game['id']);
    }
    ?>
    <div class="game-card">
      <a href="game-detail.php?id=<?= (int)$game['id'] ?>">
        <div class="game-cover">
          <img src="uploads/<?= e($game['image']) ?>" 
               alt="<?= e($game['name']) ?>"
               onerror="this.style.display='none'; this.parentElement.innerHTML='🎮';">
        </div>
      </a>

      <div class="game-body">
        <h3><?= e($game['name']) ?></h3>
        <p class="game-meta"><?= e($game['category']) ?></p>

        <?= price_html($game['price'], $game['id']) ?>

        <div class="game-actions">
          <a href="game-detail.php?id=<?= (int)$game['id'] ?>" class="btn btn-primary btn-sm">View</a>

          <?php if ($user): ?>
            <?php if ($is_owned): ?>
              <span class="btn btn-secondary btn-sm" style="opacity:0.7;cursor:default;">In Library</span>
            <?php else: ?>
              <a href="games.php?add=<?= (int)$game['id'] ?>" class="btn btn-secondary btn-sm">+ Cart</a>
            <?php endif; ?>
          <?php endif; ?>
        </div>
      </div>
    </div>
    <?php
}
?>
