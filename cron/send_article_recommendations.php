<?php
/**
 * Script automatique d'envoi de recommandations d'articles populaires
 * À exécuter via cron job (ex: tous les lundis à 9h)
 */

// Configuration
require_once "../config/database.php";
require_once "../src/Mailer.php";

class ArticleRecommender
{
    private $pdo;
    private $mailer;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
        $this->mailer = new \App\Mailer();
    }

    /**
     * Vérifie si la table de tracking des recommandations existe, sinon la crée
     */
    private function ensureRecommendationTable()
    {
        try {
            $stmt = $this->pdo->query("SHOW TABLES LIKE 'article_recommendations'");
            if ($stmt->rowCount() === 0) {
                echo "Création de la table article_recommendations...\n";

                $this->pdo->exec("
                    CREATE TABLE article_recommendations (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        article_id INT NOT NULL,
                        email_sent_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        email_type ENUM('weekly_popular', 'monthly_trending') DEFAULT 'weekly_popular',
                        UNIQUE KEY unique_user_article_email (user_id, article_id, email_type),
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (article_id) REFERENCES article_submissions(id) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");

                echo "✅ Table article_recommendations créée avec succès.\n";
            }
        } catch (Exception $e) {
            echo "❌ Erreur lors de la création de la table: " . $e->getMessage() . "\n";
            return false;
        }
        return true;
    }

    /**
     * Calcule le score de popularité d'un article
     */
    private function calculatePopularityScore($article)
    {
        $views = (int)($article['views'] ?? 0);
        $downloads = (int)($article['downloads'] ?? 0);
        $comments = (int)($article['comment_count'] ?? 0);

        // Formule de calcul du score de popularité
        // 1 point par vue, 5 points par téléchargement, 3 points par commentaire
        $score = ($views * 1) + ($downloads * 5) + ($comments * 3);

        // Bonus pour les articles récents (moins de 30 jours)
        $submittedDate = strtotime($article['submitted_at'] ?? $article['citation_publication_date']);
        $daysSincePublication = (time() - $submittedDate) / (60 * 60 * 24);

        if ($daysSincePublication <= 30) {
            $score *= 1.5; // +50% pour les articles récents
        } elseif ($daysSincePublication <= 90) {
            $score *= 1.2; // +20% pour les articles de 1-3 mois
        }

        return $score;
    }

    /**
     * Récupère les articles les plus populaires
     */
    private function getPopularArticles($limit = 10)
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    a.*,
                    (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') as comment_count,
                    a.views,
                    a.downloads,
                    DATEDIFF(NOW(), a.submitted_at) as days_old
                FROM article_submissions a
                WHERE a.status = 'published'
                AND a.submitted_at <= DATE_SUB(NOW(), INTERVAL 1 DAY) -- Articles publiés depuis au moins 1 jour
                ORDER BY a.submitted_at DESC
                LIMIT ?
            ");

            $stmt->execute([$limit * 2]); // Récupère plus d'articles pour le calcul
            $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Calculer le score de popularité pour chaque article
            foreach ($articles as &$article) {
                $article['popularity_score'] = $this->calculatePopularityScore($article);
            }

            // Trier par score de popularité décroissant
            usort($articles, function($a, $b) {
                return $b['popularity_score'] <=> $a['popularity_score'];
            });

            // Retourner seulement les plus populaires
            return array_slice($articles, 0, $limit);

        } catch (Exception $e) {
            echo "❌ Erreur lors de la récupération des articles populaires: " . $e->getMessage() . "\n";
            return [];
        }
    }

    /**
     * Récupère les utilisateurs éligibles aux recommandations
     */
    private function getEligibleUsers()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT
                    u.id,
                    u.username,
                    u.email,
                    COUNT(ar.id) as emails_received
                FROM users u
                LEFT JOIN article_recommendations ar ON u.id = ar.user_id
                    AND ar.email_sent_at >= DATE_SUB(NOW(), INTERVAL 30 DAY) -- Emails des 30 derniers jours
                WHERE u.status = 'active'
                AND u.email IS NOT NULL
                AND u.email != ''
                GROUP BY u.id, u.username, u.email
                HAVING COUNT(ar.id) < 3 -- Maximum 3 emails par mois par utilisateur
                ORDER BY u.created_at DESC
                LIMIT 100 -- Limiter pour éviter la surcharge
            ");

            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            echo "❌ Erreur lors de la récupération des utilisateurs: " . $e->getMessage() . "\n";
            return [];
        }
    }

    /**
     * Génère une phrase marketing scientifique pour un article
     */
    private function generateMarketingPhrase($article)
    {
        $phrases = [
            "Découvrez cette contribution majeure à la recherche scientifique qui éclaire de nouveaux horizons dans le domaine de %s.",
            "Un article de référence qui approfondit les enjeux contemporains de %s avec une rigueur méthodologique exemplaire.",
            "Cette étude scientifique offre une perspective innovante sur les défis actuels de %s, enrichissant le débat académique.",
            "Une analyse approfondie qui apporte des éclairages essentiels sur les dynamiques complexes de %s.",
            "Cette recherche scientifique constitue une avancée significative dans la compréhension des phénomènes de %s.",
            "Un travail académique remarquable qui explore les dimensions méconnues de %s avec une approche interdisciplinaire.",
            "Cette contribution scientifique offre des clés de compréhension essentielles pour appréhender les enjeux de %s.",
            "Une étude empirique rigoureuse qui renouvelle notre compréhension des processus à l'œuvre dans %s.",
            "Cet article scientifique apporte des réponses argumentées aux questions fondamentales posées par %s.",
            "Une analyse méthodique qui éclaire les mécanismes complexes régissant les évolutions de %s."
        ];

        $category = $article['category'] ?? 'la recherche scientifique';
        $phrase = $phrases[array_rand($phrases)];

        return sprintf($phrase, $category);
    }

    /**
     * Envoie les recommandations à un utilisateur
     */
    private function sendRecommendationsToUser($user, $articles)
    {
        if (empty($articles)) {
            echo "⚠️ Aucun article à recommander pour {$user['username']}\n";
            return false;
        }

        $templateData = [
            'username' => $user['username'],
            'articles' => array_slice($articles, 0, 3), // Maximum 3 articles par email
            'app_url' => getenv('APP_URL') ?: 'https://congoafrique.cd'
        ];

        // Ajouter les phrases marketing à chaque article
        foreach ($templateData['articles'] as &$article) {
            $article['marketing_phrase'] = $this->generateMarketingPhrase($article);
        }

        $success = $this->mailer->sendEmail(
            $user['email'],
            '🌟 Découvrez les articles scientifiques les plus populaires',
            'article_recommendations',
            $templateData,
            $user['username']
        );

        if ($success) {
            // Enregistrer les recommandations envoyées
            foreach ($templateData['articles'] as $article) {
                try {
                    $stmt = $this->pdo->prepare("
                        INSERT INTO article_recommendations (user_id, article_id, email_type)
                        VALUES (?, ?, 'weekly_popular')
                        ON DUPLICATE KEY UPDATE email_sent_at = NOW()
                    ");
                    $stmt->execute([$user['id'], $article['id']]);
                } catch (Exception $e) {
                    echo "⚠️ Erreur lors de l'enregistrement de la recommandation: " . $e->getMessage() . "\n";
                }
            }

            echo "✅ Recommandations envoyées à {$user['username']} ({$user['email']})\n";
        } else {
            echo "❌ Échec envoi recommandations à {$user['username']} ({$user['email']})\n";
        }

        return $success;
    }

    /**
     * Exécute la campagne de recommandations
     */
    public function runRecommendationCampaign()
    {
        echo "🚀 Démarrage de la campagne de recommandations d'articles\n";
        echo "Date: " . date('Y-m-d H:i:s') . "\n\n";

        // Vérifier/créer la table de tracking
        if (!$this->ensureRecommendationTable()) {
            echo "❌ Impossible de créer la table de tracking. Arrêt.\n";
            return false;
        }

        // Récupérer les articles populaires
        echo "📊 Récupération des articles populaires...\n";
        $popularArticles = $this->getPopularArticles(10);

        if (empty($popularArticles)) {
            echo "❌ Aucun article populaire trouvé.\n";
            return false;
        }

        echo "✅ " . count($popularArticles) . " articles populaires trouvés.\n";

        // Afficher les articles populaires
        foreach ($popularArticles as $i => $article) {
            echo "  " . ($i + 1) . ". {$article['title']} (Score: " . round($article['popularity_score'], 1) . ")\n";
        }
        echo "\n";

        // Récupérer les utilisateurs éligibles
        echo "👥 Récupération des utilisateurs éligibles...\n";
        $eligibleUsers = $this->getEligibleUsers();

        if (empty($eligibleUsers)) {
            echo "❌ Aucun utilisateur éligible trouvé.\n";
            return false;
        }

        echo "✅ " . count($eligibleUsers) . " utilisateurs éligibles trouvés.\n\n";

        // Envoyer les recommandations
        echo "📧 Envoi des recommandations...\n";
        $successCount = 0;
        $totalCount = 0;

        foreach ($eligibleUsers as $user) {
            $totalCount++;
            if ($this->sendRecommendationsToUser($user, $popularArticles)) {
                $successCount++;
            }

            // Petit délai pour éviter la surcharge du serveur SMTP
            usleep(500000); // 0.5 seconde
        }

        echo "\n🎯 Résultats de la campagne:\n";
        echo "  Total utilisateurs ciblés: {$totalCount}\n";
        echo "  Emails envoyés avec succès: {$successCount}\n";
        echo "  Taux de succès: " . round(($successCount / $totalCount) * 100, 1) . "%\n\n";

        echo "✅ Campagne de recommandations terminée avec succès!\n";
        return true;
    }
}

// Exécution du script
try {
    $recommender = new ArticleRecommender($pdo);
    $recommender->runRecommendationCampaign();
} catch (Exception $e) {
    echo "❌ Erreur générale: " . $e->getMessage() . "\n";
    exit(1);
}
?>
