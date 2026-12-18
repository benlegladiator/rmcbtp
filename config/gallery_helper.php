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

        // Import unique du catalogue photo_btp/ analysé et catégorisé (77 médias BTP)
        $chkBtp = (int)$pdo->query("SELECT COUNT(*) FROM worksite_gallery WHERE image_url LIKE 'photo_btp/%'")->fetchColumn();
        if ($chkBtp === 0) {
            $catalog = getPhotoBtpCatalog();
            $insBtp = $pdo->prepare("INSERT INTO worksite_gallery (image_url, media_type, title, category, description, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $ord = 1;
            foreach ($catalog as $entry) {
                $rel = 'photo_btp/' . $entry[0];
                if (!file_exists(__DIR__ . '/../' . $rel)) continue;
                $insBtp->execute([$rel, $entry[1], $entry[2], $entry[3], $entry[4], $ord++]);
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
        $sql = "SELECT * FROM worksite_gallery" . ($onlyActive ? " WHERE is_active = 1" : "") . " ORDER BY (image_url LIKE 'photo_btp/%') DESC, sort_order ASC, id DESC";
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
        'Immeubles & R+',
        'Duplex & Villas',
        'Dalles & Coffrage',
        'Fondations & Terrassement',
        'Gros Œuvre',
        'Finitions & Design',
        'Plans & Études 3D',
        'VRD & Aménagements',
        'Équipes sur Site',
        'Second Œuvre',
        'Clés en Main',
        'Ouvrages Livrés',
        'Chantiers & Terrain',
        'Ingénierie',
        'Sécurité BTP',
    ];
}

function getPhotoBtpCatalog(): array {
    return [
        ['01_Post.jpg', 'image', 'Immeuble Hôtel R+5 (Vue 3D Perspective)', 'Immeubles & R+', 'Conception architecturale 3D d\'un complexe hôtelier R+5 avec balcons végétalisés et parking.'],
        ['02.jpg', 'image', 'Immeuble Hôtel R+5 (Façade Principale 3D)', 'Immeubles & R+', 'Façade principale d\'immeuble R+5 avec parement bois, éclairage LED et entrée vitrée.'],
        ['02_Post.jpg', 'image', 'Immeuble Hôtel R+5 (Vue Latérale 3D)', 'Immeubles & R+', 'Perspective latérale R+5 mettant en valeur les balcons vitrés et l\'habillage contemporain.'],
        ['IMG-20260918-WA0000.jpg', 'image', 'Duplex R+1 Gros Œuvre & Toiture', 'Duplex & Villas', 'Vue aérienne par drone d\'un duplex R+1 avec couverture tôle bac posée et mur de clôture.'],
        ['IMG-20261217-WA0024.jpg', 'image', 'Salon Moderne & Faux Plafond LED', 'Finitions & Design', 'Aménagement intérieur haut standing avec gorges lumineuses LED, parquet et habillage bois TV.'],
        ['IMG-20261217-WA0029.jpg', 'image', 'Maçonnerie & Coffrage de Linteaux', 'Gros Œuvre', 'Coffrage bois et pose de linteaux au-dessus des murs en parpaings vibrés.'],
        ['IMG-20261217-WA0030.jpg', 'image', 'Chaînage Haut & Ferraillage', 'Gros Œuvre', 'Réseau de poutres de chaînage armées en tête de mur avant coulage.'],
        ['IMG-20261217-WA0031.jpg', 'image', 'Immeuble R+3 Commercial (Rendu 3D Nuit)', 'Immeubles & R+', 'Modélisation 3D d\'un immeuble R+3 avec commerces en RDC, balcons vitrés et terrasse.'],
        ['IMG-20261217-WA0032.jpg', 'image', 'Immeuble R+3 sur Pilotis (Rendu 3D)', 'Immeubles & R+', 'Modélisation 3D d\'immeuble R+3 avec parking couvert en rez-de-chaussée et toit-terrasse.'],
        ['IMG-20261217-WA0033.jpg', 'image', 'Immeuble R+2 Finitions & Ferronnerie', 'Immeubles & R+', 'Immeuble R+2 enduit avec garde-corps en fer forgé, grilles de sécurité et toiture posée.'],
        ['IMG-20261217-WA0034.jpg', 'image', 'Équipe Technique sur Coffrage de Dalle', 'Dalles & Coffrage', 'Supervision technique directe sur le coffrage bois et poutrelles avant coulage de dalle.'],
        ['IMG-20261217-WA0035.jpg', 'image', 'Immeuble R+2 en Élévation & Coulage', 'Immeubles & R+', 'Échafaudage de chantier et bétonnage en hauteur sur un immeuble R+2.'],
        ['IMG-20261217-WA0036.jpg', 'image', 'Véranda & Plafond Staff Étoilé LED', 'Finitions & Design', 'Entrée carrelée en grès cérame marbré, parement pierre et faux plafond décoratif LED.'],
        ['IMG-20261217-WA0037.jpg', 'image', 'Élévation Murs & Poteaux Béton Armé', 'Gros Œuvre', 'Montage de cloisons en parpaings et poteaux raidisseurs en béton armé.'],
        ['IMG-20261217-WA0038.jpg', 'image', 'Immeuble R+2 Gros Œuvre & Étaiement', 'Immeubles & R+', 'Structure complète d\'un immeuble R+2 avec étaiement de dalle et élévation du dernier niveau.'],
        ['IMG-20261217-WA0039.jpg', 'image', 'Couloir Staff LED & Carrelage Marbré', 'Finitions & Design', 'Faux plafond en staff avec gorges LED bleues, portes sculptées et carrelage brillant.'],
        ['IMG-20261217-WA0040.jpg', 'image', 'Immeuble R+4 Contemporain (Rendu 3D)', 'Immeubles & R+', 'Modélisation 3D d\'immeuble R+4 avec attique, garde-corps vitrés et parement brique.'],
        ['IMG-20261217-WA0041.jpg', 'image', 'Finitions Intérieures & Carrelage', 'Finitions & Design', 'Pose de carrelage grand format, corniches staff et peinture intérieure.'],
        ['IMG-20261217-WA0042.jpg', 'image', 'Enduit & Peinture Façade sur Échafaudage', 'Finitions & Design', 'Application d\'enduit et peinture extérieure en hauteur sur échafaudage.'],
        ['IMG-20261217-WA0043.jpg', 'image', 'Fouilles en Rigole & Implantation', 'Fondations & Terrassement', 'Creusement des tranchées de fondation au cordeau sur terrain en pente.'],
        ['IMG-20261217-WA0044.jpg', 'image', 'Ferraillage de Semelles en Fouille', 'Fondations & Terrassement', 'Mise en place des cages d\'armatures pour semelles isolées et amorces de poteaux.'],
        ['IMG-20261217-WA0045.jpg', 'image', 'Soubassement & Chaînage Bas en Fondation', 'Fondations & Terrassement', 'Élévation des agglos de fondation et armatures de longrine en tranchée.'],
        ['IMG-20261217-WA0046.jpg', 'image', 'Plan Architectural 2D d\'Immeuble', 'Plans & Études 3D', 'Plan d\'aménagement multi-appartements avec distribution des pièces et cotations.'],
        ['IMG-20261217-WA0047.jpg', 'image', 'Plan 2D Duplex / Appartements Jumelés', 'Plans & Études 3D', 'Plan détaillé de distribution intérieure pour appartements symétriques avec balcons.'],
        ['IMG-20261217-WA0048.jpg', 'image', 'Duplex R+1 Gros Œuvre & Escalier Béton', 'Duplex & Villas', 'Dalle intermédiaire coulée, escalier béton et élévation des poteaux de l\'étage R+1.'],
        ['IMG-20261217-WA0049.jpg', 'image', 'Maçonnerie de Soubassement', 'Fondations & Terrassement', 'Montage des murs de fondation en agglos pleins avec réglage au cordeau.'],
        ['IMG-20261217-WA0050.jpg', 'image', 'Direction & Équipe au Siège Social', 'Équipes sur Site', 'Rencontre de coordination de la Direction Générale et des ingénieurs.'],
        ['IMG-20261217-WA0051.jpg', 'image', 'Suite Parentale & Habillage Mural 3D', 'Finitions & Design', 'Aménagement de chambre luxe avec tête de lit capitonnée, parement noir & or et carrelage.'],
        ['IMG-20261217-WA0052.jpg', 'image', 'Fondations & Coffrage de Longrines', 'Fondations & Terrassement', 'Inspection des fouilles de semelles, armatures d\'attente et coffrage de soubassement.'],
        ['IMG-20261217-WA0053.jpg', 'image', 'Tranchées & Implantation de Fondation', 'Fondations & Terrassement', 'Vérification de l\'alignement des fouilles et approvisionnement en parpaings.'],
        ['IMG-20261217-WA0054.jpg', 'image', 'Coffrage de Poteau d\'Angle en Fondation', 'Fondations & Terrassement', 'Coffrage bois et réglage des aciers verticaux sur mur de soubassement.'],
        ['IMG-20261217-WA0055.jpg', 'image', 'Réunion Direction Générale & Ingénieurs', 'Équipes sur Site', 'Photo officielle de la Direction et des responsables techniques devant le panneau des réalisations.'],
        ['IMG-20261217-WA0056.jpg', 'image', 'Villa Duplex R+1 Contemporaine (Rendu 3D)', 'Duplex & Villas', 'Conception 3D de villa duplex moderne avec grande baie vitrée centrale et terrasse pergola.'],
        ['IMG-20261217-WA0057.jpg', 'image', 'Duplex R+1 Façade Pierre & Verre (3D)', 'Duplex & Villas', 'Modélisation 3D de duplex R+1 à toit plat, parement pierre et éclairage extérieur.'],
        ['IMG-20261217-WA0058.jpg', 'image', 'Duplex R+1 Verrière Escalier (Rendu 3D)', 'Duplex & Villas', 'Perspective 3D de duplex moderne avec verrière d\'escalier et balcon vitré.'],
        ['IMG-20261217-WA0059.jpg', 'image', 'Immeuble R+2 Enduit & Château d\'Eau', 'Immeubles & R+', 'Immeuble R+2 enduit avec tour support de cuves d\'eau et toiture bac posée.'],
        ['IMG-20261217-WA0060.jpg', 'image', 'Coffrage Longrines & Ferraillage Fondation', 'Fondations & Terrassement', 'Supervision technique du coffrage de longrines et ferraillage d\'attente.'],
        ['IMG-20261217-WA0061.jpg', 'image', 'Briefing Technique au Bureau d\'Études', 'Équipes sur Site', 'Réunion hebdomadaire de suivi de chantier et d\'études techniques avec la Direction.'],
        ['IMG-20261217-WA0062.jpg', 'image', 'Villa R+2 avec Terrasse Lounge (3D)', 'Duplex & Villas', 'Conception 3D de villa R+2 avec terrasse panoramique aménagée en toiture.'],
        ['IMG-20261217-WA0063.jpg', 'image', 'Équipe Technique devant Villa Livrée', 'Équipes sur Site', 'Équipe d\'ingénieurs et de chantier en EPI devant une façade moderne vitrée.'],
        ['IMG-20261217-WA0064.jpg', 'image', 'Duplex R+1 Contemporain Livré Clé en Main', 'Duplex & Villas', 'Contrôle final devant un duplex R+1 achevé avec clôture design et menuiserie aluminium.'],
        ['IMG-20261217-WA0065.jpg', 'image', 'Mur TV Marbre, Tasseaux Bois & LED', 'Finitions & Design', 'Salon moderne avec habillage marbre rétroéclairé LED, tasseaux bois et faux plafond.'],
        ['IMG-20261217-WA0066.jpg', 'image', 'Carrelage, Staff & Peinture Intérieure', 'Finitions & Design', 'Pose de carrelage géométrique, corniches en staff et peinture de finition.'],
        ['IMG-20261217-WA0067.jpg', 'image', 'Salon Double Hauteur & Parement Pierre', 'Finitions & Design', 'Mur d\'accent en pierre naturelle toute hauteur avec grande baie vitrée.'],
        ['IMG-20261217-WA0068.jpg', 'image', 'Villa Plain-Pied Colonnes & Cour Pavée', 'Duplex & Villas', 'Villa achevée avec porche à colonnes, éclairage LED de marches et cour en pavés.'],
        ['IMG-20261217-WA0069.jpg', 'image', 'Mur de Clôture & Poteaux de Soubassement', 'Gros Œuvre', 'Élévation du mur d\'enceinte en parpaings avec poteaux béton armé.'],
        ['IMG-20261217-WA0070.jpg', 'image', 'Lecture de Plans sur Chantier', 'Équipes sur Site', 'Équipe d\'ingénieurs et chefs de chantier analysant les plans d\'exécution sur le terrain.'],
        ['IMG-20261217-WA0071.jpg', 'image', 'Séjour Double Hauteur Pierre & LED', 'Finitions & Design', 'Mur en parement pierre avec niches éclairées LED et baies vitrées panoramiques.'],
        ['IMG-20261217-WA0072.jpg', 'image', 'Villa Contemporaine avec Terrasse Toit (3D)', 'Duplex & Villas', 'Conception 3D de villa plain-pied moderne avec escalier colimaçon menant à la terrasse.'],
        ['IMG-20261217-WA0073.jpg', 'image', 'Staff Décoratif & Poteau Cannelé', 'Finitions & Design', 'Finition de séjour avec poteau décoratif cannelé, faux plafond staff et œils-de-bœuf.'],
        ['IMG-20261217-WA0074.jpg', 'image', 'Événement & Vie d\'Entreprise', 'Équipes sur Site', 'Moments de convivialité et représentation officielle de l\'équipe.'],
        ['IMG-20261217-WA0075.jpg', 'image', 'Façade Villa Colonnes & Pavés', 'Duplex & Villas', 'Détail de façade texturée, colonnade néo-classique et perron carrelé.'],
        ['IMG-20261217-WA0076.jpg', 'image', 'Béton Imprimé & Dallage Extérieur', 'VRD & Aménagements', 'Réalisation d\'allée et cour en béton imprimé façon pavés au moule.'],
        ['IMG-20261217-WA0077.jpg', 'image', 'Meuble TV Marbre & Tasseaux Gris', 'Finitions & Design', 'Habillage mural rainuré gris, panneau marbre rétroéclairé et vitrine vitrée.'],
        ['IMG-20261217-WA0078.jpg', 'image', 'Coffrage & Ferraillage de Longrines', 'Fondations & Terrassement', 'Armatures de longrines posées dans les coffrages bois au-dessus des puits de fondation.'],
        ['IMG-20261217-WA0079.jpg', 'image', 'Pose Hourdis & Poutrelles de Dalle', 'Dalles & Coffrage', 'Plancher à corps creux (hourdis) et armatures de poutres prêtes pour le coulage de dalle.'],
        ['IMG-20261217-WA0080.jpg', 'image', 'Mur TV Marbre Blanc & Niche LED', 'Finitions & Design', 'Meuble suspendu épuré avec encadrement marbre rétroéclairé et étagères éclairées.'],
        ['IMG-20261217-WA0081.jpg', 'image', 'Élévation Murs & Poteaux sur Dalle', 'Gros Œuvre', 'Montage des murs de l\'étage R+1 sur dalle coulée avec poteaux en béton armé.'],
        ['IMG-20261217-WA0082.jpg', 'image', 'Contrôle Plancher Hourdis Avant Coulage', 'Dalles & Coffrage', 'Vérification technique du plancher à hourdis et des attentes de poteaux avant bétonnage.'],
        ['IMG-20261217-WA0083.jpg', 'image', 'Duplex R+1 avec Escalier Extérieur Livré', 'Duplex & Villas', 'Duplex R+1 achevé avec façade bicolore, garde-corps métallique et escalier extérieur.'],
        ['IMG-20261217-WA0084.jpg', 'image', 'Habillage TV Bois, Marbre & Bar Vitré', 'Finitions & Design', 'Salon contemporain avec tasseaux bois, marbre gris LED et vitrine bar intégrée.'],
        ['IMG-20261217-WA0085.jpg', 'image', 'Salon Staff, Arche & Lustre Cristal', 'Finitions & Design', 'Plafond en staff décoratif à caissons et gorges LED chaudes avec parement pierre.'],
        ['IMG-20261217-WA0086.jpg', 'image', 'Maçonnerie en Cours & Étaiement', 'Gros Œuvre', 'Élévation des murs en parpaings au cordeau avec contreventement provisoire.'],
        ['IMG-20261217-WA0087.jpg', 'image', 'Cuisine Équipée Sous Escalier & Faïence', 'Finitions & Design', 'Aménagement de cuisine moderne avec placards sur-mesure, crédence marbrée et luminaires.'],
        ['IMG-20261217-WA0088.jpg', 'image', 'Coulage de Dalle Béton en Direct', 'Dalles & Coffrage', 'Bétonnage continu de plancher à hourdis avec treillis soudé sous supervision technique.'],
        ['VID-20261217-WA0089.mp4', 'video', 'Visite Plancher Hourdis & Dalle (Vidéo)', 'Dalles & Coffrage', 'Inspection vidéo complète d\'une dalle à hourdis prête au coulage avec gaines et ferraillage.'],
        ['IMG-20261217-WA0090.jpg', 'image', 'Équipe Technique & Direction sur Terrain', 'Équipes sur Site', 'Équipe complète avec plans d\'exécution et casques de chantier sur parcelle.'],
        ['IMG-20261217-WA0091.jpg', 'image', 'Villa Duplex R+2 Vue Nocturne (Rendu 3D)', 'Duplex & Villas', 'Perspective 3D nocturne de villa moderne avec éclairage architectural et toiture pergola.'],
        ['IMG-20261217-WA0092.jpg', 'image', 'Terrassement & Nivellement par Chargeuse', 'Fondations & Terrassement', 'Décapage et mise à niveau de plateforme par engin lourd de terrassement.'],
        ['IMG-20261217-WA0093.jpg', 'image', 'Immeuble Hôtel R+3 Façade Principale (3D)', 'Immeubles & R+', 'Modélisation 3D d\'hôtel R+3 avec parement bois/marbre et verrière verticale.'],
        ['IMG-20261217-WA0094.jpg', 'image', 'Séjour Staff Circulaire & Baies Vitrées', 'Finitions & Design', 'Finitions de salon haut standing avec plafond staff circulaire, garde-corps et carrelage.'],
        ['IMG-20261217-WA0095.jpg', 'image', 'Immeuble Hôtel R+3 Vue Latérale (3D)', 'Immeubles & R+', 'Perspective 3D latérale d\'immeuble R+3 avec balcons végétalisés et éclairage LED.'],
        ['VID-20261217-WA0096.mp4', 'video', 'Réalisation Béton Imprimé au Moule (Vidéo)', 'VRD & Aménagements', 'Démonstration vidéo de mise en œuvre de dallage extérieur en béton imprimé façon pavés.'],
        ['IMG-20261217-WA0097.jpg', 'image', 'Salon Design Marbre, Bois & Étagères LED', 'Finitions & Design', 'Aménagement mural sur-mesure avec marbre veiné, boiseries et éclairage indirect LED.'],
        ['IMG-20261217-WA0098.jpg', 'image', 'Résidence Duplex R+1 Minie (Rendu 3D)', 'Duplex & Villas', 'Conception 3D de duplex R+1 contemporain avec parement marbre et cour pavée.'],
        ['IMG-20261217-WA0099.jpg', 'image', 'Supervision Technique sur Chantier', 'Équipes sur Site', 'Échanges techniques entre l\'ingénieur en chef et l\'équipe d\'encadrement sur site.'],
        ['IMG-20261217-WA0100.jpg', 'image', 'Duplex R+1 Contemporain Balcon Vitré (3D)', 'Duplex & Villas', 'Rendu 3D de villa duplex moderne avec garde-corps en verre et façade bicolore.'],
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
