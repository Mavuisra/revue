<?php
/**
 * Page d'administration pour les recommandations d'articles populaires
 */

// Vérifier l'accès admin
session_start();
require_once '../config/database.php';
require_once '../includes/auth.php';

if (!isAdmin()) {
    header('Location: login.php');
    exit();
}

require_once '../config/links.php';
require_once '../src/Mailer.php';

$message = '';
$messageType = '';

// Traitement des actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['send_recommendations'])) {
        // Envoi manuel des recommandations
        try {
            require_once '../cron/send_article_recommendations.php';

            $recommender = new ArticleRecommender($pdo);
            $result = $recommender->runRecommendationCampaign();

            if ($result) {
                $message = "Campagne de recommandations envoyée avec succès !";
                $messageType = "success";
            } else {
                $message = "Erreur lors de l'envoi des recommandations.";
                $messageType = "danger";
            }
        } catch (Exception $e) {
            $message = "Erreur : " . $e->getMessage();
            $messageType = "danger";
        }
    }

    if (isset($_POST['test_recommendations'])) {
        // Test des recommandations (envoi à l'admin uniquement)
        try {
            require_once '../cron/send_article_recommendations.php';

            $recommender = new ArticleRecommender($pdo);
            $popularArticles = $recommender->getPopularArticles(3); // 3 articles pour le test

            if (!empty($popularArticles)) {
                // Récupérer l'admin actuel
                $stmt = $pdo->prepare("SELECT id, name, email FROM admins WHERE id = ?");
                $stmt->execute([$_SESSION['admin']['id']]);
                $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($admin) {
                    // Générer des phrases marketing pour les articles de test
                    $marketingPhrases = [
                        "Découvrez cette contribution majeure à la recherche scientifique qui éclaire de nouveaux horizons dans le domaine de l'analyse scientifique.",
                        "Un article de référence qui approfondit les enjeux contemporains avec une rigueur méthodologique exemplaire.",
                        "Cette étude scientifique offre une perspective innovante sur les défis actuels de la recherche académique."
                    ];

                    foreach ($popularArticles as $i => &$article) {
                        $article['marketing_phrase'] = $marketingPhrases[$i] ?? $marketingPhrases[0];
                    }

                    $mailer = new \App\Mailer();
                    $testData = [
                        'username' => $admin['name'],
                        'articles' => $popularArticles,
                        'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
                    ];

                    $success = $mailer->sendEmail(
                        $admin['email'],
                        '🧪 TEST - Articles Scientifiques Populaires',
                        'article_recommendations',
                        $testData,
                        $admin['name']
                    );

                    if ($success) {
                        $message = "Email de test envoyé avec succès à {$admin['email']} !";
                        $messageType = "success";
                    } else {
                        $message = "Échec de l'envoi de l'email de test.";
                        $messageType = "danger";
                    }
                } else {
                    $message = "Impossible de récupérer les informations de l'administrateur.";
                    $messageType = "danger";
                }
            } else {
                $message = "Aucun article populaire trouvé pour le test.";
                $messageType = "warning";
            }
        } catch (Exception $e) {
            $message = "Erreur lors du test : " . $e->getMessage();
            $messageType = "danger";
        }
    }
}

