<?php
/**
 * Configuration Base de Données - RMC BTP SARL
 * Compatible :
 * 1. Production Officielle HOSTINGER (rmcbtpsarl.com)
 * 2. Développement Local XAMPP (Windows)
 * 3. Environnement de Test InfinityFree
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Définir le fuseau horaire du Cameroun (UTC+1)
date_default_timezone_set('Africa/Douala');

// Directives d'upload et mémoire pour photos haute résolution
@ini_set('upload_max_filesize', '64M');
@ini_set('post_max_size', '64M');
@ini_set('memory_limit', '256M');

define('SITE_NAME', 'RMC BTP SARL');
define('SITE_SLOGAN', 'Construire aujourd\'hui les solutions de demain');
define('ADMIN_EMAIL', 'info@rmcbtp.com');

// Détection de l'environnement
$host = $_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost';
$is_local = (
    (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) &&
    PHP_OS_FAMILY === 'Windows' && file_exists('C:/xampp')
);

$is_infinityfree = (
    strpos($host, 'infinityfree') !== false ||
    strpos($host, 'free.nf') !== false ||
    strpos($host, 'gt.tc') !== false ||
    strpos($host, 'epizy.com') !== false
);

// -----------------------------------------------------------------------------
// IDENTIFIANTS OFFICIELS DE CONNEXION
// -----------------------------------------------------------------------------
if (!defined('DB_HOST')) {
    if ($is_local) {
        // 1. Environnement Local XAMPP
        define('DB_HOST', '127.0.0.1');
        define('DB_USER', 'root');
        define('DB_PASS', '');
        define('DB_NAME', 'rmcbtp_db');
        define('SITE_URL', 'http://localhost/rmcbtpsarl');
    } elseif ($is_infinityfree) {
        // 2. Environnement de Test InfinityFree
        define('DB_HOST', 'sql113.infinityfree.com');
        define('DB_USER', 'if0_39882531');
        define('DB_PASS', 'cmTJtR2Z2yq8MO');
        define('DB_NAME', 'if0_39882531_rmcbtp');
        define('SITE_URL', 'http://' . $host);
    } else {
        // 3. ENVIRONNEMENT DE PRODUCTION HOSTINGER (rmcbtpsarl.com)
        define('DB_HOST', 'localhost');
        define('DB_USER', 'u864783662_usr_YLmKYc9Z');
        define('DB_PASS', '5Xg^@9yATni');
        define('DB_NAME', 'u864783662_db_YLmKYc9Z');
        define('SITE_URL', (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https://' : 'http://') . $host);
    }
}

// Variables requises par les scanners et installeurs automatiques Hostinger / cPanel
$db_host = DB_HOST;
$db_user = DB_USER;
$db_pass = DB_PASS;
$db_name = DB_NAME;

/**
 * Initialisation de la connexion PDO
 */
