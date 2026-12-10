<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/visuals_helper.php';

$pdo = getDBConnection();
$siteSettings = getSiteSettings($pdo);

$success = '';
$error = '';

$filterPage = $_GET['page_slug'] ?? 'all';

// Synchronisation des clés de visuels par défaut
if (isset($_GET['sync']) && $_GET['sync'] == '1') {
    try {
        initPageVisualsTable($pdo, true);
        header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&synced=1");
        exit;
    } catch (Throwable $e) {
        $error = "Erreur de synchronisation : " . $e->getMessage();
    }
}

if (isset($_GET['saved']) && $_GET['saved'] == '1') {
    $success = "Le visuel a été mis à jour avec succès et s'affiche maintenant sur le site en direct.";
} elseif (isset($_GET['reset']) && $_GET['reset'] == '1') {
    $success = "Le visuel a été réinitialisé à son image d'origine avec succès.";
} elseif (isset($_GET['created']) && $_GET['created'] == '1') {
    $success = "Le nouveau visuel a été ajouté et enregistré avec succès.";
} elseif (isset($_GET['deleted']) && $_GET['deleted'] == '1') {
    $success = "Le visuel a été supprimé avec succès.";
} elseif (isset($_GET['synced']) && $_GET['synced'] == '1') {
    $success = "Toutes les sections et visuels du site ont été scannés et synchronisés avec succès.";
}

try {
    initPageVisualsTable($pdo);
} catch (Throwable $e) {
    $error = "Erreur d'initialisation de la table des visuels : " . $e->getMessage();
}

// 1. Traitement de l'ajout d'un nouveau visuel libre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_visual'])) {
    $newPageSlug = trim((string)($_POST['page_slug'] ?? 'home'));
    $newSectionKey = preg_replace('/[^a-zA-Z0-9_-]/', '', strtolower(trim((string)($_POST['section_key'] ?? ''))));
    $newSectionName = trim((string)($_POST['section_name'] ?? 'Section Spécifique'));
    $newTitle = trim((string)($_POST['title'] ?? 'Nouveau Visuel'));
    $newDesc = trim((string)($_POST['description'] ?? ''));
    $newFocal = trim((string)($_POST['focal_point'] ?? 'center top'));

    if (empty($newSectionKey)) {
        $error = "Veuillez renseigner un identifiant technique unique pour ce visuel (ex: banniere_partenaires).";
    } else {
        $imageUrl = 'images/bg_1.jpg';
        if (isset($_FILES['visual_file']) && $_FILES['visual_file']['error'] === UPLOAD_ERR_OK) {
            $upDir = __DIR__ . '/../uploads/visuals/';
            if (!is_dir($upDir)) {
                @mkdir($upDir, 0777, true);
            }
            $ext = strtolower(pathinfo($_FILES['visual_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
                $filename = 'vis_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $newPageSlug) . '_' . $newSectionKey . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['visual_file']['tmp_name'], $upDir . $filename)) {
                    $imageUrl = 'uploads/visuals/' . $filename;
                }
            }
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO page_visuals 
                (page_slug, section_key, section_name, title, description, image_url, default_url, focal_point, sort_order) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 999)");
            $stmt->execute([$newPageSlug, $newSectionKey, $newSectionName, $newTitle, $newDesc, $imageUrl, $imageUrl, $newFocal]);
            $newVisId = (int)$pdo->lastInsertId();
            header("Location: visuals.php?page_slug=" . urlencode($newPageSlug) . "&created=1" . ($newVisId > 0 ? "#vis_card_" . $newVisId : ""));
            exit;
        } catch (Throwable $e) {
            $error = "Impossible d'ajouter le visuel (l'identifiant existe peut-être déjà) : " . $e->getMessage();
        }
    }
}

// 2. Traitement de la suppression d'un visuel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_visual'])) {
    $visualId = (int)($_POST['visual_id'] ?? 0);
    if ($visualId > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM page_visuals WHERE id = ?");
            $stmt->execute([$visualId]);
            header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&deleted=1");
            exit;
        } catch (Throwable $e) {
            $error = "Erreur de suppression : " . $e->getMessage();
        }
    }
}

// 3. Traitement de la mise à jour d'un visuel existant (page_visuals)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_visual'])) {
    $visualId = (int)($_POST['visual_id'] ?? 0);
    $focalPoint = trim((string)($_POST['focal_point'] ?? 'center top'));
    $title = trim((string)($_POST['title'] ?? ''));

    if ($visualId > 0) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM page_visuals WHERE id = ?");
            $stmt->execute([$visualId]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($current) {
                $newImageUrl = $current['image_url'];

                // Si réinitialisation demandée
                if (isset($_POST['reset_default']) && $_POST['reset_default'] == '1') {
                    $newImageUrl = $current['default_url'];
                    $focalPoint = 'center top';
                    $stmtUp = $pdo->prepare("UPDATE page_visuals SET image_url = ?, focal_point = ? WHERE id = ?");
                    $stmtUp->execute([$newImageUrl, $focalPoint, $visualId]);
                    header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&reset=1#vis_card_" . $visualId);
                    exit;
                } else {
                    // Si téléversement d'un nouveau fichier image
                    if (isset($_FILES['visual_file']) && $_FILES['visual_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                        $fileError = $_FILES['visual_file']['error'];
                        if ($fileError === UPLOAD_ERR_OK) {
                            $upDir = __DIR__ . '/../uploads/visuals/';
                            if (!is_dir($upDir)) {
                                @mkdir($upDir, 0777, true);
                            }

                            $ext = strtolower(pathinfo($_FILES['visual_file']['name'], PATHINFO_EXTENSION));
                            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'])) {
                                $cleanSlug = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$current['page_slug']);
                                $cleanKey = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$current['section_key']);
                                $filename = 'vis_' . $cleanSlug . '_' . $cleanKey . '_' . time() . '.' . $ext;
                                $dest = $upDir . $filename;

                                if (move_uploaded_file($_FILES['visual_file']['tmp_name'], $dest)) {
                                    $newImageUrl = 'uploads/visuals/' . $filename;
                                } else {
                                    $error = "Échec de l'enregistrement de l'image. Vérifiez les permissions du dossier uploads/visuals/.";
                                }
                            } else {
                                $error = "Format d'image non valide. Veuillez utiliser JPG, JPEG, PNG, WEBP ou SVG.";
                            }
                        } elseif ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
                            $error = "L'image sélectionnée est trop volumineuse pour le serveur (dépasse upload_max_filesize). Veuillez réduire son poids (Max conseillé : 5 Mo).";
                        } else {
                            $error = "Erreur lors de l'envoi du fichier (Code erreur : " . $fileError . ").";
                        }
                    }

                    if (empty($error)) {
                        $finalTitle = !empty($title) ? $title : $current['title'];
                        $stmtUp = $pdo->prepare("UPDATE page_visuals SET image_url = ?, focal_point = ?, title = ? WHERE id = ?");
                        $stmtUp->execute([$newImageUrl, $focalPoint, $finalTitle, $visualId]);
                        header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&saved=1#vis_card_" . $visualId);
                        exit;
                    }
                }
            } else {
                $error = "Visuel introuvable en base de données.";
            }
        } catch (Throwable $e) {
            $error = "Erreur lors de l'enregistrement : " . $e->getMessage();
        }
    }
}