// Statistiques générales
try {
    // Nombre total d'utilisateurs actifs
    $stmt = $pdo->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $totalActiveUsers = $stmt->fetchColumn();

    // Nombre d'articles publiés
    $stmt = $pdo->query("SELECT COUNT(*) FROM article_submissions WHERE status = 'published'");
    $totalPublishedArticles = $stmt->fetchColumn();

    // Statistiques des recommandations
    $stmt = $pdo->query("SELECT COUNT(*) FROM article_recommendations");
    $totalRecommendationsSent = $stmt->fetchColumn();

    // Recommandations ce mois-ci
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM article_recommendations WHERE MONTH(email_sent_at) = MONTH(CURRENT_DATE()) AND YEAR(email_sent_at) = YEAR(CURRENT_DATE())");
    $stmt->execute();
    $recommendationsThisMonth = $stmt->fetchColumn();

    // Dernière campagne
    $stmt = $pdo->query("SELECT MAX(email_sent_at) as last_campaign FROM article_recommendations");
    $lastCampaign = $stmt->fetchColumn();

    // Top articles populaires
    $stmt = $pdo->prepare("
        SELECT
            a.id,
            a.title,
            a.views,
            a.downloads,
            (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') as comments,
            COUNT(ar.article_id) as recommendation_count,
            (a.views * 1 + a.downloads * 5 + (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') * 3) as popularity_score
        FROM article_submissions a
        LEFT JOIN article_recommendations ar ON a.id = ar.article_id
        WHERE a.status = 'published'
        GROUP BY a.id, a.title, a.views, a.downloads
        ORDER BY popularity_score DESC
        LIMIT 10
    ");
    $stmt->execute();
    $popularArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Historique des campagnes
    $stmt = $pdo->prepare("
        SELECT
            DATE(email_sent_at) as campaign_date,
            COUNT(*) as emails_sent,
            COUNT(DISTINCT user_id) as users_reached
        FROM article_recommendations
        GROUP BY DATE(email_sent_at)
        ORDER BY campaign_date DESC
        LIMIT 10
    ");
    $stmt->execute();
    $campaignHistory = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $totalActiveUsers = 0;
    $totalPublishedArticles = 0;
    $totalRecommendationsSent = 0;
    $recommendationsThisMonth = 0;
    $lastCampaign = null;
    $popularArticles = [];
    $campaignHistory = [];
    error_log("Erreur dans article_recommendations.php : " . $e->getMessage());
}

$page_title = "Recommandations d'Articles";
include 'includes/header.php';
?>

<div class="container-fluid">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1 class="h3 mb-0 text-gray-800">
                        <i class="fas fa-star text-warning"></i>
                        Recommandations d'Articles Populaires
                    </h1>
                    <p class="text-muted">Système automatisé d'envoi de recommandations aux utilisateurs</p>
                </div>
                <div>
                    <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#sendModal">
                        <i class="fas fa-paper-plane"></i> Envoyer les recommandations
                    </button>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'danger' ? 'exclamation-triangle' : 'info-circle'); ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Statistiques générales -->
            <div class="row mb-4">
                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-primary shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                        Utilisateurs Actifs</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo number_format($totalActiveUsers); ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-users fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-success shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                        Articles Publiés</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo number_format($totalPublishedArticles); ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-book fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-info shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                        Recommandations Envoyées</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo number_format($totalRecommendationsSent); ?>
                                    </div>
                                    <div class="text-xs text-muted">
                                        <?php echo number_format($recommendationsThisMonth); ?> ce mois
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-envelope fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-xl-3 col-md-6 mb-4">
                    <div class="card border-left-warning shadow h-100 py-2">
                        <div class="card-body">
                            <div class="row no-gutters align-items-center">
                                <div class="col mr-2">
                                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                        Dernière Campagne</div>
                                    <div class="h5 mb-0 font-weight-bold text-gray-800">
                                        <?php echo $lastCampaign ? date('d/m/Y H:i', strtotime($lastCampaign)) : 'Jamais'; ?>
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <i class="fas fa-calendar fa-2x text-gray-300"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <!-- Articles populaires -->
                <div class="col-lg-8">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-chart-line"></i> Articles les Plus Populaires
                            </h6>
                            <form method="POST" style="display: inline;">
                                <button type="submit" name="test_recommendations" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-flask"></i> Tester
                                </button>
                            </form>
                        </div>
                        <div class="card-body">
                            <?php if (empty($popularArticles)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-book-open fa-3x text-gray-300 mb-3"></i>
                                    <p class="text-muted">Aucun article populaire trouvé</p>
                                    <small class="text-muted">Les articles doivent être publiés et avoir des interactions (vues, téléchargements, commentaires)</small>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th>Titre</th>
                                                <th class="text-center">Score</th>
                                                <th class="text-center">Vues</th>
                                                <th class="text-center">Téléch.</th>
                                                <th class="text-center">Comm.</th>
                                                <th class="text-center">Recomm.</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($popularArticles as $article): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars(substr($article['title'], 0, 50)); ?></strong>
                                                        <?php if (strlen($article['title']) > 50): ?>
                                                            <span class="text-muted">...</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-primary"><?php echo number_format($article['popularity_score']); ?></span>
                                                    </td>
                                                    <td class="text-center"><?php echo number_format($article['views']); ?></td>
                                                    <td class="text-center"><?php echo number_format($article['downloads']); ?></td>
                                                    <td class="text-center"><?php echo number_format($article['comments']); ?></td>
                                                    <td class="text-center"><?php echo number_format($article['recommendation_count']); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Historique des campagnes -->
                <div class="col-lg-4">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-history"></i> Historique des Campagnes
                            </h6>
                        </div>
                        <div class="card-body">
                            <?php if (empty($campaignHistory)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-calendar-times fa-3x text-gray-300 mb-3"></i>
                                    <p class="text-muted">Aucune campagne envoyée</p>
                                </div>
                            <?php else: ?>
                                <div class="timeline">
                                    <?php foreach ($campaignHistory as $campaign): ?>
                                        <div class="timeline-item">
                                            <div class="timeline-marker bg-primary"></div>
                                            <div class="timeline-content">
                                                <h6 class="timeline-title">
                                                    <?php echo date('d/m/Y', strtotime($campaign['campaign_date'])); ?>
                                                </h6>
                                                <p class="timeline-text text-muted mb-0">
                                                    <i class="fas fa-envelope"></i> <?php echo $campaign['emails_sent']; ?> emails envoyés<br>
                                                    <i class="fas fa-users"></i> <?php echo $campaign['users_reached']; ?> utilisateurs atteints
                                                </p>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Actions rapides -->
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-bolt"></i> Actions Rapides
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="d-grid gap-2">
                                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#sendModal">
                                    <i class="fas fa-paper-plane"></i> Lancer la campagne manuelle
                                </button>
                                <button type="button" class="btn btn-primary" onclick="triggerAutoRecommendations()">
                                    <i class="fas fa-robot"></i> Déclencher auto-recommandations
                                </button>
                                <button type="button" class="btn btn-info" onclick="window.open('cron/send_article_recommendations.php', '_blank')">
                                    <i class="fas fa-terminal"></i> Exécuter via cron (terminal)
                                </button>
                                <button type="button" class="btn btn-warning" onclick="resetWeeklyFlag()">
                                    <i class="fas fa-undo"></i> Réinitialiser drapeau hebdomadaire
                                </button>
                                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#settingsModal">
                                    <i class="fas fa-cog"></i> Paramètres
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'envoi des recommandations -->
<div class="modal fade" id="sendModal" tabindex="-1" aria-labelledby="sendModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="sendModalLabel">
                    <i class="fas fa-paper-plane"></i> Envoyer les recommandations
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Campagne de recommandations d'articles populaires</strong><br>
                    Cette action va envoyer automatiquement des emails personnalisés aux utilisateurs éligibles.
                </div>

                <div class="row text-center mb-3">
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-primary mb-0"><?php echo number_format($totalActiveUsers); ?></div>
                            <small class="text-muted">Utilisateurs actifs</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-success mb-0"><?php echo number_format($totalPublishedArticles); ?></div>
                            <small class="text-muted">Articles populaires</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-info mb-0">~<?php echo ceil($totalActiveUsers * 0.8); ?></div>
                            <small class="text-muted">Emails estimés</small>
                        </div>
                    </div>
                </div>

                <p><strong>Ce qui va se passer :</strong></p>
                <ul>
                    <li>Sélection automatique des 10 articles les plus populaires</li>
                    <li>Envoi personnalisé à chaque utilisateur éligible (max 3 emails/mois)</li>
                    <li>Utilisation du même système d'email que les soumissions d'articles</li>
                    <li>Tracking complet des envois et statistiques</li>
                </ul>

                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    Cette opération peut prendre quelques minutes selon le nombre d'utilisateurs.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <form method="POST" style="display: inline;">
                    <button type="submit" name="send_recommendations" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i> Lancer la campagne
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal des paramètres -->
<div class="modal fade" id="settingsModal" tabindex="-1" aria-labelledby="settingsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="settingsModalLabel">
                    <i class="fas fa-cog"></i> Paramètres des recommandations
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="POST">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Configuration générale</h6>
                            <div class="mb-3">
                                <label class="form-label">Nombre maximum d'articles par email</label>
                                <input type="number" class="form-control" value="3" min="1" max="5" disabled>
                                <small class="text-muted">Actuellement fixé à 3 articles</small>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Limite d'emails par utilisateur/mois</label>
                                <input type="number" class="form-control" value="3" min="1" max="10" disabled>
                                <small class="text-muted">Maximum 3 emails par mois par utilisateur</small>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Algorithme de popularité</h6>
                            <div class="mb-3">
                                <label class="form-label">Points par vue</label>
                                <input type="number" class="form-control" value="1" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Points par téléchargement</label>
                                <input type="number" class="form-control" value="5" disabled>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Points par commentaire</label>
                                <input type="number" class="form-control" value="3" disabled>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        Les paramètres sont actuellement codés en dur dans le script.
                        Pour les modifier, éditez le fichier <code>cron/send_article_recommendations.php</code>.
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    padding-left: 30px;
}

.timeline::before {
    content: '';
    position: absolute;
    left: 15px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #e9ecef;
}

.timeline-item {
    position: relative;
    margin-bottom: 20px;
}

.timeline-marker {
    position: absolute;
    left: -22px;
    top: 5px;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #e9ecef;
}

.timeline-title {
    font-size: 14px;
    font-weight: bold;
    color: #495057;
    margin-bottom: 5px;
}

.timeline-text {
    font-size: 12px;
    color: #6c757d;
}
</style>

<script>
// Auto-refresh des statistiques toutes les 30 secondes
setInterval(function() {
    // Recharger la page silencieusement pour mettre à jour les stats
    if (!document.querySelector('.modal.show')) {
        location.reload();
    }
}, 30000);

// Fonctions AJAX pour les actions
function triggerAutoRecommendations() {
    if (!confirm('Déclencher le système automatique de recommandations ? Cela exécutera le processus normalement réservé au lundi matin.')) {
        return;
    }

    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Exécution...';
    btn.disabled = true;

    fetch('trigger_recommendations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=trigger_auto'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            setTimeout(() => location.reload(), 2000);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        showAlert('danger', 'Erreur de communication avec le serveur');
        console.error('Error:', error);
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function resetWeeklyFlag() {
    if (!confirm('Réinitialiser le drapeau hebdomadaire ? Cela permettra de relancer les recommandations automatiques cette semaine.')) {
        return;
    }

    const btn = event.target;
    const originalText = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Réinitialisation...';
    btn.disabled = true;

    fetch('trigger_recommendations.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=reset_weekly_flag'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
        } else {
            showAlert('danger', data.message);
        }
    })
    .catch(error => {
        showAlert('danger', 'Erreur de communication avec le serveur');
        console.error('Error:', error);
    })
    .finally(() => {
        btn.innerHTML = originalText;
        btn.disabled = false;
    });
}

function showAlert(type, message) {
    const alertDiv = document.createElement('div');
    alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    alertDiv.innerHTML = `
        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'}"></i>
        ${message}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;

    document.body.appendChild(alertDiv);

    // Auto-remove after 5 seconds
    setTimeout(() => {
        if (alertDiv.parentNode) {
            alertDiv.remove();
        }
    }, 5000);
}

// Confirmation avant envoi manuel
document.querySelector('button[name="send_recommendations"]').addEventListener('click', function(e) {
    if (!confirm('Êtes-vous sûr de vouloir lancer la campagne de recommandations ? Cette action peut prendre plusieurs minutes.')) {
        e.preventDefault();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
