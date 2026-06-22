<?php
session_start();
// Utiliser des chemins absolus pour éviter les problèmes d'inclusion
$root_path = dirname(dirname(__FILE__));
require_once $root_path . '/config/constants.php';
require_once $root_path . '/config/database.php';
require_once $root_path . '/config/links.php';
require_once $root_path . '/includes/functions.php';
require_once $root_path . '/includes/auth.php';

// Vérifier si l'administrateur est connecté AVANT d'inclure le header
if (!isset($_SESSION['admin'])) {
    header('Location: /admin/connexion');
    exit();
}

require_once 'includes/header.php';
require_once 'includes/modals.php';
require_once 'includes/visit_tracker.php';

// Récupérer les informations de l'administrateur
try {
    $stmt = $pdo->prepare("SELECT * FROM admins WHERE id = ?");
    $stmt->execute([$_SESSION['admin']['id']]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        session_destroy();
        header('Location: /admin/connexion');
        exit();
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des informations administrateur : " . $e->getMessage());
    header('Location: /admin/connexion');
    exit();
}

// Initialiser les variables
$total_articles = 0;
$pending_articles = 0;
$accepted_articles = 0;
$published_articles = 0;
$recent_articles = [];

// Initialiser les variables d'achat et de revenus
$total_purchases = 0;
$unique_buyers = 0;
$total_revenue = 0;
$conversion_rate = 0;
$today_purchase_stats = [
    'today_purchases' => 0,
    'today_buyers' => 0,
    'today_revenue' => 0
];

// Récupérer les statistiques
try {
    // Initialiser le tracker de visites
    $visitTracker = new VisitTracker($pdo);
    
    // Articles publiés
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'published'");
    $published_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Articles en attente
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'pending'");
    $pending_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Articles acceptés
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'accepted'");
    $accepted_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Articles rejetés
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions WHERE status = 'rejected'");
    $rejected_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Total des articles
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_submissions");
    $total_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Récupérer les derniers articles
    $stmt = $pdo->query("
        SELECT id, title, author_name, institution, category, abstract, 
               citation_title, citation_authors, citation_journal_title,
               citation_volume, citation_issue, citation_firstpage,
               citation_lastpage, citation_publication_date, citation_issn,
               citation_language, citation_keywords, file_path,
               author_photo, article_image, status, submitted_at
        FROM article_submissions 
        ORDER BY citation_publication_date DESC 
        LIMIT 5
    ");
    $recent_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques : " . $e->getMessage());
    $published_count = 0;
    $pending_count = 0;
    $accepted_count = 0;
    $rejected_count = 0;
    $total_count = 0;
    $recent_articles = [];
}

// Récupérer les statistiques du blog
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM blog_posts WHERE status = 'published'");
    $blog_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM blog_posts WHERE status = 'draft'");
    $draft_blog_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques du blog : " . $e->getMessage());
    $blog_count = 0;
    $draft_blog_count = 0;
}

// Récupérer les statistiques des événements
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM events WHERE date >= CURDATE()");
    $upcoming_events_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM event_registrations WHERE status = 'pending'");
    $pending_registrations_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques des événements : " . $e->getMessage());
    $upcoming_events_count = 0;
    $pending_registrations_count = 0;
}

// Récupérer les statistiques de la newsletter
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM newsletter_subscribers WHERE confirmed = TRUE AND status = 'active'");
    $active_subscribers_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

    $stmt = $pdo->query("SELECT COUNT(*) as count FROM newsletter_campaigns WHERE status = 'sent'");
    $sent_campaigns_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques de la newsletter : " . $e->getMessage());
    $active_subscribers_count = 0;
    $sent_campaigns_count = 0;
}

