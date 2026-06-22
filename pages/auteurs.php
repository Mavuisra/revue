<?php 
$pageTitle = "Nos Auteurs";
require_once '../config/database.php';
include '../includes/header.php';

// Fonction pour générer les initiales à partir du nom
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word[0])) {
            $initials .= strtoupper($word[0]);
        }
    }
    // Limiter à 2 caractères maximum pour uniformité
    return substr($initials, 0, 2);
}

// Fonction pour générer une couleur de fond basée sur le nom
function getColorFromName($name) {
    $colors = [
        '#009d3d', // Vert Congo-Afrique
        '#3498db', // Bleu
        '#9b59b6', // Violet
        '#e74c3c', // Rouge
        '#f39c12', // Orange
        '#1abc9c', // Turquoise
        '#2ecc71', // Vert
        '#34495e', // Bleu foncé
        '#16a085', // Vert foncé
        '#d35400'  // Orange foncé
    ];
    
    // Générer un index basé sur la somme des caractères ASCII du nom
    $sum = 0;
    for ($i = 0; $i < strlen($name); $i++) {
        $sum += ord($name[$i]);
    }
    
    return $colors[$sum % count($colors)];
}

// Fonction pour vérifier si l'auteur est membre du Conseil de Rédaction
function isEditorialBoardMember($authorName) {
    // Liste complète des membres du Conseil de Rédaction (extraite de a-propos.php)
    $editorialBoardMembers = [
        'Alphonse NTUMBA LUABA LUMU',
        'André YOKA LYE MUDABA',
        'Augustin MBANGALA MAPAPA',
        'Bernard LUTUTALA MUMPASI',
        'Bertin MAKOLO MUSWASWA',
        'Crispin MPULULU, S.J.',
        'Daniel MUKOKO SAMBA',
        'Elie P. NGOMA-BINDA',
        'Emmanuel BUEYA BU MAKAYA, S.J.',
        'François KABUYA KALALA',
        'Fredrick OGENGA',
        'Ghislain TSHIKENDWA, S.J.',
        'Jean-Claude MASHINI D.M.',
        'Luka LUSALA LU NE NKUKA, S.J.',
        'Marie-Madeleine KALALA',
        'Noël OBOTELA RASHIDI',
        'Paulin MANWELO, S.J.',
        'Rigobert MINANI BIHUZO, S.J.',
        'Rufin MFITZSCHE MIKA',
        'Yves ALONI MUKOKO'
    ];
    
    return in_array($authorName, $editorialBoardMembers);
}

// Récupérer les auteurs avec leurs statistiques
try {
    // Requête améliorée pour éviter les doublons d'auteurs
    $auteurs_sql = "SELECT 
        a.author_name,
        (SELECT author_photo FROM article_submissions 
         WHERE author_name = a.author_name 
         AND author_photo IS NOT NULL AND author_photo != ''
         ORDER BY citation_publication_date DESC LIMIT 1) as author_photo,
        (SELECT institution FROM article_submissions 
         WHERE author_name = a.author_name 
         AND institution IS NOT NULL AND institution != ''
         ORDER BY citation_publication_date DESC LIMIT 1) as institution,
        (SELECT email FROM article_submissions 
         WHERE author_name = a.author_name 
         AND email IS NOT NULL AND email != ''
         ORDER BY citation_publication_date DESC LIMIT 1) as email,
        COUNT(*) as nb_articles,
        MAX(citation_publication_date) as derniere_publication,
        GROUP_CONCAT(DISTINCT category) as categories
    FROM article_submissions a
    WHERE a.status = 'published' 
    GROUP BY a.author_name
    ORDER BY nb_articles DESC";
    
    $auteurs_stmt = $pdo->prepare($auteurs_sql);
    $auteurs_stmt->execute();
    $auteurs = $auteurs_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les statistiques globales
    $stats_sql = "SELECT 
        COUNT(DISTINCT author_name) as total_auteurs,
        COUNT(*) as total_articles,
        COUNT(DISTINCT institution) as total_institutions
    FROM article_submissions 
    WHERE status = 'published'";
    
    $stats_stmt = $pdo->prepare($stats_sql);
    $stats_stmt->execute();
    $stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des auteurs : " . $e->getMessage());
    $auteurs = [];
    $stats = [
        'total_auteurs' => 0,
        'total_articles' => 0,
        'total_institutions' => 0
    ];
}
?>

