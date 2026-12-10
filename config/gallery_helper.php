<?php
/**
 * Gestionnaire de la Galerie Photos Extensible des Chantiers
 * Stockage illimité en base (worksite_gallery) + auto-indexation des clichés authentiques.
 */

function initWorksiteGalleryTable(PDO $pdo, array $featuredSeed = []): void {
    static $initialized = false;
    if ($initialized) return;

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS worksite_gallery (
            id INT AUTO_INCREMENT PRIMARY KEY,
            image_url VARCHAR(255) NOT NULL,
            media_type VARCHAR(10) NOT NULL DEFAULT 'image',
            title VARCHAR(150) NOT NULL DEFAULT 'Chantier & Savoir-Faire BTP',
            category VARCHAR(80) NOT NULL DEFAULT 'Chantiers & Terrain',
            description VARCHAR(255) NULL,
            sort_order INT NOT NULL DEFAULT 100,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Migration douce si la table existait déjà sans media_type
        $colChk = $pdo->query("SHOW COLUMNS FROM worksite_gallery LIKE 'media_type'")->fetch();
        if (!$colChk) {
            $pdo->exec("ALTER TABLE worksite_gallery ADD COLUMN media_type VARCHAR(10) NOT NULL DEFAULT 'image' AFTER image_url");
        }

        $count = (int)$pdo->query("SELECT COUNT(*) FROM worksite_gallery")->fetchColumn();
        if ($count === 0) {
            $ins = $pdo->prepare("INSERT INTO worksite_gallery (image_url, title, category, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, 1)");
            $insertedUrls = [];
            $order = 1;

            foreach ($featuredSeed as $item) {
                $url = ltrim((string)($item['url'] ?? ''), '/');
                if ($url === '' || !file_exists(__DIR__ . '/../' . $url)) continue;
                $ins->execute([
                    $url,
                    $item['title'] ?? 'Chantier BTP',
                    $item['cat'] ?? 'Gros Œuvre',
                    $item['desc'] ?? 'Intervention technique sur chantier.',
                    $order++
                ]);
                $insertedUrls[$url] = true;
            }

            // Indexer automatiquement toutes les autres photos authentiques du dossier images/
            $imgDir = __DIR__ . '/../images';
            if (is_dir($imgDir)) {
                $files = scandir($imgDir);
                $extraCats = ['Gros Œuvre', 'Chantiers & Terrain', 'Équipes sur Site', 'Second Œuvre', 'Ouvrages Livrés'];
                foreach ($files as $file) {
                    if ($file === '.' || $file === '..') continue;
                    if (!preg_match('/^(IMG-|_JMP).*\.(jpg|jpeg|png|webp)$/i', $file)) continue;
                    $relUrl = 'images/' . $file;
                    if (isset($insertedUrls[$relUrl])) continue;

                    $cat = $extraCats[$order % count($extraCats)];
                    $ins->execute([
                        $relUrl,
                        "Reportage Chantier #" . $order,
                        $cat,
                        "Suivi d'exécution et maîtrise d'ouvrage sur le terrain.",
                        $order++
                    ]);
                    $insertedUrls[$relUrl] = true;
                }
            }
        }
        $initialized = true;
    } catch (Throwable $e) {
        // Ne pas bloquer le rendu public en cas d'erreur SQL transitoire
    }
}

function getWorksiteGallery(PDO $pdo, array $featuredSeed = [], bool $onlyActive = true): array {
    initWorksiteGalleryTable($pdo, $featuredSeed);
    $rows = [];
    try {
        $sql = "SELECT * FROM worksite_gallery" . ($onlyActive ? " WHERE is_active = 1" : "") . " ORDER BY sort_order ASC, id DESC";
        $all = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
        foreach ($all as $row) {
            $clean = ltrim(preg_replace('/\?.*$/', '', (string)$row['image_url']), '/');
            if ($clean !== '' && file_exists(__DIR__ . '/../' . $clean)) {
                $row['clean_url'] = $clean;
                $isVid = (($row['media_type'] ?? '') === 'video') || preg_match('/\.(mp4|webm|mov|m4v)$/i', $clean);
                $row['media_type'] = $isVid ? 'video' : 'image';
                $rows[] = $row;
            }
        }
    } catch (Throwable $e) {}
    return $rows;
}