// 4. Traitement de la mise à jour directe d'un Service de l'Accueil (Section F)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_service_visual'])) {
    $serviceId = (int)($_POST['service_id'] ?? 0);
    if ($serviceId > 0 && isset($_FILES['service_file'])) {
        $fileError = $_FILES['service_file']['error'];
        if ($fileError === UPLOAD_ERR_OK) {
            $upDir = __DIR__ . '/../uploads/services/';
            if (!is_dir($upDir)) @mkdir($upDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['service_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'])) {
                $destName = 'srv_' . $serviceId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['service_file']['tmp_name'], $upDir . $destName)) {
                    $pdo->prepare("UPDATE services SET image = ? WHERE id = ?")->execute(['uploads/services/' . $destName, $serviceId]);
                    header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&saved=1#srv_card_" . $serviceId);
                    exit;
                } else {
                    $error = "Échec du transfert vers uploads/services/. Vérifiez les permissions d'écriture.";
                }
            } else {
                $error = "Format d'image non valide pour le service (JPG, PNG, WEBP acceptés).";
            }
        } elseif ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
            $error = "La photo du service est trop lourde pour le serveur (dépasse la limite autorisée).";
        } elseif ($fileError !== UPLOAD_ERR_NO_FILE) {
            $error = "Erreur de téléversement du fichier (Code : " . $fileError . ").";
        }
    }
}

// 5. Traitement de la mise à jour directe d'un Projet du Portfolio (Section G)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project_visual'])) {
    $projectId = (int)($_POST['project_id'] ?? 0);
    if ($projectId > 0 && isset($_FILES['project_file'])) {
        $fileError = $_FILES['project_file']['error'];
        if ($fileError === UPLOAD_ERR_OK) {
            $upDir = __DIR__ . '/../uploads/projects/';
            if (!is_dir($upDir)) @mkdir($upDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['project_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'])) {
                $destName = 'proj_' . $projectId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['project_file']['tmp_name'], $upDir . $destName)) {
                    $pdo->prepare("UPDATE projects SET main_image = ? WHERE id = ?")->execute(['uploads/projects/' . $destName, $projectId]);
                    header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&saved=1#proj_card_" . $projectId);
                    exit;
                } else {
                    $error = "Échec du transfert vers uploads/projects/. Vérifiez les permissions d'écriture.";
                }
            } else {
                $error = "Format d'image non valide pour le projet (JPG, PNG, WEBP acceptés).";
            }
        } elseif ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
            $error = "La photo principale du projet est trop volumineuse pour le serveur.";
        } elseif ($fileError !== UPLOAD_ERR_NO_FILE) {
            $error = "Erreur de téléversement du fichier (Code : " . $fileError . ").";
        }
    }
}

// 5.1 Traitement de l'ajout de photos multiples à la galerie d'un projet (Section G)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_project_gallery'])) {
    $projectId = (int)($_POST['project_id'] ?? 0);
    if ($projectId > 0 && isset($_FILES['gallery_files']) && !empty($_FILES['gallery_files']['name'][0])) {
        $upDir = __DIR__ . '/../uploads/projects/';
        if (!is_dir($upDir)) @mkdir($upDir, 0777, true);
        $fileCount = count($_FILES['gallery_files']['name']);
        $insStmt = $pdo->prepare("INSERT INTO project_gallery (project_id, image_url, caption, created_at) VALUES (?, ?, ?, NOW())");
        $added = 0;
        $failed = 0;
        for ($i = 0; $i < $fileCount; $i++) {
            if ($_FILES['gallery_files']['error'][$i] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['gallery_files']['name'][$i], PATHINFO_EXTENSION));
                if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                    $galName = 'gal_' . $projectId . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                    if (move_uploaded_file($_FILES['gallery_files']['tmp_name'][$i], $upDir . $galName)) {
                        $insStmt->execute([$projectId, 'uploads/projects/' . $galName, '']);
                        $added++;
                    } else {
                        $failed++;
                    }
                }
            } else {
                $failed++;
            }
        }
        if ($added > 0) {
            header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&saved=1#proj_card_" . $projectId);
            exit;
        } else {
            $error = "Aucune photo n'a pu être ajoutée à la galerie ($failed fichier(s) rejeté(s)).";
        }
    }
}

