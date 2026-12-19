<?php
// algorithm.php — Hybrid Recommendation System (Similarity-Score Driven)

if (!isset($conn)) {
    include_once "config.php";
}

/**
 * Main entry point
 * Set $return_scores = true to also get the scores
 */
function hybrid_recommendations($user_id = null, $game_id = null, $limit = 4, $return_scores = false) {
    global $conn;

    $limit = max(1, (int)$limit);

    // Related games for a single game page
    if ($game_id !== null) {
        return get_related_games((int)$game_id, $user_id, $limit, $return_scores);
    }

    // Logged-in user → personalized by similarity score
    if ($user_id) {
        $owned = get_user_owned_games($user_id);

        $series_games   = get_series_recommendations($user_id, $owned, $limit * 3);
        $content_based  = content_based_recommendations($user_id, $limit * 4);
        $collaborative  = collaborative_recommendations($user_id, $limit * 4);

        $scores = [];

        // Series = strongest signal
        foreach ($series_games as $gid => $score) {
            $scores[$gid] = ($scores[$gid] ?? 0) + ($score * 2.5);
        }

        // Content-based (genre/category)
        foreach ($content_based as $gid => $score) {
            $scores[$gid] = ($scores[$gid] ?? 0) + ($score * 1.0);
        }

        // Collaborative
        foreach ($collaborative as $gid => $score) {
            $scores[$gid] = ($scores[$gid] ?? 0) + ($score * 0.8);
        }

        // Remove already owned
        foreach ($owned as $oid) {
            unset($scores[$oid]);
        }

        // Highest similarity score first
        arsort($scores);

        $top_ids = array_slice(array_keys($scores), 0, $limit);

        // Fill remaining slots with popular games if needed
        if (count($top_ids) < $limit) {
            $popular = get_popular_games($limit + 8);
            foreach ($popular as $p) {
                if (!in_array($p['id'], $top_ids) && !in_array($p['id'], $owned)) {
                    $top_ids[] = $p['id'];
                    $scores[$p['id']] = 0.1;
                    if (count($top_ids) >= $limit) break;
                }
            }
        }

        $games = fetch_games_by_ids($top_ids);

        if ($return_scores) {
            $final_scores = [];
            foreach ($top_ids as $id) {
                $final_scores[$id] = round($scores[$id] ?? 0, 3);
            }
            return ['games' => $games, 'scores' => $final_scores];
        }

        return $games;
    }

    // Guest → Popular
    $games = get_popular_games($limit);
    if ($return_scores) {
        return ['games' => $games, 'scores' => []];
    }
    return $games;
}

/**
 * SERIES RECOMMENDATIONS + Title Similarity
 */