function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        $pdo = new PDO(
            "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_TIMEOUT => 5,
            ]
        );
    } catch (PDOException $e) {
        // Tentative de fallback si besoin
        try {
            $pdo = new PDO(
                "mysql:host=localhost;dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false,
                    PDO::ATTR_TIMEOUT => 5,
                ]
            );
        } catch (PDOException $e2) {
            die("Erreur critique de connexion à la base de données : " . $e2->getMessage());
        }
    }

    // Fuseau horaire MySQL Cameroun (UTC+1)
    try {
        $pdo->exec("SET time_zone = '+01:00'");
    } catch (Exception $e) {}

    // Auto-installation si la base est encore vierge
    try {
        $check = $pdo->query("SHOW TABLES LIKE 'settings'");
        if (!$check->fetch()) {
            $dumpFile = __DIR__ . '/../rmcbtp_db_export.sql';
            if (!file_exists($dumpFile)) {
                $dumpFile = __DIR__ . '/../database.sql';
            }
            if (file_exists($dumpFile)) {
                $sql = file_get_contents($dumpFile);
                if (!empty($sql)) {
                    $pdo->exec($sql);
                }
            }
        }
    } catch (Exception $e) {}

    // Auto-réparation unique de l'encodage CP850 (mojibake ├®, ┼Æ, etc.) si présent en base
    try {
        $flagStmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'encoding_cp850_fixed' LIMIT 1");
        $flagStmt->execute();
        if ($flagStmt->fetchColumn() !== '1' && function_exists('iconv')) {
            $tablesToFix = ['articles', 'media', 'messages', 'projects', 'services', 'testimonials', 'page_visuals', 'settings'];
            foreach ($tablesToFix as $tbl) {
                $exists = $pdo->query("SHOW TABLES LIKE '$tbl'")->fetch();
                if (!$exists) continue;
                $pkRow = $pdo->query("SHOW KEYS FROM `$tbl` WHERE Key_name = 'PRIMARY'")->fetch(PDO::FETCH_ASSOC);
                if (!$pkRow) continue;
                $pk = $pkRow['Column_name'];

                $rows = $pdo->query("SELECT * FROM `$tbl`")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($rows as $row) {
                    $updates = [];
                    $params = [];
                    foreach ($row as $col => $val) {
                        if ($col === $pk || !is_string($val) || $val === '') continue;
                        if (!preg_match('/[\x{2500}-\x{257F}]|├|┬|┤|┼/u', $val)) continue;
                        $decoded = @iconv('UTF-8', 'CP850//IGNORE', $val);
                        if ($decoded !== false && $decoded !== '' && $decoded !== $val && mb_check_encoding($decoded, 'UTF-8')) {
                            $updates[] = "`$col` = ?";
                            $params[] = $decoded;
                        }
                    }
                    if (!empty($updates)) {
                        $params[] = $row[$pk];
                        $pdo->prepare("UPDATE `$tbl` SET " . implode(', ', $updates) . " WHERE `$pk` = ?")->execute($params);
                    }
                }
            }
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('encoding_cp850_fixed', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    // Mise à jour unique des visuels Avant/Après si ils pointent encore vers des portraits ou fichiers absents
    try {
        $baFlag = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'ba_defaults_fixed' LIMIT 1");
        $baFlag->execute();
        if ($baFlag->fetchColumn() !== '1') {
            $pdo->prepare("UPDATE page_visuals SET image_url = 'images/IMG-20261015-WA0129.jpg', default_url = 'images/IMG-20261015-WA0129.jpg' WHERE section_key = 'ba_before' AND (image_url LIKE '%_JMP6244%' OR image_url LIKE 'uploads/visuals/%')")->execute();
            $pdo->prepare("UPDATE page_visuals SET image_url = 'images/IMG-20261029-WA0104.jpg', default_url = 'images/IMG-20261029-WA0104.jpg' WHERE section_key = 'ba_after' AND (image_url LIKE '%_JMP6225%' OR image_url LIKE 'uploads/visuals/%')")->execute();
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('ba_defaults_fixed', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    // Mise à jour unique des images des services pour remplacer les photos génériques ou absentes par des clichés authentiques RMC BTP
    try {
        $srvFlag = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'services_images_authentic_v3' LIMIT 1");
        $srvFlag->execute();
        if ($srvFlag->fetchColumn() !== '1') {
            $authenticByOrder = [
                'images/IMG-20261015-WA0129.jpg',
                'images/IMG-20261029-WA0125.jpg',
                'images/IMG-20261029-WA0105.jpg',
                'images/IMG-20261029-WA0099.jpg',
                'images/IMG-20261015-WA0054.jpg',
                'images/IMG-20261029-WA0108.jpg',
            ];
            $allSrv = $pdo->query("SELECT id, image FROM services ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $uStmt = $pdo->prepare("UPDATE services SET image = ? WHERE id = ?");
            foreach ($allSrv as $i => $sRow) {
                $curImg = ltrim(preg_replace('/\?.*$/', '', (string)$sRow['image']), '/');
                $isGeneric = (strpos($curImg, 'services-') !== false || strpos($curImg, '_JMP6286') !== false);
                $isMissing = ($curImg === '' || !file_exists(__DIR__ . '/../' . $curImg));
                if ($isGeneric || $isMissing) {
                    $newImg = $authenticByOrder[$i % count($authenticByOrder)];
                    $uStmt->execute([$newImg, $sRow['id']]);
                }
            }
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('services_images_authentic_v3', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    // Correction unique du compteur stats_projects de 700 à 70
    try {
        $statFlag = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'stats_projects_70_fixed' LIMIT 1");
        $statFlag->execute();
        if ($statFlag->fetchColumn() !== '1') {
            $pdo->prepare("UPDATE settings SET setting_value = '70' WHERE setting_key = 'stats_projects' AND setting_value = '700'")->execute();
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('stats_projects_70_fixed', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    // Remplacement des mentions FREE BTP par RMC BTP et des images génériques articles/projets
    try {
        $artFlag = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'articles_and_brand_rmc_v1' LIMIT 1");
        $artFlag->execute();
        if ($artFlag->fetchColumn() !== '1') {
            $pdo->exec("UPDATE articles SET title = REPLACE(REPLACE(title, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP'), summary = REPLACE(REPLACE(summary, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP'), content = REPLACE(REPLACE(content, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP')");
            $pdo->exec("UPDATE services SET short_desc = REPLACE(REPLACE(short_desc, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP'), full_desc = REPLACE(REPLACE(full_desc, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP')");
            $pdo->exec("UPDATE projects SET description = REPLACE(REPLACE(description, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP')");

            $artImgs = ['images/IMG-20261015-WA0054.jpg', 'images/IMG-20261029-WA0100.jpg', 'images/IMG-20261029-WA0105.jpg'];
            $allArt = $pdo->query("SELECT id, image FROM articles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
            $uArt = $pdo->prepare("UPDATE articles SET image = ? WHERE id = ?");
            foreach ($allArt as $i => $aRow) {
                $cur = ltrim(preg_replace('/\?.*$/', '', (string)$aRow['image']), '/');
                if ($cur === '' || strpos($cur, 'image_') !== false || !file_exists(__DIR__ . '/../' . $cur)) {
                    $uArt->execute([$artImgs[$i % count($artImgs)], $aRow['id']]);
                }
            }

            $projImgs = ['images/IMG-20261029-WA0104.jpg', 'images/IMG-20261029-WA0125.jpg', 'images/IMG-20261015-WA0129.jpg', 'images/IMG-20261029-WA0099.jpg', 'images/IMG-20261029-WA0105.jpg', 'images/IMG-20261029-WA0108.jpg'];
            $allProj = $pdo->query("SELECT id, main_image FROM projects ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            $uProj = $pdo->prepare("UPDATE projects SET main_image = ? WHERE id = ?");
            foreach ($allProj as $i => $pRow) {
                $cur = ltrim(preg_replace('/\?.*$/', '', (string)$pRow['main_image']), '/');
                if ($cur === '' || strpos($cur, 'project-') !== false || !file_exists(__DIR__ . '/../' . $cur)) {
                    $uProj->execute([$projImgs[$i % count($projImgs)], $pRow['id']]);
                }
            }

            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('articles_and_brand_rmc_v1', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    // Remplacement des mentions FREE BTP dans les témoignages
    try {
        $testFlag = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'testimonials_brand_rmc_v1' LIMIT 1");
        $testFlag->execute();
        if ($testFlag->fetchColumn() !== '1') {
            $pdo->exec("UPDATE testimonials SET comment = REPLACE(REPLACE(comment, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP'), company = REPLACE(REPLACE(company, 'FREE BTP SARL', 'RMC BTP SARL'), 'FREE BTP', 'RMC BTP')");
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('testimonials_brand_rmc_v1', '1') ON DUPLICATE KEY UPDATE setting_value = '1'")->execute();
        }
    } catch (Exception $e) {}

    return $pdo;
}

$pdo = getDBConnection();

/**
 * Récupérer un paramètre dans la table settings avec valeur par défaut
 */
function getSetting($key, $default = '') {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ? LIMIT 1");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Fonction de récupération de tous les paramètres du site
 */
function getSiteSettings($pdo) {
    static $settings = null;
    if ($settings !== null) {
        return $settings;
    }
    $settings = [];
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    } catch (Exception $e) {}
    return $settings;
}

/**
 * Nettoyage des entrées utilisateurs
 */
function sanitize($data) {
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(trim((string)$data), ENT_QUOTES, 'UTF-8');
}

/**
 * Convertit une URL vidéo (YouTube, Vimeo, MP4 direct) en structure embed
 */
function parseVideoEmbed($url) {
    if (empty($url)) return null;
    $url = trim($url);

    // YouTube
    $youtubeId = null;
    if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/|youtube\.com\/shorts\/)([^"&?\/ ]{11})/i', $url, $matches)) {
        $youtubeId = $matches[1];
    }

    if ($youtubeId) {
        $embedUrl = "https://www.youtube-nocookie.com/embed/" . $youtubeId . "?rel=0&modestbranding=1";
        return [
            'type' => 'youtube',
            'id' => $youtubeId,
            'url' => $url,
            'embed_url' => $embedUrl,
            'thumb' => "https://img.youtube.com/vi/{$youtubeId}/hqdefault.jpg",
            'embed_html' => '<iframe src="' . $embedUrl . '" title="Vidéo Chantier BTP" style="position: absolute; top:0; left:0; width:100%; height:100%; border:0; border-radius:8px;" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe>'
        ];
    }

    // Direct MP4
    if (preg_match('/\.(mp4|webm|ogg)$/i', $url) || strpos($url, 'uploads/') !== false) {
        return [
            'type' => 'local',
            'url' => $url,
            'embed_url' => $url,
            'thumb' => '',
            'embed_html' => '<video controls playsinline preload="metadata" style="width:100%; height:100%; object-fit:cover; border-radius:8px; background:#000;"><source src="' . htmlspecialchars($url) . '" type="video/mp4">Votre navigateur ne supporte pas la vidéo HTML5.</video>'
        ];
    }

    return [
        'type' => 'iframe',
        'url' => $url,
        'embed_url' => $url,
        'thumb' => '',
        'embed_html' => '<iframe src="' . htmlspecialchars($url) . '" style="position: absolute; top:0; left:0; width:100%; height:100%; border:0; border-radius:8px;" allowfullscreen></iframe>'
    ];
}

/**
 * Retourne le dossier racine persistant pour les uploads (situé hors du dossier déployé par Git).
 * En local : C:\xampp\htdocs\rmcbtp_uploads
 * Sur Hostinger : /home/.../domains/.../rmcbtp_uploads
 */
function getPersistentUploadRoot() {
    static $root = null;
    if ($root !== null) {
        return $root;
    }

    $external = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'rmcbtp_uploads';
    if (!is_dir($external)) {
        @mkdir($external, 0755, true);
    }

    if (is_dir($external) && is_writable($external)) {
        $root = $external;
        return $root;
    }

    // Repli sécurisé si l'hébergeur bloque l'accès au dossier parent (open_basedir)
    $local = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads';
    if (!is_dir($local)) {
        @mkdir($local, 0755, true);
    }
    $root = $local;
    return $root;
}

/**
 * Enregistre un fichier uploadé dans le stockage persistant et retourne son URL passerelle.
 */
function savePersistentUpload($tmpName, $subFolder, $filename) {
    $subFolder = trim(preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$subFolder));
    $filename = basename((string)$filename);
    if ($subFolder === '' || $filename === '' || empty($tmpName)) {
        return false;
    }

    $root = getPersistentUploadRoot();
    $targetDir = $root . DIRECTORY_SEPARATOR . $subFolder;
    if (!is_dir($targetDir)) {
        @mkdir($targetDir, 0755, true);
    }

    $dest = $targetDir . DIRECTORY_SEPARATOR . $filename;
    if (@move_uploaded_file($tmpName, $dest)) {
        return 'media.php?f=' . $subFolder . '/' . $filename;
    }
    return false;
}

/**
 * Résout le chemin physique sur disque d'un média (media.php?f=... ou uploads/...).
 * Retourne null si le fichier n'existe pas.
 */
function resolveMediaDiskPath($path) {
    $path = trim((string)$path);
    if ($path === '') {
        return null;
    }

    $rel = '';
    if (preg_match('#^/?media\.php\?f=([^&]+)#i', $path, $m)) {
        $rel = urldecode($m[1]);
    } else {
        $clean = preg_replace('/\?.*$/', '', $path);
        $clean = ltrim(str_replace('\\', '/', $clean), '/');
        if (strpos($clean, 'uploads/') === 0) {
            $rel = substr($clean, strlen('uploads/'));
        }
    }

    $rel = str_replace('\\', '/', ltrim($rel, '/'));
    if ($rel === '' || strpos($rel, '..') !== false) {
        return null;
    }

    $extPath = getPersistentUploadRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($extPath)) {
        return $extPath;
    }

    $legacyPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    if (is_file($legacyPath)) {
        return $legacyPath;
    }

    return null;
}

/**
 * Résolution des chemins d'images avec cache-busting automatique
 */
function resolveImage($path, $fallback = 'images/bg_1.jpg') {
    if (empty($path)) {
        $clean = $fallback;
    } elseif (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    } else {
        $diskMedia = resolveMediaDiskPath($path);
        if ($diskMedia !== null) {
            if (preg_match('#^/?media\.php\?f=([^&]+)#i', $path, $m)) {
                return 'media.php?f=' . urldecode($m[1]) . '&v=' . filemtime($diskMedia);
            }
            $cleanNoQ = ltrim(preg_replace('/\?.*$/', '', (string)$path), '/');
            if (strpos($cleanNoQ, 'uploads/') === 0) {
                $rel = substr($cleanNoQ, strlen('uploads/'));
                return 'media.php?f=' . $rel . '&v=' . filemtime($diskMedia);
            }
        }

        $cleaned = preg_replace('#^assets/images/#', 'images/', (string)$path);
        $cleaned = preg_replace('/\?.*$/', '', $cleaned);
        $cleaned = ltrim($cleaned, '/');
        if (file_exists(__DIR__ . '/../' . $cleaned)) {
            $clean = $cleaned;
        } elseif (file_exists(__DIR__ . '/../' . ltrim($path, '/'))) {
            $clean = preg_replace('/\?.*$/', '', ltrim($path, '/'));
        } else {
            $base = basename(preg_replace('/\?.*$/', '', (string)$path));
            if ($base !== '' && file_exists(__DIR__ . '/../images/' . $base)) {
                $clean = 'images/' . $base;
            } else {
                $clean = $fallback;
            }
        }
    }
    
    $cleanNoQ = ltrim(preg_replace('/\?.*$/', '', $clean), '/');
    $full = __DIR__ . '/../' . $cleanNoQ;
    $ver = file_exists($full) ? filemtime($full) : 1;
    return $cleanNoQ . '?v=' . $ver;
}

// Module Gestionnaire de Visuels de Repère par Page & Section si présent
if (file_exists(__DIR__ . '/visuals_helper.php')) {
    require_once __DIR__ . '/visuals_helper.php';
}