// Récupérer les statistiques d'achat
try {
    // Vérifier si la table article_purchases existe
    $stmt = $pdo->query("SHOW TABLES LIKE 'article_purchases'");
    if ($stmt->rowCount() > 0) {
        // Total des achats
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_purchases");
        $total_purchases = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

        // Acheteurs uniques
        $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as count FROM article_purchases");
        $unique_buyers = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;

        // Revenus totaux
        $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total FROM article_purchases");
        $total_revenue = $stmt->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

        // Taux de conversion (achats / visiteurs uniques totaux)
        try {
            $stmt = $pdo->query("SELECT COUNT(DISTINCT session_id) as total_unique FROM visitor_sessions");
            $total_unique_visitors = $stmt->fetch(PDO::FETCH_ASSOC)['total_unique'] ?? 0;
            
            if ($total_unique_visitors > 0) {
                $conversion_rate = round(($unique_buyers / $total_unique_visitors) * 100, 1);
            }
        } catch (PDOException $e) {
            $conversion_rate = 0;
            error_log("Erreur calcul taux de conversion : " . $e->getMessage());
        }

        // Statistiques du jour
        $stmt = $pdo->query("
            SELECT
                COUNT(*) as today_purchases,
                COUNT(DISTINCT user_id) as today_buyers,
                COALESCE(SUM(amount), 0) as today_revenue
            FROM article_purchases
            WHERE DATE(created_at) = CURDATE()
        ");
        $today_purchase_stats = $stmt->fetch(PDO::FETCH_ASSOC) ?? [
            'today_purchases' => 0,
            'today_buyers' => 0,
            'today_revenue' => 0
        ];
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des statistiques d'achat : " . $e->getMessage());
}

// Traitement de la modification d'un article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_article'])) {
    $article_id = (int)$_POST['article_id'];
    $title = trim($_POST['title']);
    $author_name = trim($_POST['author_name']);
    $institution = trim($_POST['institution']);
    $category = trim($_POST['category']);
    $abstract = trim($_POST['abstract']);
    
    try {
        // Gestion des fichiers
        $author_photo_path = null;
        $article_image_path = null;
        
        // Gestion de la photo de l'auteur
        if (isset($_FILES['author_photo']) && $_FILES['author_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['author_photo'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, ['jpg', 'jpeg', 'png'])) {
                throw new Exception("Format de photo non autorisé. Utilisez JPG ou PNG.");
            }
            
            $upload_dir = __DIR__ . '/../uploads/authors/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $temp_file = $file['tmp_name'];
            $file_name = 'author_' . $article_id . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            // Redimensionner l'image de l'auteur (max 150x150px)
            if (resizeImage($temp_file, $file_path, 150, 150, 80)) {
                $author_photo_path = '/uploads/authors/' . $file_name;
            } else {
                throw new Exception("Erreur lors du traitement de la photo.");
            }
        }
        
        // Gestion de l'image descriptive
        if (isset($_FILES['article_image']) && $_FILES['article_image']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['article_image'];
            $file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            
            if (!in_array($file_extension, ['jpg', 'jpeg', 'png'])) {
                throw new Exception("Format d'image non autorisé. Utilisez JPG ou PNG.");
            }
            
            $upload_dir = __DIR__ . '/../uploads/articles/images/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $temp_file = $file['tmp_name'];
            $file_name = 'article_' . $article_id . '_' . uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $file_name;
            
            // Redimensionner l'image descriptive (max 800x600px)
            if (resizeImage($temp_file, $file_path, 800, 600, 80)) {
                $article_image_path = '/uploads/articles/images/' . $file_name;
            } else {
                throw new Exception("Erreur lors du traitement de l'image descriptive.");
            }
        }
        
        // Mise à jour de l'article
        $sql = "UPDATE article_submissions SET 
                title = ?, author_name = ?, institution = ?, category = ?, abstract = ?,
                citation_title = ?, citation_authors = ?, citation_journal_title = ?,
                citation_volume = ?, citation_issue = ?, citation_firstpage = ?,
                citation_lastpage = ?, citation_publication_date = ?, citation_issn = ?,
                citation_language = ?, citation_keywords = ?";
        
        $params = [
            $title, $author_name, $institution, $category, $abstract,
            $_POST['citation_title'], $_POST['citation_authors'], $_POST['citation_journal_title'],
            $_POST['citation_volume'], $_POST['citation_issue'], $_POST['citation_firstpage'],
            $_POST['citation_lastpage'], $_POST['citation_publication_date'], $_POST['citation_issn'],
            $_POST['citation_language'], $_POST['citation_keywords']
        ];
        
        if ($author_photo_path) {
            $sql .= ", author_photo = ?";
            $params[] = $author_photo_path;
        }
        
        if ($article_image_path) {
            $sql .= ", article_image = ?";
            $params[] = $article_image_path;
        }
        
        $sql .= " WHERE id = ?";
        $params[] = $article_id;
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $_SESSION['success_message'] = "L'article a été modifié avec succès.";
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur de modification : " . $e->getMessage());
    }
    
    header('Location: dashboard.php');
    exit();
}

// Traitement de la suppression d'un article
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_article'])) {
    $article_id = (int)$_POST['article_id'];
    
    try {
        // Récupérer les informations de l'article pour supprimer les fichiers
        $stmt = $pdo->prepare("SELECT file_path, author_photo, article_image FROM article_submissions WHERE id = ?");
        $stmt->execute([$article_id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($article) {
            // Supprimer le fichier PDF
            if ($article['file_path']) {
                $pdf_path = __DIR__ . '/..' . $article['file_path'];
                if (file_exists($pdf_path)) {
                    unlink($pdf_path);
                }
            }
            
            // Supprimer la photo de l'auteur
            if ($article['author_photo']) {
                $author_photo_path = __DIR__ . '/..' . $article['author_photo'];
                if (file_exists($author_photo_path)) {
                    unlink($author_photo_path);
                }
            }
            
            // Supprimer l'image descriptive
            if ($article['article_image']) {
                $article_image_path = __DIR__ . '/..' . $article['article_image'];
                if (file_exists($article_image_path)) {
                    unlink($article_image_path);
                }
            }
            
            // Supprimer l'article de la base de données
            $stmt = $pdo->prepare("DELETE FROM article_submissions WHERE id = ?");
            $stmt->execute([$article_id]);
            
            $_SESSION['success_message'] = "L'article a été supprimé avec succès.";
        } else {
            throw new Exception("Article non trouvé.");
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = $e->getMessage();
        error_log("Erreur de suppression : " . $e->getMessage());
    }
    
    header('Location: dashboard.php');
    exit();
}

// Traitement des notifications d'articles
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['handle_notification'])) {
    try {
        $notification_id = (int)$_POST['notification_id'];
        $article_id = (int)$_POST['article_id'];
        $user_id = (int)$_POST['user_id'];
        
        // Récupérer les informations de l'article
        $stmt = $pdo->prepare("
            SELECT title, admin_comment 
            FROM article_submissions 
            WHERE id = ?
        ");
        $stmt->execute([$article_id]);
        $article = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($article) {
            // Créer un message pour l'utilisateur
            $message_content = "Concernant votre article \"{$article['title']}\" :\n\n";
            if (!empty($article['admin_comment'])) {
                $message_content .= "Commentaire de l'administrateur :\n{$article['admin_comment']}\n\n";
            }
            $message_content .= "Vous pouvez répondre à ce message pour communiquer avec l'administrateur.";
            
            $stmt = $pdo->prepare("
                INSERT INTO messages (sender_id, receiver_id, subject, content, article_id)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $_SESSION['admin']['id'],
                $user_id,
                "Notification concernant votre article : {$article['title']}",
                $message_content,
                $article_id
            ]);
            
            // Marquer la notification comme traitée
            $stmt = $pdo->prepare("
                UPDATE notifications 
                SET is_read = TRUE, handled_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$notification_id]);
            
            $_SESSION['success_message'] = "La notification a été traitée avec succès.";
        }
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Erreur lors du traitement de la notification : " . $e->getMessage();
        error_log("Erreur de notification : " . $e->getMessage());
    }
    
    header('Location: dashboard.php');
    exit();
}