<!-- Section Héro -->
<section class="hero position-relative overflow-hidden py-5">
    <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-size: cover; z-index: 1;"></div>
    
    <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
    <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
    
    <div class="container position-relative" style="z-index: 5;">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right" data-aos-delay="100">
                <div class="hero-content p-4 backdrop-blur rounded-4 border border-1 border-light">
                    <span class="badge bg-primary mb-2" data-aos="fade-down" data-aos-delay="200">Nos Contributeurs</span>
                    <h1 class="display-5 fw-bold mb-3">
                        <span class="text-white">Nos </span>
                        <span class="text-primary">Auteurs</span>
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="300">Découvrez les experts et chercheurs qui contribuent à notre revue avec leurs analyses et recherches de qualité sur l'Afrique et la RD Congo.</p>
                    
                    <div class="statistics d-flex flex-wrap gap-4 mt-4">
                        <div class="stat-item text-center p-3 bg-white rounded-3 shadow-sm" data-aos="fade-up" data-aos-delay="400" style="min-width: 120px">
                            <div class="display-6 fw-bold text-primary mb-1"><?php echo $stats['total_auteurs']; ?>+</div>
                            <div class="small text-muted">Auteurs</div>
                        </div>
                        <div class="stat-item text-center p-3 bg-white rounded-3 shadow-sm" data-aos="fade-up" data-aos-delay="500" style="min-width: 120px">
                            <div class="display-6 fw-bold text-primary mb-1"><?php echo $stats['total_articles']; ?>+</div>
                            <div class="small text-muted">Articles</div>
                        </div>
                        <div class="stat-item text-center p-3 bg-white rounded-3 shadow-sm" data-aos="fade-up" data-aos-delay="600" style="min-width: 120px">
                            <div class="display-6 fw-bold text-primary mb-1"><?php echo $stats['total_institutions']; ?>+</div>
                            <div class="small text-muted">Institutions</div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
                <div class="hero-image-container p-3 rounded-4 border border-2 border-primary border-opacity-25 position-relative">
                    <div class="position-absolute top-0 start-0 w-100 h-100 rounded-4" style="background: radial-gradient(circle at 30% 30%, rgba(0, 157, 61, 0.08) 0%, rgba(255, 255, 255, 0) 70%); z-index: -1;"></div>
                    <img src="../assets/images/auteurs.gif" class="img-fluid rounded-4 shadow-sm" alt="Animation des auteurs Congo-Afrique" onerror="this.src='../assets/images/default-authors.jpg'" style="max-height: 450px;">
                    <div class="position-absolute border border-2 border-dashed border-primary border-opacity-50 rounded-4 top-0 start-0 w-100 h-100 translate-middle-sm" style="transform: translate(8px, 8px); z-index: -1;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<main>
    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Barre de recherche -->
                    <div class="card mb-4">
                        <div class="card-body">
                            <form class="row g-3" method="GET">
                                <div class="col-md-8">
                                    <input type="text" name="search" class="form-control" placeholder="Rechercher un auteur..." value="<?php echo htmlspecialchars($_GET['search'] ?? ''); ?>">
                                </div>
                                <div class="col-md-4">
                                    <button type="submit" class="btn btn-ca-primary w-100">Rechercher</button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Liste des auteurs -->
                    <div class="card">
                        <div class="card-body">
                            <h2 class="card-title mb-4">Auteurs publiés</h2>
                            <div class="row g-4">
                                <?php foreach($auteurs as $auteur): 
                                    // Filtrer par recherche si nécessaire
                                    if (isset($_GET['search']) && !empty($_GET['search'])) {
                                        if (stripos($auteur['author_name'], $_GET['search']) === false) {
                                            continue;
                                        }
                                    }
                                    
                                    // Formater les catégories
                                    $categories = explode(',', $auteur['categories']);
                                    $categories = array_unique($categories);
                                ?>
                                    <div class="col-md-6">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <div class="d-flex align-items-start">
                                                    <div class="position-relative me-3">
                                                        <?php if (!empty($auteur['author_photo'])): ?>
                                                            <img src="<?php echo htmlspecialchars($auteur['author_photo']); ?>" 
                                                                 alt="<?php echo htmlspecialchars($auteur['author_name']); ?>" 
                                                                 class="rounded-circle border border-2 border-ca-primary" 
                                                                 style="width: 80px; height: 80px; object-fit: cover;">
                                                        <?php else: ?>
                                                            <div class="rounded-circle border border-2 border-ca-primary d-flex align-items-center justify-content-center" 
                                                                 style="width: 80px; height: 80px; background-color: <?php echo getColorFromName($auteur['author_name']); ?>; color: white; font-weight: bold; font-size: 1.5rem;">
                                                                <?php echo getInitials($auteur['author_name']); ?>
                                                            </div>
                                                        <?php endif; ?>
                                                        <?php if ($auteur['nb_articles'] >= 2): ?>
                                                            <div class="position-absolute top-0 end-0 translate-middle-x" 
                                                                 style="margin-top: -10px; margin-right: -10px; z-index: 1;">
                                                                <img src="../assets/icons/honor-badge.png" 
                                                                     alt="Auteur certifié" 
                                                                     title="Auteur certifié Congo-Afrique" 
                                                                     style="width:22px;height:22px;">
                                                            </div>
                                                        <?php endif; ?>
                                                        
                                                        <?php if (isEditorialBoardMember($auteur['author_name'])): ?>
                                                            <div class="editorial-board-badge">
                                                                <img src="../assets/icons/editorial-board-badge.png" 
                                                                     alt="Membre du Conseil de Rédaction" 
                                                                     title="Membre du Conseil de Rédaction de Congo-Afrique" 
                                                                     class="editorial-board-icon">
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div>
                                                        <h3 class="h5 mb-1"><?php echo htmlspecialchars($auteur['author_name']); ?></h3>
                                                        <?php if (!empty($auteur['institution'])): ?>
                                                            <p class="text-muted small mb-1"><?php echo htmlspecialchars($auteur['institution']); ?></p>
                                                        <?php endif; ?>
                                                        <?php if (!empty($auteur['email'])): ?>
                                                            <p class="text-muted small mb-1">
                                                                <i class="bi bi-envelope"></i>
                                                                <a href="mailto:<?php echo htmlspecialchars($auteur['email']); ?>" class="text-muted text-decoration-none">
                                                                    <?php echo htmlspecialchars($auteur['email']); ?>
                                                                </a>
                                                            </p>
                                                        <?php endif; ?>
                                                        <div class="mb-2">
                                                            <?php foreach($categories as $category): ?>
                                                                <span class="badge bg-light text-dark me-1"><?php echo htmlspecialchars($category); ?></span>
                                                            <?php endforeach; ?>
                                                        </div>
                                                        <div class="d-flex align-items-center">
                                                            <span class="badge bg-ca-primary me-2">
                                                                <i class="bi bi-journal-text me-1"></i>
                                                                <?php echo $auteur['nb_articles']; ?> article<?php echo $auteur['nb_articles'] > 1 ? 's' : ''; ?>
                                                            </span>
                                                            <small class="text-muted">
                                                                Dernière publication : <?php echo date('M Y', strtotime($auteur['derniere_publication'])); ?>
                                                            </small>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <!-- Devenir auteur -->
                    <div class="card border-0 shadow-sm">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Devenir auteur</h3>
                            <p class="mb-3">Vous souhaitez contribuer à notre revue ? Rejoignez notre communauté d'auteurs.</p>
                            <a href="/soumettre-article" class="btn btn-ca-primary w-100">
                                <i class="bi bi-pencil-square me-2"></i>
                                Soumettre un article
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<style>
.bg-ca-primary {
    background-color: #009d3d !important;
}

