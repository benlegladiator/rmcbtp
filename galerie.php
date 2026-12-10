<?php
$pageTitle = "Galerie Photos de Chantiers | RMC BTP SARL";
$pageDescription = "Explorez en images tous les chantiers, équipes techniques et ouvrages livrés clés en main par RMC BTP SARL.";
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/navbar.php';
require_once __DIR__ . '/config/visuals_helper.php';
require_once __DIR__ . '/config/gallery_helper.php';

$projectsVisuals = getPageVisuals($pdo, 'projects');
$galBanner = getVisualInfo($projectsVisuals, 'projects_banner', 'images/IMG-20261029-WA0104.jpg', 'center center');

$photos = getWorksiteGallery($pdo);
$categories = [];
foreach ($photos as $p) {
    $c = trim((string)($p['category'] ?? ''));
    if ($c !== '' && !in_array($c, $categories, true)) {
        $categories[] = $c;
    }
}
?>

<section class="hero-wrap hero-wrap-2" style="background-image: url('<?= htmlspecialchars($galBanner['url']) ?>'); background-position: <?= htmlspecialchars($galBanner['focal']) ?>;" data-stellar-background-ratio="0.5">
	<div class="overlay"></div>
	<div class="container">
		<div class="row no-gutters slider-text align-items-end justify-content-start">
			<div class="col-md-9 ftco-animate pb-5">
				<p class="breadcrumbs mb-2"><span class="mr-2"><a href="index.php">Accueil <i class="fa fa-chevron-right"></i></a></span> <span>Galerie Chantiers <i class="fa fa-chevron-right"></i></span></p>
				<h1 class="mb-3 bread text-white font-weight-bold">Galerie Complète de Nos Chantiers</h1>
				<p class="text-white-50 mb-0"><?= count($photos) ?> photographies authentiques de terrain, suivi technique et ouvrages livrés.</p>
			</div>
		</div>
	</div>
</section>

<section class="ftco-section bg-light py-5">
	<div class="container">
		<!-- Filtres par catégorie -->
		<div class="d-flex flex-wrap justify-content-center mb-4" style="gap: 8px;">
			<button type="button" class="btn btn-primary btn-sm px-3 py-2 font-weight-bold btp-gal-filter active" data-cat="ALL" style="border-radius: 30px;">
				Toutes (<?= count($photos) ?>)
			</button>
			<?php foreach ($categories as $cat): ?>
				<button type="button" class="btn btn-outline-primary btn-sm px-3 py-2 font-weight-bold btp-gal-filter" data-cat="<?= htmlspecialchars($cat) ?>" style="border-radius: 30px;">
					<?= htmlspecialchars($cat) ?>
				</button>
			<?php endforeach; ?>
		</div>

		<!-- Grille Photos -->
		<div class="row no-gutters" id="fullWorksiteGalleryGrid">
			<?php foreach ($photos as $item):
				$imgP = resolveImage($item['clean_url'] ?? $item['image_url']);
				$title = (string)($item['title'] ?? 'Chantier RMC BTP');
				$cat = (string)($item['category'] ?? 'Gros Œuvre');
				$desc = (string)($item['description'] ?? '');
				$isVideo = (($item['media_type'] ?? 'image') === 'video');
			?>
				<div class="col-lg-3 col-md-4 col-sm-6 p-1 btp-gallery-card-col" data-cat="<?= htmlspecialchars($cat) ?>">
					<div class="rmc-gallery-item position-relative btp-lightbox-trigger"
					     data-lb-src="<?= htmlspecialchars($imgP) ?>"
					     data-lb-type="<?= $isVideo ? 'video' : 'image' ?>"
					     data-lb-title="<?= htmlspecialchars($title) ?>"
					     data-lb-cat="<?= htmlspecialchars($cat) ?>"
					     data-lb-desc="<?= htmlspecialchars($desc) ?>"
					     style="height: 250px; overflow: hidden; border-radius: 12px; cursor: pointer; background: #0f172a;">
						<?php if ($isVideo): ?>
							<video src="<?= htmlspecialchars($imgP) ?>#t=0.5" muted playsinline preload="metadata" style="width: 100%; height: 100%; object-fit: cover;"></video>
							<span class="badge badge-danger position-absolute shadow-sm" style="top: 10px; left: 10px; z-index: 2; font-size: 10.5px;">
								<i class="fa fa-play mr-1"></i> VIDÉO
							</span>
						<?php else: ?>
							<img src="<?= htmlspecialchars($imgP) ?>"
							     alt="<?= htmlspecialchars($title) ?>"
							     loading="lazy"
							     style="width: 100%; height: 100%; object-fit: cover; object-position: center top !important; transition: transform 0.45s ease;">
						<?php endif; ?>
						<div class="rmc-gallery-overlay d-flex flex-column justify-content-between p-3"
						     style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(0,0,0,0.05) 0%, rgba(12,46,96,0.92) 100%); opacity: 0; transition: opacity 0.3s ease;">
							<div class="d-flex justify-content-between align-items-center">
								<span class="badge badge-warning text-dark font-weight-bold px-2 py-1" style="font-size: 10.5px; border-radius: 6px;"><?= htmlspecialchars($cat) ?></span>
								<span class="text-white small" style="background: rgba(255,255,255,0.25); width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
									<i class="fa fa-search-plus"></i>
								</span>
							</div>
							<div>
								<h6 class="text-white font-weight-bold mb-1" style="font-size: 13.5px; line-height: 1.3;"><?= htmlspecialchars($title) ?></h6>
								<?php if ($desc !== ''): ?>
									<p class="text-light small mb-0" style="font-size: 11px; opacity: 0.9; line-height: 1.3;"><?= htmlspecialchars($desc) ?></p>
								<?php endif; ?>
							</div>
						</div>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</section>

<style>
.rmc-gallery-item:hover img { transform: scale(1.08); }
.rmc-gallery-item:hover .rmc-gallery-overlay { opacity: 1 !important; }
</style>

<?php renderWorksiteLightboxAssets(); ?>

<script>
document.querySelectorAll('.btp-gal-filter').forEach(function(btn) {
	btn.addEventListener('click', function() {
		document.querySelectorAll('.btp-gal-filter').forEach(function(b) {
			b.classList.remove('btn-primary', 'active');
			b.classList.add('btn-outline-primary');
		});
		this.classList.remove('btn-outline-primary');
		this.classList.add('btn-primary', 'active');
		var cat = this.getAttribute('data-cat');
		document.querySelectorAll('#fullWorksiteGalleryGrid .btp-gallery-card-col').forEach(function(col) {
			if (cat === 'ALL' || col.getAttribute('data-cat') === cat) {
				col.classList.remove('d-none');
			} else {
				col.classList.add('d-none');
			}
		});
	});
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