// Récupérer le nombre de messages non lus
$stmt = $pdo->prepare("SELECT COUNT(*) FROM messages WHERE receiver_id = ? AND is_read = FALSE");
$stmt->execute([$_SESSION['admin']['id']]);
$unread_count = $stmt->fetchColumn();

// Récupérer les derniers messages
$stmt = $pdo->query("
    SELECT m.*, 
           u1.username as sender_name,
           u2.username as receiver_name
    FROM messages m
    JOIN users u1 ON m.sender_id = u1.id
    JOIN users u2 ON m.receiver_id = u2.id
    ORDER BY m.created_at DESC
    LIMIT 5
");
$recent_messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<main class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Tableau de bord</h1>
                <div>
                    <a href="/admin/parametres" class="btn btn-secondary me-2">
                        <i class="bi bi-gear me-1"></i>Paramètres
                    </a>
                    <a href="/admin/utilisateurs" class="btn btn-info me-2">
                        <i class="bi bi-people me-1"></i>Gestion des utilisateurs
                    </a>
                    <a href="/admin/publier-article" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Nouvel article
                    </a>
                </div>
            </div>
            
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['success_message'];
                    unset($_SESSION['success_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistiques -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Total des articles</h5>
                            <p class="card-text display-4"><?php echo $total_count; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-white">
                        <div class="card-body">
                            <h5 class="card-title">En attente</h5>
                            <p class="card-text display-4"><?php echo $pending_count; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Acceptés</h5>
                            <p class="card-text display-4"><?php echo $accepted_count; ?></p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body">
                            <h5 class="card-title">Publiés</h5>
                            <p class="card-text display-4"><?php echo $published_count; ?></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques Blog et Événements -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body">
                            <h5 class="card-title">Articles du blog</h5>
                            <p class="card-text display-4"><?php echo $blog_count; ?></p>
                            <small>Dont <?php echo $draft_blog_count; ?> brouillons</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body">
                            <h5 class="card-title">Événements à venir</h5>
                            <p class="card-text display-4"><?php echo $upcoming_events_count; ?></p>
                            <small><?php echo $pending_registrations_count; ?> inscriptions en attente</small>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <a href="/admin/newsletter" class="text-decoration-none">
                        <div class="card bg-info text-white">
                            <div class="card-body">
                                <h5 class="card-title">Abonnés Newsletter</h5>
                                <p class="card-text display-4"><?php echo $active_subscribers_count; ?></p>
                                <small><?php echo $sent_campaigns_count; ?> campagnes envoyées</small>
                            </div>
                        </div>
                    </a>
                </div>
                <div class="col-md-3">
                    <a href="/admin/article_recommendations" class="text-decoration-none">
                        <div class="card bg-warning text-white">
                            <div class="card-body">
                                <h5 class="card-title">Recommandations</h5>
                                <p class="card-text display-4">
                                    <?php
                                    try {
                                        $stmt = $pdo->query("SELECT COUNT(*) as count FROM article_recommendations WHERE MONTH(email_sent_at) = MONTH(CURRENT_DATE())");
                                        echo $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
                                    } catch (Exception $e) {
                                        echo '0';
                                    }
                                    ?>
                                </p>
                                <small>Recommandations ce mois</small>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Actions rapides -->
            <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="400">
                <div class="card-header bg-white py-3 border-0">
                    <h2 class="h5 mb-0 d-flex align-items-center">
                        <i class="bi bi-lightning-charge text-primary me-2"></i>
                        Actions rapides
                    </h2>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <a href="/admin/articles" class="btn btn-primary w-100 rounded-pill">
                                <i class="bi bi-file-earmark-text me-2"></i>Gérer les articles
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/forum" class="btn btn-success w-100 rounded-pill">
                                <i class="bi bi-chat-dots me-2"></i>Gérer le forum
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/admin/utilisateurs" class="btn btn-outline-primary w-100 rounded-pill">
                                <i class="bi bi-people me-2"></i>Gérer les membres
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/admin/doaj" class="btn btn-outline-info w-100 rounded-pill">
                                <i class="bi bi-journal-code me-2"></i>Export DOAJ
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/admin/newsletter" class="btn btn-outline-primary w-100 rounded-pill">
                                <i class="bi bi-envelope me-2"></i>Gérer Newsletter
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/admin/article_recommendations" class="btn btn-outline-warning w-100 rounded-pill">
                                <i class="bi bi-star me-2"></i>Recommandations
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="<?php echo ADMIN_CROSSREF_SUBMIT_URL; ?>" class="btn btn-outline-warning w-100 rounded-pill">
                                <i class="bi bi-cloud-upload me-2"></i>Soumettre à Crossref
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="<?php echo ADMIN_CROSSREF_MONITOR_URL; ?>" class="btn btn-outline-secondary w-100 rounded-pill">
                                <i class="bi bi-graph-up me-2"></i>Surveillance Crossref
                            </a>
                        </div>
                        <div class="col-md-6">
                            <a href="/forum/moderation" class="btn btn-outline-success w-100 rounded-pill">
                                <i class="bi bi-shield-check me-2"></i>Modération forum
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            
            <!-- Statistiques d'achat -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="100">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-primary bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-cart-check text-primary fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-primary mb-0"><?php echo $total_purchases; ?></h3>
                                    <p class="text-muted mb-0">Achats totaux</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="200">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-success bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-people text-success fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-success mb-0"><?php echo $unique_buyers; ?></h3>
                                    <p class="text-muted mb-0">Acheteurs uniques</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="300">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-warning bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-currency-dollar text-warning fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-warning mb-0"><?php echo number_format($total_revenue, 0, ',', ' '); ?></h3>
                                    <p class="text-muted mb-0">Revenus (CDF)</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-3">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="400">
                        <div class="card-body text-center">
                            <div class="d-flex align-items-center justify-content-center mb-3">
                                <div class="bg-info bg-opacity-10 rounded-circle p-3 me-3">
                                    <i class="bi bi-graph-up-arrow text-info fs-4"></i>
                                </div>
                                <div>
                                    <h3 class="text-info mb-0"><?php echo $conversion_rate; ?>%</h3>
                                    <p class="text-muted mb-0">Taux de conversion</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Statistiques d'aujourd'hui -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="500">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="bi bi-calendar-day text-primary me-2"></i>
                                Aujourd'hui
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="row text-center">
                                <div class="col-md-4">
                                    <h4 class="text-primary"><?php echo $today_purchase_stats['today_purchases']; ?></h4>
                                    <p class="text-muted">Achats</p>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-success"><?php echo $today_purchase_stats['today_buyers']; ?></h4>
                                    <p class="text-muted">Acheteurs</p>
                                </div>
                                <div class="col-md-4">
                                    <h4 class="text-warning"><?php echo number_format($today_purchase_stats['today_revenue'], 0, ',', ' '); ?> CDF</h4>
                                    <p class="text-muted">Revenus</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>


            
            <!-- Lien vers les analytiques détaillées -->
            <div class="row mb-4">
                <div class="col-12 text-center">
                    <a href="purchase_analytics.php" class="btn btn-outline-primary btn-lg">
                        <i class="bi bi-graph-up me-2"></i>
                        Voir les analytiques détaillées des achats
                    </a>
                </div>
            </div>


            <!-- Graphique des visites -->
            <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="500">
                <div class="card-header bg-white py-3 border-0">
                    <div class="d-flex justify-content-between align-items-center">
                        <h2 class="h5 mb-0 d-flex align-items-center">
                            <i class="bi bi-graph-up text-primary me-2"></i>
                            Statistiques des visites
                        </h2>
                        <div class="btn-group" role="group">
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="loadVisitsData(7)">7j</button>
                            <button type="button" class="btn btn-outline-primary btn-sm active" onclick="loadVisitsData(30)">30j</button>
                            <button type="button" class="btn btn-outline-primary btn-sm" onclick="loadVisitsData(90)">90j</button>
                        </div>
                        <div class="ms-3">
                            <small class="text-muted">
                                <i class="bi bi-arrow-clockwise text-success"></i>
                                <span id="last-update">Mise à jour automatique</span>
                            </small>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Statistiques du jour -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="text-center p-3 bg-light rounded">
                                <h3 class="text-primary mb-1" id="today-page-views">-</h3>
                                <small class="text-muted">Pages vues aujourd'hui</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 bg-light rounded">
                                <h3 class="text-success mb-1" id="today-unique-visitors">-</h3>
                                <small class="text-muted">Visiteurs uniques</small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="text-center p-3 bg-light rounded">
                                <h3 class="text-warning mb-1" id="today-total-visits">-</h3>
                                <small class="text-muted">Total visites</small>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Graphique -->
                    <div class="position-relative" style="height: 400px;">
                        <canvas id="visitsChart"></canvas>
                    </div>
                    
                    <!-- Résumé de la période -->
                    <div class="row mt-4" id="period-summary" style="display: none;">
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-primary" id="total-page-views">-</h4>
                                <small class="text-muted">Pages vues total</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-success" id="total-unique-visitors">-</h4>
                                <small class="text-muted">Visiteurs uniques</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-warning" id="total-visits">-</h4>
                                <small class="text-muted">Total visites</small>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="text-center">
                                <h4 class="text-info" id="avg-visits">-</h4>
                                <small class="text-muted">Moyenne/jour</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Informations détaillées des visiteurs -->
            <div class="row mb-4">
                <!-- Visiteurs récents -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="600">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="bi bi-people text-primary me-2"></i>
                                Visiteurs récents
                            </h5>
                        </div>
                        <div class="card-body">
                            <div id="recent-visitors">
                                <div class="text-center py-4">
                                    <div class="spinner-border text-primary" role="status">
                                        <span class="visually-hidden">Chargement...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Chargement des visiteurs...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Statistiques par pays -->
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 rounded-4" data-aos="fade-up" data-aos-delay="700">
                        <div class="card-header bg-white py-3 border-0">
                            <h5 class="mb-0 d-flex align-items-center">
                                <i class="bi bi-globe text-success me-2"></i>
                                Visiteurs par pays
                            </h5>
                        </div>
                        <div class="card-body">
                            <div id="country-stats">
                                <div class="text-center py-4">
                                    <div class="spinner-border text-success" role="status">
                                        <span class="visually-hidden">Chargement...</span>
                                    </div>
                                    <p class="mt-2 text-muted">Chargement des statistiques...</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistiques par dispositif -->
            <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="800">
                <div class="card-header bg-white py-3 border-0">
                    <h5 class="mb-0 d-flex align-items-center">
                        <i class="bi bi-phone text-info me-2"></i>
                        Dispositifs utilisés
                    </h5>
                </div>
                <div class="card-body">
                    <div id="device-stats">
                        <div class="text-center py-4">
                            <div class="spinner-border text-info" role="status">
                                <span class="visually-hidden">Chargement...</span>
                            </div>
                            <p class="mt-2 text-muted">Chargement des dispositifs...</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Messages récents -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Messages récents</h5>
                    <a href="/admin/messages" class="btn btn-primary btn-sm">
                        Voir tous les messages
                        <?php if ($unread_count > 0): ?>
                            <span class="badge bg-danger ms-1"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recent_messages)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>De</th>
                                        <th>À</th>
                                        <th>Sujet</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_messages as $message): ?>
                                        <tr class="<?php echo $message['is_read'] ? '' : 'table-warning'; ?>">
                                            <td><?php echo htmlspecialchars($message['sender_name']); ?></td>
                                            <td><?php echo htmlspecialchars($message['receiver_name']); ?></td>
                                            <td><?php echo htmlspecialchars($message['subject']); ?></td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($message['created_at'])); ?></td>
                                            <td>
                                                <?php if ($message['is_read']): ?>
                                                    <span class="badge bg-success">Lu</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Non lu</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="/admin/voir-message/<?php echo $message['id']; ?>" class="btn btn-sm btn-info">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/admin/repondre-message/<?php echo $message['id']; ?>" class="btn btn-sm btn-primary">
                                                    <i class="bi bi-reply"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">Aucun message</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Section Notifications -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Notifications d'articles</h5>
                    <a href="/admin/messages" class="btn btn-primary btn-sm">
                        Voir tous les messages
                        <?php if ($unread_count > 0): ?>
                            <span class="badge bg-danger ms-1"><?php echo $unread_count; ?></span>
                        <?php endif; ?>
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($notifications)): ?>
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Article</th>
                                        <th>Utilisateur</th>
                                        <th>Type</th>
                                        <th>Date</th>
                                        <th>Statut</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($notifications as $notification): ?>
                                        <tr class="<?php echo $notification['is_read'] ? '' : 'table-warning'; ?>">
                                            <td>
                                                <a href="/article/<?php echo $notification['article_id']; ?>" target="_blank">
                                                    <?php echo htmlspecialchars($notification['article_title']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($notification['username']); ?></td>
                                            <td>
                                                <?php
                                                $type_badge = [
                                                    'submission' => 'success',
                                                    'revision' => 'warning',
                                                    'comment' => 'info'
                                                ][$notification['type']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?php echo $type_badge; ?>">
                                                    <?php
                                                    echo [
                                                        'submission' => 'Nouvelle soumission',
                                                        'revision' => 'Révision demandée',
                                                        'comment' => 'Nouveau commentaire'
                                                    ][$notification['type']] ?? $notification['type'];
                                                    ?>
                                                </span>
                                            </td>
                                            <td><?php echo date('d/m/Y H:i', strtotime($notification['created_at'])); ?></td>
                                            <td>
                                                <?php if ($notification['is_read']): ?>
                                                    <span class="badge bg-success">Traité</span>
                                                <?php else: ?>
                                                    <span class="badge bg-warning">Non traité</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if (!$notification['is_read']): ?>
                                                    <form method="POST" class="d-inline">
                                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                        <input type="hidden" name="article_id" value="<?php echo $notification['article_id']; ?>">
                                                        <input type="hidden" name="user_id" value="<?php echo $notification['user_id']; ?>">
                                                        <button type="submit" name="handle_notification" class="btn btn-sm btn-primary">
                                                            <i class="bi bi-check-circle"></i> Traiter
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                                <a href="/admin/messages?article_id=<?php echo $notification['article_id']; ?>&user_id=<?php echo $notification['user_id']; ?>" 
                                                   class="btn btn-sm btn-info">
                                                    <i class="bi bi-chat-dots"></i> Messages
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="text-muted mb-0">Aucune notification</p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Derniers articles -->
            <div class="card mb-4">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Derniers articles publiés</h5>
                    <a href="/admin/publier-article" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Nouvel article
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Titre</th>
                                    <th>Auteur</th>
                                    <th>Institution</th>
                                    <th>Catégorie</th>
                                    <th>Statut</th>
                                    <th>Date</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recent_articles as $article): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($article['title']); ?></td>
                                        <td><?php echo htmlspecialchars($article['author_name']); ?></td>
                                        <td><?php echo htmlspecialchars($article['institution']); ?></td>
                                        <td><?php echo htmlspecialchars($article['category']); ?></td>
                                        <td>
                                            <?php
                                            $status_class = [
                                                'pending' => 'warning',
                                                'accepted' => 'success',
                                                'published' => 'info',
                                                'rejected' => 'danger'
                                            ][$article['status']] ?? 'secondary';
                                            ?>
                                            <span class="badge bg-<?php echo $status_class; ?>">
                                                <?php
                                                echo [
                                                    'pending' => 'En attente',
                                                    'accepted' => 'Validé',
                                                    'published' => 'Publié',
                                                    'rejected' => 'Rejeté'
                                                ][$article['status']] ?? $article['status'];
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d/m/Y H:i', strtotime($article['submitted_at'])); ?></td>
                                        <td>
                                            <div class="btn-group">
                                                <a href="/admin/telecharger-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-secondary" title="Télécharger">
                                                    <i class="bi bi-download"></i>
                                                </a>
                                                <a href="/admin/voir-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-info" title="Lire">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="/admin/modifier-article/<?php echo $article['id']; ?>" class="btn btn-sm btn-warning" title="Modifier">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($article['status'] === 'pending'): ?>
                                                    <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#acceptModal<?php echo $article['id']; ?>" title="Accepter">
                                                        <i class="bi bi-check-circle"></i>
                                                    </button>
                                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal<?php echo $article['id']; ?>" title="Rejeter">
                                                        <i class="bi bi-x-circle"></i>
                                                    </button>
                                                <?php elseif ($article['status'] === 'accepted'): ?>
                                                    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#publishModal<?php echo $article['id']; ?>" title="Publier">
                                                        <i class="bi bi-globe"></i>
                                                    </button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?php echo $article['id']; ?>" title="Supprimer">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Section Forum -->
            <div class="card shadow-sm border-0 rounded-4 mb-4" data-aos="fade-up" data-aos-delay="600">
                <div class="card-header bg-white py-3 border-0 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 d-flex align-items-center">
                        <i class="bi bi-chat-dots text-success me-2"></i>
                        Statistiques du forum
                    </h2>
                    <a href="/forum" class="btn btn-sm btn-success rounded-pill px-3">
                        <i class="bi bi-arrow-right"></i> Voir le forum
                    </a>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        // Récupérer les statistiques du forum
                        $forum_stats = [
                            'total_topics' => $pdo->query("SELECT COUNT(*) FROM forum_topics")->fetchColumn(),
                            'total_replies' => $pdo->query("SELECT COUNT(*) FROM forum_replies")->fetchColumn(),
                            'total_categories' => $pdo->query("SELECT COUNT(*) FROM forum_categories")->fetchColumn(),
                            'recent_topics' => $pdo->query("
                                SELECT ft.*, u.username as author_name
                                FROM forum_topics ft
                                JOIN users u ON ft.user_id = u.id
                                ORDER BY ft.created_at DESC
                                LIMIT 5
                            ")->fetchAll(),
                            'recent_replies' => $pdo->query("
                                SELECT fr.*, u.username as author_name, ft.title as topic_title
                                FROM forum_replies fr
                                JOIN users u ON fr.user_id = u.id
                                JOIN forum_topics ft ON fr.topic_id = ft.id
                                ORDER BY fr.created_at DESC
                                LIMIT 5
                            ")->fetchAll()
                        ];
                    } catch (PDOException $e) {
                        error_log("Erreur lors de la récupération des statistiques forum : " . $e->getMessage());
                        $forum_stats = [
                            'total_topics' => 0,
                            'total_replies' => 0,
                            'total_categories' => 0,
                            'recent_topics' => [],
                            'recent_replies' => []
                        ];
                    }
                    ?>

                    <div class="row g-3 mb-4">
                        <div class="col-md-4">
                            <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="stats-icon-container rounded-circle bg-primary bg-opacity-10 p-2">
                                        <i class="bi bi-chat-dots text-primary"></i>
                                    </div>
                                    <span class="fs-4 fw-bold text-primary"><?php echo $forum_stats['total_topics']; ?></span>
                                </div>
                                <h6 class="stats-title fw-medium mb-0">Sujets</h6>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="stats-icon-container rounded-circle bg-success bg-opacity-10 p-2">
                                        <i class="bi bi-reply text-success"></i>
                                    </div>
                                    <span class="fs-4 fw-bold text-success"><?php echo $forum_stats['total_replies']; ?></span>
                                </div>
                                <h6 class="stats-title fw-medium mb-0">Réponses</h6>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="stats-card p-3 rounded-4 bg-light bg-opacity-50">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <div class="stats-icon-container rounded-circle bg-info bg-opacity-10 p-2">
                                        <i class="bi bi-folder text-info"></i>
                                    </div>
                                    <span class="fs-4 fw-bold text-info"><?php echo $forum_stats['total_categories']; ?></span>
                                </div>
                                <h6 class="stats-title fw-medium mb-0">Catégories</h6>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-chat-square-text text-primary me-2"></i>
                                Derniers sujets
                            </h6>
                            <?php if (!empty($forum_stats['recent_topics'])): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($forum_stats['recent_topics'] as $topic): ?>
                                        <div class="list-group-item border-0 p-3" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <a href="/topic/<?php echo $topic['id']; ?>" class="text-dark text-decoration-none">
                                                            <?php echo htmlspecialchars($topic['title']); ?>
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted">
                                                        Par <?php echo htmlspecialchars($topic['author_name']); ?>
                                                    </small>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($topic['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">Aucun sujet récent</p>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6">
                            <h6 class="fw-bold mb-3">
                                <i class="bi bi-reply text-success me-2"></i>
                                Dernières réponses
                            </h6>
                            <?php if (!empty($forum_stats['recent_replies'])): ?>
                                <div class="list-group list-group-flush">
                                    <?php foreach ($forum_stats['recent_replies'] as $reply): ?>
                                        <div class="list-group-item border-0 p-3" data-aos="fade-up">
                                            <div class="d-flex justify-content-between align-items-center">
                                                <div>
                                                    <h6 class="mb-1">
                                                        <a href="/topic/<?php echo $reply['topic_id']; ?>" class="text-dark text-decoration-none">
                                                            <?php echo htmlspecialchars($reply['topic_title']); ?>
                                                        </a>
                                                    </h6>
                                                    <small class="text-muted">
                                                        Réponse de <?php echo htmlspecialchars($reply['author_name']); ?>
                                                    </small>
                                                </div>
                                                <small class="text-muted">
                                                    <?php echo date('d/m/Y', strtotime($reply['created_at'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted mb-0">Aucune réponse récente</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php
// Afficher les modals pour chaque article
foreach ($recent_articles as $article) {
    renderEditArticleModal($article);
    renderDeleteArticleModal($article);
}

// Modal pour les détails de l'appel
?>
<div class="modal fade" id="callDetailsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Détails de l'appel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-8">
                        <div id="call-video" class="ratio ratio-16x9 bg-dark rounded mb-3">
                            <video id="callVideo" autoplay playsinline></video>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card">
                            <div class="card-header">
                                <h6 class="mb-0">Informations</h6>
                            </div>
                            <div class="card-body">
                                <div id="call-info">
                                    <!-- Les informations seront ajoutées dynamiquement -->
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Fonction pour afficher les détails de l'appel
function viewCallDetails(callId) {
    // Récupérer les détails de l'appel
    fetch('get_call_details.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({ call_id: callId })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const call = data.call;
            const infoHtml = `
                <p><strong>Type d'appel:</strong> ${call.call_type}</p>
                <p><strong>Appelant:</strong> ${call.caller_name}</p>
                <p><strong>Destinataire:</strong> ${call.receiver_name}</p>
                <p><strong>Date:</strong> ${new Date(call.created_at).toLocaleString()}</p>
                <p><strong>Statut:</strong> ${call.status === 'pending' ? 'En attente' : 'En cours'}</p>
            `;
            document.getElementById('call-info').innerHTML = infoHtml;
            
            // Afficher le modal
            const modal = new bootstrap.Modal(document.getElementById('callDetailsModal'));
            modal.show();
        } else {
            alert(data.message || 'Erreur lors de la récupération des détails');
        }
    })
    .catch(error => {
        console.error('Erreur:', error);
        alert('Une erreur est survenue');
    });
}

// Fonction pour terminer un appel
function endCall(callId) {
    if (confirm('Êtes-vous sûr de vouloir terminer cet appel ?')) {
        fetch('end_call.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ call_id: callId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Erreur lors de la fin de l\'appel');
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Une erreur est survenue');
        });
    }
}

// Recherche dans les tableaux
document.addEventListener('DOMContentLoaded', function() {
    // Activer les tooltips Bootstrap
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl)
    });

    // Initialiser les animations AOS
    AOS.init({
        duration: 800,
        once: true
    });
});
</script>