.text-ca-primary {
    color: #009d3d !important;
}

.border-ca-primary {
    border-color: #009d3d !important;
}

.card {
    transition: transform 0.2s ease-in-out;
}

.card:hover {
    transform: translateY(-5px);
}

.badge {
    font-weight: 500;
}

/* Styles pour la section hero */
.hero {
    min-height: 50vh;
    display: flex;
    align-items: center;
    background-color: #009d3d;
    color: white;
}

.backdrop-blur {
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    background-color: rgba(0, 0, 0, 0.2);
}

.hero-content {
    position: relative;
    z-index: 2;
}

.bg-primary {
    background-color: #009d3d !important;
}

.text-primary {
    color: #009d3d !important;
}

.border-primary {
    border-color: #009d3d !important;
}

.stat-item {
    transition: all 0.3s ease;
}

.stat-item:hover {
    transform: translateY(-5px);
    box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
}

/* Animation pour les éléments de statistiques */
@keyframes countUp {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.statistics .stat-item {
    animation: countUp 0.8s ease forwards;
}

.statistics .stat-item:nth-child(1) { animation-delay: 0.2s; }
.statistics .stat-item:nth-child(2) { animation-delay: 0.4s; }
.statistics .stat-item:nth-child(3) { animation-delay: 0.6s; }

/* Styles pour l'image dans la section héro */
.hero-image-container {
    position: relative;
    transition: all 0.5s ease;
}

.hero-image-container:hover {
    transform: translateY(-10px);
}

.hero-image-container img {
    transition: transform 0.5s ease;
    object-fit: cover;
    width: 100%;
}

.hero-image-container:hover img {
    transform: scale(1.02);
}

/* Style pour l'insigne du Conseil de Rédaction */
.editorial-board-badge {
    position: absolute;
    bottom: -5px;
    right: -5px;
    opacity: 0;
    transition: opacity 0.3s ease;
    z-index: 2;
}

.editorial-board-icon {
    width: 35px;
    height: 35px;
    filter: drop-shadow(0 2px 3px rgba(0, 0, 0, 0.3));
}

.card:hover .editorial-board-badge {
    opacity: 1;
}
</style>

<?php include '../includes/footer.php'; ?> 