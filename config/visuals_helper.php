<?php
/**
 * Gestionnaire Exhaustif de Visuels de Repère par Page & Section - RMC BTP SARL
 * Permet d'administrer 100% des images, bannières, logos et portraits du site.
 */

function initPageVisualsTable($pdo, $forceSync = false) {
    static $initialized = false;
    if ($initialized && !$forceSync) return;

    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS page_visuals (
            id INT AUTO_INCREMENT PRIMARY KEY,
            page_slug VARCHAR(50) NOT NULL,
            section_key VARCHAR(50) NOT NULL,
            section_name VARCHAR(120) NOT NULL,
            title VARCHAR(150) NOT NULL,
            description VARCHAR(255) NULL,
            image_url VARCHAR(255) NOT NULL,
            default_url VARCHAR(255) NOT NULL,
            focal_point VARCHAR(30) DEFAULT 'center top',
            sort_order INT DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY unique_page_sec (page_slug, section_key)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Liste exhaustive des visuels du site RMC BTP SARL
        $defaults = [
            // ==========================================
            // 0. IDENTITÉ VISUELLE & LOGOS (header / footer / favicon)
            // ==========================================
            [
                'page_slug' => 'identity',
                'section_key' => 'site_logo',
                'section_name' => "Identité Visuelle & Navigation",
                'title' => "Logo Principal du Site (En-tête & Barre de Navigation)",
                'description' => "Logo affiché dans la barre de navigation sur fond clair (Format PNG avec transparence recommandé).",
                'image_url' => 'images/logo.png',
                'default_url' => 'images/logo.png',
                'focal_point' => 'center center',
                'sort_order' => 1
            ],
            [
                'page_slug' => 'identity',
                'section_key' => 'site_logo_white',
                'section_name' => "Identité Visuelle & Navigation",
                'title' => "Logo Pied de Page (Footer sur Fond Sombre)",
                'description' => "Logo blanc ou clair contrastant pour le bas de page officiel.",
                'image_url' => 'images/logo-white.png',
                'default_url' => 'images/logo-white.png',
                'focal_point' => 'center center',
                'sort_order' => 2
            ],
            [
                'page_slug' => 'identity',
                'section_key' => 'site_favicon',
                'section_name' => "Identité Visuelle & Navigation",
                'title' => "Favicon du Site (Icône d'onglet de navigateur)",
                'description' => "Petite icône carrée représentant la marque dans les onglets et favoris.",
                'image_url' => 'images/favicon-32x32.png',
                'default_url' => 'images/favicon-32x32.png',
                'focal_point' => 'center center',
                'sort_order' => 3
            ],

            // ==========================================
            // 1. PAGE D'ACCUEIL (index.php)
            // ==========================================
            [
                'page_slug' => 'home',
                'section_key' => 'hero_slide_1',
                'section_name' => "Section A : Hero Slider Principal",
                'title' => "Slide 1 : Bâtiments d'Exception & Clés en main",
                'description' => "Grand visuel plein écran en ouverture du site.",
                'image_url' => 'images/_JMP6225.jpg',
                'default_url' => 'images/_JMP6225.jpg',
                'focal_point' => 'center center',
                'sort_order' => 10
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'hero_slide_2',
                'section_name' => "Section A : Hero Slider Principal",
                'title' => "Slide 2 : Cadence Terrain & Gros Œuvre",
                'description' => "Deuxième arrière-plan du carrousel de bienvenue.",
                'image_url' => 'photo_btp/01_Post.jpg',
                'default_url' => 'photo_btp/01_Post.jpg',
                'focal_point' => 'center center',
                'sort_order' => 20
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'hero_slide_3',
                'section_name' => "Section A : Hero Slider Principal",
                'title' => "Slide 3 : Maîtrise des Budgets & Finitions",
                'description' => "Troisième arrière-plan du carrousel de bienvenue.",
                'image_url' => 'images/IMG-20261029-WA0101.jpg',
                'default_url' => 'images/IMG-20261029-WA0101.jpg',
                'focal_point' => 'center center',
                'sort_order' => 25
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'ecosystem_btp',
                'section_name' => "Section B : Synergie en 3 Pôles d'Excellence",
                'title' => "Pôle 1 : RMC BTP SARL (Génie Civil, Gros Œuvre & Clés en Main)",
                'description' => "Illustration de la carte RMC BTP dans la section Synergie.",
                'image_url' => 'images/IMG-20261015-WA0079.jpg',
                'default_url' => 'images/IMG-20261015-WA0079.jpg',
                'focal_point' => 'center center',
                'sort_order' => 30
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'ecosystem_quincaillerie',
                'section_name' => "Section B : Synergie en 3 Pôles d'Excellence",
                'title' => "Pôle 2 : SIMS Quincaillerie (Fourniture Matériaux & Aciers)",
                'description' => "Illustration de la carte SIMS Quincaillerie dans la section Synergie.",
                'image_url' => 'images/_JMP6308.jpg',
                'default_url' => 'images/_JMP6308.jpg',
                'focal_point' => 'center center',
                'sort_order' => 40
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'ecosystem_decor',
                'section_name' => "Section B : Synergie en 3 Pôles d'Excellence",
                'title' => "Pôle 3 : Djomo Design (Staff, Marbres & Finitions Haut Standing)",
                'description' => "Illustration de la carte Djomo Design dans la section Synergie.",
                'image_url' => 'images/IMG-20261029-WA0097.jpg',
                'default_url' => 'images/IMG-20261029-WA0097.jpg',
                'focal_point' => 'center center',
                'sort_order' => 50
            ],
            // ==========================================
            // PARTENAIRES & FILIALES STRATÉGIQUES DU GROUPE
            // ==========================================
            [
                'page_slug' => 'home',
                'section_key' => 'partner_rmcbtp',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 1 : RMC BTP SARL",
                'description' => "BTP, Génie civil, gros œuvre, construction et rénovation.",
                'image_url' => 'images/partenaires/rmc.png',
                'default_url' => 'images/partenaires/rmc.png',
                'focal_point' => 'center center',
                'sort_order' => 51
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'partner_security',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 2 : RMCsecurity",
                'description' => "Sécurité privée, gardiennage de chantiers et contrôle d'accès 24/7.",
                'image_url' => 'images/partenaires/security.png',
                'default_url' => 'images/partenaires/security.png',
                'focal_point' => 'center center',
                'sort_order' => 52
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'partner_edm',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 3 : EDM",
                'description' => "Entreprise EDM Services (Maintenance technique, électricité, sous-traitance et multi-services).",
                'image_url' => 'images/partenaires/edm.png',
                'default_url' => 'images/partenaires/edm.png',
                'focal_point' => 'center center',
                'sort_order' => 53
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'partner_djomo_design',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 4 : DjomoDesign",
                'description' => "Architecture d'intérieur, design graphique, modélisation 2D/3D.",
                'image_url' => 'images/partenaires/design.png',
                'default_url' => 'images/partenaires/design.png',
                'focal_point' => 'center center',
                'sort_order' => 54
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'partner_smart3f_auto',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 5 : SMART 3F AUTO",
                'description' => "Parc automobile, vente, location et entretien de véhicules/engins.",
                'image_url' => 'images/partenaires/auto.png',
                'default_url' => 'images/partenaires/auto.png',
                'focal_point' => 'center center',
                'sort_order' => 55
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'partner_oasis',
                'section_name' => "Section Partenaires & Filiales du Groupe",
                'title' => "Logo Partenaire 6 : OASIS",
                'description' => "Services de conciergerie et prestations événementielles.",
                'image_url' => 'images/partenaires/oasis.png',
                'default_url' => 'images/partenaires/oasis.png',
                'focal_point' => 'center center',
                'sort_order' => 56
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'showcase_card_1',
                'section_name' => "Section B.2 : Résultats Concrets Livrés (Showcase Diaspora)",
                'title' => "Projet Livré 1 : Villa Duplex Contemporaine R+1 (Bastos/Odza)",
                'description' => "Photo de la villa livrée clé en main en 7 mois avec finitions complètes.",
                'image_url' => 'images/IMG-20261029-WA0104.jpg',
                'default_url' => 'images/IMG-20261029-WA0104.jpg',
                'focal_point' => 'center center',
                'sort_order' => 52
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'showcase_card_2',
                'section_name' => "Section B.2 : Résultats Concrets Livrés (Showcase Diaspora)",
                'title' => "Projet Livré 2 : Immeuble Mixte Résidentiel & Commercial",
                'description' => "Photo de l'immeuble d'appartements et commerces livré pour investisseur.",
                'image_url' => 'images/IMG-20261015-WA0129.jpg',
                'default_url' => 'images/IMG-20261015-WA0129.jpg',
                'focal_point' => 'center center',
                'sort_order' => 54
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'showcase_card_3',
                'section_name' => "Section B.2 : Résultats Concrets Livrés (Showcase Diaspora)",
                'title' => "Projet Livré 3 : Murs de Soutènement & Sécurisation",
                'description' => "Photo de l'ouvrage de soutènement banché garanti 10 ans sur terrain difficile.",
                'image_url' => 'images/IMG-20261015-WA0070.jpg',
                'default_url' => 'images/IMG-20261015-WA0070.jpg',
                'focal_point' => 'center center',
                'sort_order' => 56
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'about_photo',
                'section_name' => "Section C : À Propos & Direction",
                'title' => "Photo Institutionnelle Présentation & Équipe",
                'description' => "Image de l'encart de présentation générale de l'entreprise sur l'accueil.",
                'image_url' => 'images/about-2.jpg',
                'default_url' => 'images/about-2.jpg',
                'focal_point' => 'center top',
                'sort_order' => 60
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'dg_portrait',
                'section_name' => "Section C : À Propos & Direction",
                'title' => "Portrait Direction Générale (M. Rodrigue DJOMO)",
                'description' => "Photo officielle du fondateur et Directeur Général de RMC BTP.",
                'image_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'default_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'focal_point' => 'center top',
                'sort_order' => 65
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'ba_before',
                'section_name' => "Section C.1 : Comparateur Avant / Après Travaux",
                'title' => "Visuel AVANT : État Initial ou Gros Œuvre Brut",
                'description' => "Image du chantier avant les interventions et finitions.",
                'image_url' => 'images/IMG-20261015-WA0129.jpg',
                'default_url' => 'images/IMG-20261015-WA0129.jpg',
                'focal_point' => 'center center',
                'sort_order' => 67
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'ba_after',
                'section_name' => "Section C.1 : Comparateur Avant / Après Travaux",
                'title' => "Visuel APRÈS : Rendu Final & Finitions Clés en Main",
                'description' => "Image de l'ouvrage achevé avec finitions haut de gamme.",
                'image_url' => 'photo_btp/IMG-20261217-WA0064.jpg',
                'default_url' => 'photo_btp/IMG-20261217-WA0064.jpg',
                'focal_point' => 'center center',
                'sort_order' => 68
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'counter_bg',
                'section_name' => "Section D : Statistiques & Chiffres Clés",
                'title' => "Arrière-plan des Chiffres & Indicateurs BTP",
                'description' => "Image de fond avec effet parallaxe sous les compteurs.",
                'image_url' => 'images/bg_2.jpg',
                'default_url' => 'images/bg_2.jpg',
                'focal_point' => 'center center',
                'sort_order' => 70
            ],
            [
                'page_slug' => 'home',
                'section_key' => 'cta_bg',
                'section_name' => "Section E : Appel à l'Action & Contact Final",
                'title' => "Bannière d'Appel à l'Action (Devis Express)",
                'description' => "Bannière en pied de page d'accueil invitant à soumettre un projet.",
                'image_url' => 'images/bg_1.jpg',
                'default_url' => 'images/bg_1.jpg',
                'focal_point' => 'center center',
                'sort_order' => 80
            ],

            // ==========================================
            // 2. PAGE À PROPOS (about.php)
            // ==========================================
            [
                'page_slug' => 'about',
                'section_key' => 'about_banner',
                'section_name' => "En-tête de la Page À Propos",
                'title' => "Bannière Hero Page À Propos",
                'description' => "Grande bannière en haut de la page À Propos.",
                'image_url' => 'images/IMG-20261029-WA0110.jpg',
                'default_url' => 'images/IMG-20261029-WA0110.jpg',
                'focal_point' => 'center top',
                'sort_order' => 110
            ],
            [
                'page_slug' => 'about',
                'section_key' => 'about_presentation',
                'section_name' => "Présentation Historique & Vision 2017",
                'title' => "Photo Institutionnelle de l'Entreprise",
                'description' => "Grande photo illustrant l'histoire et l'ambition née en 2017.",
                'image_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'default_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'focal_point' => 'center top',
                'sort_order' => 120
            ],
            [
                'page_slug' => 'about',
                'section_key' => 'founder_chirac',
                'section_name' => "Gouvernance & Cofondateurs RMCBTP",
                'title' => "Portrait Cofondateur : CHYRAC TCHOKOGOUE",
                'description' => "Photo officielle de M. Chyrac Tchokogoue, cofondateur originel de 2017.",
                'image_url' => 'images/fondateurs/chirac.jpg',
                'default_url' => 'images/fondateurs/chirac.jpg',
                'focal_point' => 'center top',
                'sort_order' => 130
            ],
            [
                'page_slug' => 'about',
                'section_key' => 'founder_makair',
                'section_name' => "Gouvernance & Cofondateurs RMCBTP",
                'title' => "Portrait Cofondateur : FOKOU MACAIRE",
                'description' => "Photo officielle de M. Fokou Macaire, cofondateur originel de 2017.",
                'image_url' => 'images/fondateurs/makair.jpg',
                'default_url' => 'images/fondateurs/makair.jpg',
                'focal_point' => 'center top',
                'sort_order' => 140
            ],
            [
                'page_slug' => 'about',
                'section_key' => 'founder_rodrigue',
                'section_name' => "Gouvernance & Cofondateurs RMCBTP",
                'title' => "Portrait Cofondateur & Directeur Général : DJOMO TOUBIWOU JEAN RODRIGUE",
                'description' => "Photo officielle de M. Djomo Toubiwou Jean Rodrigue, Directeur Général.",
                'image_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'default_url' => 'images/fondateurs/rodrigue-djomo.jpg',
                'focal_point' => 'center top',
                'sort_order' => 150
            ],
            [
                'page_slug' => 'about',
                'section_key' => 'direction_toukam',
                'section_name' => "Direction Technique & Ingénierie",
                'title' => "Portrait Directeur Technique : INGÉNIEUR TOUKAM PATRICK",
                'description' => "Photo grand format de l'Ingénieur en Chef Toukam Patrick.",
                'image_url' => 'images/_JMP6320.jpg',
                'default_url' => 'images/_JMP6320.jpg',
                'focal_point' => 'center top',
                'sort_order' => 160
            ],

            // ==========================================
            // 3. PAGE SERVICES (services.php)
            // ==========================================
            [
                'page_slug' => 'services',
                'section_key' => 'services_banner',
                'section_name' => "En-tête de la Page Services",
                'title' => "Bannière Hero Page Services",
                'description' => "Grande bannière en haut de la page Catalogue des Prestations.",
                'image_url' => 'images/IMG-20261029-WA0101.jpg',
                'default_url' => 'images/IMG-20261029-WA0101.jpg',
                'focal_point' => 'center center',
                'sort_order' => 210
            ],

            // ==========================================
            // 4. PAGE PROJETS / PORTFOLIO (project.php)
            // ==========================================
            [
                'page_slug' => 'projects',
                'section_key' => 'projects_banner',
                'section_name' => "En-tête du Portfolio de Chantiers",
                'title' => "Bannière Hero Page Projets & Réalisations",
                'description' => "Grande bannière en haut de la galerie des réalisations BTP.",
                'image_url' => 'images/IMG-20261029-WA0129.jpg',
                'default_url' => 'images/IMG-20261029-WA0129.jpg',
                'focal_point' => 'center center',
                'sort_order' => 310
            ],

            // ==========================================
            // 5. PAGE CONTACT (contact.php)
            // ==========================================
            [
                'page_slug' => 'contact',
                'section_key' => 'contact_banner',
                'section_name' => "En-tête de la Page Contact",
                'title' => "Bannière Hero Page Contact & Devis Express",
                'description' => "Grande bannière en haut de la page de demande de devis.",
                'image_url' => 'images/IMG-20261029-WA0099.jpg',
                'default_url' => 'images/IMG-20261029-WA0099.jpg',
                'focal_point' => 'center center',
                'sort_order' => 410
            ],
            [
                'page_slug' => 'contact',
                'section_key' => 'contact_office',
                'section_name' => "Bureau Technique & Direction à Yaoundé",
                'title' => "Photo du Bureau Technique / Siège Social",
                'description' => "Photo officielle du siège social de Yaoundé (Fougerole) affichée au-dessus de la carte de localisation.",
                'image_url' => 'images/about.jpg',
                'default_url' => 'images/about.jpg',
                'focal_point' => 'center center',
                'sort_order' => 420
            ],

            // ==========================================
            // 6. PAGE BLOG & ACTUALITÉS (blog.php)
            // ==========================================
            [
                'page_slug' => 'blog',
                'section_key' => 'blog_banner',
                'section_name' => "En-tête du Blog & Actualités",
                'title' => "Bannière Hero Page Blog & Chantiers en Direct",
                'description' => "Grande bannière en haut de la page des actualités et conseils d'ingénierie.",
                'image_url' => 'images/IMG-20261029-WA0103.jpg',
                'default_url' => 'images/IMG-20261029-WA0103.jpg',
                'focal_point' => 'center center',
                'sort_order' => 510
            ]
        ];

        $stmt = $pdo->prepare("INSERT IGNORE INTO page_visuals 
            (page_slug, section_key, section_name, title, description, image_url, default_url, focal_point, sort_order) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

        $stmtUpDef = $pdo->prepare("UPDATE page_visuals SET default_url = ?, section_name = ?, title = ? WHERE page_slug = ? AND section_key = ?");
        $stmtUpImg = $pdo->prepare("UPDATE page_visuals SET image_url = ?, focal_point = ? WHERE page_slug = ? AND section_key = ?");

        foreach ($defaults as $d) {
            $stmt->execute([
                $d['page_slug'],
                $d['section_key'],
                $d['section_name'],
                $d['title'],
                $d['description'],
                $d['image_url'],
                $d['default_url'],
                $d['focal_point'],
                $d['sort_order']
            ]);

            if ($forceSync) {
                $stmtUpDef->execute([
                    $d['default_url'],
                    $d['section_name'],
                    $d['title'],
                    $d['page_slug'],
                    $d['section_key']
                ]);

                // Vérifier si l'image actuelle est un doublon ou invalide
                $chk = $pdo->prepare("SELECT image_url FROM page_visuals WHERE page_slug = ? AND section_key = ?");
                $chk->execute([$d['page_slug'], $d['section_key']]);
                $curr = $chk->fetch(PDO::FETCH_ASSOC);
                if ($curr) {
                    $currImg = ltrim(preg_replace('/\?.*$/', '', $curr['image_url']), '/');
                    $fullP = __DIR__ . '/../' . $currImg;
                    $existsOnDisk = (function_exists('resolveMediaDiskPath') && resolveMediaDiskPath($curr['image_url']) !== null) || file_exists($fullP);
                    // Si l'image pointe sur un vieux doublon ou fichier manquant
                    if (empty($currImg) || !$existsOnDisk || 
                        ($d['section_key'] === 'hero_slide_3' && strpos($currImg, 'WA0098') !== false) ||
                        ($d['section_key'] === 'ecosystem_btp' && strpos($currImg, '_JMP6225') !== false) ||
                        ($d['section_key'] === 'ecosystem_btp' && strpos($currImg, 'WA0099') !== false) ||
                        ($d['section_key'] === 'ecosystem_quincaillerie' && strpos($currImg, 'WA0098') !== false) ||
                        ($d['section_key'] === 'showcase_card_1' && strpos($currImg, 'wa0062-framed') !== false) ||
                        ($d['section_key'] === 'about_photo' && $currImg === 'images/about.jpg')) {
                        $stmtUpImg->execute([$d['default_url'], $d['focal_point'], $d['page_slug'], $d['section_key']]);
                    }
                }
            }
        }

        // Enrichissement automatique des galeries de chantiers si incomplètes
        try {
            $chkGal = $pdo->query("SELECT COUNT(*) FROM project_gallery");
            if ($chkGal && (int)$chkGal->fetchColumn() < 25) {
                $rmcDefaultGalleries = [
                    1 => ['images/_JMP6225.jpg', 'images/_JMP6244.jpg', 'images/IMG-20261029-WA0107.jpg', 'images/IMG-20261029-WA0100.jpg', 'images/IMG-20261029-WA0104.jpg', 'images/IMG-20261015-WA0079.jpg'],
                    2 => ['images/_JMP6286.jpg', 'images/_JMP6318.jpg', 'images/IMG-20261029-WA0114.jpg', 'images/IMG-20261029-WA0097.jpg', 'images/IMG-20261029-WA0102.jpg', 'images/IMG-20261015-WA0129.jpg'],
                    3 => ['images/_JMP6308.jpg', 'images/IMG-20261029-WA0127.jpg', 'images/_JMP6259.jpg', 'images/IMG-20261029-WA0103.jpg', 'images/IMG-20261029-WA0105.jpg'],
                    4 => ['images/IMG-20261029-WA0111.jpg', 'images/IMG-20261029-WA0140.jpg', 'images/_JMP6316.jpg', 'images/IMG-20261015-WA0073.jpg', 'images/IMG-20261029-WA0100.jpg'],
                    5 => ['images/IMG-20261029-WA0101.jpg', 'images/IMG-20261029-WA0112.jpg', 'images/IMG-20261029-WA0126.jpg', 'images/IMG-20261015-WA0070.jpg', 'images/IMG-20261015-WA0054.jpg'],
                    6 => ['images/IMG-20261029-WA0099.jpg', 'images/IMG-20261029-WA0117.jpg', 'images/IMG-20261029-WA0133.jpg', 'images/IMG-20261015-WA0062.jpg', 'images/IMG-20261015-WA0120.jpg']
                ];
                $insG = $pdo->prepare("INSERT INTO project_gallery (project_id, image_url, caption, created_at) VALUES (?, ?, 'Vue technique du chantier', NOW())");
                $chkExists = $pdo->prepare("SELECT COUNT(*) FROM project_gallery WHERE project_id = ? AND image_url = ?");
                foreach ($rmcDefaultGalleries as $pid => $imgs) {
                    foreach ($imgs as $img) {
                        $chkExists->execute([$pid, $img]);
                        if ($chkExists->fetchColumn() == 0) {
                            $insG->execute([$pid, $img]);
                        }
                    }
                }
            }
        } catch (Exception $eGal) {}

        // Mise à niveau douce des visuels d'accueil remplacés par de meilleurs clichés (uniquement si l'ancien défaut est encore en place)
        try {
            $pdo->prepare("UPDATE page_visuals SET image_url = 'photo_btp/01_Post.jpg', default_url = 'photo_btp/01_Post.jpg' WHERE page_slug = 'home' AND section_key = 'hero_slide_2' AND image_url = 'images/IMG-20261029-WA0099.jpg'")->execute();
            $pdo->prepare("UPDATE page_visuals SET image_url = 'photo_btp/IMG-20261217-WA0064.jpg', default_url = 'photo_btp/IMG-20261217-WA0064.jpg' WHERE page_slug = 'home' AND section_key = 'ba_after' AND image_url = 'images/IMG-20261029-WA0104.jpg'")->execute();
        } catch (Exception $eUpd) {}

        $initialized = true;
    } catch (Exception $e) {
        // En cas d'erreur de schéma, on ne bloque pas le site
    }
}

/**
 * Récupère tous les visuels d'une page donnée sous forme de tableau indexé par section_key
 */
function getPageVisuals($pdo, $pageSlug) {
    if (!$pdo) return [];
    initPageVisualsTable($pdo);
    static $cache = [];
    if (isset($cache[$pageSlug])) {
        return $cache[$pageSlug];
    }

    $visuals = [];
    try {
        $stmt = $pdo->prepare("SELECT * FROM page_visuals WHERE page_slug = ? ORDER BY sort_order ASC, id ASC");
        $stmt->execute([$pageSlug]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $visuals[$row['section_key']] = $row;
        }
    } catch (Exception $e) {}

    $cache[$pageSlug] = $visuals;
    return $visuals;
}

/**
 * Helper pratique pour récupérer l'URL et le cadrage d'un visuel avec cache-busting automatique
 */
function getVisualInfo($pageVisuals, $sectionKey, $defaultUrl = '', $defaultFocal = 'center top') {
    if (isset($pageVisuals[$sectionKey]) && !empty($pageVisuals[$sectionKey]['image_url'])) {
        $rawUrl = trim((string)$pageVisuals[$sectionKey]['image_url']);
        $focal = $pageVisuals[$sectionKey]['focal_point'] ?: $defaultFocal;
        $title = $pageVisuals[$sectionKey]['title'] ?? '';

        if (function_exists('resolveMediaDiskPath') && (stripos($rawUrl, 'media.php?f=') !== false || stripos(ltrim($rawUrl, '/'), 'uploads/') === 0)) {
            $diskMedia = resolveMediaDiskPath($rawUrl);
            if ($diskMedia !== null) {
                if (preg_match('#^/?media\.php\?f=([^&]+)#i', $rawUrl, $m)) {
                    $rel = urldecode($m[1]);
                } else {
                    $rel = substr(ltrim(preg_replace('/\?.*$/', '', $rawUrl), '/'), strlen('uploads/'));
                }
                return [
                    'url' => 'media.php?f=' . $rel . '&v=' . filemtime($diskMedia),
                    'raw_url' => 'media.php?f=' . $rel,
                    'focal' => $focal,
                    'title' => $title
                ];
            }
        } else {
            $cleanUrl = preg_replace('/\?.*$/', '', $rawUrl);
            $isRemote = preg_match('/^https?:\/\//i', $cleanUrl);
            $fullPath = __DIR__ . '/../' . ltrim($cleanUrl, '/');

            if ($isRemote || file_exists($fullPath)) {
                $ver = $isRemote ? 1 : filemtime($fullPath);
                return [
                    'url' => $isRemote ? $cleanUrl : ($cleanUrl . '?v=' . $ver),
                    'raw_url' => $cleanUrl,
                    'focal' => $focal,
                    'title' => $title
                ];
            }
        }

        // Fallback sur default_url stocké en BDD si disponible et présent sur le disque
        $dbDefault = preg_replace('/\?.*$/', '', (string)($pageVisuals[$sectionKey]['default_url'] ?? ''));
        if ($dbDefault !== '' && file_exists(__DIR__ . '/../' . ltrim($dbDefault, '/'))) {
            $ver = filemtime(__DIR__ . '/../' . ltrim($dbDefault, '/'));
            return [
                'url' => $dbDefault . '?v=' . $ver,
                'raw_url' => $dbDefault,
                'focal' => $focal,
                'title' => $title
            ];
        }
    }
    
    $cleanDefault = preg_replace('/\?.*$/', '', $defaultUrl);
    $fullPath = __DIR__ . '/../' . ltrim($cleanDefault, '/');
    $ver = file_exists($fullPath) ? filemtime($fullPath) : 1;
    
    return [
        'url' => $cleanDefault ? ($cleanDefault . '?v=' . $ver) : '',
        'raw_url' => $cleanDefault,
        'focal' => $defaultFocal,
        'title' => ''
    ];
}