function getWorksiteGalleryCategories(): array {
    return [
        'Gros Œuvre',
        'Fondations',
        'Ferraillage',
        'Coffrage',
        'Second Œuvre',
        'Clés en Main',
        'Ouvrages Livrés',
        'Équipes sur Site',
        'Chantiers & Terrain',
        'Ingénierie',
        'VRD & Assainissement',
        'Sécurité BTP',
    ];
}

function renderWorksiteLightboxAssets(): void {
    static $rendered = false;
    if ($rendered) return;
    $rendered = true;
    ?>
<style>
.btp-lightbox-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(4, 12, 26, 0.94);
    backdrop-filter: blur(8px);
    z-index: 99999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
}
.btp-lightbox-backdrop.is-open {
    display: flex;
    animation: btpLbFadeIn 0.2s ease-out;
}
@keyframes btpLbFadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}
.btp-lightbox-dialog {
    position: relative;
    max-width: 1120px;
    width: 100%;
    max-height: 92vh;
    display: flex;
    flex-direction: column;
    align-items: center;
}
.btp-lightbox-img-wrap {
    position: relative;
    width: 100%;
    max-height: 74vh;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 14px;
    overflow: hidden;
    background: #020813;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65);
}
.btp-lightbox-img-wrap img {
    max-width: 100%;
    max-height: 74vh;
    object-fit: contain;
    user-select: none;
}
.btp-lightbox-close {
    position: fixed;
    top: 18px;
    right: 22px;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.25);
    background: rgba(12, 46, 96, 0.85);
    color: #fff;
    font-size: 24px;
    line-height: 1;
    cursor: pointer;
    z-index: 100001;
    transition: background 0.2s, transform 0.2s;
}
.btp-lightbox-close:hover {
    background: #ea580c;
    transform: scale(1.08);
}
.btp-lightbox-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 1px solid rgba(255,255,255,0.25);
    background: rgba(4, 14, 30, 0.75);
    color: #fff;
    font-size: 20px;
    cursor: pointer;
    z-index: 100000;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s, transform 0.2s;
}
.btp-lightbox-nav:hover {
    background: #ea580c;
    transform: translateY(-50%) scale(1.08);
}
.btp-lightbox-prev { left: 14px; }
.btp-lightbox-next { right: 14px; }
.btp-lightbox-caption {
    width: 100%;
    margin-top: 14px;
    padding: 12px 18px;
    border-radius: 12px;
    background: rgba(255,255,255,0.08);
    border: 1px solid rgba(255,255,255,0.12);
    color: #fff;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
}
@media (max-width: 576px) {
    .btp-lightbox-nav { width: 40px; height: 40px; font-size: 16px; }
    .btp-lightbox-prev { left: 8px; }
    .btp-lightbox-next { right: 8px; }
}
</style>

<div class="btp-lightbox-backdrop" id="btpGalleryLightbox" role="dialog" aria-modal="true" aria-label="Galerie photo plein écran">
    <button type="button" class="btp-lightbox-close" id="btpLbClose" aria-label="Fermer">&times;</button>
    <div class="btp-lightbox-dialog">
        <div class="btp-lightbox-img-wrap" id="btpLbTouchArea">
            <button type="button" class="btp-lightbox-nav btp-lightbox-prev" id="btpLbPrev" aria-label="Photo précédente">
                <i class="fa fa-chevron-left"></i>
            </button>
            <img id="btpLbImg" src="" alt="">
            <video id="btpLbVideo" controls playsinline style="max-width: 100%; max-height: 74vh; display: none; background: #000; outline: none;"></video>
            <button type="button" class="btp-lightbox-nav btp-lightbox-next" id="btpLbNext" aria-label="Photo suivante">
                <i class="fa fa-chevron-right"></i>
            </button>
        </div>
        <div class="btp-lightbox-caption">
            <div>
                <span class="badge badge-warning text-dark font-weight-bold mr-2" id="btpLbCat"></span>
                <strong id="btpLbTitle" style="font-size: 15px;"></strong>
                <div class="text-white-50 small mt-1" id="btpLbDesc"></div>
            </div>
            <div class="font-weight-bold small px-3 py-1 rounded-pill" style="background: rgba(255,255,255,0.14);" id="btpLbCounter"></div>
        </div>
    </div>
