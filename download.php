<?php
/**
 * Personalized game download
 * --------------------------
 * Requires login, checks ownership, injects product_key / email / api_base
 * from the database into the game ZIP, then streams it.
 *
 * Works with PHP ZipArchive when available.
 * Falls back to a pure-PHP ZIP builder (no extension required) when the
 * game package is a folder.
 */
include "config.php";
require_login();

$user = current_user();
$uid  = (int)$user['id'];
$gid  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($gid <= 0) {
    http_response_code(400);
    exit('Invalid game id.');
}

// Ownership + credentials from DB
$stmt = $conn->prepare("
    SELECT g.id, g.name, g.game_folder, l.product_key, u.email, u.name AS user_name
    FROM library l
    JOIN games g ON g.id = l.game_id
    JOIN users u ON u.id = l.user_id
    WHERE l.user_id = ? AND l.game_id = ?
    LIMIT 1
");
$stmt->bind_param('ii', $uid, $gid);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(403);
    exit('You do not own this game.');
}

$folder = trim((string)$row['game_folder']);
if ($folder === '') {
    http_response_code(404);
    exit('Game package not available.');
}

$baseDir = rtrim(str_replace('\\', '/', __DIR__), '/') . '/game_uploads/';
$candidates = [
    $baseDir . $folder,
    $baseDir . $folder . '.zip',
    $baseDir . basename($folder),
    $baseDir . basename($folder) . '.zip',
];

$zipPath  = null;
$dirPath  = null;

foreach ($candidates as $c) {
    if (is_file($c) && preg_match('/\.zip$/i', $c)) {
        $zipPath = $c;
        break;
    }
    if (is_dir($c)) {
        $dirPath = $c;
        break;
    }
}
if ($zipPath && !$dirPath) {
    $asDir = preg_replace('/\.zip$/i', '', $zipPath);
    if (is_dir($asDir)) {
        $dirPath = $asDir;
    }
}

if (!$zipPath && !$dirPath) {
    http_response_code(404);
    exit('Game file not found on server. Put the package in game_uploads/');
}

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
      || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
      || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');
$scheme = $https ? 'https' : 'http';
$host   = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$apiBase   = $scheme . '://' . $host . $scriptDir . '/game_api';

$productKey = trim((string)($row['product_key'] ?? ''));
$userEmail  = trim((string)($row['email'] ?? ''));
$userName   = trim((string)($row['user_name'] ?? ''));
$gameName   = $row['name'] ?: 'game';
$gameId     = (int)$row['id'];

$configData = [
    'api_base'    => $apiBase,
    'game_id'     => $gameId,
    'product_key' => $productKey,
    'user_email'  => $userEmail,
    'user_name'   => $userName,
    'issued_at'   => date('c'),
];
$licenseData = [
    'product_key' => $productKey,
    'email'       => $userEmail,
    'name'        => $userName,
    'game_id'     => $gameId,
    'game_name'   => $gameName,
    'issued_at'   => date('c'),
];

$configJson  = json_encode($configData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$licenseJson = json_encode($licenseData, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

$overrides = [
    'game/game_config.json' => $configJson,
    'game_config.json'      => $configJson,
    'game/license.json'     => $licenseJson,
    'license.json'          => $licenseJson,
];

$tmpZip = tempnam(sys_get_temp_dir(), 'gpdl_');
if ($tmpZip === false) {
    http_response_code(500);
    exit('Could not create temp file.');
}
@unlink($tmpZip);
$tmpZip .= '.zip';

$built = false;

// ---------- Method 1: ZipArchive (preferred) ----------
if (class_exists('ZipArchive')) {
    if ($zipPath) {
        if (!@copy($zipPath, $tmpZip)) {
            http_response_code(500);
            exit('Could not prepare download.');
        }
        $zip = new ZipArchive();
        if ($zip->open($tmpZip) === true) {
            foreach ($overrides as $entry => $content) {
                if ($zip->locateName($entry) !== false) {
                    $zip->deleteName($entry);
                }
                $zip->addFromString($entry, $content);
            }
            $apiConfigEntry = 'game_api/config.php';
            $idx = $zip->locateName($apiConfigEntry);
            if ($idx !== false) {
                $raw = $zip->getFromIndex($idx);
                if ($raw !== false) {
                    $patched = preg_replace(
                        '/\$GAME_ID\s*=\s*\d+\s*;/',
                        '$GAME_ID = ' . $gameId . ';',
                        $raw,
                        1
                    );
                    if ($patched !== null && $patched !== $raw) {
                        $zip->deleteName($apiConfigEntry);
                        $zip->addFromString($apiConfigEntry, $patched);
                    }
                }
            }
            $zip->close();
            $built = true;
        }
    } elseif ($dirPath) {
        $zip = new ZipArchive();
        if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true) {
            $dirPathN = rtrim(str_replace('\\', '/', $dirPath), '/');
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dirPathN, FilesystemIterator::SKIP_DOTS)
            );
            foreach ($iterator as $file) {
                if (!$file->isFile()) continue;
                $full = str_replace('\\', '/', $file->getPathname());
                $rel  = substr($full, strlen($dirPathN) + 1);
                if (isset($overrides[$rel])) {
                    $zip->addFromString($rel, $overrides[$rel]);
                } else {
                    $zip->addFile($full, $rel);
                }
            }
            foreach ($overrides as $entry => $content) {
                if ($zip->locateName($entry) === false) {
                    $zip->addFromString($entry, $content);
                }
            }
            $apiRel = 'game_api/config.php';
            if ($zip->locateName($apiRel) !== false) {
                $raw = $zip->getFromName($apiRel);
                if ($raw !== false) {
                    $patched = preg_replace(
                        '/\$GAME_ID\s*=\s*\d+\s*;/',
                        '$GAME_ID = ' . $gameId . ';',
                        $raw,
                        1
                    );
                    if ($patched !== null) {
                        $zip->deleteName($apiRel);
                        $zip->addFromString($apiRel, $patched);
                    }
                }
            }
            $zip->close();
            $built = true;
        }
    }
}