// 5.2 Suppression d'une image de galerie depuis visuals.php
if (isset($_GET['action']) && $_GET['action'] === 'delete_gal_img') {
    $imgId = (int)($_GET['image_id'] ?? 0);
    if ($imgId > 0) {
        $stmtImg = $pdo->prepare("SELECT image_url, project_id FROM project_gallery WHERE id = ?");
        $stmtImg->execute([$imgId]);
        $rImg = $stmtImg->fetch();
        $targetProjId = $rImg ? (int)$rImg['project_id'] : 0;
        if ($rImg && !empty($rImg['image_url'])) {
            $fPath = __DIR__ . '/../' . ltrim(preg_replace('/\?.*$/', '', $rImg['image_url']), '/');
            if (file_exists($fPath) && strpos($fPath, 'uploads/projects/') !== false) {
                @unlink($fPath);
            }
        }
        $pdo->prepare("DELETE FROM project_gallery WHERE id = ?")->execute([$imgId]);
        header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&deleted=1" . ($targetProjId > 0 ? "#proj_card_" . $targetProjId : ""));
        exit;
    }
}

// 6. Traitement de la mise à jour directe d'un Article du Blog (Section H)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_article_visual'])) {
    $articleId = (int)($_POST['article_id'] ?? 0);
    if ($articleId > 0 && isset($_FILES['article_file'])) {
        $fileError = $_FILES['article_file']['error'];
        if ($fileError === UPLOAD_ERR_OK) {
            $upDir = __DIR__ . '/../uploads/articles/';
            if (!is_dir($upDir)) @mkdir($upDir, 0777, true);
            $ext = strtolower(pathinfo($_FILES['article_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'svg'])) {
                $destName = 'art_' . $articleId . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['article_file']['tmp_name'], $upDir . $destName)) {
                    $pdo->prepare("UPDATE articles SET image = ? WHERE id = ?")->execute(['uploads/articles/' . $destName, $articleId]);
                    header("Location: visuals.php?page_slug=" . urlencode((string)$filterPage) . "&saved=1#art_card_" . $articleId);
                    exit;
                } else {
                    $error = "Échec du transfert vers uploads/articles/. Vérifiez les permissions d'écriture.";
                }
            } else {
                $error = "Format d'image non valide pour l'article (JPG, PNG, WEBP acceptés).";
            }
        } elseif ($fileError === UPLOAD_ERR_INI_SIZE || $fileError === UPLOAD_ERR_FORM_SIZE) {
            $error = "La photo de couverture de l'article est trop volumineuse pour le serveur.";
        } elseif ($fileError !== UPLOAD_ERR_NO_FILE) {
            $error = "Erreur de téléversement du fichier (Code : " . $fileError . ").";
        }
    }
}

$adminTitle = "Gestionnaire de Visuels de Repère par Section";
require_once __DIR__ . '/header.php';