function get_series_recommendations($user_id, $owned_ids, $limit = 10) {
    global $conn;

    if (empty($owned_ids)) return [];

    $placeholders = implode(',', array_fill(0, count($owned_ids), '?'));
    $types = str_repeat('i', count($owned_ids));

    $stmt = $conn->prepare("SELECT id, name FROM games WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$owned_ids);
    $stmt->execute();
    $res = $stmt->get_result();

    $owned_titles = [];
    while ($row = $res->fetch_assoc()) {
        $owned_titles[$row['id']] = $row['name'];
    }

    $series_scores = [];

    foreach ($owned_titles as $owned_title) {
        $keywords = extract_series_keywords($owned_title);

        foreach ($keywords as $keyword) {
            $like = '%' . $conn->real_escape_string($keyword) . '%';

            $sql = "
                SELECT id, name 
                FROM games 
                WHERE name LIKE ? 
                  AND id NOT IN ($placeholders)
                LIMIT 25
            ";
            $stmt = $conn->prepare($sql);
            $params = array_merge([$like], $owned_ids);
            $bind_types = 's' . $types;
            $stmt->bind_param($bind_types, ...$params);
            $stmt->execute();
            $matches = $stmt->get_result();

            while ($g = $matches->fetch_assoc()) {
                $score = 1.2;
                similar_text(strtolower($owned_title), strtolower($g['name']), $percent);
                $score += ($percent / 100) * 1.5;
                $series_scores[$g['id']] = max($series_scores[$g['id']] ?? 0, $score);
            }
        }
    }

    arsort($series_scores);
    return array_slice($series_scores, 0, $limit, true);
}

/**
 * Extract possible series names from a game title
 */
function extract_series_keywords($title) {
    $title = trim($title);
    $keywords = [];

    $known = [
        'gta'               => 'GTA',
        'grand theft auto'  => 'Grand Theft Auto',
        'call of duty'      => 'Call of Duty',
        'cod'               => 'Call of Duty',
        "assassin's creed"  => "Assassin's Creed",
        'assassins creed'   => "Assassin's Creed",
        'far cry'           => 'Far Cry',
        'resident evil'     => 'Resident Evil',
        'final fantasy'     => 'Final Fantasy',
        'need for speed'    => 'Need for Speed',
        'nfs'               => 'Need for Speed',
        'battlefield'       => 'Battlefield',
        'fifa'              => 'FIFA',
        'nba 2k'            => 'NBA 2K',
        'mortal kombat'     => 'Mortal Kombat',
        'street fighter'    => 'Street Fighter',
        'god of war'        => 'God of War',
        'the last of us'    => 'The Last of Us',
        'red dead'          => 'Red Dead',
        'halo'              => 'Halo',
        'doom'              => 'Doom',
        'metro'             => 'Metro',
        'tomb raider'       => 'Tomb Raider',
        'batman'            => 'Batman',
        'spider-man'        => 'Spider-Man',
        'spiderman'         => 'Spider-Man',
        'cyberpunk'         => 'Cyberpunk',
        'witcher'           => 'Witcher',
        'elder scrolls'     => 'Elder Scrolls',
        'fallout'           => 'Fallout',
        'dark souls'        => 'Dark Souls',
        'elden ring'        => 'Elden Ring',
        'horizon'           => 'Horizon',
        'uncharted'         => 'Uncharted',
        'last of us'        => 'The Last of Us',
    ];

    $lower = strtolower($title);

    foreach ($known as $needle => $series) {
        if (strpos($lower, $needle) !== false) {
            $keywords[] = $series;
        }
    }

    $clean = preg_replace('/\b(iv|v|vi|vii|viii|ix|x|\d+|remastered|definitive|edition|goty|hd|ultimate|deluxe|gold|complete)\b/i', '', $title);
    $clean = preg_replace('/[:\-–—].*$/', '', $clean);
    $clean = trim(preg_replace('/\s+/', ' ', $clean));

    $words = explode(' ', $clean);
    if (count($words) >= 2) {
        $keywords[] = $words[0] . ' ' . $words[1];
    }
    if (count($words) >= 1 && strlen($words[0]) > 3) {
        $keywords[] = $words[0];
    }

    return array_unique(array_filter($keywords));
}

/**
 * Content-Based Filtering
 */
function content_based_recommendations($user_id, $limit = 15) {
    global $conn;

    $stmt = $conn->prepare("
        SELECT g.category, COUNT(*) as cnt
        FROM games g
        WHERE g.id IN (
            SELECT game_id FROM library WHERE user_id = ?
            UNION
            SELECT game_id FROM cart WHERE user_id = ?
        )
        GROUP BY g.category
        ORDER BY cnt DESC
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $preferred_categories = [];
    while ($row = $res->fetch_assoc()) {
        $preferred_categories[$row['category']] = (int)$row['cnt'];
    }

    if (empty($preferred_categories)) {
        return [];
    }

    $cats = array_keys($preferred_categories);
    $placeholders = implode(',', array_fill(0, count($cats), '?'));
    $types = str_repeat('s', count($cats));

    $sql = "
        SELECT id, name, category
        FROM games
        WHERE category IN ($placeholders)
          AND id NOT IN (SELECT game_id FROM library WHERE user_id = ?)
        ORDER BY id DESC
        LIMIT 60
    ";
    $params = array_merge($cats, [$user_id]);
    $types .= 'i';

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $candidates = $stmt->get_result();

    $scores = [];
    $max_pref = max($preferred_categories);

    while ($game = $candidates->fetch_assoc()) {
        $cat_score = $preferred_categories[$game['category']] / $max_pref;
        $scores[$game['id']] = $cat_score;
    }

    arsort($scores);
    return array_slice($scores, 0, $limit, true);
}

/**
 * Collaborative Filtering
 */
function collaborative_recommendations($user_id, $limit = 15) {
    global $conn;

    $owned = get_user_owned_games($user_id);
    if (empty($owned)) return [];

    $placeholders = implode(',', array_fill(0, count($owned), '?'));
    $types = str_repeat('i', count($owned));

    $sql = "
        SELECT l.game_id, COUNT(DISTINCT l.user_id) as co_count
        FROM library l
        WHERE l.user_id IN (
            SELECT DISTINCT user_id FROM library
            WHERE game_id IN ($placeholders)
              AND user_id != ?
        )
        AND l.game_id NOT IN ($placeholders)
        GROUP BY l.game_id
        ORDER BY co_count DESC
        LIMIT 50
    ";

    $params = array_merge($owned, [$user_id], $owned);
    $types = str_repeat('i', count($owned)) . 'i' . str_repeat('i', count($owned));

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();

    $scores = [];
    $max_co = 1;

    while ($row = $res->fetch_assoc()) {
        $scores[$row['game_id']] = (int)$row['co_count'];
        if ($row['co_count'] > $max_co) $max_co = $row['co_count'];
    }

    foreach ($scores as $gid => $cnt) {
        $scores[$gid] = $cnt / $max_co;
    }

    arsort($scores);
    return array_slice($scores, 0, $limit, true);
}

/**
 * Related games for a specific game page
 */
function get_related_games($game_id, $user_id = null, $limit = 4, $return_scores = false) {
    global $conn;

    $stmt = $conn->prepare("SELECT name, category FROM games WHERE id = ?");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $game = $stmt->get_result()->fetch_assoc();
    if (!$game) {
        return $return_scores ? ['games' => [], 'scores' => []] : [];
    }

    $scores = [];

    // 1. Same series + title similarity
    $keywords = extract_series_keywords($game['name']);
    foreach ($keywords as $keyword) {
        $like = '%' . $conn->real_escape_string($keyword) . '%';
        $stmt = $conn->prepare("SELECT id, name FROM games WHERE name LIKE ? AND id != ? LIMIT 20");
        $stmt->bind_param("si", $like, $game_id);
        $stmt->execute();
        $res = $stmt->get_result();

        while ($r = $res->fetch_assoc()) {
            $score = 2.0;
            similar_text(strtolower($game['name']), strtolower($r['name']), $percent);
            $score += ($percent / 100) * 1.8;
            $scores[$r['id']] = max($scores[$r['id']] ?? 0, $score);
        }
    }

    // 2. Same category
    $stmt = $conn->prepare("SELECT id, name FROM games WHERE category = ? AND id != ? ORDER BY id DESC LIMIT 25");
    $stmt->bind_param("si", $game['category'], $game_id);
    $stmt->execute();
    $res = $stmt->get_result();
    $idx = 0;
    while ($r = $res->fetch_assoc()) {
        $cat_score = 1.1 - ($idx * 0.025);
        similar_text(strtolower($game['name']), strtolower($r['name']), $percent);
        $cat_score += ($percent / 100) * 0.6;
        $scores[$r['id']] = ($scores[$r['id']] ?? 0) + $cat_score;
        $idx++;
    }

    // 3. Collaborative
    $stmt = $conn->prepare("
        SELECT l2.game_id, COUNT(*) as cnt
        FROM library l1
        JOIN library l2 ON l1.user_id = l2.user_id AND l2.game_id != l1.game_id
        WHERE l1.game_id = ?
        GROUP BY l2.game_id
        ORDER BY cnt DESC
        LIMIT 25
    ");
    $stmt->bind_param("i", $game_id);
    $stmt->execute();
    $res = $stmt->get_result();

    $max_co = 1;
    $collab = [];
    while ($r = $res->fetch_assoc()) {
        $collab[$r['game_id']] = (int)$r['cnt'];
        if ($r['cnt'] > $max_co) $max_co = $r['cnt'];
    }
    foreach ($collab as $gid => $cnt) {
        $scores[$gid] = ($scores[$gid] ?? 0) + (($cnt / $max_co) * 1.4);
    }

    // Exclude owned
    if ($user_id) {
        $owned = get_user_owned_games($user_id);
        foreach ($owned as $oid) unset($scores[$oid]);
    }
    unset($scores[$game_id]);

    arsort($scores);
    $top_ids = array_slice(array_keys($scores), 0, $limit);

    // Fallback
    if (count($top_ids) < $limit) {
        $popular = get_popular_games($limit + 6);
        foreach ($popular as $p) {
            if ($p['id'] != $game_id && !in_array($p['id'], $top_ids)) {
                $top_ids[] = $p['id'];
                $scores[$p['id']] = 0.1;
                if (count($top_ids) >= $limit) break;
            }
        }
    }

    $games = fetch_games_by_ids($top_ids);

    if ($return_scores) {
        $final_scores = [];
        foreach ($top_ids as $id) {
            $final_scores[$id] = round($scores[$id] ?? 0, 3);
        }
        return ['games' => $games, 'scores' => $final_scores];
    }

    return $games;
}

/**
 * Popular games
 */
function get_popular_games($limit = 4) {
    global $conn;

    $sql = "
        SELECT g.*, 
               (SELECT COUNT(*) FROM library WHERE game_id = g.id) +
               (SELECT COUNT(*) FROM cart WHERE game_id = g.id) AS popularity
        FROM games g
        ORDER BY popularity DESC, g.id DESC
        LIMIT ?
    ";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $limit);
    $stmt->execute();
    $res = $stmt->get_result();

    $games = [];
    while ($row = $res->fetch_assoc()) {
        unset($row['popularity']);
        $games[] = $row;
    }

    if (empty($games)) {
        $res = $conn->query("SELECT * FROM games ORDER BY id DESC LIMIT $limit");
        while ($row = $res->fetch_assoc()) {
            $games[] = $row;
        }
    }

    return $games;
}

/**
 * Helper: Get list of game IDs the user already owns
 */
function get_user_owned_games($user_id) {
    global $conn;
    $ids = [];

    $stmt = $conn->prepare("
        SELECT game_id FROM library WHERE user_id = ?
        UNION
        SELECT game_id FROM cart WHERE user_id = ?
    ");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $ids[] = (int)$row['game_id'];
    }
    return $ids;
}

/**
 * Helper: Fetch full game rows by IDs (preserving order)
 */
function fetch_games_by_ids(array $ids) {
    global $conn;
    if (empty($ids)) return [];

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $stmt = $conn->prepare("SELECT * FROM games WHERE id IN ($placeholders)");
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $res = $stmt->get_result();

    $map = [];
    while ($row = $res->fetch_assoc()) {
        $map[$row['id']] = $row;
    }

    $ordered = [];
    foreach ($ids as $id) {
        if (isset($map[$id])) {
            $ordered[] = $map[$id];
        }
    }
    return $ordered;
}