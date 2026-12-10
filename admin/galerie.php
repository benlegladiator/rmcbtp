<?php
require_once __DIR__ . '/auth_check.php';
require_once __DIR__ . '/../config/gallery_helper.php';

initWorksiteGalleryTable($pdo);

$adminPageTitle = "Galerie Photos Extensible des Chantiers";
$adminCurrentPage = 'galerie';
$success = '';
$error = '';

// 1. Ajout en masse de photos (Stockage extensible)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_bulk_gallery'])) {
    $category = trim((string)($_POST['category'] ?? 'Gros Œuvre'));
    $titlePrefix = trim((string)($_POST['title_prefix'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $putFirst = isset($_POST['put_first']) ? 1 : 0;

    if (isset($_FILES['gallery_photos']) && is_array($_FILES['gallery_photos']['name'])) {
        $upDir = __DIR__ . '/../uploads/galerie/';
        if (!is_dir($upDir)) {
            @mkdir($upDir, 0755, true);
        }

        $totalFiles = count($_FILES['gallery_photos']['name']);
        $added = 0;
        $failed = 0;
        $insStmt = $pdo->prepare("INSERT INTO worksite_gallery (image_url, media_type, title, category, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");

        for ($i = 0; $i < $totalFiles; $i++) {
            $err = $_FILES['gallery_photos']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) continue;

            if ($err === UPLOAD_ERR_OK) {
                $origName = (string)$_FILES['gallery_photos']['name'][$i];
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
                $isVid = in_array($ext, ['mp4', 'webm', 'mov', 'm4v'], true);
                if ($isImg || $isVid) {
                    $mediaType = $isVid ? 'video' : 'image';
                    $fileName = ($isVid ? 'vid_' : 'gal_') . date('Ymd_His') . '_' . $i . '_' . mt_rand(100, 999) . '.' . $ext;
                    $dest = $upDir . $fileName;
                    if (@move_uploaded_file($_FILES['gallery_photos']['tmp_name'][$i], $dest)) {
                        @chmod($dest, 0644);
                        $itemTitle = $titlePrefix !== ''
                            ? ($totalFiles > 1 ? $titlePrefix . ' #' . ($added + 1) : $titlePrefix)
                            : ('Chantier ' . $category . ' — ' . date('d/m/Y'));
                        $itemDesc = $description !== '' ? $description : ($isVid ? "Courte vidéo d'avancement sur chantier." : "Suivi photo d'avancement sur chantier.");
                        $sortOrder = $putFirst ? 0 : 500;
                        $insStmt->execute(['uploads/galerie/' . $fileName, $mediaType, $itemTitle, $category, $itemDesc, $sortOrder]);
                        $added++;
                    } else {
                        $failed++;
                    }
                } else {
                    $failed++;
                }
            } else {
                $failed++;
            }
        }

        if ($added > 0) {
            $success = "$added média(s) (photos/vidéos) ajouté(s) à la galerie avec succès" . ($failed > 0 ? " ($failed ignoré(s))." : ".");
        } elseif ($failed > 0) {
            $error = "Impossible d'enregistrer les fichiers sélectionnés ($failed échec(s)). Formats acceptés : JPG, PNG, WEBP, MP4, WEBM, MOV (max 64 Mo).";
        } else {
            $error = "Veuillez sélectionner au moins une photo ou vidéo.";
        }
    }
}

// 2. Mise à jour rapide d'une photo (titre / catégorie / ordre)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_gallery_item'])) {
    $id = (int)($_POST['item_id'] ?? 0);
    $title = trim((string)($_POST['title'] ?? ''));
    $category = trim((string)($_POST['category'] ?? 'Gros Œuvre'));
    $description = trim((string)($_POST['description'] ?? ''));
    $sortOrder = (int)($_POST['sort_order'] ?? 100);
    if ($id > 0 && $title !== '') {
        $pdo->prepare("UPDATE worksite_gallery SET title = ?, category = ?, description = ?, sort_order = ? WHERE id = ?")
            ->execute([$title, $category, $description, $sortOrder, $id]);
        $success = "Photo #$id mise à jour.";
    }
}