// Filtre par page active
$filterPage = $_GET['page_slug'] ?? 'all';
$visuals = [];
try {
    if ($filterPage !== 'all') {
        $stmt = $pdo->prepare("SELECT * FROM page_visuals WHERE page_slug = ? ORDER BY sort_order ASC, id ASC");
        $stmt->execute([$filterPage]);
    } else {
        $stmt = $pdo->query("SELECT * FROM page_visuals ORDER BY page_slug ASC, sort_order ASC, id ASC");
    }
    if ($stmt) {
        $visuals = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Throwable $e) {
    $error = "Impossible de charger les visuels : " . $e->getMessage();
}

// Récupérer les éléments dynamiques (Services, Portfolio & Articles)
$allServices = [];
$allProjects = [];
$allArticles = [];
try {
    $allServices = $pdo->query("SELECT * FROM services ORDER BY sort_order ASC, id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $allProjects = $pdo->query("SELECT * FROM projects ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
    $allArticles = $pdo->query("SELECT * FROM articles ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {}

$srvCount = count($allServices);
$projCount = count($allProjects);
$artCount = count($allArticles);

// Regrouper par page et par section pour l'affichage
$grouped = [];
foreach ($visuals as $v) {
    $p = $v['page_slug'] ?? 'autre';
    $s = $v['section_name'] ?? 'Section Principale';
    if (!isset($grouped[$p])) $grouped[$p] = [];
    if (!isset($grouped[$p][$s])) $grouped[$p][$s] = [];
    $grouped[$p][$s][] = $v;
}

$pageLabels = [
    'all' => 'Tous les Visuels',
    'identity' => '🎨 Identité, Logos & Favicon',
    'home' => "🏠 Page d'Accueil (index.php)",
    'about' => "🏢 Page À Propos & Équipe (about.php)",
    'services' => "🛠️ Page Services (services.php)",
    'projects' => "🏗️ Page Projets (project.php)",
    'contact' => "📞 Page Contact (contact.php)",
    'blog' => "📰 Page Actualités (blog.php)"
];

// Compteurs par catégorie
$counts = [];
try {
    $cStmt = $pdo->query("SELECT page_slug, COUNT(*) as cnt FROM page_visuals GROUP BY page_slug");
    while ($r = $cStmt->fetch(PDO::FETCH_ASSOC)) {
        $counts[$r['page_slug']] = (int)$r['cnt'];
    }
    // Compteurs enrichis par onglet
    $counts['services'] = ($counts['services'] ?? 0) + $srvCount;
    $counts['projects'] = ($counts['projects'] ?? 0) + $projCount;
    $counts['blog'] = ($counts['blog'] ?? 0) + $artCount;
    $counts['home'] = ($counts['home'] ?? 0) + $srvCount + $projCount + $artCount;

    $stmtTotalPv = $pdo->query("SELECT COUNT(*) FROM page_visuals")->fetchColumn();
    $totalCount = (int)$stmtTotalPv + $srvCount + $projCount + $artCount;
} catch (Throwable $e) {
    $totalCount = count($visuals);
}
?>

<div class="admin-content-inner">
  <div class="page-header d-flex flex-wrap align-items-center justify-content-between mb-4">
    <div>
      <h1 class="page-title mb-1" style="font-size: 1.7rem; font-weight: 800; color: #0c2e60;">
        <i class="fas fa-layer-group text-primary mr-2"></i> Visuels de Repère par Page & Section
      </h1>
      <p class="text-muted mb-0 small">
        Gérez 100% des images visibles sur le site : bannières, sliders, portraits, cartes de services, chantiers à la une et articles.
      </p>
    </div>
    <div class="mt-2 mt-md-0 d-flex flex-wrap gap-2">
      <a href="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>&sync=1" class="btn btn-outline-info btn-sm font-weight-bold" title="Scanne et synchronise toutes les sections">
        <i class="fas fa-sync-alt mr-1"></i> Synchroniser Tous les Visuels
      </a>
      <button type="button" class="btn btn-primary btn-sm font-weight-bold shadow-sm" data-toggle="collapse" data-target="#collapseNewVisual" aria-expanded="false" aria-controls="collapseNewVisual">
        <i class="fas fa-plus-circle mr-1"></i> Ajouter un Nouveau Visuel Libre
      </button>
      <a href="../index.php" target="_blank" class="btn btn-outline-secondary btn-sm font-weight-bold">
        <i class="fas fa-external-link-alt mr-1"></i> Voir le Site en Direct
      </a>
    </div>
  </div>

  <?php if (!empty($success)): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert" style="border-left: 5px solid #10b981; padding: 15px; margin-bottom: 20px; background: #ecfdf5; color: #065f46; border-radius: 8px;">
      <i class="fas fa-check-circle mr-2 text-success"></i> <?php echo $success; ?>
      <button type="button" class="close" data-dismiss="alert" aria-label="Fermer" style="float: right; border: 0; background: transparent; font-size: 1.2rem;">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert" style="border-left: 5px solid #ef4444; padding: 15px; margin-bottom: 20px; background: #fef2f2; color: #991b1b; border-radius: 8px;">
      <i class="fas fa-exclamation-triangle mr-2 text-danger"></i> <?php echo $error; ?>
      <button type="button" class="close" data-dismiss="alert" aria-label="Fermer" style="float: right; border: 0; background: transparent; font-size: 1.2rem;">
        <span aria-hidden="true">&times;</span>
      </button>
    </div>
  <?php endif; ?>

  <!-- FORMULAIRE ACCORDÉON : AJOUTER UN NOUVEAU VISUEL LIBRE -->
  <div class="collapse mb-4" id="collapseNewVisual">
    <div class="card border-0 shadow-sm" style="border-radius: 12px; border-left: 5px solid #0056b3; background: #ffffff;">
      <div class="card-header bg-white border-0 pt-4 pb-0">
        <h5 class="font-weight-bold text-dark mb-1">
          <i class="fas fa-plus-circle text-primary mr-2"></i> Ajouter un Nouvel Emplacement Visuel
        </h5>
        <p class="text-muted small mb-0">Définissez une nouvelle photo pour n'importe quelle section du site.</p>
      </div>
      <div class="card-body p-4">
        <form action="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="create_visual" value="1">
          
          <div class="row">
            <div class="col-md-4 mb-3">
              <label class="small font-weight-bold text-dark">Page Cible</label>
              <select name="page_slug" class="form-control" required>
                <option value="identity">🎨 Identité, Logos & Favicon</option>
                <option value="home" selected>🏠 Page d'Accueil (index.php)</option>
                <option value="about">🏢 Page À Propos (about.php)</option>
                <option value="services">🛠️ Page Services (services.php)</option>
                <option value="projects">🏗️ Page Projets (project.php)</option>
                <option value="contact">📞 Page Contact (contact.php)</option>
                <option value="blog">📰 Page Actualités (blog.php)</option>
                <option value="custom">⚙️ Autre Section Spécifique</option>
              </select>
            </div>
            
            <div class="col-md-4 mb-3">
              <label class="small font-weight-bold text-dark">Clé Technique Unique (sans espaces)</label>
              <input type="text" name="section_key" class="form-control" placeholder="ex: hero_banniere_diaspora" required pattern="[a-zA-Z0-9_-]+">
              <small class="text-muted">Utilisé pour appeler l'image dans le code.</small>
            </div>

            <div class="col-md-4 mb-3">
              <label class="small font-weight-bold text-dark">Nom de la Section</label>
              <input type="text" name="section_name" class="form-control" placeholder="ex: Section Partenaires & Banques" required>
            </div>
          </div>

          <div class="row">
            <div class="col-md-6 mb-3">
              <label class="small font-weight-bold text-dark">Titre Descriptif du Visuel</label>
              <input type="text" name="title" class="form-control" placeholder="ex: Bannière Diaspora & Financement" required>
            </div>

            <div class="col-md-6 mb-3">
              <label class="small font-weight-bold text-dark">Description / Rôle du Visuel</label>
              <input type="text" name="description" class="form-control" placeholder="ex: Photo grand angle affichée sous les avis clients.">
            </div>
          </div>

          <div class="row align-items-center">
            <div class="col-md-6 mb-3">
              <label class="small font-weight-bold text-primary"><i class="fas fa-upload mr-1"></i> Fichier Image (JPG, PNG, WEBP, SVG)</label>
              <input type="file" name="visual_file" class="form-control-file border p-2 rounded bg-light" accept="image/*" required>
            </div>

            <div class="col-md-4 mb-3">
              <label class="small font-weight-bold text-dark">Point Focal (Cadrage)</label>
              <select name="focal_point" class="form-control">
                <option value="center top">Haut (center top - Recommandé)</option>
                <option value="center center" selected>Centré (center center)</option>
                <option value="center bottom">Bas (center bottom)</option>
              </select>
            </div>

            <div class="col-md-2 mb-3 text-right">
              <label class="d-none d-md-block">&nbsp;</label>
              <button type="submit" class="btn btn-primary btn-block font-weight-bold">
                <i class="fas fa-check mr-1"></i> Créer
              </button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Barre d'onglets de filtrage par page avec compteurs complets -->
  <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
    <div class="card-body p-2">
      <div class="d-flex flex-wrap gap-2">
        <?php foreach ($pageLabels as $slug => $label): 
          $badgeCount = ($slug === 'all') ? $totalCount : ($counts[$slug] ?? 0);
        ?>
          <a href="visuals.php?page_slug=<?php echo urlencode($slug); ?>" 
             class="btn btn-sm <?php echo ($filterPage === $slug) ? 'btn-primary font-weight-bold' : 'btn-light text-dark'; ?>"
             style="border-radius: 8px; margin: 3px;">
            <?php echo $label; ?>
            <span class="badge badge-<?php echo ($filterPage === $slug) ? 'light text-primary' : 'secondary'; ?> ml-1 font-weight-bold">
              <?php echo $badgeCount; ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- 1. AFFICHAGE DES SECTIONS DE REPÈRE (page_visuals) -->
  <?php if (!empty($grouped)): ?>
    <?php foreach ($grouped as $pSlug => $sections): ?>
      <div class="mb-5">
        <div class="d-flex align-items-center mb-3 pb-2 border-bottom">
          <span class="badge badge-primary px-3 py-2 mr-2" style="font-size: 13px; border-radius: 6px;">
            <?php echo $pageLabels[$pSlug] ?? strtoupper((string)$pSlug); ?>
          </span>
          <span class="text-muted small font-weight-bold">
            <?php 
              $count = 0;
              foreach ($sections as $sList) $count += count($sList);
              if ($pSlug === 'home') $count += ($srvCount + $projCount + $artCount);
              if ($pSlug === 'services') $count += $srvCount;
              if ($pSlug === 'projects') $count += $projCount;
              if ($pSlug === 'blog') $count += $artCount;
              echo $count . " visuel(s) configurable(s) au total sur cette page";
            ?>
          </span>
        </div>

        <?php foreach ($sections as $sectionName => $items): ?>
          <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
            <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
              <h5 class="mb-0 font-weight-bold" style="font-size: 15px; color: #0c2e60;">
                <i class="fas fa-map-pin text-primary mr-2"></i> <?php echo htmlspecialchars((string)$sectionName); ?>
              </h5>
              <span class="badge badge-secondary badge-pill"><?php echo count($items); ?> image(s)</span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="row">
                <?php foreach ($items as $item): ?>
                  <div class="col-lg-6 col-xl-4 mb-4">
                    <div class="card h-100 border shadow-sm" id="vis_card_<?php echo $item['id']; ?>" style="border-radius: 10px; overflow: hidden; transition: all 0.3s ease;">
                      <!-- Prévisualisation de l'image avec son cadrage réel -->
                      <div class="position-relative" style="height: 200px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; overflow: hidden;">
                        <?php 
                          $imgRaw = ltrim(preg_replace('/\?.*$/', '', (string)($item['image_url'] ?? '')), '/');
                          $fullPath = __DIR__ . '/../' . $imgRaw;
                          $isMissingOnDisk = (!empty($imgRaw) && !preg_match('/^https?:\/\//i', $imgRaw) && !file_exists($fullPath));
                          if (empty($imgRaw) || $isMissingOnDisk) {
                              $defRaw = ltrim(preg_replace('/\?.*$/', '', (string)($item['default_url'] ?? '')), '/');
                              if (!empty($defRaw) && file_exists(__DIR__ . '/../' . $defRaw)) {
                                  $imgRaw = $defRaw;
                                  $fullPath = __DIR__ . '/../' . $defRaw;
                              } else {
                                  $imgRaw = 'images/bg_1.jpg';
                                  $fullPath = __DIR__ . '/../images/bg_1.jpg';
                              }
                          }
                          $imgSrc = '../' . $imgRaw;
                          $imgVersion = file_exists($fullPath) ? filemtime($fullPath) : (!empty($item['updated_at']) ? strtotime($item['updated_at']) : 1);
                          $focal = !empty($item['focal_point']) ? $item['focal_point'] : 'center top';
                        ?>
                        <?php if ($isMissingOnDisk): ?>
                          <div class="position-absolute px-2 py-1 text-white font-weight-bold" style="bottom: 8px; left: 8px; right: 8px; z-index: 5; background: rgba(217, 119, 6, 0.92); border-radius: 6px; font-size: 11px;">
                            <i class="fa fa-exclamation-triangle mr-1"></i> Fichier absent sur ce serveur — Re-téléversez l'image ici.
                          </div>
                        <?php endif; ?>
                        <img src="<?php echo htmlspecialchars((string)$imgSrc); ?>?v=<?php echo $imgVersion; ?>" 
                             alt="<?php echo htmlspecialchars((string)($item['title'] ?? 'Visuel')); ?>"
                             id="preview_img_<?php echo $item['id']; ?>"
                             loading="lazy"
                             decoding="async"
                             onerror="this.onerror=null; this.src='../images/logo.png';"
                             style="width: 100%; height: 100%; object-fit: cover; object-position: <?php echo htmlspecialchars((string)$focal); ?>;">
                        
                        <div class="position-absolute" style="top: 10px; left: 10px;">
                          <span class="badge badge-dark px-2 py-1 shadow" style="background: rgba(4, 14, 30, 0.85); font-size: 11px;">
                            <code><?php echo htmlspecialchars((string)($item['section_key'] ?? '')); ?></code>
                          </span>
                        </div>

                        <div class="position-absolute" style="bottom: 10px; right: 10px;">
                          <span class="badge badge-primary px-2 py-1 shadow font-weight-bold" style="font-size: 10.5px; background: #0c2e60; border: 1px solid rgba(255,255,255,0.2);">
                            Cadrage : <?php echo htmlspecialchars((string)$focal); ?>
                          </span>
                        </div>
                      </div>

                      <!-- Formulaire de modification directe -->
                      <div class="card-body p-3 d-flex flex-column justify-content-between">
                        <form action="visuals.php?page_slug=<?php echo urlencode((string)$filterPage); ?>#vis_card_<?php echo $item['id']; ?>" method="POST" enctype="multipart/form-data">
                          <input type="hidden" name="update_visual" value="1">
                          <input type="hidden" name="visual_id" value="<?php echo (int)$item['id']; ?>">

                          <div class="mb-2">
                            <label class="small font-weight-bold mb-1 text-dark">Titre / Rôle du Visuel</label>
                            <input type="text" name="title" class="form-control form-control-sm font-weight-bold" 
                                   value="<?php echo htmlspecialchars((string)($item['title'] ?? '')); ?>" required>
                          </div>

                          <?php if (!empty($item['description'])): ?>
                            <p class="text-muted small mb-3" style="font-size: 12px; line-height: 1.4;">
                              <?php echo htmlspecialchars((string)$item['description']); ?>
                            </p>
                          <?php endif; ?>

                          <!-- Téléversement de la nouvelle image -->
                          <div class="form-group mb-2">
                            <label class="small font-weight-bold mb-1 text-primary">
                              <i class="fas fa-camera mr-1"></i> Remplacer l'image
                            </label>
                            <input type="file" name="visual_file" class="form-control-file border p-1 rounded small" 
                                   accept="image/*"
                                   onchange="previewVisual(this, 'preview_img_<?php echo $item['id']; ?>')">
                            <small class="text-muted" style="font-size: 11px;">Formats : JPG, PNG, WEBP, SVG (Max 15 Mo)</small>
                          </div>

                          <!-- Sélecteur de cadrage (point focal) -->
                          <div class="form-group mb-3">
                            <label class="small font-weight-bold mb-1">
                              <i class="fas fa-crop-alt mr-1"></i> Point focal d'affichage
                            </label>
                            <select name="focal_point" class="form-control form-control-sm" 
                                     onchange="updateFocalPreview(this.value, 'preview_img_<?php echo $item['id']; ?>')">
                              <option value="center top" <?php echo ($focal === 'center top') ? 'selected' : ''; ?>>Haut (center top - Recommandé BTP / Toitures)</option>
                              <option value="center center" <?php echo ($focal === 'center center') ? 'selected' : ''; ?>>Centré (center center)</option>
                              <option value="center bottom" <?php echo ($focal === 'center bottom') ? 'selected' : ''; ?>>Bas (center bottom - Fondations & Sol)</option>
                            </select>
                          </div>

                          <!-- Actions de soumission -->
                          <div class="d-flex align-items-center justify-content-between pt-2 border-top">
                            <button type="submit" class="btn btn-primary btn-sm font-weight-bold px-3">
                              <i class="fas fa-save mr-1"></i> Enregistrer
                            </button>

                            <?php if (($item['image_url'] ?? '') !== ($item['default_url'] ?? '')): ?>
                              <button type="submit" name="reset_default" value="1" 
                                      class="btn btn-outline-secondary btn-sm" 
                                      onclick="return confirm('Réinitialiser ce visuel à son image d\'origine ?');"
                                      title="Remettre l'image par défaut d'origine">
                                <i class="fas fa-undo"></i> Réinit
                              </button>
                            <?php endif; ?>
                          </div>
                        </form>
                      </div>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>

  <!-- 2. AFFICHAGE DES SECTIONS DE CONTENU DYNAMIQUE (Services, Projets & Articles) -->
  
  <!-- SECTION F : SERVICES DU CATALOGUE (Cartes Services & Accueil) -->
  <?php if ($filterPage === 'services' || $filterPage === 'home' || $filterPage === 'all'): ?>
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
        <div>
          <h5 class="mb-0 font-weight-bold" style="font-size: 15px; color: #0c2e60;">
            <i class="fas fa-cogs text-primary mr-2"></i> 
            <?php echo ($filterPage === 'services') ? "Catalogue des Prestations BTP (Photos des Services)" : "Section F : Services & Spécialisations Techniques (Cartes Accueil & Services)"; ?>
          </h5>
          <small class="text-muted">
            <?php echo ($filterPage === 'services') ? "Modifiez directement la photo d'illustration de chaque prestation du catalogue de services." : "Modifiez directement la photo affichée sur la carte de chaque métier BTP sur la page d'accueil."; ?>
          </small>
        </div>
        <span class="badge badge-secondary badge-pill"><?php echo count($allServices); ?> service(s)</span>
      </div>

      <div class="card-body p-3 p-md-4">
        <div class="row">
          <?php 
          $sIdx = 1;
          foreach ($allServices as $srv): 
            $sImg = resolveImage($srv['image'] ?? '', 'images/services-' . $sIdx . '.jpg');
          ?>
            <div class="col-lg-6 col-xl-4 mb-4">
              <div class="card h-100 border shadow-sm" id="srv_card_<?php echo $srv['id']; ?>" style="border-radius: 10px; overflow: hidden; transition: all 0.3s ease;">
                <div class="position-relative" style="height: 180px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; overflow: hidden;">
                  <img src="../<?php echo htmlspecialchars($sImg); ?>" 
                       alt="<?php echo htmlspecialchars($srv['title']); ?>"
                       id="preview_srv_<?php echo $srv['id']; ?>"
                       onerror="this.onerror=null; this.src='../images/logo.png';"
                       style="width: 100%; height: 100%; object-fit: cover;">
                  <div class="position-absolute" style="top: 10px; left: 10px;">
                    <span class="badge badge-primary px-2 py-1 shadow">
                      <i class="fa <?php echo htmlspecialchars($srv['icon'] ?? 'fa-wrench'); ?> mr-1"></i> Service #<?php echo $srv['id']; ?>
                    </span>
                  </div>
                </div>

                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <h6 class="font-weight-bold text-dark mb-2"><?php echo htmlspecialchars($srv['title']); ?></h6>
                  <p class="text-muted small mb-3" style="font-size: 12px; line-height: 1.4;">
                    <?php echo htmlspecialchars($srv['short_desc'] ?? ''); ?>
                  </p>

                  <form action="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>#srv_card_<?php echo $srv['id']; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_service_visual" value="1">
                    <input type="hidden" name="service_id" value="<?php echo (int)$srv['id']; ?>">

                    <div class="form-group mb-2">
                      <label class="small font-weight-bold text-primary mb-1">
                        <i class="fas fa-camera mr-1"></i> Remplacer la photo
                      </label>
                      <input type="file" name="service_file" class="form-control-file border p-1 rounded small" accept="image/*" required 
                             onchange="previewVisual(this, 'preview_srv_<?php echo $srv['id']; ?>')">
                    </div>

                    <button type="submit" class="btn btn-primary btn-sm btn-block font-weight-bold mt-2">
                      <i class="fas fa-save mr-1"></i> Enregistrer la Photo
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php 
            $sIdx++;
          endforeach; 
          ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- SECTION G : CHANTIERS & PORTFOLIO (Galerie & Accueil) -->
  <?php if ($filterPage === 'projects' || $filterPage === 'home' || $filterPage === 'all'): ?>
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
        <div>
          <h5 class="mb-0 font-weight-bold" style="font-size: 15px; color: #0c2e60;">
            <i class="fas fa-hard-hat text-warning mr-2"></i> 
            <?php echo ($filterPage === 'projects') ? "Portfolio & Réalisations de Chantiers (Photos Principales)" : "Section G : Portfolio de Chantiers Mis en Avant (Galerie Accueil & Projets)"; ?>
          </h5>
          <small class="text-muted">
            <?php echo ($filterPage === 'projects') ? "Modifiez la photo de couverture de chaque chantier de votre catalogue de réalisations." : "Modifiez la photo principale des projets qui apparaissent dans la galerie de la page d'accueil."; ?>
          </small>
        </div>
        <span class="badge badge-secondary badge-pill"><?php echo count($allProjects); ?> projet(s)</span>
      </div>

      <div class="card-body p-3 p-md-4">
        <div class="row">
          <?php 
          $pIdx = 1;
          foreach ($allProjects as $proj): 
            $pImg = resolveImage($proj['main_image'] ?? '', 'images/project-' . $pIdx . '.jpg');
          ?>
            <div class="col-lg-6 col-xl-4 mb-4">
              <div class="card h-100 border shadow-sm" id="proj_card_<?php echo $proj['id']; ?>" style="border-radius: 10px; overflow: hidden; transition: all 0.3s ease;">
                <div class="position-relative" style="height: 180px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; overflow: hidden;">
                  <img src="../<?php echo htmlspecialchars($pImg); ?>" 
                       alt="<?php echo htmlspecialchars($proj['title']); ?>"
                       id="preview_proj_<?php echo $proj['id']; ?>"
                       onerror="this.onerror=null; this.src='../images/logo.png';"
                       style="width: 100%; height: 100%; object-fit: cover;">
                  <div class="position-absolute" style="top: 10px; left: 10px;">
                    <span class="badge badge-warning text-dark font-weight-bold px-2 py-1 shadow">
                      <?php echo htmlspecialchars($proj['category'] ?? 'Chantier'); ?>
                    </span>
                  </div>
                </div>

                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <h6 class="font-weight-bold text-dark mb-1"><?php echo htmlspecialchars($proj['title']); ?></h6>
                  <p class="text-muted small mb-3" style="font-size: 12px;">
                    <i class="fas fa-map-marker-alt text-danger mr-1"></i> <?php echo htmlspecialchars($proj['location'] ?? 'Yaoundé'); ?>
                  </p>

                  <form action="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>#proj_card_<?php echo $proj['id']; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_project_visual" value="1">
                    <input type="hidden" name="project_id" value="<?php echo (int)$proj['id']; ?>">

                    <div class="form-group mb-2">
                      <label class="small font-weight-bold text-primary mb-1">
                        <i class="fas fa-camera mr-1"></i> Remplacer la photo
                      </label>
                      <input type="file" name="project_file" class="form-control-file border p-1 rounded small" accept="image/*" required 
                             onchange="previewVisual(this, 'preview_proj_<?php echo $proj['id']; ?>')">
                    </div>

                    <button type="submit" class="btn btn-warning btn-sm btn-block font-weight-bold text-dark mt-2">
                      <i class="fas fa-save mr-1"></i> Enregistrer la Photo Principale
                    </button>
                  </form>

                  <?php 
                    $stmtG = $pdo->prepare("SELECT * FROM project_gallery WHERE project_id = ? ORDER BY id DESC");
                    $stmtG->execute([$proj['id']]);
                    $pGallery = $stmtG->fetchAll();
                  ?>
                  
                  <div class="mt-3 pt-3 border-top">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                      <span class="small font-weight-bold text-dark">
                        <i class="fas fa-images text-primary mr-1"></i> Galerie Défilante (Carrousel Auto)
                      </span>
                      <span class="badge badge-<?php echo count($pGallery) > 0 ? 'success' : 'light text-muted'; ?> badge-pill font-weight-bold">
                        <?php echo count($pGallery); ?> photo(s)
                      </span>
                    </div>

                    <?php if (!empty($pGallery)): ?>
                      <div class="d-flex flex-wrap gap-1 mb-2">
                        <?php foreach ($pGallery as $g): ?>
                          <div class="position-relative" style="width: 52px; height: 42px; border-radius: 4px; overflow: hidden; border: 1px solid #cbd5e1; margin-right: 4px; margin-bottom: 4px;">
                            <img src="../<?php echo htmlspecialchars(resolveImage($g['image_url'])); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                            <a href="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>&action=delete_gal_img&image_id=<?php echo $g['id']; ?>#proj_card_<?php echo $proj['id']; ?>" 
                               onclick="return confirm('Supprimer cette photo de la galerie ?');" 
                               style="position: absolute; top: 1px; right: 1px; background: rgba(220,38,38,0.9); color: #fff; width: 15px; height: 15px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 8px; text-decoration: none;" title="Supprimer">
                              <i class="fas fa-times"></i>
                            </a>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    <?php endif; ?>

                    <form action="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>#proj_card_<?php echo $proj['id']; ?>" method="POST" enctype="multipart/form-data">
                      <input type="hidden" name="update_project_gallery" value="1">
                      <input type="hidden" name="project_id" value="<?php echo (int)$proj['id']; ?>">
                      <div class="input-group input-group-sm mb-1">
                        <input type="file" name="gallery_files[]" class="form-control" multiple accept="image/*" required style="font-size: 11px; height: auto;">
                        <div class="input-group-append">
                          <button type="submit" class="btn btn-primary btn-sm font-weight-bold" title="Ajouter ces photos à la galerie défilante">
                            <i class="fas fa-plus"></i> Ajouter
                          </button>
                        </div>
                      </div>
                      <small class="text-muted d-block" style="font-size: 10.5px;">Sélectionnez plusieurs photos à faire défiler automatiquement.</small>
                    </form>
                  </div>
                </div>
              </div>
            </div>
          <?php 
            $pIdx++;
          endforeach; 
          ?>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- SECTION H : ACTUALITÉS & ARTICLES DU BLOG -->
  <?php if ($filterPage === 'blog' || $filterPage === 'home' || $filterPage === 'all'): ?>
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px; background: #ffffff;">
      <div class="card-header bg-light border-0 py-3 d-flex align-items-center justify-content-between" style="border-top-left-radius: 12px; border-top-right-radius: 12px;">
        <div>
          <h5 class="mb-0 font-weight-bold" style="font-size: 15px; color: #0c2e60;">
            <i class="fas fa-newspaper text-info mr-2"></i> 
            <?php echo ($filterPage === 'blog') ? "Actualités & Blog d'Ingénierie BTP (Couvertures d'Articles)" : "Section H : Actualités & Blog Récent (Cartes Accueil & Blog)"; ?>
          </h5>
          <small class="text-muted">
            <?php echo ($filterPage === 'blog') ? "Modifiez la photo d'illustration principale de chacun des articles publiés sur le blog." : "Modifiez la photo d'illustration des 3 derniers articles de veille technique affichés sur l'accueil."; ?>
          </small>
        </div>
        <span class="badge badge-secondary badge-pill"><?php echo count($allArticles); ?> article(s)</span>
      </div>

      <div class="card-body p-3 p-md-4">
        <div class="row">
          <?php 
          $aIdx = 1;
          foreach ($allArticles as $art): 
            $aImg = resolveImage($art['image'] ?? '', 'images/image_' . $aIdx . '.jpg');
          ?>
            <div class="col-lg-4 mb-4">
              <div class="card h-100 border shadow-sm" id="art_card_<?php echo $art['id']; ?>" style="border-radius: 10px; overflow: hidden; transition: all 0.3s ease;">
                <div class="position-relative" style="height: 180px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; overflow: hidden;">
                  <img src="../<?php echo htmlspecialchars($aImg); ?>" 
                       alt="<?php echo htmlspecialchars($art['title']); ?>"
                       id="preview_art_<?php echo $art['id']; ?>"
                       onerror="this.onerror=null; this.src='../images/logo.png';"
                       style="width: 100%; height: 100%; object-fit: cover;">
                  <div class="position-absolute" style="top: 10px; left: 10px;">
                    <span class="badge badge-info px-2 py-1 shadow">
                      <?php echo htmlspecialchars($art['category'] ?? 'Actualités'); ?>
                    </span>
                  </div>
                </div>

                <div class="card-body p-3 d-flex flex-column justify-content-between">
                  <h6 class="font-weight-bold text-dark mb-1" style="font-size: 13px; line-height: 1.4;">
                    <?php echo htmlspecialchars($art['title']); ?>
                  </h6>
                  <p class="text-muted small mb-3" style="font-size: 11px;">
                    <i class="fas fa-calendar mr-1"></i> <?php echo date('d M Y', strtotime($art['created_at'])); ?>
                  </p>

                  <form action="visuals.php?page_slug=<?php echo urlencode($filterPage); ?>#art_card_<?php echo $art['id']; ?>" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_article_visual" value="1">
                    <input type="hidden" name="article_id" value="<?php echo (int)$art['id']; ?>">

                    <div class="form-group mb-2">
                      <label class="small font-weight-bold text-primary mb-1">
                        <i class="fas fa-camera mr-1"></i> Remplacer la photo
                      </label>
                      <input type="file" name="article_file" class="form-control-file border p-1 rounded small" accept="image/*" required 
                             onchange="previewVisual(this, 'preview_art_<?php echo $art['id']; ?>')">
                    </div>

                    <button type="submit" class="btn btn-info btn-sm btn-block font-weight-bold text-white mt-2">
                      <i class="fas fa-save mr-1"></i> Enregistrer la Photo
                    </button>
                  </form>
                </div>
              </div>
            </div>
          <?php 
            $aIdx++;
          endforeach; 
          ?>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
// Maintien automatique du scroll et mise en évidence de la carte modifiée
document.addEventListener("DOMContentLoaded", function() {
  if (window.location.hash) {
    var targetEl = document.querySelector(window.location.hash);
    if (targetEl) {
      setTimeout(function() {
        targetEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
        targetEl.style.transition = 'all 0.4s ease';
        targetEl.style.boxShadow = '0 0 0 4px #0284c7, 0 12px 30px rgba(2, 132, 199, 0.4)';
        targetEl.style.borderColor = '#0284c7';
        setTimeout(function() {
          targetEl.style.boxShadow = '';
          targetEl.style.borderColor = '';
        }, 3200);
      }, 150);
    }
  }
});

// Validation de sécurité de la taille du fichier (Max 32 Mo)
function checkFileSize(input, maxMb = 32) {
  if (input.files && input.files[0]) {
    const sizeMb = input.files[0].size / (1024 * 1024);
    if (sizeMb > maxMb) {
      alert("Attention : Le fichier sélectionné (" + sizeMb.toFixed(1) + " Mo) dépasse la limite de sécurité de " + maxMb + " Mo. Veuillez choisir une photo plus légère pour garantir son enregistrement.");
      input.value = '';
      return false;
    }
  }
  return true;
}

// Prévisualisation instantanée de l'image sélectionnée
function previewVisual(input, imgId) {
  if (!checkFileSize(input, 32)) return;
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = function(e) {
      const img = document.getElementById(imgId);
      if (img) {
        img.src = e.target.result;
      }
    };
    reader.readAsDataURL(input.files[0]);
  }
}

// Mise à jour instantanée du cadrage dans l'aperçu
function updateFocalPreview(focal, imgId) {
  const img = document.getElementById(imgId);
  if (img) {
    img.style.objectPosition = focal;
  }
}
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