// ---------- Method 2: pure-PHP ZIP from folder (no ZipArchive needed) ----------
if (!$built) {
    $sourceDir = $dirPath;
    if (!$sourceDir && $zipPath) {
        @unlink($tmpZip);
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>Enable ZIP</title>
        <style>body{font-family:system-ui;background:#0a0e1a;color:#fff;padding:2rem;line-height:1.6}
        code{background:#1a2038;padding:2px 6px;border-radius:4px}.box{background:#12172b;border:1px solid #1e293b;border-radius:12px;padding:1.5rem;max-width:640px}
        h1{color:#00e5ff}ol{margin-left:1.2rem}</style></head><body><div class="box">';
        echo '<h1>PHP Zip extension is disabled</h1>';
        echo '<p>GamePoint needs the <code>zip</code> extension to inject your license into a .zip package.</p>';
        echo '<h3>Fix in XAMPP (1 minute)</h3><ol>';
        echo '<li>Open <code>C:\\xampp\\php\\php.ini</code></li>';
        echo '<li>Find <code>;extension=zip</code> and change it to <code>extension=zip</code></li>';
        echo '<li>Save, then Stop + Start Apache in XAMPP</li>';
        echo '<li>Click Install again</li>';
        echo '</ol>';
        echo '<p><strong>Or without enabling zip:</strong> extract the game into folder<br>';
        echo '<code>game_uploads\\Bully\\</code> (contents of Bully.zip inside that folder),<br>';
        echo 'and set games.game_folder to <code>Bully</code>. Then Install works with pure PHP.</p>';
        echo '</div></body></html>';
        exit;
    }

    $files = [];
    $sourceDir = rtrim(str_replace('\\', '/', $sourceDir), '/');
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($sourceDir, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if (!$file->isFile()) continue;
        $full = str_replace('\\', '/', $file->getPathname());
        $rel  = substr($full, strlen($sourceDir) + 1);
        if (isset($overrides[$rel])) {
            $files[$rel] = $overrides[$rel];
        } else {
            $files[$rel] = $full;
        }
    }
    foreach ($overrides as $entry => $content) {
        if (!isset($files[$entry])) {
            $files[$entry] = $content;
        }
    }

    if (isset($files['game_api/config.php'])) {
        $src = $files['game_api/config.php'];
        if (is_string($src) && is_file($src)) {
            $raw = file_get_contents($src);
            $files['game_api/config.php'] = preg_replace(
                '/\$GAME_ID\s*=\s*\d+\s*;/',
                '$GAME_ID = ' . $gameId . ';',
                $raw,
                1
            );
        } elseif (is_string($src) && strpos($src, '<?php') !== false) {
            $files['game_api/config.php'] = preg_replace(
                '/\$GAME_ID\s*=\s*\d+\s*;/',
                '$GAME_ID = ' . $gameId . ';',
                $src,
                1
            );
        }
    }

    if (!gp_write_simple_zip($tmpZip, $files)) {
        @unlink($tmpZip);
        http_response_code(500);
        exit('Could not build game package.');
    }
    $built = true;
}

if (!$built || !is_file($tmpZip)) {
    @unlink($tmpZip);
    http_response_code(500);
    exit('Could not build download.');
}

$safeName = preg_replace('/[^a-zA-Z0-9_\- ]+/', '', $gameName);
$safeName = trim(preg_replace('/\s+/', '_', $safeName)) ?: 'game';
$downloadName = $safeName . '_licensed.zip';

header('Content-Type: application/zip');
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($tmpZip));
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($tmpZip);
@unlink($tmpZip);
exit;

function gp_write_simple_zip($outPath, array $files)
{
    $out = fopen($outPath, 'wb');
    if (!$out) return false;

    $offset = 0;
    $central = '';
    $count = 0;

    foreach ($files as $name => $src) {
        $name = str_replace('\\', '/', $name);
        if ($name === '' || substr($name, -1) === '/') continue;

        if (is_string($src) && is_file($src)) {
            $data = file_get_contents($src);
            if ($data === false) continue;
        } else {
            $data = (string)$src;
        }

        $size = strlen($data);
        $crc  = crc32($data);
        if ($crc < 0) $crc = $crc + 0x100000000;

        $nameLen = strlen($name);
        $modTime = gp_dos_time(time());
        $modDate = gp_dos_date(time());

        $local = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, $modTime, $modDate, $crc, $size, $size, $nameLen, 0);
        $local .= $name;
        fwrite($out, $local);
        fwrite($out, $data);

        $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, $modTime, $modDate, $crc, $size, $size, $nameLen, 0, 0, 0, 0, 0, $offset);
        $central .= $name;

        $offset += strlen($local) + $size;
        $count++;
    }

    $centralOffset = $offset;
    $centralSize   = strlen($central);
    fwrite($out, $central);
    $end = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, $centralSize, $centralOffset, 0);
    fwrite($out, $end);
    fclose($out);
    return $count > 0;
}

function gp_dos_time($ts)
{
    $t = getdate($ts);
    return ($t['hours'] << 11) | ($t['minutes'] << 5) | (int)($t['seconds'] / 2);
}

function gp_dos_date($ts)
{
    $t = getdate($ts);
    return ((($t['year'] - 1980) << 9) | ($t['mon'] << 5) | $t['mday']);
}