</div>

<script>
(function() {
    var backdrop = document.getElementById('btpGalleryLightbox');
    if (!backdrop) return;
    var imgEl = document.getElementById('btpLbImg');
    var vidEl = document.getElementById('btpLbVideo');
    var titleEl = document.getElementById('btpLbTitle');
    var catEl = document.getElementById('btpLbCat');
    var descEl = document.getElementById('btpLbDesc');
    var counterEl = document.getElementById('btpLbCounter');
    var touchArea = document.getElementById('btpLbTouchArea');
    var items = [];
    var currentIdx = 0;

    function collectVisibleItems() {
        var nodes = document.querySelectorAll('.btp-lightbox-trigger');
        var list = [];
        for (var i = 0; i < nodes.length; i++) {
            var card = nodes[i].closest('.btp-gallery-card-col');
            if (card && (card.classList.contains('d-none') || card.style.display === 'none')) continue;
            list.push({
                src: nodes[i].getAttribute('data-lb-src') || '',
                type: nodes[i].getAttribute('data-lb-type') || 'image',
                title: nodes[i].getAttribute('data-lb-title') || '',
                cat: nodes[i].getAttribute('data-lb-cat') || '',
                desc: nodes[i].getAttribute('data-lb-desc') || ''
            });
        }
        return list;
    }

    function showAt(idx) {
        if (!items.length) return;
        currentIdx = (idx + items.length) % items.length;
        var it = items[currentIdx];
        if (it.type === 'video') {
            imgEl.style.display = 'none';
            imgEl.src = '';
            vidEl.style.display = 'block';
            vidEl.src = it.src;
            vidEl.play().catch(function(){});
        } else {
            if (vidEl) { vidEl.pause(); vidEl.src = ''; vidEl.style.display = 'none'; }
            imgEl.style.display = 'block';
            imgEl.src = it.src;
            imgEl.alt = it.title;
        }
        titleEl.textContent = it.title;
        catEl.textContent = it.cat;
        descEl.textContent = it.desc;
        counterEl.textContent = (currentIdx + 1) + ' / ' + items.length;
    }

    function openLightbox(triggerEl) {
        items = collectVisibleItems();
        var targetSrc = triggerEl.getAttribute('data-lb-src');
        var foundIdx = 0;
        for (var i = 0; i < items.length; i++) {
            if (items[i].src === targetSrc) { foundIdx = i; break; }
        }
        showAt(foundIdx);
        backdrop.classList.add('is-open');
        document.body.style.overflow = 'hidden';
    }

    function closeLightbox() {
        if (vidEl) { vidEl.pause(); vidEl.src = ''; }
        backdrop.classList.remove('is-open');
        document.body.style.overflow = '';
    }

    document.addEventListener('click', function(e) {
        var trigger = e.target.closest('.btp-lightbox-trigger');
        if (trigger) {
            e.preventDefault();
            openLightbox(trigger);
        }
    });

    document.getElementById('btpLbClose').addEventListener('click', closeLightbox);
    document.getElementById('btpLbPrev').addEventListener('click', function() { showAt(currentIdx - 1); });
    document.getElementById('btpLbNext').addEventListener('click', function() { showAt(currentIdx + 1); });

    backdrop.addEventListener('click', function(e) {
        if (e.target === backdrop) closeLightbox();
    });

    document.addEventListener('keydown', function(e) {
        if (!backdrop.classList.contains('is-open')) return;
        if (e.key === 'Escape') closeLightbox();
        else if (e.key === 'ArrowLeft') showAt(currentIdx - 1);
        else if (e.key === 'ArrowRight') showAt(currentIdx + 1);
    });

    var startX = 0;
    touchArea.addEventListener('touchstart', function(e) {
        if (e.changedTouches && e.changedTouches[0]) startX = e.changedTouches[0].clientX;
    }, { passive: true });
    touchArea.addEventListener('touchend', function(e) {
        if (!e.changedTouches || !e.changedTouches[0]) return;
        var diff = e.changedTouches[0].clientX - startX;
        if (Math.abs(diff) > 45) {
            if (diff > 0) showAt(currentIdx - 1);
            else showAt(currentIdx + 1);
        }
    }, { passive: true });
})();
</script>
    <?php
}