// 3. Suppression d'une photo
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_gallery_item'])) {
    $id = (int)($_POST['item_id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT image_url FROM worksite_gallery WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $rel = ltrim((string)$row['image_url'], '/');
            // Supprimer le fichier physique uniquement s'il vient de uploads/galerie/
            if (strpos($rel, 'uploads/galerie/') === 0 && file_exists(__DIR__ . '/../' . $rel)) {
                @unlink(__DIR__ . '/../' . $rel);
            }
            $pdo->prepare("DELETE FROM worksite_gallery WHERE id = ?")->execute([$id]);
            $success = "Photo supprimée de la galerie.";
        }
    }
}

$photos = getWorksiteGallery($pdo, [], false);
$categories = getWorksiteGalleryCategories();

require_once __DIR__ . '/header.php';
?>

<div class="container-fluid py-4">
  <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
    <div>
      <h2 class="font-weight-bold text-dark mb-1">
        <i class="fas fa-images text-primary mr-2"></i> Galerie Photos Extensible des Chantiers
      </h2>
      <p class="text-muted mb-0">
        Ajoutez autant de photos de chantiers que vous voulez (sélection multiple). Elles sont protégées dans <code>uploads/galerie/</code> et visibles sur la page d'accueil et sur <code>galerie.php</code>.
      </p>
    </div>
    <div class="mt-2 mt-md-0">
      <a href="../galerie.php" target="_blank" class="btn btn-outline-primary font-weight-bold">
        <i class="fas fa-external-link-alt mr-1"></i> Voir la Galerie Publique (<?= count($photos) ?>)
      </a>
    </div>
  </div>

  <?php if ($success !== ''): ?>
    <div class="alert alert-success alert-dismissible fade show shadow-sm">
      <i class="fas fa-check-circle mr-2"></i> <?= htmlspecialchars($success) ?>
      <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
  <?php endif; ?>
  <?php if ($error !== ''): ?>
    <div class="alert alert-danger alert-dismissible fade show shadow-sm">
      <i class="fas fa-exclamation-triangle mr-2"></i> <?= htmlspecialchars($error) ?>
      <button type="button" class="close" data-dismiss="alert">&times;</button>
    </div>
  <?php endif; ?>

  <!-- Formulaire d'ajout en masse -->
  <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
    <div class="card-header bg-primary text-white font-weight-bold" style="border-radius: 14px 14px 0 0;">
      <i class="fas fa-cloud-upload-alt mr-2"></i> Ajouter Plusieurs Photos en 1 Clic (Illimité)
    </div>
    <div class="card-body">
      <form action="galerie.php" method="POST" enctype="multipart/form-data">
        <input type="hidden" name="upload_bulk_gallery" value="1">
        <div class="row">
          <div class="col-md-4 mb-3">
            <label class="font-weight-bold small">Sélectionner photos ou courtes vidéos *</label>
            <input type="file" name="gallery_photos[]" class="form-control-file border p-2 rounded bg-light" accept="image/*,video/mp4,video/webm,video/quicktime" multiple required>
            <small class="text-muted">JPG, PNG, WEBP ou courtes vidéos MP4, WEBM, MOV (sélection multiple possible).</small>
          </div>
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small">Catégorie</label>
            <select name="category" class="form-control">
              <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>"><?= htmlspecialchars($cat) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="col-md-3 mb-3">
            <label class="font-weight-bold small">Titre (optionnel)</label>
            <input type="text" name="title_prefix" class="form-control" placeholder="Ex: Chantier Villa Odza">
          </div>
          <div class="col-md-2 mb-3 d-flex align-items-end">
            <button type="submit" class="btn btn-success btn-block font-weight-bold py-2">
              <i class="fas fa-plus-circle mr-1"></i> Publier
            </button>
          </div>
        </div>
        <div class="row align-items-center">
          <div class="col-md-8 mb-2 mb-md-0">
            <input type="text" name="description" class="form-control form-control-sm" placeholder="Description courte optionnelle (ex: Coulage dalle R+1 avec béton vibré 350 kg/m³)">
          </div>
          <div class="col-md-4">
            <div class="custom-control custom-checkbox">
              <input type="checkbox" class="custom-control-input" id="putFirstCheck" name="put_first" value="1" checked>
              <label class="custom-control-label small font-weight-bold text-primary" for="putFirstCheck">
                Afficher en priorité en haut de la mosaïque d'accueil
              </label>
            </div>
          </div>
        </div>
      </form>
    </div>
  </div>

  <!-- Liste des photos enregistrées -->
  <div class="row">
    <?php foreach ($photos as $item):
      $imgRel = $item['clean_url'] ?? ltrim((string)$item['image_url'], '/');
      $isUploaded = (strpos($imgRel, 'uploads/') === 0);
      $isVideo = (($item['media_type'] ?? 'image') === 'video');
    ?>
      <div class="col-xl-3 col-lg-4 col-md-6 mb-4">
        <div class="card h-100 border-0 shadow-sm" style="border-radius: 12px; overflow: hidden;">
          <div style="height: 190px; position: relative; background: #0f172a;">
            <?php if ($isVideo): ?>
              <video src="../<?= htmlspecialchars($imgRel) ?>?v=<?= @filemtime(__DIR__ . '/../' . $imgRel) ?: 1 ?>" muted playsinline controls preload="metadata" style="width: 100%; height: 100%; object-fit: cover;"></video>
            <?php else: ?>
              <img src="../<?= htmlspecialchars($imgRel) ?>?v=<?= @filemtime(__DIR__ . '/../' . $imgRel) ?: 1 ?>"
                   alt="<?= htmlspecialchars($item['title']) ?>"
                   loading="lazy"
                   style="width: 100%; height: 100%; object-fit: cover; object-position: center top;">
            <?php endif; ?>
            <span class="badge <?= $isVideo ? 'badge-danger' : ($isUploaded ? 'badge-success' : 'badge-secondary') ?> position-absolute" style="top: 10px; left: 10px;">
              <?= $isVideo ? 'Vidéo' : ($isUploaded ? 'Ajout Admin' : 'Base Site') ?>
            </span>
            <span class="badge badge-dark position-absolute" style="top: 10px; right: 10px;">
              Ordre: <?= (int)$item['sort_order'] ?>
            </span>
          </div>
          <div class="card-body p-3">
            <form action="galerie.php" method="POST">
              <input type="hidden" name="update_gallery_item" value="1">
              <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
              <div class="mb-2">
                <input type="text" name="title" class="form-control form-control-sm font-weight-bold" value="<?= htmlspecialchars($item['title']) ?>" required>
              </div>
              <div class="row no-gutters mb-2">
                <div class="col-8 pr-1">
                  <select name="category" class="form-control form-control-sm">
                    <?php if (!in_array($item['category'], $categories, true)): ?>
                      <option value="<?= htmlspecialchars($item['category']) ?>" selected><?= htmlspecialchars($item['category']) ?></option>
                    <?php endif; ?>
                    <?php foreach ($categories as $cat): ?>
                      <option value="<?= htmlspecialchars($cat) ?>" <?= ($item['category'] === $cat) ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <div class="col-4 pl-1">
                  <input type="number" name="sort_order" class="form-control form-control-sm" value="<?= (int)$item['sort_order'] ?>" title="Ordre d'affichage">
                </div>
              </div>
              <div class="mb-2">
                <input type="text" name="description" class="form-control form-control-sm" value="<?= htmlspecialchars((string)($item['description'] ?? '')) ?>" placeholder="Description">
              </div>
              <div class="d-flex justify-content-between">
                <button type="submit" class="btn btn-sm btn-primary font-weight-bold">
                  <i class="fas fa-save mr-1"></i> Enregistrer
                </button>
            </form>
                <form action="galerie.php" method="POST" onsubmit="return confirm('Supprimer cette photo de la galerie ?');">
                  <input type="hidden" name="delete_gallery_item" value="1">
                  <input type="hidden" name="item_id" value="<?= (int)$item['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger" title="Supprimer">
                    <i class="fas fa-trash"></i>
                  </button>
                </form>
              </div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