<!-- Chart.js pour les graphiques -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
// Variables globales pour le graphique
let visitsChart = null;

// Fonction pour charger les données de visites
function loadVisitsData(days) {
    // Mettre à jour les boutons actifs
    document.querySelectorAll('.btn-group .btn').forEach(btn => {
        btn.classList.remove('active');
    });
    event.target.classList.add('active');
    
    // Afficher le loader
    const canvas = document.getElementById('visitsChart');
    const ctx = canvas.getContext('2d');
    ctx.clearRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#f8f9fa';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.fillStyle = '#6c757d';
    ctx.font = '16px Arial';
    ctx.textAlign = 'center';
    ctx.fillText('Chargement...', canvas.width / 2, canvas.height / 2);
    
    // Récupérer les données
    fetch(`/admin/api/visits_data.php?days=${days}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateVisitsChart(data.data);
                updateTodayStats(data.today);
                updatePeriodSummary(data.summary);
                updateRecentVisitors(data.recent_visitors);
                updateCountryStats(data.country_stats);
                updateDeviceStats(data.device_stats);
                updateLastUpdateTime(); // Mettre à jour l'heure
            } else {
                console.error('Erreur lors du chargement des données:', data.error);
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
        });
}

// Fonction pour mettre à jour le graphique
function updateVisitsChart(data) {
    const ctx = document.getElementById('visitsChart').getContext('2d');
    
    // Détruire le graphique existant
    if (visitsChart) {
        visitsChart.destroy();
    }
    
    // Créer le nouveau graphique
    visitsChart = new Chart(ctx, {
        type: 'line',
        data: data,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                title: {
                    display: true,
                    text: 'Évolution des visites'
                },
                legend: {
                    position: 'top',
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            },
            interaction: {
                intersect: false,
                mode: 'index'
            }
        }
    });
}

// Fonction pour mettre à jour les statistiques du jour
function updateTodayStats(today) {
    document.getElementById('today-page-views').textContent = today.page_views || 0;
    document.getElementById('today-unique-visitors').textContent = today.unique_visitors || 0;
    document.getElementById('today-total-visits').textContent = today.total_visits || 0;
}

// Fonction pour mettre à jour le résumé de la période
function updatePeriodSummary(summary) {
    document.getElementById('total-page-views').textContent = summary.totals.page_views.toLocaleString();
    document.getElementById('total-unique-visitors').textContent = summary.totals.unique_visitors.toLocaleString();
    document.getElementById('total-visits').textContent = summary.totals.total_visits.toLocaleString();
    document.getElementById('avg-visits').textContent = summary.averages.total_visits.toLocaleString();
    
    // Afficher le résumé
    document.getElementById('period-summary').style.display = 'block';
}

// Fonction pour mettre à jour l'indicateur de temps
function updateLastUpdateTime() {
    const now = new Date();
    const timeString = now.toLocaleTimeString('fr-FR', { 
        hour: '2-digit', 
        minute: '2-digit', 
        second: '2-digit' 
    });
    document.getElementById('last-update').textContent = `Dernière mise à jour: ${timeString}`;
}

// Fonction pour mettre à jour les visiteurs récents
function updateRecentVisitors(visitors) {
    const container = document.getElementById('recent-visitors');
    
    if (!visitors || visitors.length === 0) {
        container.innerHTML = '<p class="text-muted text-center py-3">Aucun visiteur récent</p>';
        return;
    }
    
    let html = '<div class="list-group list-group-flush">';
    visitors.forEach(visitor => {
        const timeAgo = getTimeAgo(visitor.last_activity);
        const deviceIcon = getDeviceIcon(visitor.device_type);
        const countryFlag = getCountryFlag(visitor.country_code);
        
        html += `
            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <i class="bi ${deviceIcon} text-primary"></i>
                        <span class="ms-1">${countryFlag}</span>
                    </div>
                    <div>
                        <div class="fw-medium">${visitor.city}, ${visitor.country}</div>
                        <small class="text-muted">${visitor.browser} sur ${visitor.os}</small>
                    </div>
                </div>
                <div class="text-end">
                    <div class="small text-muted">${timeAgo}</div>
                    <div class="badge bg-light text-dark">${visitor.page_count} pages</div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// Fonction pour mettre à jour les statistiques par pays
function updateCountryStats(countries) {
    const container = document.getElementById('country-stats');
    
    if (!countries || countries.length === 0) {
        container.innerHTML = '<p class="text-muted text-center py-3">Aucune donnée de pays</p>';
        return;
    }
    
    let html = '<div class="list-group list-group-flush">';
    countries.forEach(country => {
        const flag = getCountryFlag(country.country_code);
        const percentage = countries[0].visitors > 0 ? Math.round((country.visitors / countries[0].visitors) * 100) : 0;
        
        html += `
            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                <div class="d-flex align-items-center">
                    <span class="me-2">${flag}</span>
                    <div>
                        <div class="fw-medium">${country.country}</div>
                        <small class="text-muted">${country.page_views} pages vues</small>
                    </div>
                </div>
                <div class="text-end">
                    <div class="fw-bold text-primary">${country.visitors}</div>
                    <div class="progress" style="width: 60px; height: 4px;">
                        <div class="progress-bar" style="width: ${percentage}%"></div>
                    </div>
                </div>
            </div>
        `;
    });
    html += '</div>';
    
    container.innerHTML = html;
}

// Fonction pour mettre à jour les statistiques par dispositif
function updateDeviceStats(devices) {
    const container = document.getElementById('device-stats');
    
    if (!devices || devices.length === 0) {
        container.innerHTML = '<p class="text-muted text-center py-3">Aucune donnée de dispositif</p>';
        return;
    }
    
    let html = '<div class="row">';
    
    // Grouper par type de dispositif
    const deviceGroups = {};
    devices.forEach(device => {
        if (!deviceGroups[device.device_type]) {
            deviceGroups[device.device_type] = [];
        }
        deviceGroups[device.device_type].push(device);
    });
    
    Object.keys(deviceGroups).forEach(deviceType => {
        const typeIcon = getDeviceIcon(deviceType);
        const typeLabel = deviceType.charAt(0).toUpperCase() + deviceType.slice(1);
        
        html += `
            <div class="col-md-4 mb-3">
                <div class="card border-0 bg-light">
                    <div class="card-body text-center">
                        <i class="bi ${typeIcon} text-primary mb-2" style="font-size: 2rem;"></i>
                        <h6 class="card-title">${typeLabel}</h6>
                        <div class="small text-muted">
                            ${deviceGroups[deviceType].length} configurations
                        </div>
                    </div>
                </div>
            </div>
        `;
    });
    
    html += '</div>';
    
    // Détails des dispositifs
    html += '<div class="mt-3"><h6>Détails des dispositifs :</h6>';
    html += '<div class="table-responsive"><table class="table table-sm">';
    html += '<thead><tr><th>Dispositif</th><th>Navigateur</th><th>OS</th><th>Visiteurs</th></tr></thead><tbody>';
    
    devices.slice(0, 10).forEach(device => {
        html += `
            <tr>
                <td>${device.device_brand} ${device.device_type}</td>
                <td>${device.browser}</td>
                <td>${device.os}</td>
                <td><span class="badge bg-primary">${device.visitors}</span></td>
            </tr>
        `;
    });
    
    html += '</tbody></table></div></div>';
    
    container.innerHTML = html;
}

// Fonctions utilitaires
function getDeviceIcon(deviceType) {
    switch(deviceType) {
        case 'mobile': return 'bi-phone';
        case 'tablet': return 'bi-tablet';
        case 'desktop': return 'bi-laptop';
        default: return 'bi-device-hdd';
    }
}

function getCountryFlag(countryCode) {
    const flags = {
        'FR': '🇫🇷', 'US': '🇺🇸', 'GB': '🇬🇧', 'DE': '🇩🇪', 'ES': '🇪🇸',
        'IT': '🇮🇹', 'CA': '🇨🇦', 'AU': '🇦🇺', 'JP': '🇯🇵', 'CN': '🇨🇳',
        'BR': '🇧🇷', 'IN': '🇮🇳', 'RU': '🇷🇺', 'KR': '🇰🇷', 'MX': '🇲🇽',
        'LOC': '🏠'
    };
    return flags[countryCode] || '🌍';
}

function getTimeAgo(dateString) {
    const now = new Date();
    const date = new Date(dateString);
    const diffInSeconds = Math.floor((now - date) / 1000);
    
    if (diffInSeconds < 60) return 'À l\'instant';
    if (diffInSeconds < 3600) return `${Math.floor(diffInSeconds / 60)}min`;
    if (diffInSeconds < 86400) return `${Math.floor(diffInSeconds / 3600)}h`;
    return `${Math.floor(diffInSeconds / 86400)}j`;
}

// Charger les données au chargement de la page
document.addEventListener('DOMContentLoaded', function() {
    loadVisitsData(30);
    
    // Rafraîchir automatiquement toutes les 30 secondes
    setInterval(function() {
        loadVisitsData(30);
    }, 30000); // 30 secondes
});
</script>

<?php
require_once 'includes/footer.php';
?>