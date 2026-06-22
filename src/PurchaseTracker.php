<?php

namespace App;

class PurchaseTracker
{
    private $pdo;

    public function __construct($pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Enregistrer qu'un utilisateur a consulté un article (potentiel achat abandonné)
     */
    public function trackArticleView($userId, $articleId)
    {
        try {
            // Vérifier si l'article existe et est publié
            $stmt = $this->pdo->prepare("
                SELECT a.id, a.title, a.price
                FROM article_submissions a
                WHERE a.id = ? AND a.status = 'published'
            ");
            $stmt->execute([$articleId]);
            $article = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$article) {
                return false;
            }

            // Vérifier si l'utilisateur a déjà acheté cet article
            $stmt = $this->pdo->prepare("
                SELECT id FROM article_purchases 
                WHERE user_id = ? AND article_id = ? AND status = 'completed'
            ");
            $stmt->execute([$userId, $articleId]);
            $existingPurchase = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existingPurchase) {
                // L'utilisateur a déjà acheté cet article, pas besoin de tracker
                return false;
            }

            // Créer ou mettre à jour l'enregistrement d'achat abandonné
            $this->createOrUpdateAbandonedPurchase($userId, $articleId, $article);

            return true;

        } catch (Exception $e) {
            error_log("Erreur lors du tracking de la vue d'article: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Marquer un achat comme complété (quand le paiement est confirmé)
     */
    public function markPurchaseAsCompleted($userId, $articleId)
    {
        try {
            // Supprimer l'enregistrement d'achat abandonné
            $stmt = $this->pdo->prepare("
                UPDATE abandoned_purchases 
                SET status = 'completed', completed_at = NOW()
                WHERE user_id = ? AND article_id = ? AND status = 'active'
            ");
            $stmt->execute([$userId, $articleId]);

            return true;

        } catch (Exception $e) {
            error_log("Erreur lors du marquage de l'achat comme complété: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Créer ou mettre à jour un enregistrement d'achat abandonné
     */
    private function createOrUpdateAbandonedPurchase($userId, $articleId, $article)
    {
        try {
            // Récupérer les informations de l'utilisateur
            $stmt = $this->pdo->prepare("
                SELECT a.id, a.name, a.email
                FROM admins a
                WHERE a.id = ?
            ");
            $stmt->execute([$userId]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                return false;
            }

            // Vérifier si un enregistrement existe déjà
            $stmt = $this->pdo->prepare("
                SELECT id FROM abandoned_purchases 
                WHERE user_id = ? AND article_id = ? AND status = 'active'
            ");
            $stmt->execute([$userId, $articleId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                // Mettre à jour la dernière activité
                $stmt = $this->pdo->prepare("
                    UPDATE abandoned_purchases 
                    SET last_activity_at = NOW()
                    WHERE id = ?
                ");
                $stmt->execute([$existing['id']]);
            } else {
                // Créer un nouvel enregistrement
                $stmt = $this->pdo->prepare("
                    INSERT INTO abandoned_purchases (
                        user_id, article_id, article_title, article_price,
                        user_email, user_name, purchase_started_at, 
                        last_activity_at, status
                    ) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW(), 'active')
                ");
                $stmt->execute([
                    $userId,
                    $articleId,
                    $article['title'],
                    2.00, // Prix fixe de votre système (2 USD)
                    $user['email'],
                    $user['name']
                ]);
            }

            return true;

        } catch (Exception $e) {
            error_log("Erreur lors de la création/mise à jour de l'achat abandonné: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Récupérer les achats abandonnés prêts pour le rappel immédiat (2h après)
     */
    public function getAbandonedPurchasesForImmediateReminder()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ap.*, u.name as user_name, u.email as user_email
                FROM abandoned_purchases ap
                JOIN admins u ON ap.user_id = u.id
                WHERE ap.status = 'active' 
                AND ap.purchase_started_at <= DATE_SUB(NOW(), INTERVAL 2 HOUR)
                AND ap.purchase_started_at > DATE_SUB(NOW(), INTERVAL 24 HOUR)
                AND NOT EXISTS (
                    SELECT 1 FROM email_campaigns ec 
                    WHERE ec.abandoned_purchase_id = ap.id 
                    AND ec.campaign_type = 'abandoned_purchase_1'
                )
                ORDER BY ap.purchase_started_at ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des achats pour rappel immédiat: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Récupérer les achats abandonnés prêts pour le rappel de suivi (3 jours après)
     */
    public function getAbandonedPurchasesForFollowUpReminder()
    {
        try {
            $stmt = $this->pdo->prepare("
                SELECT ap.*, u.name as user_name, u.email as user_email
                FROM abandoned_purchases ap
                JOIN admins u ON ap.user_id = u.id
                WHERE ap.status = 'active' 
                AND ap.purchase_started_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)
                AND ap.purchase_started_at > DATE_SUB(NOW(), INTERVAL 7 DAY)
                AND EXISTS (
                    SELECT 1 FROM email_campaigns ec 
                    WHERE ec.abandoned_purchase_id = ap.id 
                    AND ec.campaign_type = 'abandoned_purchase_1'
                )
                AND NOT EXISTS (
                    SELECT 1 FROM email_campaigns ec 
                    WHERE ec.abandoned_purchase_id = ap.id 
                    AND ec.campaign_type = 'abandoned_purchase_3'
                )
                ORDER BY ap.purchase_started_at ASC
            ");
            $stmt->execute();
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);

        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des achats pour rappel de suivi: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Marquer les achats abandonnés comme expirés (après 7 jours)
     */
    public function markExpiredPurchases()
    {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE abandoned_purchases 
                SET status = 'expired', expired_at = NOW()
                WHERE status = 'active' 
                AND purchase_started_at <= DATE_SUB(NOW(), INTERVAL 7 DAY)
            ");
            $stmt->execute();
            
            return $stmt->rowCount();

        } catch (Exception $e) {
            error_log("Erreur lors du marquage des achats expirés: " . $e->getMessage());
            return 0;
        }
    }

    /**
     * Obtenir les statistiques des achats abandonnés
     */
    public function getStatistics()
    {
        try {
            $stats = [];

            // Achats actifs
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM abandoned_purchases WHERE status = 'active'");
            $stats['active_purchases'] = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];

            // Achats complétés
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM abandoned_purchases WHERE status = 'completed'");
            $stats['completed_purchases'] = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];

            // Achats expirés
            $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM abandoned_purchases WHERE status = 'expired'");
            $stats['expired_purchases'] = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];

            // E-mails envoyés aujourd'hui
            $stmt = $this->pdo->query("
                SELECT COUNT(*) as count FROM email_campaigns 
                WHERE DATE(sent_at) = CURDATE()
            ");
            $stats['emails_sent_today'] = $stmt->fetch(\PDO::FETCH_ASSOC)['count'];

            return $stats;

        } catch (Exception $e) {
            error_log("Erreur lors de la récupération des statistiques: " . $e->getMessage());
            return [];
        }
    }
}













