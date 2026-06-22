<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/admin_auth.php';
require_once __DIR__ . '/../includes/author_directory_helper.php';
require_once __DIR__ . '/../includes/newsletter_email_helpers.php';

// Vérifier si l'admin est connecté
if (!isAdminLoggedIn()) {
    header('Location: connexion.php');
    exit;
}

// Voir les logs de debug
if (isset($_GET['view_logs']) && $_GET['view_logs'] === '1') {
    $logFile = __DIR__ . '/../logs/newsletter_debug.log';
    header('Content-Type: text/plain; charset=utf-8');
    
    if (file_exists($logFile)) {
        $logs = file_get_contents($logFile);
        echo $logs ?: "Le fichier de log est vide.";
    } else {
        echo "Aucun log disponible pour le moment.\n\nLe fichier sera créé automatiquement lors du prochain envoi de campagne.";
    }
    exit;
}

/** Prix de référence barré (mise en forme type catalogue, e-mail). */
function newsletter_catalog_reference_price_label(): string
{
    return '3 USD';
}

/** Vignette par défaut (couverture Congo-Afrique) pour le catalogue newsletter. */
function newsletter_catalog_fallback_cover_url(): string
{
    return 'https://i.postimg.cc/RFhPMsvt/index.jpg';
}

/** Prix affiché (cohérent avec la fiche article publique). */
function newsletter_catalog_article_price_label(): string
{
    return '2 USD';
}

function newsletter_resolve_article_cover_url(?string $raw, string $scheme, string $host): string
{
    $fallback = newsletter_catalog_fallback_cover_url();
    $raw = trim((string) $raw);
    if ($raw === '') {
        return $fallback;
    }
    if (preg_match('#^https?://#i', $raw)) {
        return $raw;
    }
    $base = rtrim($scheme . '://' . $host, '/');
    if (isset($raw[0]) && $raw[0] === '/') {
        return $base . $raw;
    }
    return $base . '/uploads/articles/' . ltrim($raw, '/');
}

/**
 * @param array<int, array<string, mixed>> $articles
 * @return array<int, array<string, mixed>>
 */
function newsletter_enrich_articles_for_catalog(array $articles, string $scheme, string $host): array
{
    foreach ($articles as &$a) {
        if (!is_array($a)) {
            continue;
        }
        $img = $a['article_image'] ?? '';
        $a['cover_url'] = newsletter_resolve_article_cover_url(is_string($img) ? $img : '', $scheme, $host);
        $a['price_label'] = newsletter_catalog_article_price_label();
        $a['views'] = isset($a['views']) ? (int) $a['views'] : 0;
    }
    unset($a);

    return $articles;
}

// Test de connexion SMTP (diagnostic détaillé pour prod)
if (isset($_POST['test_smtp'])) {
    header('Content-Type: application/json; charset=utf-8');
    require_once __DIR__ . '/../src/Mailer.php';

    $logFile = __DIR__ . '/../logs/newsletter_debug.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    try {
        $mailer = new \App\Mailer();
        $diag = $mailer->testSmtpDiagnostics();

        $logLines = date('Y-m-d H:i:s') . " - === TEST SMTP (build " . ($diag['mailer_build'] ?? '?') . ") ===\n";
        $logLines .= date('Y-m-d H:i:s') . " - Fichier Mailer: " . ($diag['mailer_file'] ?? '') . "\n";
        $logLines .= date('Y-m-d H:i:s') . " - config/smtp.php: " . ($diag['smtp_config_file'] ?? '') . "\n";
        $logLines .= date('Y-m-d H:i:s') . " - Mot de passe configuré: " . (!empty($diag['password_configured']) ? 'oui (' . ($diag['password_length'] ?? 0) . ' car.)' : 'NON') . "\n";
        foreach ($diag['attempts'] ?? [] as $a) {
            $logLines .= date('Y-m-d H:i:s') . ' - ' . ($a['ok'] ? '✅' : '❌') . ' '
                . $a['host'] . ':' . $a['port'] . ' (' . $a['encryption'] . ')'
                . (empty($a['error']) ? '' : ' — ' . $a['error']) . "\n";
        }
        file_put_contents($logFile, $logLines, FILE_APPEND);

        if (!empty($diag['success'])) {
            $p = $diag['working_profile'];
            echo json_encode([
                'success' => true,
                'message' => '✅ SMTP OK via ' . $p['host'] . ':' . $p['port'] . ' (' . $p['encryption'] . '). Build: ' . $diag['mailer_build'],
                'diagnostic' => $diag,
            ]);
        } else {
            $hint = ($diag['mailer_build'] ?? '') !== \App\Mailer::SMTP_BUILD
                ? ' Uploadez le nouveau src/Mailer.php et config/smtp.php sur le serveur.'
                : '';
            if (empty($diag['password_configured'])) {
                $hint .= ' Mot de passe SMTP vide sur ce serveur (smtp.php / smtp.local.php / .env).';
            }
            echo json_encode([
                'success' => false,
                'message' => '❌ Échec SMTP: ' . ($diag['last_error'] ?? 'inconnu') . $hint,
                'diagnostic' => $diag,
            ]);
        }
    } catch (Exception $e) {
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - ❌ Exception test SMTP: " . $e->getMessage() . "\n", FILE_APPEND);
        echo json_encode([
            'success' => false,
            'message' => '❌ Erreur: ' . $e->getMessage(),
        ]);
    }
    exit;
}

// Endpoint AJAX pour tester l'envoi d'articles (envoi à l'admin uniquement)
if (isset($_POST['ajax']) && $_POST['ajax'] === 'test_send_articles') {
    header('Content-Type: application/json');
    
    try {
        $articleIds = json_decode($_POST['article_ids'] ?? '[]', true);
        $marketingMessage = trim($_POST['marketing_message'] ?? '');
        
        if (empty($articleIds)) {
            echo json_encode(['success' => false, 'message' => 'Aucun article sélectionné']);
            exit;
        }
        
        // Récupérer l'admin actuel
        if (isset($_SESSION['admin']) && !empty($_SESSION['admin']['id'])) {
            $adminId = $_SESSION['admin']['id'];
            $stmt = $pdo->prepare("SELECT id, name, email FROM admins WHERE id = ?");
            $stmt->execute([$adminId]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $admin = null;
        }
        
        if (!$admin || empty($admin['email'])) {
            echo json_encode(['success' => false, 'message' => 'Impossible de récupérer votre email d\'administrateur']);
            exit;
        }
        
        // Récupérer les articles avec le nombre de vues
        $placeholders = implode(',', array_fill(0, count($articleIds), '?'));
        $stmt = $pdo->prepare("SELECT id, title, author_name, COALESCE(views, 0) as views FROM article_submissions WHERE id IN ($placeholders)");
        $stmt->execute($articleIds);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Générer le contenu de l'email (pour le test, on utilise le nom de l'admin)
        $adminName = !empty($admin['name']) ? $admin['name'] : '';
        $emailContent = generateArticleEmailContent($articles, $marketingMessage, $adminName);
        
        require_once __DIR__ . '/../includes/email_notifications.php';
        $notifications = EmailNotifications::getInstance();
        
        if ($notifications->sendAutoReply($admin['email'], 'TEST - Articles Scientifiques Congo-Afrique', $emailContent)) {
            echo json_encode(['success' => true, 'message' => 'Email de test envoyé avec succès à ' . $admin['email']]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Échec de l\'envoi de l\'email de test']);
        }
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint AJAX pour envoyer les articles de manière asynchrone
if (isset($_POST['ajax']) && $_POST['ajax'] === 'send_articles_async') {
    header('Content-Type: application/json');
    
    try {
        $articleIds = json_decode($_POST['article_ids'] ?? '[]', true);
        $marketingMessage = trim($_POST['marketing_message'] ?? '');
        
        if (empty($articleIds)) {
            echo json_encode(['success' => false, 'message' => 'Aucun article sélectionné']);
            exit;
        }
        
        // Récupérer les articles avec le nombre de vues
        $placeholders = implode(',', array_fill(0, count($articleIds), '?'));
        $stmt = $pdo->prepare("SELECT id, title, author_name, COALESCE(views, 0) as views FROM article_submissions WHERE id IN ($placeholders)");
        $stmt->execute($articleIds);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Créer une campagne dans la base de données
        // Note: Le contenu sera personnalisé individuellement pour chaque utilisateur lors de l'envoi
        $campaignTitle = 'Articles Scientifiques - ' . date('d/m/Y');
        // Générer un contenu de base (sans nom utilisateur, sera personnalisé lors de l'envoi)
        $campaignContent = generateArticleEmailContent($articles, $marketingMessage, '');
        
        $stmt = $pdo->prepare("INSERT INTO newsletter_campaigns (title, content, status) VALUES (?, ?, 'sending')");
        $stmt->execute([$campaignTitle, $campaignContent]);
        $campaignId = $pdo->lastInsertId();
        
        // Récupérer les utilisateurs sélectionnés
        $selectedUserIds = isset($_POST['selected_users']) ? json_decode($_POST['selected_users'] ?? '[]', true) : [];
        
        if (empty($selectedUserIds)) {
            echo json_encode(['success' => false, 'message' => 'Veuillez sélectionner au moins un utilisateur']);
            exit;
        }
        
        // Convertir en entiers pour sécurité
        $selectedUserIds = array_map('intval', $selectedUserIds);
        $placeholders = implode(',', array_fill(0, count($selectedUserIds), '?'));
        
        $stmt = $pdo->prepare("SELECT id, email, username, full_name, name FROM users WHERE id IN ($placeholders) AND email IS NOT NULL AND email != ''");
        $stmt->execute($selectedUserIds);
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $totalUsers = count($users);
        
        // Créer une table de queue si elle n'existe pas
        try {
            $pdo->exec("CREATE TABLE IF NOT EXISTS newsletter_queue (
                id INT AUTO_INCREMENT PRIMARY KEY,
                campaign_id INT NOT NULL,
                user_id INT NOT NULL,
                user_email VARCHAR(255) NOT NULL,
                status ENUM('pending', 'sent', 'failed') DEFAULT 'pending',
                attempts INT DEFAULT 0,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                sent_at TIMESTAMP NULL,
                INDEX idx_status (status),
                INDEX idx_campaign (campaign_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } catch (Exception $e) {
            // Table existe déjà
        }
        
        // Insérer les emails dans la queue
        $stmt = $pdo->prepare("INSERT INTO newsletter_queue (campaign_id, user_id, user_email) VALUES (?, ?, ?)");
        foreach ($users as $user) {
            $stmt->execute([$campaignId, $user['id'], $user['email']]);
        }
        
        // Démarrer le traitement asynchrone en arrière-plan
        $baseUrl = newsletter_public_base_url();
        $processUrl = $baseUrl . '/admin/process_newsletter_queue.php?campaign_id=' . $campaignId;
        
        // Lancer le traitement en arrière-plan (non bloquant)
        $ch = curl_init($processUrl);
        curl_setopt($ch, CURLOPT_TIMEOUT, 1);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_NOSIGNAL, 1);
        curl_exec($ch);
        curl_close($ch);
        
        echo json_encode([
            'success' => true,
            'message' => 'Envoi démarré pour ' . $totalUsers . ' utilisateurs',
            'campaign_id' => $campaignId,
            'total_users' => $totalUsers
        ]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// Fonction pour générer le contenu de l'email avec les articles
function generateArticleEmailContent($articles, $marketingMessage, $userName = '') {
    $appUrl = getenv('APP_URL') ?: 'https://congoafrique.cd';
    $congoAfriqueGreen = '#039600';
    $congoAfriqueBlack = '#000000';
    
    // Utiliser une URL absolue du site pour éviter le blocage des images externes
    $logoUrl = $appUrl . '/assets/images/logo-newsletter.png';
    $fallbackLogo = $appUrl . '/assets/images/Logo-officiel-blanc.png';
    
    // Personnaliser le message avec le nom de l'utilisateur
    $greeting = !empty($userName) ? 'Bonjour ' . htmlspecialchars($userName) . ',' : 'Bonjour,';
    
    $content = '<div style="font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 0; background: #ffffff;">';
    
    // En-tête avec logo Congo-Afrique
    $content .= '<div style="background: ' . $congoAfriqueGreen . '; padding: 20px; text-align: center;">';
    $content .= '<img src="' . $logoUrl . '" alt="Congo-Afrique" style="max-width: 200px; height: auto; margin-bottom: 10px; display: block; margin-left: auto; margin-right: auto;" onerror="this.src=\'' . $fallbackLogo . '\';">';
    $content .= '</div>';
    
    // Contenu principal
    $content .= '<div style="padding: 20px;">';
    
    // Message marketing personnalisé
    if (!empty($marketingMessage)) {
        // Remplacer "Bonjour," par le message personnalisé dans le marketingMessage
        $personalizedMessage = preg_replace('/Bonjour\s*,/i', $greeting, $marketingMessage);
        $content .= '<div style="background: #f9f9f9; padding: 20px; margin: 20px 0; border-left: 4px solid ' . $congoAfriqueGreen . ';">';
        $content .= '<p style="margin: 0; line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 15px;">' . nl2br(htmlspecialchars($personalizedMessage)) . '</p>';
        $content .= '</div>';
    } else {
        // Message par défaut scientifique et professionnel
        $content .= '<div style="background: #f9f9f9; padding: 24px; margin: 24px 0; border-left: 4px solid ' . $congoAfriqueGreen . '; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif;">';
        $content .= '<p style="margin: 0 0 16px 0; line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 16px;">' . $greeting . '</p>';
        $content .= '<p style="margin: 0 0 16px 0; line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 16px;">La revue <strong style="color: ' . $congoAfriqueGreen . ';">Congo-Afrique</strong>, publiée par le <strong>Centre d\'Études Pour l\'Action Sociale (CEPAS)</strong> depuis 1961, vous présente une sélection d\'articles scientifiques qui contribuent à l\'avancement de la recherche en RDC et en Afrique.</p>';
        $content .= '<p style="margin: 0; line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 16px;">Ces contributions, issues de plus de 60 ans d\'expertise académique, abordent des enjeux essentiels pour le développement du continent. Nous espérons que cette sélection enrichira vos réflexions et contribuera à votre travail académique ou professionnel.</p>';
        $content .= '</div>';
    }
    
    // Liste des articles
    $content .= '<h3 style="color: ' . $congoAfriqueBlack . '; margin-top: 30px; border-bottom: 2px solid ' . $congoAfriqueGreen . '; padding-bottom: 8px;">Articles sélectionnés</h3>';
    
    foreach ($articles as $article) {
        $articleLink = $appUrl . '/article/' . $article['id'];
        $views = isset($article['views']) ? (int)$article['views'] : 0;
        $content .= '<div style="margin: 25px 0; padding: 20px; background: #ffffff; border: 2px solid ' . $congoAfriqueGreen . '; border-radius: 5px; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">';
        $content .= '<h4 style="color: ' . $congoAfriqueBlack . '; margin-top: 0; margin-bottom: 10px; font-size: 18px;">' . htmlspecialchars($article['title']) . '</h4>';
        if (!empty($article['author_name'])) {
            $content .= '<p style="color: #666; font-style: italic; margin: 5px 0; font-size: 14px;">Par ' . htmlspecialchars($article['author_name']) . '</p>';
        }
        // Afficher le nombre de vues
        if ($views > 0) {
            $content .= '<p style="color: #888; margin: 8px 0; font-size: 13px;">views <strong>' . number_format($views, 0, ',', ' ') . '</strong> vue' . ($views > 1 ? 's' : '') . '</p>';
        }
        $content .= '<a href="' . $articleLink . '" style="display: inline-block; background: ' . $congoAfriqueGreen . '; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 4px; margin-top: 15px; font-weight: bold; font-size: 14px;">Lire l\'article</a>';
        
        // Ajouter la signature à la fin de chaque article
        $content .= '<div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid #e0e0e0;">';
        $content .= '<p style="margin: 8px 0; font-size: 14px; color: ' . $congoAfriqueBlack . ';">Bien cordialement,</p>';
        $content .= '<p style="margin: 4px 0; font-size: 14px; color: ' . $congoAfriqueBlack . ';"><strong>L\'équipe de rédaction</strong><br><span style="color: ' . $congoAfriqueGreen . '; font-weight: 600;">Congo-Afrique</span></p>';
        $content .= '</div>';
        
        $content .= '</div>';
    }
    
    // Footer avec informations Congo-Afrique (informations complètes et non redondantes)
    $content .= '<div style="margin-top: 40px; padding-top: 20px; border-top: 3px solid ' . $congoAfriqueGreen . '; text-align: center; color: ' . $congoAfriqueBlack . '; font-size: 12px; background: #f9f9f9; padding: 20px;">';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';"><strong style="color: ' . $congoAfriqueGreen . ';">Congo-Afrique</strong></p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Revue mensuelle du Centre d\'Études Pour l\'Action Sociale (CEPAS)</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Fondée en 1961 par les Pères Jésuites sous le nom de « Documents pour l\'Action »</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Domaines : Économie – Politique – Droit – Vie Sociale – Culture</p>';
    $content .= '<hr style="border: none; border-top: 1px solid #ddd; margin: 15px 0;">';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';"><strong>Bureaux :</strong></p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">9, Avenue Père Boka, Kinshasa | Gombe, en face du Ministère des Affaires Étrangères</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Boîte postale : B.P. 5717 Kinshasa – Gombe (République démocratique du Congo)</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Site Internet : <a href="https://www.cepas.online" style="color: ' . $congoAfriqueGreen . ';">www.cepas.online</a> | <a href="https://www.congoafrique.cd" style="color: ' . $congoAfriqueGreen . ';">www.congoafrique.cd</a></p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">E-mail : <a href="mailto:congoafrique2@gmail.com" style="color: ' . $congoAfriqueGreen . ';">congoafrique2@gmail.com</a></p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Facebook : <a href="https://www.facebook.com/CongoAfriqueCaf" style="color: ' . $congoAfriqueGreen . ';">Congo-Afrique Caf</a></p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Téléphones : +243 (0) 82.28.93.992 (Secrétariat) | +243 (0) 82.29.15.688 (Marketing)</p>';
    $content .= '<hr style="border: none; border-top: 1px solid #ddd; margin: 15px 0;">';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Dépôt Légal n° DK 3.02501-57046 | ISSN : 1819-1010</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Indexée dans : Crossref, DOAJ, Google Scholar, CiteFactor, Zenodo, Scilit, Openalex</p>';
    $content .= '<p style="margin: 5px 0; color: ' . $congoAfriqueBlack . ';">Imprimerie Médiaspaul / Kinshasa</p>';
    $content .= '<p style="margin-top: 20px;"><a href="' . $appUrl . '" style="color: ' . $congoAfriqueGreen . '; text-decoration: none; font-weight: bold;">Visiter notre site</a></p>';
    $content .= '</div>';
    
    $content .= '</div>';
    $content .= '</div>';
    
    return $content;
}

/**
 * Carte « catalogue » pour un article (e-mail campagne auteurs, tables + styles inline).
 *
 * @param array{id?:int|null,title:string,status?:string,category?:string,views?:int,article_image?:string,author_display?:string} $art
 */
function newsletter_spotlight_email_article_card_html(string $appUrlBase, array $art): string
{
    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };

    $title = trim((string) ($art['title'] ?? ''));
    if ($title === '') {
        return '';
    }

    $parts = parse_url($appUrlBase);
    $scheme = isset($parts['scheme']) ? (string) $parts['scheme'] : 'https';
    $host = isset($parts['host']) ? (string) $parts['host'] : 'congoafrique.cd';

    $tid = isset($art['id']) ? (int) $art['id'] : 0;
    $views = isset($art['views']) ? (int) $art['views'] : 0;
    $imgRaw = isset($art['article_image']) ? (string) $art['article_image'] : '';
    $cover = newsletter_resolve_article_cover_url($imgRaw, $scheme, $host);
    $link = $tid > 0 ? rtrim($appUrlBase, '/') . '/article/' . $tid : rtrim($appUrlBase, '/');
    $price = newsletter_catalog_article_price_label();
    $ref = newsletter_catalog_reference_price_label();
    $viewsFr = number_format($views, 0, ',', ' ');
    $author = trim((string) ($art['author_display'] ?? ''));
    $cat = trim((string) ($art['category'] ?? ''));
    $st = strtolower(trim((string) ($art['status'] ?? '')));

    $o = '<table role="presentation" class="nl-sp-card" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:340px;width:100%;margin:0 auto;border-collapse:separate;border-spacing:0;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #bbf7d0;box-shadow:0 10px 36px rgba(5,80,48,0.14);">';
    $o .= '<tr><td class="nl-sp-card-top" style="padding:10px 10px 0;background:#ecfdf5;line-height:0;font-size:0;">';
    $o .= '<img src="' . $h($cover) . '" alt="" width="320" style="display:block;width:100%;max-width:320px;height:auto;max-height:220px;object-fit:cover;border:0;margin:0;border-radius:14px 14px 0 0;background:#f1f5f9;">';
    $o .= '</td></tr>';
    $o .= '<tr><td style="padding:16px 16px 18px;font-family:\'Segoe UI\',Roboto,Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#ffffff 0%,#f7fef9 100%);">';
    $o .= '<p style="margin:0 0 10px 0;font-size:16px;line-height:1.35;color:#022c22;font-weight:800;letter-spacing:-0.02em;"><a href="' . $h($link) . '" style="color:#022c22;text-decoration:none;">' . $h($title) . '</a></p>';
    if ($author !== '') {
        $o .= '<p style="margin:0 0 10px 0;font-size:12px;color:#475569;line-height:1.4;">Par <span style="color:#0f766e;font-weight:600;">' . $h($author) . '</span></p>';
    }
    if ($cat !== '' || ($st !== '' && $st !== 'published')) {
        $o .= '<p style="margin:0 0 10px 0;line-height:1.5;">';
        if ($cat !== '') {
            $o .= '<span style="display:inline-block;font-size:11px;font-weight:700;color:#14532d;background:#dcfce7;padding:4px 11px;border-radius:999px;border:1px solid #86efac;margin-right:6px;">' . $h($cat) . '</span>';
        }
        if ($st !== '' && $st !== 'published') {
            $o .= '<span style="display:inline-block;font-size:10px;font-weight:800;background:#fef3c7;color:#92400e;padding:4px 9px;border-radius:8px;letter-spacing:0.03em;">' . $h(strtoupper($st)) . '</span>';
        }
        $o .= '</p>';
    }
    $o .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 12px 0;"><tr><td style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:8px 12px;">';
    $o .= '<span style="font-size:12px;color:#64748b;">Consultations</span> ';
    $o .= '<strong style="font-size:15px;color:#047857;">' . $h($viewsFr) . '</strong>';
    $o .= '</td></tr></table>';
    $o .= '<p style="margin:0 0 6px 0;line-height:1.2;">';
    $o .= '<span style="font-size:26px;font-weight:900;color:#00A859;letter-spacing:-0.03em;">' . $h($price) . '</span> ';
    $o .= '<span style="font-size:13px;color:#94a3b8;text-decoration:line-through;margin-left:4px;">' . $h($ref) . '</span>';
    $o .= '</p>';
    $o .= '<p style="margin:0 0 14px 0;font-size:11px;color:#94a3b8;line-height:1.35;">Accès numérique · Paiement sécurisé sur congoafrique.cd</p>';
    $o .= '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="border-collapse:separate;border-spacing:0;"><tr><td align="center" bgcolor="#00A859" style="background-color:#00A859;border-radius:999px;padding:0;">';
    $o .= '<a href="' . $h($link) . '" style="display:block;padding:14px 20px;font-family:\'Segoe UI\',Roboto,Arial,Helvetica,sans-serif;font-size:15px;font-weight:800;color:#ffffff;text-decoration:none;text-align:center;">Acheter · Lire l\'article</a>';
    $o .= '</td></tr></table>';
    $o .= '</td></tr></table>';

    return $o;
}

/**
 * HTML e-mail : auteurs et contributions (grille type catalogue, vert Congo-Afrique).
 *
 * @param list<array{author_name:string,total_publications:int,nb_published:int,contact_email:string,titles:list<array<string,mixed>>}> $authors
 */
function generateAuthorsSpotlightEmailHtml(array $authors, string $introPlain = ''): string
{
    $appUrl = rtrim((string) (getenv('APP_URL') ?: 'https://congoafrique.cd'), '/');
    $green = '#00A859';
    $greenDark = '#065f46';
    $muted = '#64748b';
    $dark = '#0f172a';

    $logoUrl = $appUrl . '/assets/images/logo-newsletter.png';
    $fallbackLogo = $appUrl . '/assets/images/Logo-officiel-blanc.png';

    $h = static function (string $s): string {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    };

    $html = '<div class="nl-sp-root" style="-webkit-text-size-adjust:100%;font-family:\'Segoe UI\',Roboto,Arial,Helvetica,sans-serif;max-width:640px;margin:0 auto;background:linear-gradient(180deg,#ecfdf5 0%,#d1fae5 55%,#ecfdf5 100%);border-radius:0 0 20px 20px;overflow:hidden;">';

    $html .= '<div class="nl-sp-hero-pad" style="background:linear-gradient(145deg,#022c22 0%,#047857 38%,#00A859 72%,#34d399 100%);padding:26px 20px 22px;text-align:center;border-bottom:4px solid rgba(255,255,255,0.35);">';
    $html .= '<img src="' . $h($logoUrl) . '" alt="Congo-Afrique" style="max-width:200px;width:72%;height:auto;display:block;margin:0 auto 12px;filter:drop-shadow(0 6px 16px rgba(0,0,0,0.25));" onerror="this.src=\'' . $h($fallbackLogo) . '\';">';
    $html .= '<p style="margin:0;color:#fff;font-size:13px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;text-shadow:0 1px 2px rgba(0,0,0,0.2);">Nos auteurs &amp; leurs contributions</p>';
    $html .= '<p style="margin:10px 0 0;font-size:12px;color:rgba(255,255,255,0.88);line-height:1.45;">Sélection catalogue · Vues &amp; tarifs indicatifs</p>';
    $html .= '</div>';

    $html .= '<div class="nl-sp-inner-pad" style="padding:22px 14px 32px;">';
    $html .= '<div class="nl-sp-intro-pad nl-sp-intro" style="background:#ffffff;border-radius:18px;padding:22px 20px;margin-bottom:24px;border:1px solid #bbf7d0;box-shadow:0 4px 20px rgba(16,185,129,0.12);">';
    $html .= '<p style="margin:0 0 10px;font-size:18px;line-height:1.45;color:' . $dark . ';font-weight:800;">Bonjour,</p>';
    if ($introPlain !== '') {
        $html .= '<p style="margin:0;font-size:15px;line-height:1.7;color:' . $dark . ';">' . nl2br($h($introPlain)) . '</p>';
    } else {
        $html .= '<p style="margin:0;font-size:15px;line-height:1.7;color:' . $dark . ';">Découvrez les <strong>chercheurs et auteurs</strong> qui font vivre <strong style="color:' . $green . ';">Congo-Afrique</strong>. Chaque fiche reprend le style <strong>« boutique »</strong> : photo, consultations, prix d\'accès, bouton d\'action — optimisé aussi sur <strong>téléphone</strong>.</p>';
    }
    $html .= '</div>';

    foreach ($authors as $block) {
        $nm = (string) ($block['author_name'] ?? '');
        if ($nm === '') {
            continue;
        }
        $tot = (int) ($block['total_publications'] ?? 0);
        $pub = (int) ($block['nb_published'] ?? 0);
        $em = trim((string) ($block['contact_email'] ?? ''));
        $titles = $block['titles'] ?? [];
        if (!is_array($titles)) {
            $titles = [];
        }

        $html .= '<table role="presentation" class="nl-sp-author-shell" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:26px;border-collapse:separate;border-spacing:0;border-radius:20px;overflow:hidden;border:1px solid #86efac;box-shadow:0 14px 40px rgba(5,80,48,0.12);background:#ffffff;">';
        $html .= '<tr><td style="background:linear-gradient(110deg,#064e3b 0%,#059669 45%,#00A859 100%);padding:0;">';
        $html .= '<table role="presentation" cellpadding="0" cellspacing="0" width="100%"><tr>';
        $html .= '<td class="nl-sp-author-left" valign="middle" style="padding:18px 16px;vertical-align:middle;">';
        $html .= '<strong style="font-size:19px;color:#fff;line-height:1.25;display:block;text-shadow:0 1px 2px rgba(0,0,0,0.15);">' . $h($nm) . '</strong>';
        if ($em !== '') {
            $html .= '<a href="mailto:' . $h($em) . '" style="display:inline-block;margin-top:8px;font-size:12px;color:rgba(255,255,255,0.95);text-decoration:underline;">' . $h($em) . '</a>';
        }
        $html .= '</td>';
        $html .= '<td class="nl-sp-author-right" valign="middle" style="padding:18px 16px;text-align:right;vertical-align:middle;">';
        $html .= '<span class="nl-sp-pill" style="display:inline-block;background:rgba(255,255,255,0.28);color:#fff;font-size:12px;font-weight:800;padding:8px 14px;border-radius:999px;margin:2px;">' . $tot . ' contribution' . ($tot > 1 ? 's' : '') . '</span> ';
        if ($pub > 0) {
            $html .= '<span class="nl-sp-pill" style="display:inline-block;background:rgba(255,255,255,0.42);color:#ecfdf5;font-size:11px;font-weight:800;padding:7px 12px;border-radius:999px;margin:2px;">' . $pub . ' publiée' . ($pub > 1 ? 's' : '') . '</span>';
        }
        $html .= '</td></tr></table>';
        $html .= '</td></tr>';

        $html .= '<tr><td style="background:#fafefa;padding:16px 10px 20px;border-top:1px solid #e2e8f0;">';

        if ($titles === []) {
            $html .= '<p style="margin:0;font-size:13px;color:' . $muted . ';">Aperçu des titres indisponible pour cet auteur.</p>';
        } else {
            $validTitles = [];
            foreach ($titles as $art) {
                if (!is_array($art) || trim((string) ($art['title'] ?? '')) === '') {
                    continue;
                }
                $validTitles[] = $art;
            }
            $n = count($validTitles);
            for ($i = 0; $i < $n; $i += 2) {
                $a0 = $validTitles[$i];
                $a1 = ($i + 1 < $n) ? $validTitles[$i + 1] : null;
                $html .= '<table role="presentation" class="nl-sp-grid" cellpadding="0" cellspacing="0" width="100%" style="margin-bottom:12px;border-collapse:collapse;"><tr>';
                $c0 = newsletter_spotlight_email_article_card_html($appUrl, array_merge($a0, ['author_display' => $nm]));
                $html .= '<td class="nl-sp-grid-col" width="50%" valign="top" style="width:50%;padding:6px;vertical-align:top;">' . $c0 . '</td>';
                if ($a1 !== null) {
                    $c1 = newsletter_spotlight_email_article_card_html($appUrl, array_merge($a1, ['author_display' => $nm]));
                    $html .= '<td class="nl-sp-grid-col" width="50%" valign="top" style="width:50%;padding:6px;vertical-align:top;">' . $c1 . '</td>';
                } else {
                    $html .= '<td class="nl-sp-grid-col" width="50%" valign="top" style="width:50%;padding:6px;">&nbsp;</td>';
                }
                $html .= '</tr></table>';
            }
        }

        $html .= '</td></tr></table>';
    }

    $html .= '<div style="margin-top:8px;padding:22px 18px;text-align:center;font-size:12px;color:' . $muted . ';background:#ffffff;border-radius:16px;border:1px solid #bbf7d0;box-shadow:0 4px 16px rgba(5,80,48,0.08);">';
    $html .= '<p style="margin:0 0 8px;"><strong style="color:' . $greenDark . ';font-size:14px;">Congo-Afrique</strong><br><span style="color:#64748b;">Revue du CEPAS</span></p>';
    $html .= '<p style="margin:0;"><a href="' . $h($appUrl) . '" style="display:inline-block;margin-top:6px;padding:12px 28px;background:' . $green . ';color:#fff!important;font-weight:800;text-decoration:none;border-radius:999px;font-size:14px;">Visiter congoafrique.cd</a></p>';
    $html .= '</div>';

    $html .= '</div></div>';

    return $html;
}

// Endpoint AJAX pour récupérer l'email de l'admin
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_admin_email') {
    header('Content-Type: application/json');
    
    try {
        if (isset($_SESSION['admin']) && !empty($_SESSION['admin']['id'])) {
            $adminId = $_SESSION['admin']['id'];
            $stmt = $pdo->prepare("SELECT email FROM admins WHERE id = ?");
            $stmt->execute([$adminId]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($admin && !empty($admin['email'])) {
                echo json_encode(['success' => true, 'email' => $admin['email']]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Email admin non trouvé']);
            }
        } else {
            echo json_encode(['success' => false, 'message' => 'Admin non connecté']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint AJAX pour tester l'email aux clients payants
if (isset($_POST['ajax']) && $_POST['ajax'] === 'test_paying_customer_email') {
    header('Content-Type: application/json');
    
    try {
        $testEmail = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
        $message = $_POST['message'] ?? '';
        
        if (!$testEmail || !$subject || !$message) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            exit;
        }
        
        require_once __DIR__ . '/../src/Mailer.php';
        $mailer = new \App\Mailer();
        
        // Créer un client fictif pour le test
        $testCustomer = [
            'total_purchases' => 5,
            'total_spent' => 25.00
        ];
        
        // Récupérer les articles pour le test
        $testArticles = [];
        if (isset($_POST['articles'])) {
            $articlesData = json_decode($_POST['articles'], true);
            if (is_array($articlesData) && !empty($articlesData)) {
                $articleIds = array_column($articlesData, 'id');
                if (!empty($articleIds)) {
                    $placeholders = implode(',', array_fill(0, count($articleIds), '?'));
                    $stmt = $pdo->prepare("
                        SELECT id, title, author_name, COALESCE(views, 0) as views, abstract, category
                        FROM article_submissions 
                        WHERE id IN ($placeholders) AND status = 'published'
                    ");
                    $stmt->execute($articleIds);
                    $testArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            }
        }
        
        $emailContent = generatePayingCustomerEmailContent($message, $testCustomer, $testArticles);
        
        if ($mailer->sendEmail($testEmail, $subject, 'custom', ['content' => $emailContent], 'Test Client')) {
            echo json_encode(['success' => true, 'message' => 'Email de test envoyé avec succès']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Échec de l\'envoi de l\'email de test']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint AJAX pour tester l'email de contribution
if (isset($_POST['ajax']) && $_POST['ajax'] === 'test_contribution_email') {
    header('Content-Type: application/json');
    
    try {
        $testEmail = filter_input(INPUT_POST, 'email', FILTER_VALIDATE_EMAIL);
        $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
        $message = $_POST['message'] ?? '';
        
        if (!$testEmail || !$subject || !$message) {
            echo json_encode(['success' => false, 'message' => 'Données manquantes']);
            exit;
        }
        
        require_once __DIR__ . '/../src/Mailer.php';
        $mailer = new \App\Mailer();
        
        // Créer un destinataire fictif pour le test
        $testRecipient = [
            'id' => 0,
            'email' => $testEmail,
            'name' => 'Test Utilisateur',
            'type' => 'test'
        ];
        
        $emailContent = generateContributionEmailContent($message, $testRecipient);
        
        if ($mailer->sendEmail($testEmail, $subject, 'custom', ['content' => $emailContent], 'Test Utilisateur')) {
            echo json_encode(['success' => true, 'message' => 'Email de test envoyé avec succès']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Échec de l\'envoi de l\'email de test']);
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()]);
    }
    exit;
}

// Endpoint AJAX pour récupérer les articles les plus consultés pour les clients payants
if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_top_articles_for_paying') {
    header('Content-Type: application/json');
    
    try {
        // Vérifier que $pdo est disponible
        if (!isset($pdo) || !$pdo) {
            throw new Exception('Connexion à la base de données non disponible');
        }
        
        $limit = isset($_GET['limit']) ? min((int)$_GET['limit'], 50) : 50;
        // S'assurer que la limite est un entier positif
        $limit = max(1, (int)$limit);
        
        // Utiliser une valeur directe pour LIMIT car certains drivers PDO ne supportent pas les placeholders pour LIMIT
        // Sécuriser en castant en entier pour éviter les injections SQL
        $limitInt = (int)$limit;
        $sql = "
            SELECT id, title, author_name, COALESCE(views, 0) as views, abstract, category, citation_publication_date
            FROM article_submissions 
            WHERE status = 'published'
            ORDER BY COALESCE(views, 0) DESC, citation_publication_date DESC
            LIMIT " . $limitInt . "
        ";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute();
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'articles' => $articles,
            'count' => count($articles)
        ], JSON_UNESCAPED_UNICODE);
        
    } catch (PDOException $e) {
        error_log("Erreur PDO lors de la récupération des articles pour clients payants: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur de base de données : ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        error_log("Erreur lors de la récupération des articles pour clients payants: " . $e->getMessage());
        error_log("Stack trace: " . $e->getTraceAsString());
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage()
        ], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'get_filtered_articles') {
    header('Content-Type: application/json');
    
    try {
        // Récupérer les paramètres de filtrage
        $category = isset($_GET['category']) ? trim($_GET['category']) : '';
        $year = isset($_GET['year']) ? intval($_GET['year']) : 0;
        $month = isset($_GET['month']) ? intval($_GET['month']) : 0;
        $issue = isset($_GET['issue']) ? trim($_GET['issue']) : '';

        $colStmt = $pdo->query('SHOW COLUMNS FROM article_submissions');
        $cols = $colStmt ? $colStmt->fetchAll(PDO::FETCH_COLUMN) : [];
        $cols = is_array($cols) ? $cols : [];
        $extra = '';
        if (in_array('views', $cols, true)) {
            $extra .= ', COALESCE(views, 0) AS views';
        } else {
            $extra .= ', 0 AS views';
        }
        if (in_array('article_image', $cols, true)) {
            $extra .= ', article_image';
        } else {
            $extra .= ', NULL AS article_image';
        }
        
        // Construire la requête SQL
        $sql = "SELECT id, title, author_name, category, citation_volume, citation_issue, citation_publication_date
                {$extra}
                FROM article_submissions 
                WHERE status = 'published'";
        
        $params = [];
        
        if (!empty($category)) {
            $sql .= " AND category = ?";
            $params[] = $category;
        }
        
        if ($year > 0) {
            $sql .= " AND YEAR(citation_publication_date) = ?";
            $params[] = $year;
        }
        
        if ($month > 0 && $month <= 12) {
            $sql .= " AND MONTH(citation_publication_date) = ?";
            $params[] = $month;
        }
        
        if (!empty($issue)) {
            $sql .= " AND citation_issue = ?";
            $params[] = $issue;
        }
        
        $sql .= " ORDER BY citation_publication_date DESC, id DESC LIMIT 50";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'congoafrique.cd';
        $articles = newsletter_enrich_articles_for_catalog($articles, $scheme, $host);
        
        echo json_encode([
            'success' => true,
            'articles' => $articles,
            'count' => count($articles)
        ]);
        
        exit;
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'message' => 'Erreur : ' . $e->getMessage()
        ]);
        exit;
    }
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'search_newsletter_authors') {
    header('Content-Type: application/json; charset=utf-8');
    $q = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
    $qLen = function_exists('mb_strlen') ? mb_strlen($q, 'UTF-8') : strlen($q);
    if ($qLen < 2) {
        echo json_encode(['success' => true, 'authors' => []], JSON_UNESCAPED_UNICODE);
        exit;
    }
    try {
        $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
        $stmt = $pdo->prepare(
            "SELECT TRIM(author_name) AS name, COUNT(*) AS contributions
             FROM article_submissions
             WHERE author_name IS NOT NULL AND TRIM(author_name) <> ''
               AND TRIM(author_name) LIKE ?
             GROUP BY TRIM(author_name)
             ORDER BY contributions DESC, name ASC
             LIMIT 25"
        );
        $stmt->execute([$like]);
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'authors' => $authors], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'suggested_newsletter_authors') {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $stmt = $pdo->query(
            "SELECT TRIM(author_name) AS name, COUNT(*) AS contributions
             FROM article_submissions
             WHERE author_name IS NOT NULL AND TRIM(author_name) <> ''
             GROUP BY TRIM(author_name)
             ORDER BY contributions DESC, name ASC
             LIMIT 10"
        );
        $authors = $stmt->fetchAll(PDO::FETCH_ASSOC);
        echo json_encode(['success' => true, 'authors' => $authors], JSON_UNESCAPED_UNICODE);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

if (isset($_GET['ajax']) && $_GET['ajax'] === 'author_publications_for_newsletter') {
    header('Content-Type: application/json; charset=utf-8');
    $author = isset($_GET['author']) ? trim((string) $_GET['author']) : '';
    if ($author === '') {
        echo json_encode(['success' => false, 'message' => 'Auteur manquant'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    try {
        $colStmt = $pdo->query('SHOW COLUMNS FROM article_submissions');
        $existing = $colStmt ? $colStmt->fetchAll(PDO::FETCH_COLUMN) : [];
        $existing = is_array($existing) ? $existing : [];
        $pick = ['id', 'title', 'author_name'];
        foreach (['status', 'category', 'citation_publication_date', 'submitted_at', 'citation_issue', 'citation_volume', 'views', 'article_image'] as $c) {
            if (in_array($c, $existing, true)) {
                if ($c === 'views') {
                    $pick[] = 'COALESCE(views, 0) AS views';
                } else {
                    $pick[] = $c;
                }
            }
        }
        $sql = 'SELECT ' . implode(', ', $pick) . ' FROM article_submissions WHERE TRIM(author_name) = TRIM(?) ORDER BY ';
        if (in_array('citation_publication_date', $pick, true)) {
            $sql .= 'citation_publication_date DESC, ';
        }
        if (in_array('submitted_at', $pick, true)) {
            $sql .= 'submitted_at DESC, ';
        }
        $sql .= 'id DESC LIMIT 500';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$author]);
        $articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'congoafrique.cd';
        $articles = newsletter_enrich_articles_for_catalog($articles, $scheme, $host);
        echo json_encode(
            ['success' => true, 'articles' => $articles, 'count' => count($articles), 'author' => $author],
            JSON_UNESCAPED_UNICODE
        );
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

// Titre de la page
$pageTitle = "Gestion de la Newsletter";

// Initialiser le message
$message = "";
$messageType = "";

// Action pour tester une campagne (envoi à l'admin uniquement)
if (isset($_POST['test_campaign'])) {
    $campaign_id = filter_input(INPUT_POST, 'campaign_id', FILTER_VALIDATE_INT);
    
    if ($campaign_id) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
            $stmt->execute([$campaign_id]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($campaign) {
                // Récupérer l'admin actuel
                if (isset($_SESSION['admin']) && !empty($_SESSION['admin']['id'])) {
                    $adminId = $_SESSION['admin']['id'];
                    $stmt = $pdo->prepare("SELECT id, name, email FROM admins WHERE id = ?");
                    $stmt->execute([$adminId]);
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $admin = null;
                }
                
                if ($admin && !empty($admin['email'])) {
                    require_once __DIR__ . '/../includes/email_notifications.php';
                    $notifications = EmailNotifications::getInstance();
                    
                    // Préparer le contenu de l'email avec le template
                    ob_start();
                    $title = $campaign['title'];
                    $content = $campaign['content'];
                    include __DIR__ . '/../templates/emails/newsletter_template.php';
                    $email_content = ob_get_clean();
                    
                    // Envoyer l'email de test
                    if ($notifications->sendAutoReply($admin['email'], 'TEST - ' . $campaign['title'], $email_content)) {
                        $message = '<div class="alert alert-success">Email de test envoyé avec succès à ' . htmlspecialchars($admin['email']) . ' !</div>';
                        $messageType = "success";
                    } else {
                        $message = '<div class="alert alert-danger">Échec de l\'envoi de l\'email de test.</div>';
                        $messageType = "danger";
                    }
                } else {
                    $message = '<div class="alert alert-danger">Impossible de récupérer votre email d\'administrateur.</div>';
                    $messageType = "danger";
                }
            } else {
                $message = '<div class="alert alert-danger">Campagne introuvable.</div>';
                $messageType = "danger";
            }
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur lors du test : ' . htmlspecialchars($e->getMessage()) . '</div>';
            $messageType = "danger";
        }
    }
}

// Action pour créer une nouvelle campagne
if (isset($_POST['create_campaign'])) {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $content = $_POST['content']; // Le contenu HTML est géré par un éditeur riche
    $videoUrl = isset($_POST['video_url']) ? trim($_POST['video_url']) : '';

    // Si le contenu contient des placeholders vidéo, les remplacer
    if (strpos($content, 'VIDEO_URL_PLACEHOLDER') !== false || strpos($content, 'VIDEO_THUMBNAIL_PLACEHOLDER') !== false) {
        if (!empty($videoUrl)) {
            // Extraire l'ID vidéo et générer la thumbnail
            $videoId = '';
            $thumbnailUrl = '';
            $embedUrl = '';
            
            // Détecter YouTube
            if (preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $videoUrl, $matches)) {
                $videoId = $matches[1];
                $thumbnailUrl = 'https://img.youtube.com/vi/' . $videoId . '/maxresdefault.jpg';
                $embedUrl = 'https://www.youtube.com/watch?v=' . $videoId;
            } elseif (preg_match('/(?:vimeo\.com\/)(\d+)/', $videoUrl, $matches)) {
                // Détecter Vimeo
                $videoId = $matches[1];
                $thumbnailUrl = 'https://vumbnail.com/' . $videoId . '.jpg';
                $embedUrl = 'https://vimeo.com/' . $videoId;
            } else {
                // URL générique
                $embedUrl = $videoUrl;
                $thumbnailUrl = 'https://via.placeholder.com/1280x720/039600/ffffff?text=Interview+Congo-Afrique';
            }
            
            $content = str_replace('VIDEO_URL_PLACEHOLDER', $embedUrl, $content);
            $content = str_replace('VIDEO_THUMBNAIL_PLACEHOLDER', $thumbnailUrl, $content);
        } else {
            // Si pas de lien vidéo fourni, utiliser des valeurs par défaut
            $content = str_replace('VIDEO_URL_PLACEHOLDER', 'https://congoafrique.cd', $content);
            $content = str_replace('VIDEO_THUMBNAIL_PLACEHOLDER', 'https://via.placeholder.com/1280x720/039600/ffffff?text=Interview+Congo-Afrique', $content);
        }
    }

    // Image de la campagne : lien (URL) optionnel
    $imageUrl = isset($_POST['campaign_image_url']) ? trim((string) $_POST['campaign_image_url']) : '';
    if ($imageUrl !== '') {
        $imageUrl = filter_var($imageUrl, FILTER_VALIDATE_URL) ? $imageUrl : '';
        if ($imageUrl !== '') {
            $imgTag = '<p style="text-align:center;"><img src="' . htmlspecialchars($imageUrl, ENT_QUOTES, 'UTF-8') . '" alt="" style="max-width:100%;height:auto;"></p>';
            $content = $imgTag . $content;
        }
    }

    if (!empty($title) && !empty($content)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO newsletter_campaigns (title, content) VALUES (?, ?)");
            $stmt->execute([$title, $content]);
            $message = '<div class="alert alert-success">Campagne créée avec succès.</div>';
        } catch (PDOException $e) {
            $message = '<div class="alert alert-danger">Erreur lors de la création de la campagne: ' . $e->getMessage() . '</div>';
        }
    } else {
        $message = '<div class="alert alert-danger">Veuillez remplir tous les champs.</div>';
    }
}

// Campagne automatique : auteurs et contributions (HTML généré)
if (isset($_POST['create_authors_spotlight_campaign'])) {
    $maxAuthors = isset($_POST['spotlight_max_authors']) ? (int) $_POST['spotlight_max_authors'] : 18;
    $titlesPer = isset($_POST['spotlight_titles_per_author']) ? (int) $_POST['spotlight_titles_per_author'] : 4;
    $customTitle = isset($_POST['spotlight_campaign_title']) ? trim((string) $_POST['spotlight_campaign_title']) : '';
    $intro = isset($_POST['spotlight_intro']) ? trim((string) $_POST['spotlight_intro']) : '';

    if ($customTitle === '') {
        $customTitle = 'Nos auteurs et leurs contributions — ' . date('d/m/Y');
    }

    try {
        $data = author_directory_spotlight_for_newsletter($pdo, $maxAuthors, $titlesPer);
        if ($data === []) {
            $message = '<div class="alert alert-warning">Aucun auteur à mettre en avant : la table des soumissions est vide ou inaccessible.</div>';
        } else {
            $html = generateAuthorsSpotlightEmailHtml($data, $intro);
            $stmt = $pdo->prepare('INSERT INTO newsletter_campaigns (title, content) VALUES (?, ?)');
            $stmt->execute([$customTitle, $html]);
            $nb = count($data);
            $message = '<div class="alert alert-success"><strong>Campagne créée.</strong> « ' . htmlspecialchars($customTitle, ENT_QUOTES, 'UTF-8') . ' » — ' . $nb . ' auteur(s) mis en avant. Ouvrez l’onglet <strong>Campagnes</strong> pour envoyer un test ou diffuser.</div>';
        }
    } catch (Throwable $e) {
        error_log('create_authors_spotlight_campaign: ' . $e->getMessage());
        $message = '<div class="alert alert-danger">Erreur lors de la génération : ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</div>';
    }
}

// Action pour envoyer un email aux clients payants
if (isset($_POST['send_to_paying_customers']) && isset($_POST['action']) && $_POST['action'] === 'send_to_paying_customers') {
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $messageTemplate = $_POST['message'] ?? '';
    $selectedCustomerIds = isset($_POST['selected_customers']) ? $_POST['selected_customers'] : [];
    $selectedArticleIds = isset($_POST['selected_paying_articles']) ? array_map('intval', $_POST['selected_paying_articles']) : [];
    
    // Limiter à 20 articles maximum
    if (count($selectedArticleIds) > 20) {
        $selectedArticleIds = array_slice($selectedArticleIds, 0, 20);
    }
    
    // Récupérer les articles sélectionnés
    $selectedArticles = [];
    if (!empty($selectedArticleIds)) {
        $placeholders = implode(',', array_fill(0, count($selectedArticleIds), '?'));
        $stmt = $pdo->prepare("
            SELECT id, title, author_name, COALESCE(views, 0) as views, abstract, category
            FROM article_submissions 
            WHERE id IN ($placeholders) AND status = 'published'
            ORDER BY views DESC
        ");
        $stmt->execute($selectedArticleIds);
        $selectedArticles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    if (empty($subject) || empty($messageTemplate)) {
        $message = '<div class="alert alert-danger">Veuillez remplir le sujet et le message.</div>';
        $messageType = "danger";
    } elseif (empty($selectedCustomerIds)) {
        $message = '<div class="alert alert-warning">Veuillez sélectionner au moins un client payant.</div>';
        $messageType = "warning";
    } else {
        try {
            // Convertir en entiers pour sécurité
            $selectedCustomerIds = array_map('intval', $selectedCustomerIds);
            $placeholders = implode(',', array_fill(0, count($selectedCustomerIds), '?'));
            
            // Récupérer les clients sélectionnés avec leurs informations
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    u.id,
                    u.email,
                    u.username,
                    u.full_name,
                    COUNT(DISTINCT ap.id) as total_purchases,
                    SUM(ap.amount) as total_spent
                FROM users u
                INNER JOIN article_purchases ap ON u.id = ap.user_id
                WHERE u.id IN ($placeholders)
                AND ap.status = 'completed'
                AND u.email IS NOT NULL 
                AND u.email != ''
                GROUP BY u.id, u.email, u.username, u.full_name
            ");
            $stmt->execute($selectedCustomerIds);
            $customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (empty($customers)) {
                $message = '<div class="alert alert-warning">Aucun client payant trouvé avec les critères sélectionnés.</div>';
                $messageType = "warning";
            } else {
                require_once __DIR__ . '/../includes/email_notifications.php';
                require_once __DIR__ . '/../src/Mailer.php';
                $notifications = EmailNotifications::getInstance();
                $mailer = new \App\Mailer();
                
                $sent_count = 0;
                $failed_count = 0;
                
                foreach ($customers as $customer) {
                    // Personnaliser le message avec le nom du client
                    $customerName = !empty($customer['full_name']) ? $customer['full_name'] : 
                                   (!empty($customer['username']) ? $customer['username'] : 'Cher(e) client(e)');
                    
                    // Remplacer [NOM] par le nom du client
                    $personalizedMessage = str_replace('[NOM]', $customerName, $messageTemplate);
                    
                    // Générer le contenu HTML de l'email avec les articles
                    $emailContent = generatePayingCustomerEmailContent($personalizedMessage, $customer, $selectedArticles);
                    
                    // Log pour déboguer
                    error_log("📧 Envoi email client payant - Email: " . $customer['email']);
                    error_log("📧 Longueur du contenu: " . strlen($emailContent) . " caractères");
                    error_log("📧 Contenu généré (premiers 300 caractères): " . substr($emailContent, 0, 300));
                    
                    // Vérifier que le contenu n'est pas vide
                    if (empty($emailContent)) {
                        error_log("❌ ERREUR: Le contenu de l'email est vide pour le client ID: " . $customer['id']);
                        $failed_count++;
                        continue;
                    }
                    
                    // Envoyer l'email
                    if ($mailer->sendEmail(
                        $customer['email'],
                        $subject,
                        'custom',
                        ['content' => $emailContent],
                        $customerName
                    )) {
                        $sent_count++;
                        error_log("✅ Email envoyé avec succès à: " . $customer['email']);
                    } else {
                        $failed_count++;
                        error_log("❌ Échec envoi email client payant ID: " . $customer['id']);
                    }
                }
                
                if ($sent_count > 0) {
                    $message = '<div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Succès !</strong> ' . $sent_count . ' email(s) envoyé(s) avec succès aux clients payants.
                        ' . ($failed_count > 0 ? '<br><small>' . $failed_count . ' échec(s).</small>' : '') . '
                    </div>';
                    $messageType = "success";
                } else {
                    $message = '<div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Échec !</strong> Aucun email n\'a pu être envoyé. Veuillez vérifier la configuration email.
                    </div>';
                    $messageType = "danger";
                }
            }
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur lors de l\'envoi : ' . htmlspecialchars($e->getMessage()) . '</div>';
            $messageType = "danger";
            error_log("Erreur envoi clients payants: " . $e->getMessage());
        }
    }
}

// Action pour envoyer un message de contribution
if (isset($_POST['send_contribution_message']) && isset($_POST['action']) && $_POST['action'] === 'send_contribution_message') {
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $messageTemplate = $_POST['message'] ?? '';
    $sendToPaying = isset($_POST['send_to_paying']) && $_POST['send_to_paying'] === '1';
    $sendToNonPaying = isset($_POST['send_to_non_paying']) && $_POST['send_to_non_paying'] === '1';
    
    if (empty($subject) || empty($messageTemplate)) {
        $message = '<div class="alert alert-danger">Veuillez remplir le sujet et le message.</div>';
        $messageType = "danger";
    } elseif (!$sendToPaying && !$sendToNonPaying) {
        $message = '<div class="alert alert-warning">Veuillez sélectionner au moins un groupe de destinataires.</div>';
        $messageType = "warning";
    } else {
        try {
            require_once __DIR__ . '/../includes/email_notifications.php';
            require_once __DIR__ . '/../src/Mailer.php';
            $notifications = EmailNotifications::getInstance();
            $mailer = new \App\Mailer();
            
            $recipients = [];
            
            // Ajouter les clients payants si sélectionnés
            if ($sendToPaying) {
                foreach ($payingCustomers as $customer) {
                    $recipients[] = [
                        'id' => $customer['id'],
                        'email' => $customer['email'],
                        'name' => !empty($customer['full_name']) ? $customer['full_name'] : 
                                 (!empty($customer['name']) ? $customer['name'] : 'Cher(e) utilisateur(trice)'),
                        'type' => 'paying'
                    ];
                }
            }
            
            // Ajouter les utilisateurs non-payants si sélectionnés
            if ($sendToNonPaying) {
                foreach ($nonPayingUsers as $user) {
                    $recipients[] = [
                        'id' => $user['id'],
                        'email' => $user['email'],
                        'name' => !empty($user['full_name']) ? $user['full_name'] : 
                                 (!empty($user['name']) ? $user['name'] : 'Cher(e) utilisateur(trice)'),
                        'type' => 'non_paying'
                    ];
                }
            }
            
            if (empty($recipients)) {
                $message = '<div class="alert alert-warning">Aucun destinataire trouvé avec les critères sélectionnés.</div>';
                $messageType = "warning";
            } else {
                $sent_count = 0;
                $failed_count = 0;
                
                foreach ($recipients as $recipient) {
                    // Remplacer [NOM] par le nom du destinataire
                    $personalizedMessage = str_replace('[NOM]', $recipient['name'], $messageTemplate);
                    
                    // Générer le contenu HTML de l'email
                    $emailContent = generateContributionEmailContent($personalizedMessage, $recipient);
                    
                    // Log pour déboguer
                    error_log("📧 Envoi email contribution - Email: " . $recipient['email'] . " - Type: " . $recipient['type']);
                    
                    // Vérifier que le contenu n'est pas vide
                    if (empty($emailContent)) {
                        error_log("❌ ERREUR: Le contenu de l'email est vide pour le destinataire ID: " . $recipient['id']);
                        $failed_count++;
                        continue;
                    }
                    
                    // Envoyer l'email
                    if ($mailer->sendEmail(
                        $recipient['email'],
                        $subject,
                        'custom',
                        ['content' => $emailContent],
                        $recipient['name']
                    )) {
                        $sent_count++;
                        error_log("✅ Email envoyé avec succès à: " . $recipient['email']);
                    } else {
                        $failed_count++;
                        error_log("❌ Échec envoi email contribution ID: " . $recipient['id']);
                    }
                }
                
                if ($sent_count > 0) {
                    $message = '<div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <strong>Succès !</strong> ' . $sent_count . ' email(s) envoyé(s) avec succès.
                        ' . ($failed_count > 0 ? '<br><small>' . $failed_count . ' échec(s).</small>' : '') . '
                    </div>';
                    $messageType = "success";
                } else {
                    $message = '<div class="alert alert-danger">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>Échec !</strong> Aucun email n\'a pu être envoyé. Veuillez vérifier la configuration email.
                    </div>';
                    $messageType = "danger";
                }
            }
        } catch (Exception $e) {
            $message = '<div class="alert alert-danger">Erreur lors de l\'envoi : ' . htmlspecialchars($e->getMessage()) . '</div>';
            $messageType = "danger";
            error_log("Erreur envoi message contribution: " . $e->getMessage());
        }
    }
}

// Fonction pour générer le contenu HTML de l'email pour la contribution
function generateContributionEmailContent($message, $recipient) {
    $appUrl = getenv('APP_URL') ?: 'https://congoafrique.cd';
    $congoAfriqueGreen = '#039600';
    $congoAfriqueBlack = '#000000';
    
    $logoUrl = $appUrl . '/assets/images/logo-newsletter.png';
    $fallbackLogo = $appUrl . '/assets/images/Logo-officiel-blanc.png';
    
    // Commencer avec une structure HTML complète
    $content = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message de Congo-Afrique</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5;">
<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 0; background: #ffffff;">';
    
    // En-tête avec logo
    $content .= '<div style="background: ' . $congoAfriqueGreen . '; padding: 20px; text-align: center;">';
    $content .= '<img src="' . $logoUrl . '" alt="Congo-Afrique" style="max-width: 200px; height: auto; margin-bottom: 10px; display: block; margin-left: auto; margin-right: auto;" onerror="this.src=\'' . $fallbackLogo . '\';">';
    $content .= '</div>';
    
    // Contenu principal
    $content .= '<div style="padding: 30px 20px;">';
    $content .= '<div style="background: #f9f9f9; padding: 24px; margin: 20px 0; border-left: 4px solid ' . $congoAfriqueGreen . '; border-radius: 4px;">';
    $content .= '<div style="line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 16px;">';
    // Convertir les sauts de ligne et préserver le HTML
    $content .= nl2br($message);
    $content .= '</div>';
    $content .= '</div>';
    
    // Pied de page
    $content .= '<div style="text-align: center; padding: 20px 0; border-top: 1px solid #e0e0e0; margin-top: 30px;">';
    $content .= '<p style="margin: 0; font-size: 12px; color: #666;">';
    $content .= '© ' . date('Y') . ' Congo-Afrique. Tous droits réservés.';
    $content .= '</p>';
    $content .= '</div>';
    
    $content .= '</div>
</div>
</body>
</html>';
    
    return $content;
}

// Fonction pour générer le contenu HTML de l'email pour les clients payants
function generatePayingCustomerEmailContent($message, $customer, $articles = []) {
    $appUrl = getenv('APP_URL') ?: 'https://congoafrique.cd';
    $congoAfriqueGreen = '#039600';
    $congoAfriqueBlack = '#000000';
    
    $logoUrl = $appUrl . '/assets/images/logo-newsletter.png';
    $fallbackLogo = $appUrl . '/assets/images/Logo-officiel-blanc.png';
    
    // Commencer avec une structure HTML complète
    $content = '<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Message de Congo-Afrique</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f5f5f5;">
<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 0; background: #ffffff;">';
    
    // En-tête avec logo
    $content .= '<div style="background: ' . $congoAfriqueGreen . '; padding: 20px; text-align: center;">';
    $content .= '<img src="' . $logoUrl . '" alt="Congo-Afrique" style="max-width: 200px; height: auto; margin-bottom: 10px; display: block; margin-left: auto; margin-right: auto;" onerror="this.src=\'' . $fallbackLogo . '\';">';
    $content .= '</div>';
    
    // Contenu principal
    $content .= '<div style="padding: 30px 20px;">';
    $content .= '<div style="background: #f9f9f9; padding: 24px; margin: 20px 0; border-left: 4px solid ' . $congoAfriqueGreen . '; border-radius: 4px;">';
    $content .= '<div style="line-height: 1.8; color: ' . $congoAfriqueBlack . '; font-size: 16px;">';
    $content .= nl2br(htmlspecialchars($message));
    $content .= '</div>';
    $content .= '</div>';
    
    // Informations sur l'engagement du client
    $content .= '<div style="background: #f0f7f0; padding: 20px; margin: 20px 0; border-radius: 4px; border: 1px solid ' . $congoAfriqueGreen . ';">';
    $content .= '<p style="margin: 0 0 10px 0; font-size: 14px; color: ' . $congoAfriqueBlack . ';"><strong>Votre engagement avec Congo-Afrique :</strong></p>';
    $content .= '<ul style="margin: 0; padding-left: 20px; font-size: 14px; color: ' . $congoAfriqueBlack . ';">';
    $content .= '<li>' . $customer['total_purchases'] . ' article(s) acheté(s)</li>';
    $content .= '<li>Total investi : ' . number_format($customer['total_spent'], 2, ',', ' ') . ' $</li>';
    $content .= '</ul>';
    $content .= '</div>';
    
    // Section des articles recommandés
    if (!empty($articles) && count($articles) > 0) {
        $content .= '<div style="margin: 30px 0; padding: 20px; background: #ffffff; border-top: 3px solid ' . $congoAfriqueGreen . ';">';
        $content .= '<h3 style="color: ' . $congoAfriqueGreen . '; margin: 0 0 20px 0; font-size: 20px; font-weight: 600;">Voici d\'autres articles qui pourraient vous intéresser</h3>';
        
        foreach ($articles as $article) {
            $articleLink = $appUrl . '/article/' . $article['id'];
            $articleTitle = htmlspecialchars($article['title']);
            $articleAuthor = htmlspecialchars($article['author_name'] ?? '');
            $articleViews = number_format($article['views'] ?? 0, 0, ',', ' ');
            $articleAbstract = !empty($article['abstract']) ? htmlspecialchars(substr(strip_tags($article['abstract']), 0, 150)) . '...' : '';
            
            $content .= '<div style="margin: 20px 0; padding: 15px; border-left: 4px solid ' . $congoAfriqueGreen . '; background: #f8f9fa; border-radius: 4px;">';
            $content .= '<h4 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 600; color: ' . $congoAfriqueBlack . ';">';
            $content .= '<a href="' . $articleLink . '" style="color: ' . $congoAfriqueGreen . '; text-decoration: none;">' . $articleTitle . '</a>';
            $content .= '</h4>';
            
            if ($articleAuthor) {
                $content .= '<p style="margin: 5px 0; font-size: 14px; color: #666; font-style: italic;">Par ' . $articleAuthor . '</p>';
            }
            
            if ($articleAbstract) {
                $content .= '<p style="margin: 10px 0; font-size: 14px; color: ' . $congoAfriqueBlack . '; line-height: 1.6;">' . $articleAbstract . '</p>';
            }
            
            $content .= '<div style="margin: 10px 0; display: flex; align-items: center; gap: 15px;">';
            if ($articleViews > 0) {
                $content .= '<span style="font-size: 13px; color: #666;"><i class="bi bi-eye"></i> ' . $articleViews . ' vue' . ($articleViews > 1 ? 's' : '') . '</span>';
            }
            $content .= '<a href="' . $articleLink . '" style="display: inline-block; background: ' . $congoAfriqueGreen . '; color: #ffffff; padding: 8px 16px; text-decoration: none; border-radius: 4px; font-weight: 600; font-size: 14px;">Lire l\'article →</a>';
            $content .= '</div>';
            $content .= '</div>';
        }
        
        $content .= '</div>';
    }
    
    // Pied de page
    $content .= '<div style="text-align: center; padding: 20px 0; border-top: 1px solid #e0e0e0; margin-top: 30px;">';
    $content .= '<p style="margin: 0; font-size: 12px; color: #666;">';
    $content .= '© ' . date('Y') . ' Congo-Afrique. Tous droits réservés.<br>';
    $content .= 'Centre d\'Études Pour l\'Action Sociale (CEPAS)';
    $content .= '</p>';
    $content .= '</div>';
    
    $content .= '</div>
</div>
</body>
</html>';
    
    return $content;
}

// Envoi direct avec flux de progression (1 à 10 destinataires) — doit s'exécuter sans aucun output avant
if (isset($_POST['ajax']) && $_POST['ajax'] === 'send_direct_with_progress') {
    $campaign_id = filter_input(INPUT_POST, 'campaign_id', FILTER_VALIDATE_INT);
    $selectedUserIds = isset($_POST['selected_users']) ? (is_array($_POST['selected_users']) ? $_POST['selected_users'] : json_decode($_POST['selected_users'], true)) : [];
    if (!$campaign_id || empty($selectedUserIds)) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DONE:0|0\n";
        exit;
    }
    $selectedUserIds = array_map('intval', (array) $selectedUserIds);
    $selectedUserIds = array_filter(array_unique($selectedUserIds));
    $placeholders = implode(',', array_fill(0, count($selectedUserIds), '?'));
    $stmt = $pdo->prepare("SELECT id, email, username, full_name, name FROM users WHERE id IN ($placeholders) AND email IS NOT NULL AND email != ''");
    $stmt->execute(array_values($selectedUserIds));
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $existingStmt = $pdo->prepare("SELECT recipient_email FROM email_queue WHERE campaign_id = ? AND status IN ('pending', 'sent')");
    $existingStmt->execute([$campaign_id]);
    $alreadyQueued = array_flip(array_column($existingStmt->fetchAll(PDO::FETCH_ASSOC), 'recipient_email'));
    $usersToSend = [];
    $seenEmail = [];
    foreach ($users as $u) {
        $email = $u['email'];
        if (isset($alreadyQueued[$email]) || isset($seenEmail[$email])) continue;
        $seenEmail[$email] = true;
        $usersToSend[] = $u;
    }
    $total = count($usersToSend);
    if ($total === 0 || $total > 10) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DONE:0|0\n";
        exit;
    }
    $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
    $stmt->execute([$campaign_id]);
    $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$campaign) {
        header('Content-Type: text/plain; charset=utf-8');
        echo "DONE:0|0\n";
        exit;
    }
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-cache');
    header('X-Accel-Buffering: no');
    $logFile = __DIR__ . '/../logs/newsletter_debug.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) mkdir($logDir, 0777, true);
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] Début envoi à " . $total . " destinataire(s)\n", FILE_APPEND);
    
    require_once __DIR__ . '/../includes/email_notifications.php';
    $notifications = EmailNotifications::getInstance();
    $sent = 0;
    $failed = 0;
    $current = 0;
    $sentToEmails = [];
    foreach ($usersToSend as $user) {
        $userName = newsletterRecipientDisplayName($user);
        $personalizedContent = personalizeEmailContent($campaign['content'], $userName);
        ob_start();
        $title = $campaign['title'];
        $content = $personalizedContent;
        include __DIR__ . '/../templates/emails/newsletter_template.php';
        $email_content = ob_get_clean();
        $email = $user['email'];
        if (strlen($email_content) < 20) {
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] ⚠️ Contenu email trop court (" . strlen($email_content) . " car.) pour $email\n", FILE_APPEND);
        }
        try {
            $ok = $notifications->sendAutoReply($email, $campaign['title'], $email_content, [], $userName);
            if ($ok) {
                $sent++;
                $sentToEmails[] = $email;
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] ✅ Accepté par le serveur SMTP pour: $email\n", FILE_APPEND);
            } else {
                $failed++;
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] ❌ Refus/échec SMTP pour: $email (voir lignes ci-dessus pour ErrorInfo)\n", FILE_APPEND);
            }
        } catch (\Throwable $e) {
            $failed++;
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] ❌ Exception pour $email: " . $e->getMessage() . "\n", FILE_APPEND);
        }
        $current++;
        echo "PROGRESS:" . $current . "|" . $total . "|" . $sent . "|" . $failed . "\n";
        if (ob_get_level()) ob_flush();
        flush();
    }
    $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sent', sent_date = NOW() WHERE id = ?")->execute([$campaign_id]);
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - [Envoi direct] Fin: $sent envoyé(s), $failed échec(s). Destinataires: " . implode(', ', $sentToEmails) . "\n", FILE_APPEND);
    echo "DONE:" . $sent . "|" . $failed . "|" . implode(',', $sentToEmails) . "\n";
    exit;
}

// Action pour envoyer une campagne
if (isset($_POST['send_campaign'])) {
    $campaign_id = filter_input(INPUT_POST, 'campaign_id', FILTER_VALIDATE_INT);
    
    // Initialiser le fichier de log dès le début
    $logFile = __DIR__ . '/../logs/newsletter_debug.log';
    $logDir = dirname($logFile);
    if (!is_dir($logDir)) mkdir($logDir, 0777, true);
    
    file_put_contents($logFile, "\n" . str_repeat("=", 80) . "\n", FILE_APPEND);
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - 🚀 NOUVELLE TENTATIVE D'ENVOI\n", FILE_APPEND);
    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Campaign ID reçu: " . ($campaign_id ?: 'AUCUN') . "\n", FILE_APPEND);
    
    if ($campaign_id) {
        try {
            // Récupérer les détails de la campagne
            $stmt = $pdo->prepare("SELECT * FROM newsletter_campaigns WHERE id = ?");
            $stmt->execute([$campaign_id]);
            $campaign = $stmt->fetch(PDO::FETCH_ASSOC);
            
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - Campagne trouvée: " . ($campaign ? 'OUI' : 'NON') . "\n", FILE_APPEND);
            
            if ($campaign) {
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - Titre campagne: {$campaign['title']}\n", FILE_APPEND);
                
                // Récupérer les utilisateurs sélectionnés (tableau PHP depuis selected_users[] ou JSON)
                $selectedUserIds = isset($_POST['selected_users']) ? $_POST['selected_users'] : [];
                if (is_string($selectedUserIds)) {
                    $selectedUserIds = json_decode($selectedUserIds, true);
                    if (!is_array($selectedUserIds)) $selectedUserIds = [];
                }
                
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - IDs utilisateurs reçus: " . (empty($selectedUserIds) ? 'AUCUN (fallback à tous)' : implode(',', $selectedUserIds)) . "\n", FILE_APPEND);
                
                // Si aucune sélection reçue : envoyer à tous les abonnés (fallback)
                if (empty($selectedUserIds)) {
                    $stmt = $pdo->query("
                        SELECT id, email, username, full_name, name
                        FROM users 
                        WHERE email IS NOT NULL AND email != ''
                        ORDER BY id
                    ");
                    $users = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
                } else {
                    // Convertir en entiers pour sécurité
                    $selectedUserIds = array_map('intval', (array) $selectedUserIds);
                    $selectedUserIds = array_filter(array_unique($selectedUserIds));
                    if (empty($selectedUserIds)) {
                        $message = '<div class="alert alert-warning">Veuillez sélectionner au moins un utilisateur.</div>';
                        $messageType = "warning";
                        $users = [];
                    } else {
                        $placeholders = implode(',', array_fill(0, count($selectedUserIds), '?'));
                        $stmt = $pdo->prepare("
                            SELECT id, email, username, full_name, name
                            FROM users 
                            WHERE id IN ($placeholders) AND email IS NOT NULL AND email != ''
                        ");
                        $stmt->execute(array_values($selectedUserIds));
                        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    }
                }
                
                if (!empty($users)) {
                // Éviter les doublons : ne pas envoyer si ce destinataire est déjà en file pour cette campagne
                $existingStmt = $pdo->prepare("
                    SELECT recipient_email FROM email_queue 
                    WHERE campaign_id = ? AND status IN ('pending', 'sent')
                ");
                $existingStmt->execute([$campaign_id]);
                $alreadyQueued = array_flip(array_column($existingStmt->fetchAll(PDO::FETCH_ASSOC), 'recipient_email'));
                
                $usersToSend = [];
                $seenEmail = [];
                foreach ($users as $user) {
                    $email = $user['email'];
                    if (isset($alreadyQueued[$email]) || isset($seenEmail[$email])) continue;
                    $seenEmail[$email] = true;
                    $usersToSend[] = $user;
                }
                $skipped = count($users) - count($usersToSend);
                
                if (count($usersToSend) === 0) {
                    $message = '<div class="alert alert-info"><i class="fas fa-info-circle"></i> Aucun nouvel envoi : tous les destinataires sélectionnés ont déjà reçu ou sont déjà en file pour cette campagne.</div>';
                    $messageType = "info";
                } elseif (count($usersToSend) <= 10) {
                // Envoi direct si 1 à 10 destinataires (pas de file ni CRON)
                    require_once __DIR__ . '/../includes/email_notifications.php';
                    $notifications = EmailNotifications::getInstance();
                    $sentCount = 0;
                    $failCount = 0;
                    foreach ($usersToSend as $user) {
                        $email = $user['email'];
                        $userName = newsletterRecipientDisplayName($user);
                        $personalizedContent = personalizeEmailContent($campaign['content'], $userName);
                        ob_start();
                        $title = $campaign['title'];
                        $content = $personalizedContent;
                        include __DIR__ . '/../templates/emails/newsletter_template.php';
                        $email_content = ob_get_clean();
                        try {
                            if ($notifications->sendAutoReply($email, $campaign['title'], $email_content, [], $userName)) {
                                $sentCount++;
                            } else {
                                $failCount++;
                            }
                        } catch (\Throwable $e) {
                            $failCount++;
                            file_put_contents($logFile, date('Y-m-d H:i:s') . " - Erreur envoi direct {$email}: " . $e->getMessage() . "\n", FILE_APPEND);
                        }
                    }
                    $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sent', sent_date = NOW() WHERE id = ?")->execute([$campaign_id]);
                    file_put_contents($logFile, date('Y-m-d H:i:s') . " - Envoi direct : {$sentCount} envoyé(s), {$failCount} échec(s)\n", FILE_APPEND);
                    $msgDetail = $sentCount . ' email(s) envoyé(s) avec succès.';
                    if ($failCount > 0) $msgDetail .= ' ' . $failCount . ' échec(s).';
                    if ($skipped > 0) $msgDetail .= ' ' . $skipped . ' doublon(s) ignoré(s).';
                    $message = '<div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <strong>' . $msgDetail . '</strong>
                        <br><small class="text-muted">Si vous ne voyez pas l\'email, vérifiez le dossier <strong>Courrier indésirable / Spam</strong>.</small>
                    </div>';
                    $messageType = "success";
                } else {
                // Plus de 10 destinataires : mise en file d'attente (CRON / Traiter maintenant)
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - ✅ Utilisateurs trouvés: " . count($users) . " - Mise en file d'attente\n", FILE_APPEND);
                try {
                    $pdo->query("SELECT 1 FROM email_queue LIMIT 1");
                } catch (PDOException $e) {
                    require_once __DIR__ . '/../config/create_email_queue.php';
                }
                $insertStmt = $pdo->prepare("
                    INSERT INTO email_queue (campaign_id, type, recipient_email, recipient_name, subject, body, status, max_attempts)
                    VALUES (:campaign_id, 'newsletter', :email, :name, :subject, :body, 'pending', 10)
                ");
                $queued = 0;
                foreach ($usersToSend as $user) {
                    $email = $user['email'];
                    $userName = newsletterRecipientDisplayName($user);
                    $personalizedContent = personalizeEmailContent($campaign['content'], $userName);
                    ob_start();
                    $title = $campaign['title'];
                    $content = $personalizedContent;
                    include __DIR__ . '/../templates/emails/newsletter_template.php';
                    $email_content = ob_get_clean();
                    $insertStmt->execute([
                        ':campaign_id' => $campaign_id,
                        ':email' => $email,
                        ':name' => $userName,
                        ':subject' => $campaign['title'],
                        ':body' => $email_content
                    ]);
                    $queued++;
                }
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - 📊 " . $queued . " email(s) mis en file d'attente\n", FILE_APPEND);
                file_put_contents($logFile, str_repeat("-", 80) . "\n", FILE_APPEND);
                $pdo->prepare("UPDATE newsletter_campaigns SET status = 'sent', sent_date = NOW() WHERE id = ?")->execute([$campaign_id]);
                $msgDetail = $queued . ' email(s) mis en file.';
                if ($skipped > 0) $msgDetail .= ' ' . $skipped . ' doublon(s) ignoré(s).';
                $message = '<div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <strong>Campagne mise en file d\'attente : ' . $msgDetail . '</strong>
                    <br><small>L\'envoi sera effectué progressivement (évite les timeouts). Cliquez sur <strong>"Traiter maintenant"</strong> pour lancer l\'envoi.</small>
                </div>';
                $messageType = "success";
                }
                } elseif (!isset($message)) {
                    file_put_contents($logFile, date('Y-m-d H:i:s') . " - ❌ Aucun utilisateur avec email valide trouvé\n", FILE_APPEND);
                    $message = '<div class="alert alert-warning">Aucun destinataire à contacter (aucun abonné avec email valide).</div>';
                    $messageType = "warning";
                }
            } else {
                file_put_contents($logFile, date('Y-m-d H:i:s') . " - ❌ Campagne introuvable avec ID: {$campaign_id}\n", FILE_APPEND);
                $message = '<div class="alert alert-danger">Campagne introuvable.</div>';
            }
        } catch (Exception $e) {
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - ❌ EXCEPTION: {$e->getMessage()}\n", FILE_APPEND);
            file_put_contents($logFile, date('Y-m-d H:i:s') . " - Stack: {$e->getTraceAsString()}\n", FILE_APPEND);
            $message = '<div class="alert alert-danger">Erreur lors de l\'envoi de la campagne: ' . $e->getMessage() . '</div>';
        }
    } else {
        file_put_contents($logFile, date('Y-m-d H:i:s') . " - ❌ campaign_id invalide ou manquant\n", FILE_APPEND);
    }
}

// Endpoint AJAX pour les stats de la file d'attente
if (isset($_GET['ajax']) && $_GET['ajax'] === 'queue_stats') {
    // Démarrer le buffer AVANT tout pour capturer les erreurs PHP
    ob_start();
    // Désactiver l'affichage des erreurs pour éviter qu'elles polluent le JSON
    $oldErrorReporting = error_reporting(E_ALL);
    ini_set('display_errors', '0');
    
    header('Content-Type: application/json');
    try {
        $queueStats = [
            'pending' => (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'")->fetchColumn(),
            'sent' => (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'sent'")->fetchColumn(),
            'failed' => (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'failed'")->fetchColumn(),
            'total' => (int) $pdo->query("SELECT COUNT(*) FROM email_queue")->fetchColumn()
        ];
        $queueStats['processed'] = $queueStats['sent'] + $queueStats['failed'];
        $queueStats['progress'] = $queueStats['total'] > 0 ? round(($queueStats['processed'] / $queueStats['total']) * 100, 1) : 0;
        $queueStats['progress_sent'] = $queueStats['total'] > 0 ? round(($queueStats['sent'] / $queueStats['total']) * 100, 1) : 0;
        $queueStats['progress_failed'] = $queueStats['total'] > 0 ? round(($queueStats['failed'] / $queueStats['total']) * 100, 1) : 0;
        ob_clean(); // Nettoyer toute sortie accidentelle
        echo json_encode(['success' => true, 'stats' => $queueStats]);
    } catch (\Throwable $e) {
        ob_clean();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } finally {
        // Restaurer les paramètres d'erreur
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
    }
    exit;
}

// Endpoint AJAX pour vider complètement la file (tout remettre à zéro)
if (isset($_POST['ajax']) && $_POST['ajax'] === 'clear_queue') {
    ob_start();
    $oldErrorReporting = error_reporting(E_ALL);
    ini_set('display_errors', '0');
    header('Content-Type: application/json');
    try {
        $countBefore = (int) $pdo->query("SELECT COUNT(*) FROM email_queue")->fetchColumn();
        $pdo->exec("DELETE FROM email_queue");
        ob_clean();
        echo json_encode(['success' => true, 'deleted' => $countBefore, 'message' => 'File vidée : ' . $countBefore . ' entrée(s) supprimée(s). Tout est à zéro.']);
    } catch (\Throwable $e) {
        ob_clean();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } finally {
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
    }
    exit;
}

// Endpoint AJAX pour réinitialiser la file d'attente
if (isset($_POST['ajax']) && $_POST['ajax'] === 'reset_queue') {
    ob_start();
    $oldErrorReporting = error_reporting(E_ALL);
    ini_set('display_errors', '0');
    header('Content-Type: application/json');
    try {
        $type = isset($_POST['reset_type']) ? $_POST['reset_type'] : 'failed';
        $affected = 0;
        if ($type === 'failed') {
            // Remettre les échecs en attente pour un nouvel essai
            $stmt = $pdo->prepare("UPDATE email_queue SET status = 'pending', attempts = 0, last_error = NULL WHERE status = 'failed'");
            $stmt->execute();
            $affected = $stmt->rowCount();
        } elseif ($type === 'all') {
            // Remettre toute la file en attente (sent + failed)
            $stmt = $pdo->prepare("UPDATE email_queue SET status = 'pending', attempts = 0, last_error = NULL, sent_at = NULL");
            $stmt->execute();
            $affected = $stmt->rowCount();
        }
        ob_clean();
        echo json_encode(['success' => true, 'affected' => $affected, 'message' => $affected . ' email(s) remis en attente.']);
    } catch (\Throwable $e) {
        ob_clean();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } finally {
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
    }
    exit;
}

// Endpoint AJAX pour supprimer les doublons dans la file (garder 1 entrée par campagne + email)
if (isset($_POST['ajax']) && $_POST['ajax'] === 'remove_queue_duplicates') {
    ob_start();
    $oldErrorReporting = error_reporting(E_ALL);
    ini_set('display_errors', '0');
    header('Content-Type: application/json');
    try {
        // Compter les doublons (lignes dont il existe un id plus petit pour le même campaign_id + recipient_email)
        $countStmt = $pdo->query("
            SELECT COUNT(*) FROM email_queue eq1
            INNER JOIN email_queue eq2 
            ON COALESCE(eq1.campaign_id, 0) = COALESCE(eq2.campaign_id, 0) 
            AND eq1.recipient_email = eq2.recipient_email 
            AND eq1.id > eq2.id
        ");
        $toDelete = (int) $countStmt->fetchColumn();
        
        if ($toDelete > 0) {
            $pdo->exec("
                DELETE eq1 FROM email_queue eq1
                INNER JOIN email_queue eq2 
                ON COALESCE(eq1.campaign_id, 0) = COALESCE(eq2.campaign_id, 0) 
                AND eq1.recipient_email = eq2.recipient_email 
                AND eq1.id > eq2.id
            ");
        }
        ob_clean();
        echo json_encode(['success' => true, 'deleted' => $toDelete, 'message' => $toDelete . ' doublon(s) supprimé(s).']);
    } catch (\Throwable $e) {
        ob_clean();
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    } finally {
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
    }
    exit;
}

// Endpoint pour déclencher manuellement le traitement de la file
if (isset($_POST['ajax']) && $_POST['ajax'] === 'process_queue') {
    // Démarrer le buffer AVANT tout pour capturer les erreurs PHP
    ob_start();
    // Désactiver l'affichage des erreurs pour éviter qu'elles polluent le JSON
    $oldErrorReporting = error_reporting(E_ALL);
    ini_set('display_errors', '0');
    
    header('Content-Type: application/json');
    
    try {
        // Chemin vers queue_processor.php - utiliser realpath pour résoudre les chemins relatifs
        $queueProcessorPath = realpath(__DIR__ . '/../includes/queue_processor.php');
        
        // Si realpath échoue, essayer avec dirname
        if (!$queueProcessorPath) {
            $baseDir = realpath(dirname(__DIR__));
            if ($baseDir) {
                $queueProcessorPath = $baseDir . DIRECTORY_SEPARATOR . 'includes' . DIRECTORY_SEPARATOR . 'queue_processor.php';
            }
        }
        
        // Si toujours pas trouvé, essayer avec DOCUMENT_ROOT
        if (!$queueProcessorPath || !file_exists($queueProcessorPath)) {
            if (isset($_SERVER['DOCUMENT_ROOT'])) {
                $docRoot = rtrim($_SERVER['DOCUMENT_ROOT'], '/\\');
                $possiblePaths = [
                    $docRoot . '/congoafrique/includes/queue_processor.php',
                    $docRoot . '/includes/queue_processor.php',
                ];
                foreach ($possiblePaths as $path) {
                    if (file_exists($path)) {
                        $queueProcessorPath = $path;
                        break;
                    }
                }
            }
        }
        
        // Dernier recours : chemin relatif brut
        if (!$queueProcessorPath || !file_exists($queueProcessorPath)) {
            $queueProcessorPath = __DIR__ . '/../includes/queue_processor.php';
        }
        
        if (!file_exists($queueProcessorPath)) {
            $errorMsg = "Fichier queue_processor.php introuvable. ";
            $errorMsg .= "__DIR__: " . __DIR__ . ", ";
            $errorMsg .= "DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'non défini');
            throw new \Exception($errorMsg);
        }
        
        require_once $queueProcessorPath;
        $result = processEmailQueue();
        $output = ob_get_clean();
        
        // Restaurer les paramètres d'erreur
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
        
        // Nettoyer toute sortie accidentelle avant le JSON
        if (!empty($output) && strpos(trim($output), '{') !== 0) {
            $output = trim($output);
        }
        
        // Construire un message détaillé
        $message = "Traitement terminé : {$result['sent']} envoyés, {$result['failed']} échecs";
        if (isset($result['pending']) && $result['pending'] > 0) {
            $message .= ", {$result['pending']} encore en attente";
        }
        if (isset($result['total_pending_before'])) {
            $message .= " (sur {$result['total_pending_before']} au départ)";
        }
        
        echo json_encode([
            'success' => true,
            'result' => $result,
            'output' => $output ?: $message,
            'message' => $message
        ]);
    } catch (\Throwable $e) {
        $output = ob_get_clean();
        // Restaurer les paramètres d'erreur
        error_reporting($oldErrorReporting);
        ini_set('display_errors', ini_get('display_errors'));
        
        // Nettoyer toute sortie HTML d'erreur PHP
        $cleanOutput = preg_replace('/<br\s*\/?>/i', "\n", $output);
        $cleanOutput = strip_tags($cleanOutput);
        
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage(),
            'output' => $cleanOutput ?: ''
        ]);
    }
    exit;
}

// POLITIQUE: Tous les utilisateurs de Congo Afrique sont automatiquement abonnés à la newsletter
// Récupérer les statistiques basées sur la table users
try {
    // Stats de la file d'attente
    $queuePending = (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'pending'")->fetchColumn();
    $queueSent = (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'sent'")->fetchColumn();
    $queueFailed = (int) $pdo->query("SELECT COUNT(*) FROM email_queue WHERE status = 'failed'")->fetchColumn();
    $queueTotal = (int) $pdo->query("SELECT COUNT(*) FROM email_queue")->fetchColumn();
    
    $stats = [
        'total' => $pdo->query("SELECT COUNT(DISTINCT email) FROM users WHERE email IS NOT NULL AND email != ''")->fetchColumn(),
        'active' => $pdo->query("SELECT COUNT(DISTINCT email) FROM users WHERE email IS NOT NULL AND email != ''")->fetchColumn(),
        'unconfirmed' => 0,
        'unsubscribed' => 0,
        'campaigns' => $pdo->query("SELECT COUNT(*) FROM newsletter_campaigns")->fetchColumn(),
        'sent_campaigns' => $pdo->query("SELECT COUNT(*) FROM newsletter_campaigns WHERE status = 'sent'")->fetchColumn(),
        'queue_pending' => $queuePending,
        'queue_sent' => $queueSent,
        'queue_failed' => $queueFailed,
        'queue_total' => $queueTotal,
        'queue_progress' => $queueTotal > 0 ? round(($queueSent / $queueTotal) * 100, 1) : 0
    ];
} catch (PDOException $e) {
    $message = '<div class="alert alert-danger">Erreur lors de la récupération des statistiques: ' . $e->getMessage() . '</div>';
    $stats = [
        'total' => 0,
        'active' => 0,
        'unconfirmed' => 0,
        'unsubscribed' => 0,
        'campaigns' => 0,
        'sent_campaigns' => 0,
        'queue_pending' => 0,
        'queue_sent' => 0,
        'queue_failed' => 0,
        'queue_total' => 0,
        'queue_progress' => 0
    ];
}

// Récupérer la liste des utilisateurs (un seul par adresse email pour éviter les doublons)
try {
    $subscribers = [];
    $hasFullName = false;
    try {
        $pdo->query("SELECT full_name FROM users LIMIT 1");
        $hasFullName = true;
    } catch (PDOException $e) {}
    try {
        $subscribers = $pdo->query("
            SELECT u.id, u.email, u.username, u.created_at,
                " . ($hasFullName ? "u.full_name," : "NULL AS full_name,") . "
                'active' as status,
                1 as confirmed
            FROM users u
            INNER JOIN (
                SELECT email, MIN(id) AS first_id
                FROM users
                WHERE email IS NOT NULL AND email != ''
                GROUP BY email
            ) uniq ON u.email = uniq.email AND u.id = uniq.first_id
            WHERE u.email IS NOT NULL AND u.email != ''
            ORDER BY u.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback : sans sous-requête, puis déduplication en PHP
        $sel = $hasFullName ? 'id, email, username, created_at, full_name' : 'id, email, username, created_at, NULL AS full_name';
        $rows = $pdo->query("SELECT $sel, 'active' as status, 1 as confirmed FROM users WHERE email IS NOT NULL AND email != '' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
        $byEmail = [];
        foreach ($rows as $r) {
            if (!isset($byEmail[$r['email']])) $byEmail[$r['email']] = $r;
        }
        $subscribers = array_values($byEmail);
    }
    // Nom d'affichage : full_name en priorité, sinon username, sinon email
    foreach ($subscribers as &$s) {
        $fn = trim((string)($s['full_name'] ?? ''));
        $un = trim((string)($s['username'] ?? ''));
        $s['name'] = ($fn !== '') ? $fn : (($un !== '') ? $un : $s['email']);
    }
    unset($s);
} catch (PDOException $e) {
    $message .= '<div class="alert alert-danger">Erreur lors de la récupération des utilisateurs: ' . $e->getMessage() . '</div>';
    $subscribers = [];
}

// Récupérer la liste des campagnes
try {
    $campaigns = $pdo->query("SELECT * FROM newsletter_campaigns ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $message .= '<div class="alert alert-danger">Erreur lors de la récupération des campagnes: ' . $e->getMessage() . '</div>';
    $campaigns = [];
}

// Récupérer les utilisateurs avec paiements réussis
$payingCustomers = [];
try {
    $payingCustomers = $pdo->query("
        SELECT DISTINCT
            u.id,
            u.email,
            u.username as name,
            u.full_name,
            u.created_at,
            COUNT(DISTINCT ap.id) as total_purchases,
            SUM(ap.amount) as total_spent,
            MAX(ap.updated_at) as last_purchase_date
        FROM users u
        INNER JOIN article_purchases ap ON u.id = ap.user_id
        WHERE ap.status = 'completed'
        AND u.email IS NOT NULL 
        AND u.email != ''
        GROUP BY u.id, u.email, u.username, u.full_name, u.created_at
        ORDER BY last_purchase_date DESC, total_spent DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des clients payants: " . $e->getMessage());
    $payingCustomers = [];
}

// Récupérer les utilisateurs n'ayant pas encore effectué d'achat
$nonPayingUsers = [];
try {
    $payingUserIds = !empty($payingCustomers) ? array_column($payingCustomers, 'id') : [];
    if (!empty($payingUserIds)) {
        $placeholders = implode(',', array_fill(0, count($payingUserIds), '?'));
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                u.id,
                u.email,
                u.username as name,
                u.full_name,
                u.created_at
            FROM users u
            WHERE u.email IS NOT NULL 
            AND u.email != ''
            AND u.id NOT IN ($placeholders)
            ORDER BY u.created_at DESC
        ");
        $stmt->execute($payingUserIds);
        $nonPayingUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Si aucun client payant, tous les utilisateurs sont non-payants
        $nonPayingUsers = $pdo->query("
            SELECT DISTINCT
                u.id,
                u.email,
                u.username as name,
                u.full_name,
                u.created_at
            FROM users u
            WHERE u.email IS NOT NULL 
            AND u.email != ''
            ORDER BY u.created_at DESC
        ")->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (PDOException $e) {
    error_log("Erreur lors de la récupération des utilisateurs non-payants: " . $e->getMessage());
    $nonPayingUsers = [];
}

// Récupérer les articles populaires pour suggestions dans les newsletters
try {
    $popularArticles = $pdo->query("
        SELECT
            a.id,
            a.title,
            a.author_name,
            a.views,
            a.downloads,
            (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') as comments,
            (a.views * 1 + a.downloads * 5 + (SELECT COUNT(*) FROM article_comments WHERE article_id = a.id AND status = 'approved') * 3) as popularity_score,
            a.submitted_at
        FROM article_submissions a
        WHERE a.status = 'published'
        ORDER BY popularity_score DESC, a.submitted_at DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $popularArticles = [];
}

// Récupérer les catégories disponibles
try {
    $categories = $pdo->query("
        SELECT DISTINCT category 
        FROM article_submissions 
        WHERE status = 'published' AND category IS NOT NULL AND category != ''
        ORDER BY category ASC
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $categories = [];
}

// Récupérer les années disponibles
try {
    $years = $pdo->query("
        SELECT DISTINCT YEAR(citation_publication_date) as year
        FROM article_submissions 
        WHERE status = 'published' AND citation_publication_date IS NOT NULL
        ORDER BY year DESC
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $years = [];
}

// Récupérer les numéros (issues) disponibles
try {
    $issues = $pdo->query("
        SELECT DISTINCT citation_issue as issue
        FROM article_submissions 
        WHERE status = 'published' AND citation_issue IS NOT NULL AND citation_issue != ''
        ORDER BY CAST(citation_issue AS UNSIGNED) DESC, citation_issue DESC
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $issues = [];
}

// Récupérer les mois disponibles (basés sur citation_publication_date)
try {
    $months = $pdo->query("
        SELECT DISTINCT MONTH(citation_publication_date) as month
        FROM article_submissions 
        WHERE status = 'published' AND citation_publication_date IS NOT NULL
        ORDER BY month ASC
    ")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    $months = [];
}

// Tableau des noms de mois en français
$monthNames = [
    1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
    5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
    9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
];

// Historique des campagnes envoyées
try {
    $campaignHistory = $pdo->query("
        SELECT
            id,
            title,
            sent_date,
            created_at,
            status
        FROM newsletter_campaigns
        WHERE status = 'sent'
        ORDER BY sent_date DESC
        LIMIT 10
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $campaignHistory = [];
}

// Inclure l'entête de l'administration
include __DIR__ . '/includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h1 class="h3 mb-0 text-gray-800">
                <i class="fas fa-envelope text-primary"></i>
                Gestion de la Newsletter
            </h1>
            <p class="text-muted">Système de newsletter pour tous les utilisateurs de Congo Afrique</p>
        </div>
        <div>
            <button type="button" class="btn btn-outline-info btn-sm me-2" onclick="testSMTPConnection()">
                <i class="fas fa-vial"></i> Tester SMTP
            </button>
            <button type="button" class="btn btn-outline-secondary btn-sm" onclick="viewDebugLogs()">
                <i class="fas fa-file-alt"></i> Voir les logs
            </button>
        </div>
    </div>
    
    <?php 
    // Vérifier si la configuration SMTP est correcte
    $smtpConfigFile = __DIR__ . '/../config/smtp.php';
    $smtpConfigWarning = false;
    if (file_exists($smtpConfigFile)) {
        $smtpConfig = require $smtpConfigFile;
        if (isset($smtpConfig['smtp_password']) && $smtpConfig['smtp_password'] === 'VOTRE_MOT_DE_PASSE_ICI') {
            $smtpConfigWarning = true;
        }
    }
    
    if ($smtpConfigWarning): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-triangle"></i> <strong>Configuration SMTP requise !</strong>
            <br>Le mot de passe SMTP n'est pas configuré. Les emails ne peuvent pas être envoyés.
            <br><small>➡️ Modifiez le fichier <code>config/smtp.php</code> et remplacez <code>VOTRE_MOT_DE_PASSE_ICI</code> par le vrai mot de passe du compte <strong>contact@congoafrique.cd</strong></small>
            <br><small>📖 Consultez <code>config/README_SMTP.md</code> pour les instructions détaillées</small>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (!empty($message)): ?>
        <div class="alert alert-<?php echo $messageType ?: 'info'; ?> alert-dismissible fade show" role="alert">
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistiques -->
    <div class="row mb-4">
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Utilisateurs (Abonnés)</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total']; ?></div>
                            <small class="text-muted">Tous les utilisateurs sont abonnés</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Utilisateurs Actifs</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['active']; ?></div>
                            <small class="text-muted">Tous actifs par défaut</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Politique</div>
                            <div class="h6 mb-0 font-weight-bold text-gray-800">Auto-abonnement</div>
                            <small class="text-muted">Tous les utilisateurs</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-info-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Campagnes</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['campaigns']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-envelope fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Campagnes Envoyées</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['sent_campaigns']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-paper-plane fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-2 col-md-4 mb-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">File d'attente</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800" id="queue_pending"><?php echo $stats['queue_pending']; ?></div>
                            <small class="text-muted">En attente</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Progression de la file d'attente -->
    <?php if ($stats['queue_total'] > 0): ?>
    <div class="card shadow mb-4">
        <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-tasks"></i> Progression de la file d'attente
            </h6>
            <div class="d-flex flex-wrap align-items-center">
                <button type="button" class="btn btn-sm btn-success me-2" onclick="processQueueNow()" id="btn_process_queue">
                    <i class="fas fa-play"></i> Traiter maintenant
                </button>
                <button type="button" class="btn btn-sm btn-warning me-2" onclick="resetQueue('failed')" id="btn_reset_failed" title="Remettre les échecs en attente">
                    <i class="fas fa-redo"></i> Réinitialiser les échecs
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary me-2" onclick="resetQueue('all')" id="btn_reset_all" title="Remettre toute la file en attente">
                    <i class="fas fa-sync-alt"></i> Réinitialiser toute la file
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger me-2" onclick="removeQueueDuplicates()" id="btn_remove_duplicates" title="Supprimer les doublons (même campagne + même email)">
                    <i class="fas fa-broom"></i> Supprimer les doublons
                </button>
                <button type="button" class="btn btn-sm btn-danger" onclick="clearQueue()" id="btn_clear_queue" title="Supprimer toutes les entrées de la file — en attente, envoyés, échecs : tout à zéro">
                    <i class="fas fa-trash-alt"></i> Tout remettre à zéro
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="row mb-3">
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h3 mb-0 text-warning" id="stat_pending"><?php echo $stats['queue_pending']; ?></div>
                        <small class="text-muted">En attente</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h3 mb-0 text-success" id="stat_sent"><?php echo $stats['queue_sent']; ?></div>
                        <small class="text-muted">Envoyés</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h3 mb-0 text-danger" id="stat_failed"><?php echo $stats['queue_failed']; ?></div>
                        <small class="text-muted">Échecs</small>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="text-center">
                        <div class="h3 mb-0 text-info" id="stat_progress"><?php echo $stats['queue_total'] > 0 ? round((($stats['queue_sent'] + $stats['queue_failed']) / $stats['queue_total']) * 100, 1) : 0; ?>%</div>
                        <small class="text-muted">Traités</small>
                    </div>
                </div>
            </div>
            <div class="progress" style="height: 28px;" id="queue_progress_container">
                <div class="progress-bar bg-success" role="progressbar" id="progress_bar_sent" 
                     style="width: <?php echo $stats['queue_total'] > 0 ? round(($stats['queue_sent'] / $stats['queue_total']) * 100, 1) : 0; ?>%;" 
                     title="Envoyés"><?php echo $stats['queue_sent']; ?></div>
                <div class="progress-bar bg-danger" role="progressbar" id="progress_bar_failed" 
                     style="width: <?php echo $stats['queue_total'] > 0 ? round(($stats['queue_failed'] / $stats['queue_total']) * 100, 1) : 0; ?>%;" 
                     title="Échecs"><?php echo $stats['queue_failed']; ?></div>
                <div class="progress-bar bg-warning progress-bar-striped progress-bar-animated" role="progressbar" id="progress_bar_pending" 
                     style="width: <?php echo $stats['queue_total'] > 0 ? round(($stats['queue_pending'] / $stats['queue_total']) * 100, 1) : 100; ?>%;" 
                     title="En attente"><?php echo $stats['queue_pending']; ?></div>
            </div>
            <div class="mt-2 d-flex justify-content-between align-items-center flex-wrap">
                <small class="text-muted">
                    <span class="me-2"><span class="badge bg-success">Envoyés</span></span>
                    <span class="me-2"><span class="badge bg-danger">Échecs</span></span>
                    <span><span class="badge bg-warning text-dark">En attente</span></span>
                </small>
                <small class="text-muted">
                    Total : <strong id="stat_total"><?php echo $stats['queue_total']; ?></strong> | 
                    Traités : <strong id="stat_processed_display"><?php echo $stats['queue_sent'] + $stats['queue_failed']; ?></strong> | 
                    MAJ : <span id="last_update"><?php echo date('H:i:s'); ?></span>
                </small>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Onglets -->
    <ul class="nav nav-tabs mb-4" id="newsletterTab" role="tablist">
        <li class="nav-item" role="presentation">
            <a class="nav-link active" id="subscribers-tab" data-bs-toggle="tab" href="#subscribers" role="tab" aria-controls="subscribers" aria-selected="true">
                <i class="fas fa-users"></i> Abonnés
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="campaigns-tab" data-bs-toggle="tab" href="#campaigns" role="tab" aria-controls="campaigns" aria-selected="false">
                <i class="fas fa-envelope"></i> Campagnes
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="popular-articles-tab" data-bs-toggle="tab" href="#popular-articles" role="tab" aria-controls="popular-articles" aria-selected="false">
                <i class="fas fa-star"></i> Articles Populaires
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="new-campaign-tab" data-bs-toggle="tab" href="#new-campaign" role="tab" aria-controls="new-campaign" aria-selected="false">
                <i class="fas fa-plus"></i> Nouvelle Campagne
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="paying-customers-tab" data-bs-toggle="tab" href="#paying-customers" role="tab" aria-controls="paying-customers" aria-selected="false">
                <i class="fas fa-credit-card"></i> Clients Payants
                <?php
                // Compter les utilisateurs avec paiements réussis
                try {
                    $stmt = $pdo->query("
                        SELECT COUNT(DISTINCT u.id) as count
                        FROM users u
                        INNER JOIN article_purchases ap ON u.id = ap.user_id
                        WHERE ap.status = 'completed'
                        AND u.email IS NOT NULL 
                        AND u.email != ''
                    ");
                    $payingCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'] ?? 0;
                    if ($payingCount > 0) {
                        echo '<span class="badge bg-success ms-2">' . $payingCount . '</span>';
                    }
                } catch (Exception $e) {
                    $payingCount = 0;
                }
                ?>
            </a>
        </li>
        <li class="nav-item" role="presentation">
            <a class="nav-link" id="contribution-tab" data-bs-toggle="tab" href="#contribution" role="tab" aria-controls="contribution" aria-selected="false">
                <i class="fas fa-bullhorn"></i> Communication et encouragement à la contribution
            </a>
        </li>
    </ul>
    
    <div class="tab-content" id="newsletterTabContent">
        <!-- Onglet Abonnés -->
        <div class="tab-pane fade show active" id="subscribers" role="tabpanel" aria-labelledby="subscribers-tab">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Liste des Utilisateurs (Tous Abonnés)</h6>
                    <small class="text-muted">Tous les utilisateurs de Congo Afrique sont automatiquement abonnés à la newsletter</small>
                    <div class="dropdown no-arrow">
                        <a class="dropdown-toggle" href="#" role="button" id="dropdownMenuLink" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-ellipsis-v fa-sm fa-fw text-gray-400"></i>
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--fade-in" aria-labelledby="dropdownMenuLink">
                            <div class="dropdown-header">Actions:</div>
                            <a class="dropdown-item" href="#" onclick="exportSubscribers()">Exporter (CSV)</a>
                            <a class="dropdown-item" href="#" onclick="showImportModal()">Importer</a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="subscribersTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Email</th>
                                    <th>Nom d'utilisateur</th>
                                    <th>Statut</th>
                                    <th>Date d'inscription</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($subscribers as $subscriber): ?>
                                <tr>
                                    <td><?php echo $subscriber['id']; ?></td>
                                    <td><?php echo htmlspecialchars($subscriber['email']); ?></td>
                                    <td><?php echo htmlspecialchars($subscriber['name'] ?? 'N/A'); ?></td>
                                    <td>
                                        <span class="badge badge-success">Abonné</span>
                                        <small class="text-muted d-block">Utilisateur actif</small>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($subscriber['created_at'])); ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="manage_users.php?id=<?php echo $subscriber['id']; ?>" class="btn btn-info btn-sm" title="Voir le profil">
                                                <i class="fas fa-user"></i> Profil
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Onglet Campagnes -->
        <div class="tab-pane fade" id="campaigns" role="tabpanel" aria-labelledby="campaigns-tab">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Liste des Campagnes</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered" id="campaignsTable" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Titre</th>
                                    <th>Statut</th>
                                    <th>Date de création</th>
                                    <th>Date d'envoi</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($campaigns as $campaign): ?>
                                <tr>
                                    <td><?php echo $campaign['id']; ?></td>
                                    <td><?php echo htmlspecialchars($campaign['title']); ?></td>
                                    <td>
                                        <?php if ($campaign['status'] === 'sent'): ?>
                                            <span class="badge badge-success">Envoyée</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning">Brouillon</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($campaign['created_at'])); ?></td>
                                    <td><?php echo $campaign['sent_date'] ? date('d/m/Y H:i', strtotime($campaign['sent_date'])) : '-'; ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <button type="button" class="btn btn-info btn-sm" onclick="previewCampaign(<?php echo $campaign['id']; ?>)" title="Aperçu">
                                                Aperçu
                                            </button>
                                            
                                            <?php if ($campaign['status'] !== 'sent'): ?>
                                                <button type="button" class="btn btn-warning btn-sm" onclick="testCampaign(<?php echo $campaign['id']; ?>, '<?php echo htmlspecialchars($campaign['title'], ENT_QUOTES); ?>')" title="Tester l'email">
                                                    Tester
                                                </button>
                                                <button type="button" class="btn btn-primary btn-sm" onclick="editCampaign(<?php echo $campaign['id']; ?>)" title="Modifier">
                                                    Modifier
                                                </button>
                                                <button type="button" class="btn btn-success btn-sm" onclick="showSendConfirmation(<?php echo $campaign['id']; ?>, '<?php echo htmlspecialchars($campaign['title'], ENT_QUOTES); ?>')" title="Envoyer à tous">
                                                    Envoyer
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Onglet Articles Populaires -->
        <div class="tab-pane fade" id="popular-articles" role="tabpanel" aria-labelledby="popular-articles-tab">
            <div class="row">
                <div class="col-lg-8">
                    <!-- Section d'envoi d'articles -->
                    <div class="card shadow mb-4 border-success">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0">
                                <i class="fas fa-paper-plane"></i> Envoyer des articles aux utilisateurs
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <label for="marketing_message" class="form-label">
                                    <strong>Message scientifique et marketing</strong>
                                    <small class="text-muted">(Texte professionnel pour introduire les articles)</small>
                                </label>
                                <textarea class="form-control" id="marketing_message" rows="5" placeholder="Rédigez un message scientifique et professionnel pour présenter ces articles aux lecteurs...">Bonjour,

Découvrez les articles qui captent l'attention de notre communauté scientifique. Cette sélection reflète la qualité et la pertinence des contributions qui façonnent la recherche en RDC et en Afrique.

Chacun de ces articles offre des analyses approfondies et des perspectives uniques sur les enjeux contemporains. Explorez ces publications qui témoignent de la vitalité de la recherche africaine.

Bien cordialement,
L'équipe de rédaction
Congo-Afrique</textarea>
                                <small class="text-muted">Ce message sera envoyé avec les articles sélectionnés. Style professionnel et scientifique requis.</small>
                            </div>
                            
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllPopularArticles()">
                                        Tout sélectionner
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllPopularArticles()">
                                        Tout désélectionner
                                    </button>
                                </div>
                                <div>
                                    <span class="badge bg-info" id="selected_articles_count">0 article(s) sélectionné(s)</span>
                                </div>
                            </div>
                            
                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="button" class="btn btn-warning" onclick="testSendArticles()" id="btn_test_articles">
                                    <i class="fas fa-flask"></i> Tester l'envoi
                                </button>
                                <button type="button" class="btn btn-success" onclick="sendArticlesAsync()" id="btn_send_articles">
                                    <i class="fas fa-paper-plane"></i> Envoyer aux utilisateurs
                                </button>
                            </div>
                            
                            <div id="send_progress" class="mt-3" style="display: none;">
                                <div class="progress mb-2">
                                    <div class="progress-bar progress-bar-striped progress-bar-animated" role="progressbar" id="send_progress_bar" style="width: 0%"></div>
                                </div>
                                <small class="text-muted" id="send_status">Préparation de l'envoi...</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow mb-4">
                        <div class="card-header py-3 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-chart-line"></i> Articles les Plus Populaires
                            </h6>
                            <small class="text-muted">Sélectionnez les articles à envoyer</small>
                        </div>
                        <div class="card-body">
                            <?php if (empty($popularArticles)): ?>
                                <div class="text-center py-4">
                                    <i class="fas fa-book-open fa-3x text-gray-300 mb-3"></i>
                                    <p class="text-muted">Aucun article populaire trouvé</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th width="40">
                                                    <input type="checkbox" id="select_all_checkbox" onchange="toggleAllArticles(this)">
                                                </th>
                                                <th>Titre</th>
                                                <th class="text-center">Score</th>
                                                <th class="text-center">Vues</th>
                                                <th class="text-center">Téléch.</th>
                                                <th class="text-center">Comm.</th>
                                                <th class="text-center">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($popularArticles as $article): ?>
                                                <tr>
                                                    <td>
                                                        <input type="checkbox" class="article-checkbox" value="<?php echo $article['id']; ?>" data-title="<?php echo htmlspecialchars($article['title']); ?>" data-author="<?php echo htmlspecialchars($article['author_name'] ?? ''); ?>" onchange="updateSelectedArticlesCount()">
                                                    </td>
                                                    <td>
                                                        <strong><?php echo htmlspecialchars(substr($article['title'], 0, 60)); ?></strong>
                                                        <?php if (strlen($article['title']) > 60): ?>
                                                            <span class="text-muted">...</span>
                                                        <?php endif; ?>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php echo date('d/m/Y', strtotime($article['submitted_at'])); ?>
                                                        </small>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge badge-primary"><?php echo number_format($article['popularity_score']); ?></span>
                                                    </td>
                                                    <td class="text-center"><?php echo number_format($article['views'] ?? 0); ?></td>
                                                    <td class="text-center"><?php echo number_format($article['downloads'] ?? 0); ?></td>
                                                    <td class="text-center"><?php echo number_format($article['comments'] ?? 0); ?></td>
                                                    <td class="text-center">
                                                        <a href="https://congoafrique.cd/article/<?php echo $article['id']; ?>" target="_blank" class="btn btn-sm btn-info" title="Voir l'article">
                                                            Voir
                                                        </a>
                                                    </td>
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
                                        <div class="timeline-item mb-3">
                                            <div class="d-flex align-items-start">
                                                <div class="timeline-marker bg-primary me-3"></div>
                                                <div class="flex-grow-1">
                                                    <h6 class="mb-1">
                                                        <?php echo htmlspecialchars($campaign['title']); ?>
                                                    </h6>
                                                    <p class="text-muted mb-0 small">
                                                        <i class="fas fa-calendar"></i> 
                                                        <?php echo $campaign['sent_date'] ? date('d/m/Y H:i', strtotime($campaign['sent_date'])) : date('d/m/Y H:i', strtotime($campaign['created_at'])); ?>
                                                    </p>
                                                </div>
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
                                <button type="button" class="btn btn-success" onclick="switchToTab('new-campaign-tab')">
                                    <i class="fas fa-plus"></i> Créer une nouvelle campagne
                                </button>
                                <button type="button" class="btn btn-info" onclick="exportSubscribers()">
                                    <i class="fas fa-download"></i> Exporter les abonnés (CSV)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Onglet Nouvelle Campagne -->
        <div class="tab-pane fade" id="new-campaign" role="tabpanel" aria-labelledby="new-campaign-tab">
            <!-- Création manuelle : titre + contenu avec éditeur -->
            <div class="card shadow mb-4 border-success">
                <div class="card-header py-3 bg-success text-white">
                    <h6 class="m-0 font-weight-bold">
                        <i class="fas fa-edit"></i> Ajouter une campagne manuellement
                    </h6>
                </div>
                <div class="card-body">
                    <p class="text-muted mb-3">Remplissez le titre et le contenu ci-dessous, puis enregistrez. Vous pourrez envoyer la campagne depuis l’onglet <strong>Campagnes</strong>.</p>
                    <form method="post" action="" id="form_manual_campaign">
                        <div class="form-group mb-3">
                            <label for="manual_title" class="form-label">Titre de la campagne</label>
                            <input type="text" class="form-control" id="manual_title" name="title" required placeholder="Ex. Newsletter du mois de mars">
                        </div>
                        <div class="form-group mb-3">
                            <label for="manual_image_url" class="form-label">Lien de l'image (optionnel)</label>
                            <input type="url" class="form-control" id="manual_image_url" name="campaign_image_url" placeholder="https://exemple.com/image.jpg">
                            <small class="text-muted">Collez l'URL complète de l'image. Elle sera affichée en haut de l'email.</small>
                        </div>
                        <div class="form-group mb-3">
                            <label for="manual_content" class="form-label">Contenu (mise en forme autorisée)</label>
                            <!-- Barre d'outils de l'éditeur -->
                            <div id="manual_toolbar" class="mb-2">
                                <span class="ql-formats">
                                    <select class="ql-header">
                                        <option selected></option>
                                        <option value="1"></option>
                                        <option value="2"></option>
                                        <option value="3"></option>
                                    </select>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-bold"></button>
                                    <button class="ql-italic"></button>
                                    <button class="ql-underline"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-list" value="ordered"></button>
                                    <button class="ql-list" value="bullet"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-align" value=""></button>
                                    <button class="ql-align" value="center"></button>
                                    <button class="ql-align" value="right"></button>
                                </span>
                                <span class="ql-formats">
                                    <button class="ql-link"></button>
                                    <button class="ql-clean"></button>
                                </span>
                            </div>
                            <!-- Zone d'édition riche -->
                            <div id="manual_editor" class="form-control" style="min-height: 220px; padding: 0;">
                                <!-- Le contenu sera géré par Quill -->
                            </div>
                            <!-- Champ caché pour stocker le HTML à envoyer -->
                            <textarea id="manual_content" name="content" style="display: none;"></textarea>
                            <small class="text-muted d-block mt-1">
                                Utilisez la barre d’outils pour les titres, sous-titres, gras, listes, alignement, etc.
                            </small>
                        </div>
                        <button type="submit" name="create_campaign" class="btn btn-success">
                            <i class="fas fa-save"></i> Enregistrer la campagne
                        </button>
                    </form>
                </div>
            </div>

            <div class="card shadow mb-4 border-0 overflow-hidden" style="border:2px solid #a855f7!important;box-shadow:0 12px 40px rgba(124,58,237,0.12)!important;">
                <div class="card-header border-0 text-white py-4" style="background:linear-gradient(115deg,#312e81 0%,#6d28d9 45%,#be185d 100%);">
                    <h6 class="mb-1 fw-bold"><i class="fas fa-users me-2"></i> Campagne « Auteurs &amp; contributions »</h6>
                    <small class="opacity-90 d-block">Génère un e-mail professionnel : auteurs les plus actifs, cartes par contribution, statuts, rubriques et liens vers les articles.</small>
                </div>
                <div class="card-body p-4" style="background:linear-gradient(180deg,#faf5ff 0%,#f8fafc 55%,#fff 100%);">
                    <form method="post" action="" id="form_authors_spotlight_campaign">
                        <input type="hidden" name="create_authors_spotlight_campaign" value="1">
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="spotlight_max_authors" class="form-label fw-semibold text-dark">Nombre d’auteurs</label>
                                <select name="spotlight_max_authors" id="spotlight_max_authors" class="form-select">
                                    <?php foreach ([9, 12, 15, 18, 24, 30, 40] as $n): ?>
                                        <option value="<?php echo (int) $n; ?>"<?php echo $n === 18 ? ' selected' : ''; ?>><?php echo (int) $n; ?> auteurs (tri par volume de soumissions)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="spotlight_titles_per_author" class="form-label fw-semibold text-dark">Articles mis en avant par auteur</label>
                                <select name="spotlight_titles_per_author" id="spotlight_titles_per_author" class="form-select">
                                    <?php foreach ([2, 3, 4, 5, 6] as $n): ?>
                                        <option value="<?php echo (int) $n; ?>"<?php echo $n === 4 ? ' selected' : ''; ?>><?php echo (int) $n; ?> titre(s) récent(s)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="spotlight_campaign_title" class="form-label fw-semibold text-dark">Titre de la campagne</label>
                            <input type="text" class="form-control" id="spotlight_campaign_title" name="spotlight_campaign_title" placeholder="Ex. Nos auteurs — sélection du mois (vide = titre avec date du jour)">
                        </div>
                        <div class="mb-4">
                            <label for="spotlight_intro" class="form-label fw-semibold text-dark">Texte d’introduction (optionnel)</label>
                            <textarea class="form-control" id="spotlight_intro" name="spotlight_intro" rows="3" placeholder="S’affiche après « Bonjour ». Si vide, un message d’accroche par défaut est inséré."></textarea>
                        </div>
                        <button type="submit" class="btn btn-lg text-white fw-bold px-4 rounded-pill shadow" style="background:linear-gradient(135deg,#6366f1,#c026d3);border:none;">
                            <i class="fas fa-magic me-2"></i> Générer et enregistrer la campagne
                        </button>
                        <p class="text-muted small mt-3 mb-0"><i class="fas fa-info-circle me-1"></i> La campagne est enregistrée dans la base ; utilisez l’onglet <strong>Campagnes</strong> pour un envoi test ou la diffusion aux abonnés.</p>
                    </form>
                </div>
            </div>
            
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Ou créer avec un modèle</h6>
                </div>
                <div class="card-body">
                    <form method="post" action="" id="form_template_campaign">
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <label for="campaign_template" class="form-label">
                                    <i class="fas fa-filter"></i> Modèle de campagne (optionnel)
                                </label>
                                <select class="form-select" id="campaign_template" onchange="applyCampaignTemplate(this.value)">
                                    <option value="">-- Choisir un modèle --</option>
                                    <option value="weekly_news">Nouveautés scientifiques de la semaine</option>
                                    <option value="popular_month">Articles les plus consultés ce mois</option>
                                    <option value="sustainable_dev">Focus recherche : développement durable</option>
                                    <option value="health_sciences">Découvertes en sciences de la santé</option>
                                    <option value="tech_innovation">Innovation technologique et numérique</option>
                                    <option value="economy_dev">Économie et développement</option>
                                    <option value="social_sciences">Sciences sociales et humaines</option>
                                    <option value="agriculture">Recherche agricole et sécurité alimentaire</option>
                                    <option value="education">Éducation et formation</option>
                                    <option value="call_contributions">Appel à contributions</option>
                                    <option value="new_features">Nouvelles fonctionnalités</option>
                                    <option value="video_interviews">Interviews vidéo - Vulgarisation</option>
                                </select>
                                <small class="text-muted">Sélectionnez un modèle pour pré-remplir automatiquement le titre et le contenu</small>
                            </div>
                        </div>
                        <div class="form-group mb-3" id="video_url_group" style="display: none;">
                            <label for="video_url" class="form-label">
                                <i class="fas fa-video"></i> Lien de la vidéo (YouTube, Vimeo ou autre)
                            </label>
                            <input type="url" class="form-control" id="video_url" name="video_url" placeholder="https://www.youtube.com/watch?v=... ou https://vimeo.com/...">
                            <small class="text-muted">Collez le lien de la vidéo. La photo de couverture sera générée automatiquement.</small>
                        </div>
                        <div class="form-group mb-3">
                            <label for="title">Titre de la campagne</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>
                        <div class="form-group mb-3">
                            <label for="content">Contenu de la newsletter</label>
                            <textarea class="form-control" id="content" name="content" rows="10"></textarea>
                        </div>
                        
                        <!-- Système de sélection d'articles -->
                        <div class="card border-primary mb-3">
                            <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                <h6 class="mb-0">
                                    <i class="fas fa-list"></i> Sélectionner des articles à ajouter
                                </h6>
                                <div>
                                    <button type="button" class="btn btn-sm btn-light" onclick="selectAllArticles()">
                                        <i class="fas fa-check-square"></i> Tout sélectionner
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light" onclick="deselectAllArticles()">
                                        <i class="fas fa-square"></i> Tout désélectionner
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="mb-4 p-3 rounded shadow nl-catalog-toolbar" id="nl_author_search_box">
                                    <label class="form-label fw-bold mb-2 text-white" for="nl_author_search">
                                        <i class="fas fa-user-edit"></i> Rechercher un auteur
                                    </label>
                                    <div class="nl-pill-search-wrap position-relative">
                                        <img src="https://i.postimg.cc/RFhPMsvt/index.jpg" alt="" class="nl-pill-search-thumb" width="44" height="44" loading="lazy">
                                        <input type="search" class="nl-pill-search-input" id="nl_author_search"
                                               placeholder="Auteur, titre… (2 caractères min.)" autocomplete="off">
                                        <button type="button" class="nl-pill-search-btn" onclick="nlSearchAuthorsRun()" title="Rechercher" aria-label="Rechercher">
                                            <i class="fas fa-search"></i>
                                        </button>
                                        <div id="nl_author_suggestions" class="list-group position-absolute w-100 shadow d-none nl-suggestions-popover"
                                             style="z-index: 1050; max-height: 280px; overflow-y: auto; top: calc(100% + 6px); left: 0;"></div>
                                    </div>
                                    <div class="mt-3">
                                        <span class="small text-white opacity-75 d-block mb-1">Auteurs les plus actifs</span>
                                        <div id="nl_author_suggested_chips" class="d-flex flex-wrap gap-1">
                                            <span class="small text-white opacity-75"><i class="fas fa-spinner fa-spin"></i> Chargement…</span>
                                        </div>
                                    </div>
                                    <small class="text-white opacity-75 d-block mt-2">
                                        Grille type catalogue : cochez les articles puis « Ajouter les articles sélectionnés ».
                                        <button type="button" class="btn btn-link btn-sm p-0 align-baseline text-white" onclick="filterArticles(); document.getElementById('nl_author_search').value=''; nlHideAuthorSuggestions();">Catalogue (filtres)</button>
                                    </small>
                                </div>
                                <!-- Filtres pour afficher les articles -->
                                <div class="row mb-3">
                                    <div class="col-md-3">
                                        <label for="filter_category" class="form-label">Catégorie</label>
                                        <select class="form-select" id="filter_category" onchange="filterArticles()">
                                            <option value="">Toutes les catégories</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?php echo htmlspecialchars($cat); ?>"><?php echo htmlspecialchars($cat); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="filter_year" class="form-label">Année</label>
                                        <select class="form-select" id="filter_year" onchange="filterArticles()">
                                            <option value="">Toutes les années</option>
                                            <?php foreach ($years as $year): ?>
                                                <option value="<?php echo $year; ?>"><?php echo $year; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="filter_month" class="form-label">Mois</label>
                                        <select class="form-select" id="filter_month" onchange="filterArticles()">
                                            <option value="">Tous les mois</option>
                                            <?php foreach ($months as $month): ?>
                                                <option value="<?php echo $month; ?>"><?php echo $monthNames[$month] ?? $month; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="filter_issue" class="form-label">Numéro</label>
                                        <select class="form-select" id="filter_issue" onchange="filterArticles()">
                                            <option value="">Tous les numéros</option>
                                            <?php foreach ($issues as $issue): ?>
                                                <option value="<?php echo htmlspecialchars($issue); ?>"><?php echo htmlspecialchars($issue); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                
                                <style>
                                    .nl-catalog-toolbar {
                                        background: linear-gradient(145deg, #045a36 0%, #00A859 42%, #0abf72 100%);
                                        border: 1px solid rgba(255,255,255,0.25) !important;
                                    }
                                    .nl-pill-search-wrap {
                                        display: flex;
                                        align-items: center;
                                        gap: 10px;
                                        background: rgba(255,255,255,0.98);
                                        border-radius: 999px;
                                        padding: 6px 8px 6px 12px;
                                        border: 2px solid rgba(255,255,255,0.55);
                                    }
                                    .nl-pill-search-thumb {
                                        width: 44px;
                                        height: 44px;
                                        border-radius: 50%;
                                        object-fit: cover;
                                        flex-shrink: 0;
                                        border: 2px solid #00A859;
                                    }
                                    .nl-pill-search-input {
                                        flex: 1;
                                        min-width: 0;
                                        border: 0;
                                        outline: 0;
                                        font-size: 1rem;
                                        background: transparent;
                                    }
                                    .nl-pill-search-btn {
                                        width: 44px;
                                        height: 44px;
                                        border-radius: 50%;
                                        border: 0;
                                        background: #00A859;
                                        color: #fff;
                                        flex-shrink: 0;
                                        display: flex;
                                        align-items: center;
                                        justify-content: center;
                                    }
                                    .nl-pill-search-btn:hover { background: #078d4b; color: #fff; }
                                    #nl_author_suggested_chips .btn { border-color: rgba(255,255,255,0.65); color: #fff; }
                                    #nl_author_suggested_chips .btn:hover { background: rgba(255,255,255,0.15); color: #fff; }
                                    #articles_list_container.nl-catalog-shell {
                                        max-height: 520px;
                                        overflow-y: auto;
                                        background: linear-gradient(180deg, #023b24 0%, #011f14 100%);
                                        border: 2px solid #00A859;
                                        border-radius: 14px;
                                        padding: 14px;
                                    }
                                    .nl-catalog-grid {
                                        display: grid;
                                        grid-template-columns: repeat(auto-fill, minmax(168px, 1fr));
                                        gap: 12px;
                                    }
                                    .nl-article-card {
                                        position: relative;
                                        background: #fff;
                                        border-radius: 14px;
                                        overflow: hidden;
                                        box-shadow: 0 6px 18px rgba(0,0,0,0.22);
                                        border: 1px solid rgba(0,168,89,0.25);
                                    }
                                    .nl-article-card .form-check { margin: 0; height: 100%; }
                                    .nl-article-card .nl-article-card-check {
                                        position: absolute;
                                        top: 10px;
                                        left: 10px;
                                        z-index: 3;
                                        width: 1.15rem;
                                        height: 1.15rem;
                                        margin: 0;
                                        box-shadow: 0 0 0 2px #fff;
                                    }
                                    .nl-article-card-label {
                                        cursor: pointer;
                                        display: block;
                                        margin: 0;
                                        padding: 0;
                                    }
                                    .nl-article-card-inner { padding-bottom: 10px; }
                                    .nl-article-card-img-wrap {
                                        position: relative;
                                        aspect-ratio: 1;
                                        background: #f1f3f5;
                                    }
                                    .nl-article-card-img-wrap img {
                                        width: 100%;
                                        height: 100%;
                                        object-fit: cover;
                                        display: block;
                                    }
                                    .nl-article-card-body { padding: 10px 10px 0; }
                                    .nl-article-title {
                                        font-size: 0.82rem;
                                        font-weight: 600;
                                        line-height: 1.3;
                                        color: #1a1a1a;
                                        max-height: 2.6em;
                                        overflow: hidden;
                                        display: -webkit-box;
                                        -webkit-line-clamp: 2;
                                        -webkit-box-orient: vertical;
                                        margin-bottom: 4px;
                                    }
                                    .nl-article-views {
                                        font-size: 0.72rem;
                                        color: #6c757d;
                                        margin-bottom: 2px;
                                    }
                                    .nl-article-price-row { margin-top: 4px; }
                                    .nl-article-price-primary {
                                        font-size: 1.1rem;
                                        font-weight: 800;
                                        color: #00A859;
                                        letter-spacing: 0.02em;
                                    }
                                    .nl-article-price-old {
                                        font-size: 0.75rem;
                                        color: #95a5a6;
                                        text-decoration: line-through;
                                        margin-left: 6px;
                                    }
                                    .nl-article-author-meta { font-size: 0.72rem; }
                                    .nl-catalog-banner {
                                        background: rgba(255,255,255,0.1);
                                        border: 1px solid rgba(255,255,255,0.25);
                                        color: #fff;
                                        border-radius: 10px;
                                        padding: 10px 12px;
                                        margin-bottom: 12px;
                                    }
                                </style>
                                <!-- Liste des articles avec cases à cocher -->
                                <div id="articles_list_container" class="nl-catalog-shell">
                                    <div class="text-center py-3">
                                        <i class="fas fa-spinner fa-spin"></i> Chargement des articles...
                                    </div>
                                </div>
                                
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <button type="button" class="btn btn-success" onclick="addSelectedArticles()">
                                            <i class="fas fa-plus"></i> Ajouter les articles sélectionnés
                                        </button>
                                        <button type="button" class="btn btn-secondary" onclick="clearFilters()">
                                            <i class="fas fa-times"></i> Réinitialiser les filtres
                                        </button>
                                        <small class="text-muted d-block mt-2">
                                            <span id="selected_count">0</span> article(s) sélectionné(s)
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <button type="submit" name="create_campaign" class="btn btn-primary">
                            <i class="fas fa-save"></i> Enregistrer la campagne
                        </button>
                    </form>
                </div>
            </div>
        </div>
        
        <!-- Onglet Clients Payants -->
        <div class="tab-pane fade" id="paying-customers" role="tabpanel" aria-labelledby="paying-customers-tab">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow mb-4 border-success">
                        <div class="card-header bg-success text-white">
                            <h6 class="mb-0">
                                <i class="fas fa-credit-card"></i> Envoyer un email aux clients payants
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Reconnaissance de l'engagement</strong><br>
                                Envoyez un message personnalisé aux clients qui ont effectué des paiements réussis pour reconnaître leur engagement et renforcer leur fidélité.
                            </div>
                            
                            <form method="post" action="" id="payingCustomersForm">
                                <input type="hidden" name="action" value="send_to_paying_customers">
                                
                                <div class="mb-3">
                                    <label for="paying_customers_subject" class="form-label">
                                        <strong>Sujet de l'email</strong>
                                    </label>
                                    <input type="text" class="form-control" id="paying_customers_subject" name="subject" 
                                           value="Merci pour votre confiance - Congo-Afrique" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="paying_customers_message" class="form-label">
                                        <strong>Message de reconnaissance (Template Marketing Professionnel)</strong>
                                    </label>
                                    <textarea class="form-control" id="paying_customers_message" name="message" rows="12" required>Bonjour [NOM],

Vous faites partie des acteurs essentiels qui font avancer la recherche scientifique en RDC et en Afrique.

Votre engagement envers Congo-Afrique témoigne de votre volonté d'accéder à l'excellence académique et de contribuer au développement intellectuel de notre continent. Chaque achat que vous effectuez renforce notre mission de diffusion de connaissances de qualité.

Merci de faire partie de cette communauté d'acteurs engagés qui valorisent la rigueur scientifique et l'analyse approfondie des enjeux africains.

Restez connecté(e) pour découvrir nos dernières publications et continuer à être un acteur clé de la recherche africaine.

Bien cordialement,
L'équipe de rédaction
<strong style="color: #039600;">Congo-Afrique</strong></textarea>
                                    <small class="text-muted">
                                        <i class="fas fa-lightbulb"></i> 
                                        Le template utilise [NOM] qui sera automatiquement remplacé par le nom de chaque client. 
                                        Ce message reconnaît l'engagement et renforce la relation client.
                                    </small>
                                </div>
                                
                                <!-- Section de sélection d'articles -->
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong><i class="fas fa-newspaper"></i> Articles recommandés (jusqu'à 20 articles)</strong>
                                    </label>
                                    <div class="alert alert-info mb-2">
                                        <i class="fas fa-info-circle"></i>
                                        Sélectionnez jusqu'à 20 articles les plus consultés qui seront inclus dans l'email avec le texte "Voici d'autres articles qui pourraient vous intéresser".
                                    </div>
                                    <div class="card border-primary">
                                        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                                            <span><i class="fas fa-list"></i> Articles les plus consultés</span>
                                            <div>
                                                <button type="button" class="btn btn-sm btn-light" onclick="selectTopPayingArticles()">
                                                    <i class="fas fa-check-square"></i> Sélectionner les 20 premiers
                                                </button>
                                                <button type="button" class="btn btn-sm btn-light" onclick="deselectAllPayingArticles()">
                                                    <i class="fas fa-square"></i> Tout désélectionner
                                                </button>
                                            </div>
                                        </div>
                                        <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                                            <div id="paying_articles_list">
                                                <div class="text-center py-3">
                                                    <i class="fas fa-spinner fa-spin"></i> Chargement des articles...
                                                </div>
                                            </div>
                                            <small class="text-muted d-block mt-2">
                                                <span id="selected_paying_articles_count">0</span> article(s) sélectionné(s) (maximum 20)
                                            </small>
                                    </div>
                                    </div>
                                </div>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>Sélectionner les destinataires</strong>
                                    </label>
                                    <div class="card" style="max-height: 300px; overflow-y: auto;">
                                        <div class="card-body">
                                            <div class="mb-2">
                                                <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllPayingCustomers()">
                                                    <i class="fas fa-check-square"></i> Tout sélectionner
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllPayingCustomers()">
                                                    <i class="fas fa-square"></i> Tout désélectionner
                                                </button>
                                                <span class="ms-3 text-muted">
                                                    <span id="selected_paying_count">0</span> client(s) sélectionné(s)
                                                </span>
                                            </div>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" id="select_all_paying" onchange="toggleAllPayingCustomers(this)">
                                                <label class="form-check-label fw-bold" for="select_all_paying">
                                                    Tous les clients payants (<?php echo count($payingCustomers); ?>)
                                                </label>
                                            </div>
                                            <hr class="my-2">
                                            <?php foreach ($payingCustomers as $customer): ?>
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input paying-customer-checkbox" type="checkbox" 
                                                           name="selected_customers[]" 
                                                           value="<?php echo $customer['id']; ?>" 
                                                           id="customer_<?php echo $customer['id']; ?>"
                                                           onchange="updateSelectedPayingCount()">
                                                    <label class="form-check-label" for="customer_<?php echo $customer['id']; ?>">
                                                        <strong><?php echo htmlspecialchars($customer['name'] ?? $customer['full_name'] ?? 'Utilisateur #' . $customer['id']); ?></strong>
                                                        <small class="text-muted d-block">
                                                            <?php echo htmlspecialchars($customer['email']); ?> 
                                                            • <?php echo $customer['total_purchases']; ?> achat<?php echo $customer['total_purchases'] > 1 ? 's' : ''; ?>
                                                            • <?php echo number_format($customer['total_spent'], 2, ',', ' '); ?> $ dépensé<?php echo $customer['total_spent'] > 1 ? 's' : ''; ?>
                                                        </small>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" name="send_to_paying_customers" class="btn btn-success" id="sendPayingCustomersBtn" disabled>
                                        <i class="fas fa-paper-plane"></i> Envoyer aux clients sélectionnés
                                    </button>
                                    <button type="button" class="btn btn-warning" onclick="testPayingCustomersEmail()">
                                        <i class="fas fa-flask"></i> Tester l'email
                                    </button>
                                </div>
                            </form>
                            
                            <script>
                            // Intercepter la soumission du formulaire pour ajouter les articles
                            document.getElementById('payingCustomersForm').addEventListener('submit', function(e) {
                                preparePayingArticlesSubmit();
                            });
                            </script>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-users"></i> Statistiques Clients Payants
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Total clients payants</span>
                                    <strong class="text-success"><?php echo count($payingCustomers); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Total dépensé</span>
                                    <strong class="text-success">
                                        <?php 
                                        $totalSpent = array_sum(array_column($payingCustomers, 'total_spent'));
                                        echo number_format($totalSpent, 2, ',', ' ') . ' $';
                                        ?>
                                    </strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Total achats</span>
                                    <strong class="text-primary">
                                        <?php 
                                        $totalPurchases = array_sum(array_column($payingCustomers, 'total_purchases'));
                                        echo number_format($totalPurchases, 0, ',', ' ');
                                        ?>
                                    </strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-lightbulb"></i> Conseils Marketing
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <strong>Reconnaissance personnalisée</strong> : Utilisez [NOM] pour personnaliser chaque email
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <strong>Valoriser l'engagement</strong> : Mettez en avant leur contribution à la recherche
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <strong>Renforcer la fidélité</strong> : Créez un sentiment d'appartenance à la communauté
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-success me-2"></i>
                                    <strong>Maintenir la relation</strong> : Restez en contact régulier avec vos meilleurs clients
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Onglet Communication et encouragement à la contribution -->
        <div class="tab-pane fade" id="contribution" role="tabpanel" aria-labelledby="contribution-tab">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card shadow mb-4 border-primary">
                        <div class="card-header bg-primary text-white">
                            <h6 class="mb-0">
                                <i class="fas fa-bullhorn"></i> Communication et encouragement à la contribution
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                <strong>Initiative de contribution</strong><br>
                                Envoyez un message professionnel et incitatif à la fois aux personnes ayant effectué un achat et à celles n'ayant pas encore acheté, afin de les informer de l'initiative et de les encourager à contribuer.
                            </div>
                            
                            <form method="post" action="" id="contributionForm">
                                <input type="hidden" name="action" value="send_contribution_message">
                                <input type="hidden" name="send_to_paying" id="send_to_paying_input" value="0">
                                <input type="hidden" name="send_to_non_paying" id="send_to_non_paying_input" value="0">
                                
                                <div class="mb-3">
                                    <label for="contribution_subject" class="form-label">
                                        <strong>Sujet de l'email</strong>
                                    </label>
                                    <input type="text" class="form-control" id="contribution_subject" name="subject" 
                                           value="Rejoignez notre communauté scientifique - Congo-Afrique" required>
                                </div>
                                
                                <div class="mb-3">
                                    <label for="contribution_message" class="form-label">
                                        <strong>Message d'encouragement (Template Professionnel)</strong>
                                    </label>
                                    <textarea class="form-control" id="contribution_message" name="message" rows="12" required>Bonjour [NOM],

Nous espérons que ce message vous trouve en bonne santé et que vous continuez à vous intéresser aux enjeux scientifiques et académiques qui façonnent notre continent.

Congo-Afrique est une plateforme dédiée à la diffusion de connaissances scientifiques de qualité, contribuant au développement intellectuel et à l'avancement de la recherche en RDC et en Afrique.

Nous souhaitons vous inviter à rejoindre notre communauté active de chercheurs, d'universitaires et de professionnels engagés dans la valorisation de la recherche africaine.

Votre contribution, qu'elle soit sous forme de lecture, de partage ou d'engagement avec nos contenus, participe à renforcer notre mission commune de promotion de l'excellence académique.

Ensemble, nous pouvons faire avancer la recherche scientifique et offrir des perspectives uniques sur les défis contemporains de notre continent.

Nous vous encourageons à explorer nos publications et à partager vos réflexions avec notre communauté.

Bien cordialement,
L'équipe de rédaction
<strong style="color: #039600;">Congo-Afrique</strong></textarea>
                                    <small class="text-muted">
                                        <i class="fas fa-lightbulb"></i> 
                                        Le template utilise [NOM] qui sera automatiquement remplacé par le nom de chaque destinataire. 
                                        Ce message encourage la contribution et renforce l'engagement communautaire.
                                    </small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">
                                        <strong>Sélectionner les destinataires</strong>
                                    </label>
                                    <div class="card" style="max-height: 400px; overflow-y: auto;">
                                        <div class="card-body">
                                            <div class="mb-3">
                                                <div class="form-check mb-2">
                                                    <input class="form-check-input" type="checkbox" id="select_all_contribution" onchange="toggleAllContributionRecipients(this)">
                                                    <label class="form-check-label fw-bold" for="select_all_contribution">
                                                        Sélectionner tous les destinataires
                                                    </label>
                                                </div>
                                                <hr class="my-2">
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input contribution-group-checkbox" type="checkbox" id="select_paying_contribution" onchange="updateContributionCount()">
                                                    <label class="form-check-label fw-bold text-success" for="select_paying_contribution">
                                                        <i class="fas fa-credit-card"></i> Clients ayant effectué un achat
                                                        <span class="badge bg-success ms-2" id="paying_count_badge"><?php echo count($payingCustomers); ?></span>
                                                    </label>
                                                </div>
                                                <div class="form-check mb-3">
                                                    <input class="form-check-input contribution-group-checkbox" type="checkbox" id="select_non_paying_contribution" onchange="updateContributionCount()">
                                                    <label class="form-check-label fw-bold text-info" for="select_non_paying_contribution">
                                                        <i class="fas fa-users"></i> Utilisateurs n'ayant pas encore acheté
                                                        <span class="badge bg-info ms-2" id="non_paying_count_badge"><?php echo count($nonPayingUsers); ?></span>
                                                    </label>
                                                </div>
                                            </div>
                                            <div class="alert alert-warning mb-0">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                <small>En sélectionnant un groupe, tous les membres de ce groupe recevront l'email. Vous pouvez sélectionner les deux groupes pour envoyer à tous les utilisateurs.</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="d-flex gap-2">
                                    <button type="submit" name="send_contribution_message" class="btn btn-primary" id="sendContributionBtn" disabled>
                                        <i class="fas fa-paper-plane"></i> Envoyer le message
                                    </button>
                                    <button type="button" class="btn btn-warning" onclick="testContributionEmail()">
                                        <i class="fas fa-flask"></i> Tester l'email
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-chart-bar"></i> Statistiques
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Clients payants</span>
                                    <strong class="text-success"><?php echo count($payingCustomers); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span>Utilisateurs non-payants</span>
                                    <strong class="text-info" id="non_paying_stats"><?php echo count($nonPayingUsers); ?></strong>
                                </div>
                                <div class="d-flex justify-content-between align-items-center">
                                    <span>Total destinataires</span>
                                    <strong class="text-primary" id="total_recipients_stats"><?php echo count($payingCustomers) + count($nonPayingUsers); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card shadow mb-4">
                        <div class="card-header py-3">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-lightbulb"></i> Conseils
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-primary me-2"></i>
                                    <strong>Ton professionnel</strong> : Utilisez un langage clair et respectueux
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-primary me-2"></i>
                                    <strong>Message incitatif</strong> : Encouragez l'engagement sans être intrusif
                                </li>
                                <li class="mb-2">
                                    <i class="fas fa-check-circle text-primary me-2"></i>
                                    <strong>Valeur ajoutée</strong> : Mettez en avant les bénéfices de la contribution
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-primary me-2"></i>
                                    <strong>Appel à l'action</strong> : Invitez clairement à explorer et partager
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal d'aperçu de la campagne -->
<div class="modal fade" id="previewModal" tabindex="-1" role="dialog" aria-labelledby="previewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="previewModalLabel">Aperçu de la campagne</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <iframe id="previewFrame" style="width: 100%; height: 500px; border: none;"></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fermer</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de test d'email -->
<div class="modal fade" id="testCampaignModal" tabindex="-1" role="dialog" aria-labelledby="testCampaignModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header bg-warning text-white">
                <h5 class="modal-title" id="testCampaignModalLabel">
                    <i class="fas fa-flask"></i> Tester la campagne
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle"></i>
                    <strong>Test d'email</strong><br>
                    Un email de test sera envoyé à votre adresse email d'administrateur pour vérifier le rendu avant l'envoi à tous les utilisateurs.
                </div>
                <p>Campagne : <strong id="testCampaignTitle"></strong></p>
                <p class="text-muted">L'email sera envoyé à votre adresse email enregistrée dans votre profil administrateur.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <form method="post" action="" id="testCampaignForm">
                    <input type="hidden" id="test_campaign_id" name="campaign_id" value="">
                    <button type="submit" name="test_campaign" class="btn btn-warning">
                        <i class="fas fa-flask"></i> Envoyer l'email de test
                </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Modal de confirmation d'envoi -->
<div class="modal fade" id="sendConfirmationModal" tabindex="-1" role="dialog" aria-labelledby="sendConfirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="sendConfirmationModalLabel">
                    <i class="fas fa-paper-plane"></i> Confirmer l'envoi
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Attention !</strong> Cette action est irréversible.
                </div>
                <p>Vous êtes sur le point d'envoyer la campagne <strong id="campaignTitle"></strong>.</p>
                <div class="alert alert-info mb-3">
                    <i class="fas fa-info-circle"></i> <strong>Important :</strong> Veuillez sélectionner les utilisateurs qui recevront cet email. Le bouton d'envoi sera activé une fois qu'au moins un utilisateur sera sélectionné.
                </div>
                
                <!-- Sélection des utilisateurs -->
                <div class="mb-3">
                    <label class="form-label fw-bold">
                        <i class="fas fa-users"></i> Sélectionner les destinataires
                    </label>
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllUsers()">
                            <i class="fas fa-check-square"></i> Tout sélectionner
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllUsers()">
                            <i class="fas fa-square"></i> Tout désélectionner
                        </button>
                        <span class="ms-2 text-muted">
                            <span id="selected_users_count">0</span> utilisateur(s) sélectionné(s)
                        </span>
                    </div>
                    <div id="users_selection_container" style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px;">
                        <style>#users_selection_container .form-check-label { margin-left: 0.25rem; min-height: 1.2em; display: inline-block; }</style>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="select_all_users_checkbox" onchange="toggleAllUsers(this)">
                            <label class="form-check-label fw-bold" for="select_all_users_checkbox">
                                Tous les utilisateurs (<?php echo $stats['total']; ?>)
                            </label>
                        </div>
                        <hr class="my-2">
                        <div id="users_selection_list">
                            <?php foreach ($subscribers as $subscriber): 
                                $displayName = $subscriber['name'] ?? $subscriber['email'];
                            ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input user-checkbox" type="checkbox" name="selected_users[]" value="<?php echo $subscriber['id']; ?>" id="user_<?php echo $subscriber['id']; ?>" onchange="updateSelectedUsersCount()">
                                    <label class="form-check-label" for="user_<?php echo $subscriber['id']; ?>">
                                        <span class="text-dark"><?php echo htmlspecialchars($displayName); ?></span>
                                        <small class="text-muted d-block d-sm-inline">(<?php echo htmlspecialchars($subscriber['email']); ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="row text-center mt-3">
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-primary mb-0" id="recipients_count">0</div>
                            <small class="text-muted">Destinataires</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-info mb-0" id="estimated_emails">0</div>
                            <small class="text-muted">Emails estimés</small>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="border rounded p-2">
                            <div class="h4 text-success mb-0"><?php echo $stats['sent_campaigns']; ?></div>
                            <small class="text-muted">Campagnes envoyées</small>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <form method="post" action="" id="sendCampaignForm">
                    <input type="hidden" id="campaign_id" name="campaign_id" value="">
                    <div id="selected_users_inputs"></div>
                    <button type="submit" name="send_campaign" class="btn btn-success" id="btn_send_campaign" disabled>
                        <i class="fas fa-paper-plane"></i> Envoyer aux utilisateurs sélectionnés
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Overlay progression envoi direct (1-10 emails) -->
<div id="sendProgressOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center" style="background: rgba(0,0,0,0.6); z-index: 1060;">
    <div class="bg-white rounded shadow-lg p-4 mx-3" style="max-width: 420px;">
        <h6 class="mb-3"><i class="fas fa-paper-plane text-success"></i> Envoi en cours</h6>
        <div class="progress mb-2" style="height: 22px;">
            <div id="sendDirectProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-success" role="progressbar" style="width: 0%;">0%</div>
        </div>
        <p id="sendDirectProgressText" class="mb-0 small text-muted">0 / 0 email(s)</p>
        <p id="sendDirectProgressResult" class="mb-0 mt-2 small d-none"></p>
        <button type="button" class="btn btn-sm btn-secondary mt-3 d-none" id="sendDirectProgressClose">Fermer</button>
    </div>
</div>

<!-- Overlay progression "Traiter maintenant" (file d'attente) -->
<div id="queueProgressOverlay" class="position-fixed top-0 start-0 w-100 h-100 d-none d-flex flex-column align-items-center justify-content-center" style="background: rgba(0,0,0,0.6); z-index: 1060;">
    <div class="bg-white rounded shadow-lg p-4 mx-3" style="max-width: 420px;">
        <h6 class="mb-3"><i class="fas fa-tasks text-primary"></i> Traitement de la file</h6>
        <div class="progress mb-2" style="height: 22px;">
            <div id="queueProgressBar" class="progress-bar progress-bar-striped progress-bar-animated bg-primary" role="progressbar" style="width: 0%;">0%</div>
        </div>
        <p id="queueProgressText" class="mb-0 small text-muted">Envoi des emails en cours...</p>
        <button type="button" class="btn btn-sm btn-secondary mt-3 d-none" id="queueProgressClose">Fermer</button>
    </div>
</div>

<!-- Modal de confirmation d'envoi d'articles avec sélection d'utilisateurs -->
<div class="modal fade" id="sendArticlesConfirmationModal" tabindex="-1" role="dialog" aria-labelledby="sendArticlesConfirmationModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title" id="sendArticlesConfirmationModalLabel">
                    <i class="fas fa-paper-plane"></i> Confirmer l'envoi des articles
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i>
                    <strong>Attention !</strong> Cette action est irréversible.
                </div>
                <p>Vous êtes sur le point d'envoyer les articles sélectionnés.</p>
                
                <!-- Sélection des utilisateurs -->
                <div class="mb-3" id="articles_users_selection">
                    <label class="form-label fw-bold">
                        <i class="fas fa-users"></i> Sélectionner les destinataires
                    </label>
                    <div class="mb-2">
                        <button type="button" class="btn btn-sm btn-outline-primary" onclick="selectAllArticlesUsers()">
                            <i class="fas fa-check-square"></i> Tout sélectionner
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-secondary" onclick="deselectAllArticlesUsers()">
                            <i class="fas fa-square"></i> Tout désélectionner
                        </button>
                        <span class="ms-2 text-muted">
                            <span id="selected_articles_users_count">0</span> utilisateur(s) sélectionné(s)
                        </span>
                    </div>
                    <div style="max-height: 300px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 4px; padding: 10px;">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" id="select_all_articles_users_checkbox" onchange="toggleAllArticlesUsers(this)">
                            <label class="form-check-label fw-bold" for="select_all_articles_users_checkbox">
                                Tous les utilisateurs (<?php echo $stats['total']; ?>)
                            </label>
                        </div>
                        <hr class="my-2">
                        <div>
                            <?php foreach ($subscribers as $subscriber): ?>
                                <div class="form-check mb-2">
                                    <input class="form-check-input user-checkbox" type="checkbox" value="<?php echo $subscriber['id']; ?>" id="articles_user_<?php echo $subscriber['id']; ?>" onchange="updateSelectedArticlesUsersCount()">
                                    <label class="form-check-label" for="articles_user_<?php echo $subscriber['id']; ?>">
                                        <?php echo htmlspecialchars($subscriber['name'] ?? $subscriber['email']); ?>
                                        <small class="text-muted">(<?php echo htmlspecialchars($subscriber['email']); ?>)</small>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <input type="hidden" id="articles_to_send" value="">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="button" class="btn btn-success" onclick="confirmSendArticles()">
                    <i class="fas fa-paper-plane"></i> Envoyer aux utilisateurs sélectionnés
                </button>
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

.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.border-left-success {
    border-left: 0.25rem solid #1cc88a !important;
}

.border-left-info {
    border-left: 0.25rem solid #36b9cc !important;
}

.border-left-warning {
    border-left: 0.25rem solid #f6c23e !important;
}
</style>

<!-- Quill.js pour l'éditeur de campagne manuelle -->
<link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
<script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>

<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/5/tinymce.min.js" referrerpolicy="origin"></script>
<script>
    // Initialiser TinyMCE pour la zone de texte principale (campagnes avec modèle)
    tinymce.init({
        selector: '#content',
        height: 500,
        verify_html: false,
        extended_valid_elements: 'table[class|style|border|cellpadding|cellspacing|width|role|bgcolor|align],tbody,thead,tfoot,tr[class|style],td[class|style|width|valign|bgcolor|align|padding|height|colspan|rowspan|border|cellspacing|cellpadding],th[class|style],img[src|alt|width|height|style|border],a[href|target|rel|style]',
        plugins: [
            'advlist autolink lists link image charmap print preview anchor',
            'searchreplace visualblocks code fullscreen',
            'insertdatetime media table paste code help wordcount'
        ],
        toolbar: 'undo redo | formatselect | bold italic backcolor | \
                alignleft aligncenter alignright alignjustify | \
                bullist numlist outdent indent | removeformat | help'
    });
    
    // Fonction pour prévisualiser une campagne
    function previewCampaign(id) {
        // Vous pouvez créer un endpoint spécifique pour prévisualiser une campagne
        document.getElementById('previewFrame').src = 'preview_campaign.php?id=' + id;
        const modal = new bootstrap.Modal(document.getElementById('previewModal'));
        modal.show();
    }
    
    // Fonction pour modifier une campagne (redirection vers une page d'édition)
    function editCampaign(id) {
        window.location.href = 'edit_campaign.php?id=' + id;
    }
    
    // Fonction pour tester une campagne (envoi à l'admin)
    function testCampaign(id, title) {
        document.getElementById('test_campaign_id').value = id;
        document.getElementById('testCampaignTitle').textContent = title;
        const modal = new bootstrap.Modal(document.getElementById('testCampaignModal'));
        modal.show();
    }
    
    // Fonction pour afficher la confirmation d'envoi
    function showSendConfirmation(id, title) {
        document.getElementById('campaign_id').value = id;
        document.getElementById('campaignTitle').textContent = title;
        
        // Réinitialiser les sélections (modal campagne uniquement)
        const confModal = document.getElementById('sendConfirmationModal');
        if (confModal) {
            confModal.querySelectorAll('.user-checkbox').forEach(cb => { cb.checked = false; });
            const selectAllCb = confModal.querySelector('#select_all_users_checkbox');
            if (selectAllCb) selectAllCb.checked = false;
        }
        updateSelectedUsersCount();
        
        const modal = new bootstrap.Modal(document.getElementById('sendConfirmationModal'));
        modal.show();
    }
    
    // Fonction pour sélectionner tous les utilisateurs (modal campagne)
    function selectAllUsers() {
        const confModal = document.getElementById('sendConfirmationModal');
        if (confModal) {
            confModal.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = true);
            const selectAllCb = confModal.querySelector('#select_all_users_checkbox');
            if (selectAllCb) selectAllCb.checked = true;
        }
        updateSelectedUsersCount();
    }
    
    // Fonction pour désélectionner tous les utilisateurs (modal campagne)
    function deselectAllUsers() {
        const confModal = document.getElementById('sendConfirmationModal');
        if (confModal) {
            confModal.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = false);
            const selectAllCb = confModal.querySelector('#select_all_users_checkbox');
            if (selectAllCb) selectAllCb.checked = false;
        }
        updateSelectedUsersCount();
    }
    
    // Fonction pour basculer la sélection de tous les utilisateurs (modal campagne)
    function toggleAllUsers(checkbox) {
        const isChecked = checkbox.checked;
        const confModal = document.getElementById('sendConfirmationModal');
        if (confModal) confModal.querySelectorAll('.user-checkbox').forEach(cb => cb.checked = isChecked);
        updateSelectedUsersCount();
    }
    
    // Fonctions pour la sélection des utilisateurs dans les articles
    function selectAllArticlesUsers() {
        document.querySelectorAll('#articles_users_selection .user-checkbox').forEach(cb => cb.checked = true);
        document.getElementById('select_all_articles_users_checkbox').checked = true;
        updateSelectedArticlesUsersCount();
    }
    
    function deselectAllArticlesUsers() {
        document.querySelectorAll('#articles_users_selection .user-checkbox').forEach(cb => cb.checked = false);
        document.getElementById('select_all_articles_users_checkbox').checked = false;
        updateSelectedArticlesUsersCount();
    }
    
    function toggleAllArticlesUsers(checkbox) {
        const isChecked = checkbox.checked;
        document.querySelectorAll('#articles_users_selection .user-checkbox').forEach(cb => cb.checked = isChecked);
        updateSelectedArticlesUsersCount();
    }
    
    function updateSelectedArticlesUsersCount() {
        const checkboxes = document.querySelectorAll('#articles_users_selection .user-checkbox:checked');
        const count = checkboxes.length;
        const countElement = document.getElementById('selected_articles_users_count');
        if (countElement) countElement.textContent = count;
    }
    
    // Fonction pour mettre à jour le compteur d'utilisateurs sélectionnés
    function updateSelectedUsersCount() {
        const checkboxes = document.querySelectorAll('.user-checkbox:checked');
        const count = checkboxes.length;
        const countElement = document.getElementById('selected_users_count');
        const recipientsElement = document.getElementById('recipients_count');
        const estimatedElement = document.getElementById('estimated_emails');
        const sendButton = document.getElementById('btn_send_campaign');
        const form = document.getElementById('sendCampaignForm');
        const inputsContainer = document.getElementById('selected_users_inputs');
        
        if (countElement) countElement.textContent = count;
        if (recipientsElement) recipientsElement.textContent = count;
        if (estimatedElement) estimatedElement.textContent = '~' + Math.ceil(count * 0.9);
        
        // Activer/désactiver le bouton d'envoi
        if (sendButton) {
            sendButton.disabled = count === 0;
        }
        
        // Mettre à jour les inputs cachés pour le formulaire
        if (inputsContainer && form) {
            inputsContainer.innerHTML = '';
            checkboxes.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_users[]';
                input.value = cb.value;
                inputsContainer.appendChild(input);
            });
        }
    }
    
    // Interception envoi campagne : si 1 à 10 destinataires, envoi avec barre de progression
    const sendCampaignForm = document.getElementById('sendCampaignForm');
    if (sendCampaignForm) {
        sendCampaignForm.addEventListener('submit', function(e) {
            const checkboxes = document.querySelectorAll('#sendConfirmationModal .user-checkbox:checked');
            const count = checkboxes.length;
            const campaignId = document.getElementById('campaign_id') && document.getElementById('campaign_id').value;
            if (count >= 1 && count <= 10 && campaignId) {
                e.preventDefault();
                const overlay = document.getElementById('sendProgressOverlay');
                const progressBar = document.getElementById('sendDirectProgressBar');
                const progressText = document.getElementById('sendDirectProgressText');
                const resultEl = document.getElementById('sendDirectProgressResult');
                const closeBtn = document.getElementById('sendDirectProgressClose');
                if (overlay) overlay.classList.remove('d-none');
                if (progressBar) { progressBar.style.width = '0%'; progressBar.textContent = '0%'; }
                if (progressText) progressText.textContent = '0 / ' + count + ' email(s)';
                if (resultEl) { resultEl.classList.add('d-none'); resultEl.textContent = ''; }
                if (closeBtn) closeBtn.classList.add('d-none');
                const formData = new FormData();
                formData.append('ajax', 'send_direct_with_progress');
                formData.append('campaign_id', campaignId);
                const ids = Array.from(checkboxes).map(cb => cb.value);
                formData.append('selected_users', JSON.stringify(ids));
                fetch('newsletter.php', { method: 'POST', body: formData })
                    .then(response => {
                        if (!response.body) throw new Error('Stream non disponible');
                        const reader = response.body.getReader();
                        const decoder = new TextDecoder();
                        let buffer = '';
                        function processLine(line) {
                            line = line.trim();
                            if (!line) return;
                            if (line.startsWith('PROGRESS:')) {
                                const parts = line.slice(9).split('|');
                                const cur = parseInt(parts[0], 10), tot = parseInt(parts[1], 10), sent = parseInt(parts[2], 10), fail = parseInt(parts[3], 10);
                                const pct = tot ? Math.round((cur / tot) * 100) : 0;
                                if (progressBar) { progressBar.style.width = pct + '%'; progressBar.textContent = pct + '%'; }
                                if (progressText) progressText.textContent = cur + ' / ' + tot + ' — Envoyés: ' + sent + (fail ? ', Échecs: ' + fail : '');
                            } else if (line.startsWith('DONE:')) {
                                const parts = line.slice(5).split('|');
                                const sent = parseInt(parts[0], 10), fail = parseInt(parts[1], 10);
                                const emails = (parts[2] || '').trim();
                                if (progressBar) { progressBar.style.width = '100%'; progressBar.textContent = '100%'; }
                                if (resultEl) {
                                    resultEl.classList.remove('d-none');
                                    let html = '<span class="text-success">' + sent + ' envoyé(s)</span>' + (fail ? ' <span class="text-danger">' + fail + ' échec(s)</span>' : '');
                                    if (emails) html += '<br><small class="text-muted">Envoyé à: ' + emails.replace(/,/g, ', ') + '</small>';
                                    html += '<br><small class="text-warning">Si vous ne voyez pas l\'email, vérifiez le dossier <strong>Courrier indésirable / Spam</strong>.</small>';
                                    resultEl.innerHTML = html;
                                }
                                if (closeBtn) { closeBtn.classList.remove('d-none'); closeBtn.onclick = function() { overlay.classList.add('d-none'); var m = document.getElementById('sendConfirmationModal'); if (m && bootstrap.Modal.getInstance(m)) bootstrap.Modal.getInstance(m).hide(); if (typeof refreshQueueStats === 'function') refreshQueueStats(); }; }
                            }
                        }
                        function read() {
                            return reader.read().then(({ value, done }) => {
                                if (value) buffer += decoder.decode(value, { stream: true });
                                const lines = buffer.split('\n');
                                buffer = lines.pop() || '';
                                lines.forEach(processLine);
                                if (done && buffer.trim()) processLine(buffer);
                                if (done) return;
                                return read();
                            });
                        }
                        return read();
                    })
                    .catch(err => {
                        if (progressText) progressText.textContent = 'Erreur: ' + err.message;
                        if (closeBtn) { closeBtn.classList.remove('d-none'); closeBtn.onclick = function() { overlay.classList.add('d-none'); }; }
                    });
            }
        });
    }
    
    // Fonction pour changer d'onglet
    function switchToTab(tabId) {
        const tabElement = document.getElementById(tabId);
        if (tabElement) {
            const tab = new bootstrap.Tab(tabElement);
            tab.show();
        }
    }
    
    // Fonction pour appliquer un modèle de campagne
    function applyCampaignTemplate(templateType) {
        if (!templateType) return;
        
        const templates = {
            'weekly_news': {
                title: 'Nouveautés scientifiques de la semaine',
                category: '',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Cette semaine encore, nous sommes ravis de partager avec vous les dernières publications scientifiques qui enrichissent notre plateforme. Ces articles témoignent de la vitalité de la recherche africaine et offrent des perspectives uniques sur les enjeux contemporains de notre continent.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Nous avons sélectionné pour vous des contributions qui méritent votre attention. Chacune d\'elles apporte un éclairage précieux et participe à l\'avancement des connaissances dans leur domaine respectif.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'popular_month': {
                title: 'Articles les plus consultés ce mois',
                category: '',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Découvrez les articles qui captent l\'attention de notre communauté scientifique. Cette sélection reflète la qualité et la pertinence des contributions qui façonnent la recherche en RDC et en Afrique.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Chacun de ces articles offre des analyses approfondies et des perspectives uniques sur les enjeux contemporains. Explorez ces publications qui témoignent de la vitalité de la recherche africaine.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'sustainable_dev': {
                title: 'Focus recherche : développement durable',
                category: 'Développement durable',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Face aux défis environnementaux et climatiques qui marquent notre époque, la recherche sur le développement durable prend une dimension cruciale pour l\'avenir de l\'Afrique. Cette semaine, nous vous proposons une sélection d\'articles qui explorent ces enjeux fondamentaux sous différents angles.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Ces publications vous permettront de découvrir comment les chercheurs africains abordent les questions de préservation de l\'environnement, d\'adaptation au changement climatique et de développement économique responsable. Des politiques publiques aux innovations locales, ces travaux offrent des pistes concrètes pour construire un avenir plus durable.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'health_sciences': {
                title: 'Découvertes en sciences de la santé',
                category: 'Santé',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">La santé est au cœur des préoccupations de nos sociétés africaines. Cette semaine, nous mettons à l\'honneur des recherches récentes qui apportent des éclairages précieux sur les enjeux sanitaires de notre continent. Ces travaux témoignent de l\'excellence et de l\'innovation des chercheurs africains dans le domaine médical.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Que vous soyez professionnel de santé, chercheur ou simplement intéressé par ces questions, vous trouverez dans cette sélection des analyses approfondies sur des sujets variés : nouvelles approches thérapeutiques, politiques de santé publique, épidémiologie, ou encore innovations médicales adaptées aux contextes africains. Ces publications contribuent directement à améliorer la qualité des soins et la santé des populations.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'tech_innovation': {
                title: 'Innovation technologique et numérique',
                category: 'Technologie',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">L\'Afrique est en pleine révolution numérique. Des solutions innovantes émergent chaque jour, transformant la façon dont nous vivons, travaillons et interagissons. Cette semaine, nous vous proposons une sélection d\'articles qui explorent ces mutations technologiques et leur impact sur le développement de notre continent.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Découvrez comment les innovations numériques révolutionnent des secteurs clés comme l\'éducation, la santé, l\'agriculture ou la finance. Ces articles analysent à la fois les opportunités extraordinaires qu\'offre le numérique et les défis à relever pour garantir une transformation inclusive et bénéfique pour tous. Une lecture essentielle pour comprendre l\'Afrique de demain.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'economy_dev': {
                title: 'Économie et développement',
                category: 'Économie',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">L\'économie africaine connaît des transformations profondes. Entre croissance prometteuse et défis structurels, comprendre ces dynamiques est essentiel pour tous ceux qui s\'intéressent au développement du continent. Cette semaine, nous vous proposons des analyses économiques qui décryptent ces enjeux complexes.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Ces articles vous offrent des clés de lecture sur les politiques économiques, les stratégies de développement, l\'intégration régionale ou encore les flux d\'investissements. Que vous soyez économiste, décideur, entrepreneur ou simplement curieux, vous trouverez ici des analyses qui éclairent les opportunités et les défis de l\'Afrique économique contemporaine.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'social_sciences': {
                title: 'Sciences sociales et humaines',
                category: 'Sciences sociales',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Les sociétés africaines sont en constante évolution. Pour mieux comprendre ces transformations, les sciences sociales et humaines offrent des outils d\'analyse précieux. Cette semaine, nous vous invitons à explorer des recherches qui décryptent les réalités sociales, culturelles et politiques de notre continent.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Ces articles vous emmènent au cœur des dynamiques sociales africaines : identités en mouvement, transformations culturelles, enjeux politiques contemporains, mémoire collective, ou encore relations communautaires. Des analyses profondes qui révèlent la complexité et la richesse des sociétés africaines, essentielles pour comprendre les défis et les opportunités d\'aujourd\'hui.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'agriculture': {
                title: 'Recherche agricole et sécurité alimentaire',
                category: 'Agriculture',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Nourrir l\'Afrique de demain est l\'un des défis majeurs de notre siècle. Face à la croissance démographique et aux changements climatiques, l\'agriculture africaine doit se réinventer. Cette semaine, découvrez des recherches qui explorent les voies d\'une agriculture plus productive, durable et résiliente.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Ces articles vous présentent des innovations agricoles prometteuses, des stratégies de gestion des ressources naturelles, ou encore des politiques qui favorisent la sécurité alimentaire. Des solutions concrètes élaborées par des chercheurs africains pour transformer l\'agriculture et garantir la souveraineté alimentaire du continent. Une lecture incontournable pour tous ceux qui s\'intéressent à l\'avenir alimentaire de l\'Afrique.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'education': {
                title: 'Éducation et formation',
                category: 'Éducation',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">L\'éducation est le socle du développement. Former les générations futures, adapter les systèmes éducatifs aux enjeux contemporains, garantir l\'accès à une éducation de qualité pour tous : voilà les défis que relèvent les chercheurs africains. Cette semaine, nous vous proposons des analyses qui éclairent ces enjeux cruciaux.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Ces articles explorent les innovations pédagogiques, les réformes curriculaires, la formation des enseignants, ou encore l\'intégration du numérique dans l\'éducation. Des réflexions approfondies qui proposent des pistes concrètes pour transformer l\'éducation africaine et préparer les jeunes aux défis de demain. Une source d\'inspiration pour tous les acteurs du secteur éducatif.</p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'call_contributions': {
                title: 'Appel à contributions',
                category: '',
                content: '<div style="font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; line-height: 1.6; color: #000000;"><p style="margin-bottom: 16px; font-size: 16px;">Bonjour,</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Vous avez mené une recherche qui mérite d\'être partagée ? Vous souhaitez contribuer à l\'avancement des connaissances scientifiques en Afrique ? <strong>Congo-Afrique</strong> vous offre une plateforme de diffusion pour vos travaux.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Notre revue, reconnue et indexée dans les principales bases internationales, publie des recherches dans les domaines de l\'économie, de la politique, du droit, de la vie sociale et de la culture. En publiant avec nous, vous rejoignez une communauté scientifique engagée et participez à une tradition d\'excellence académique établie depuis plus de 60 ans.</p><p style="margin-bottom: 16px; font-size: 16px; line-height: 1.8;">Votre contribution enrichira le débat scientifique et participera au développement de la recherche en RDC et en Afrique. Prêt à partager vos découvertes ? Rendez-vous sur notre plateforme : <a href="https://congoafrique.cd" style="color: #039600; text-decoration: underline;">https://congoafrique.cd</a></p><p style="margin-top: 24px; margin-bottom: 8px; font-size: 16px;">Bien cordialement,</p><p style="margin-bottom: 4px; font-size: 16px;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600;">Congo-Afrique</span></p></div>'
            },
            'new_features': {
                title: 'Nouvelles fonctionnalités - Congo-Afrique',
                category: '',
                content: '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"><meta http-equiv="X-UA-Compatible" content="IE=edge"><title>Nouvelles fonctionnalités - Congo-Afrique</title><style type="text/css">@media only screen and (min-width: 601px) {.desktop-container {max-width: 1200px !important; width: 100% !important;}.hero-section {height: 70vh !important; min-height: 600px !important; max-height: 800px !important;}.content-section {padding: 60px 80px !important;}.content-title {font-size: 32px !important; line-height: 1.3 !important; margin-bottom: 20px !important;}.content-text {font-size: 18px !important; line-height: 1.8 !important; margin-bottom: 30px !important;}.cta-button {padding: 18px 45px !important; font-size: 16px !important; border-radius: 8px !important;}.signature-section {padding: 40px 80px !important;}.signature-text {font-size: 15px !important;}.footer-section {padding: 30px 80px !important; font-size: 13px !important;}}@media only screen and (max-width: 600px) {.desktop-container {width: 100% !important; padding: 0 !important; margin: 0 !important;}.hero-section {height: 100vh !important; min-height: 85vh !important; padding: 0 !important; margin: 0 !important;}.hero-section img {width: 100% !important; height: 100% !important; object-fit: cover !important; display: block !important; margin: 0 !important; padding: 0 !important;}.content-section {padding: 0 !important; margin: 0 !important;}.content-title {font-size: 26px !important; line-height: 1.4 !important; margin: 0 0 12px 0 !important;}.content-text {font-size: 17px !important; line-height: 1.6 !important; margin: 0 0 18px 0 !important;}.cta-button {padding: 16px 24px !important; font-size: 16px !important; width: 100% !important; display: block !important; text-align: center !important; box-sizing: border-box !important; margin: 0 !important;}.signature-section {padding: 0 !important; margin: 0 !important;}.signature-text {font-size: 15px !important; margin: 0 !important;}.footer-section {padding: 0 !important; margin: 0 !important; font-size: 13px !important;}.text-overlay {padding: 0 !important; margin: 0 !important;}.text-overlay p {font-size: 15px !important; margin: 0 !important;}body, table, td {padding: 0 !important; margin: 0 !important;}td.hero-section, td.content-section, td.signature-section, td.footer-section {padding: 0 !important; margin: 0 !important;}table, tr {margin: 0 !important;}}</style></head><body style="margin: 0; padding: 0; background-color: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, \'Helvetica Neue\', Arial, sans-serif; -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale;"><table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color: #ffffff;"><tr><td align="center" style="padding: 0;"><table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" class="desktop-container" style="max-width: 1200px; width: 100%; background-color: #ffffff; margin: 0 auto;"><tr><td class="hero-section" style="position: relative; width: 100%; height: 70vh; min-height: 600px; max-height: 800px; padding: 0; margin: 0; display: block; background-color: #000000;"><img src="https://i.postimg.cc/d3Xj5QMZ/Design-sans-titre.gif" alt="Nouvelles fonctionnalités Congo-Afrique" style="width: 100%; height: 100%; object-fit: cover; display: block; margin: 0; padding: 0;" /></td></tr><tr><td class="content-section" style="padding: 60px 80px; background-color: #ffffff; text-align: center;"><h2 class="content-title" style="color: #1a1a1a; font-size: 32px; font-weight: 700; line-height: 1.3; margin: 0 0 20px 0; letter-spacing: -0.5px;">Bonjour,</h2><p class="content-text" style="color: #4a4a4a; font-size: 18px; line-height: 1.8; margin: 0 0 30px 0; max-width: 700px; margin-left: auto; margin-right: auto;">Vous pouvez rechercher un article par mot clé. Explorez notre vaste collection d\'articles scientifiques et trouvez exactement ce que vous cherchez.</p><div style="margin: 40px 0; text-align: center;"><a href="https://congoafrique.cd/recherche" class="cta-button" style="display: inline-block; text-decoration: none; background: linear-gradient(135deg, #039600 0%, #027a00 100%); color: #ffffff; padding: 18px 45px; font-size: 16px; font-weight: 600; border-radius: 8px; box-shadow: 0 4px 15px rgba(3, 150, 0, 0.3); transition: all 0.3s ease; letter-spacing: 0.3px;">Rechercher un article</a></div></td></tr><tr><td class="signature-section" style="padding: 40px 80px; background-color: #f8f9fa; border-top: 1px solid #e9ecef; text-align: center;"><p class="signature-text" style="color: #1a1a1a; font-size: 15px; line-height: 1.6; margin: 0 0 8px 0;">Bien cordialement,</p><p class="signature-text" style="color: #1a1a1a; font-size: 15px; line-height: 1.6; margin: 0;"><strong>L\'équipe de rédaction</strong><br><span style="color: #039600; font-weight: 600; font-size: 16px;">Congo-Afrique</span></p></td></tr><tr><td class="footer-section" style="background-color: #ffffff; padding: 30px 80px; text-align: center; border-top: 1px solid #e9ecef;"><p style="margin: 0; font-size: 13px; color: #6c757d; line-height: 1.6;">© 2025 Congo-Afrique. Tous droits réservés.</p><p style="margin: 10px 0 0 0; font-size: 12px; color: #adb5bd;"><a href="https://congoafrique.cd" style="color: #039600; text-decoration: none;">congoafrique.cd</a></p></td></tr></table></td></tr></table></body></html>'
            },
            'video_interviews': {
                title: 'Interviews vidéo - Vulgarisation scientifique',
                category: 'Vulgarisation',
                content: '<!DOCTYPE html><html lang="fr"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"><meta http-equiv="X-UA-Compatible" content="IE=edge"><title>Interviews vidéo - Congo-Afrique</title><style type="text/css">body,table,td,p,a,h1,h2{margin:0;padding:0;border:0;}body{background-color:#f5f5f5;font-family:-apple-system,BlinkMacSystemFont,\'Segoe UI\',Roboto,\'Helvetica Neue\',Arial,sans-serif;-webkit-font-smoothing:antialiased;-moz-osx-font-smoothing:grayscale;}img{border:0;display:block;outline:none;text-decoration:none;-ms-interpolation-mode:bicubic;}@media only screen and (min-width:601px){.desktop-container{max-width:800px!important;width:100%!important;}.text-section{padding:40px 30px 30px 30px!important;}.video-container{margin:0!important;padding:0!important;}.video-title{font-size:24px!important;margin-bottom:15px!important;}.video-description{font-size:15px!important;line-height:1.7!important;margin-bottom:0!important;}.play-button{width:100px!important;height:100px!important;}.signature-section{padding:30px!important;}.footer-section{padding:25px 30px!important;}}@media only screen and (max-width:600px){.desktop-container{width:100%!important;margin:0!important;padding:0!important;}.text-section{padding:25px 18px 20px 18px!important;}.video-container{margin:0!important;padding:0!important;border-radius:0!important;}.video-title{font-size:21px!important;margin-bottom:12px!important;}.video-description{font-size:16px!important;line-height:1.6!important;margin-bottom:0!important;}.play-button{width:80px!important;height:80px!important;}.signature-section{padding:25px 18px!important;}.footer-section{padding:22px 18px!important;}}</style></head><body style="margin:0;padding:0;background-color:#f5f5f5;"><table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" style="background-color:#f5f5f5;margin:0;padding:15px 0;"><tr><td align="center" style="padding:0;margin:0;"><table role="presentation" cellspacing="0" cellpadding="0" border="0" width="100%" class="desktop-container" style="max-width:800px;width:100%;background-color:#ffffff;margin:0 auto;border-radius:6px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);"><tr><td class="text-section" style="padding:40px 30px 30px 30px;background-color:#ffffff;text-align:center;"><h2 class="video-title" style="color:#1a1a1a;font-size:24px;font-weight:700;line-height:1.3;margin:0 0 15px 0;">Interview avec nos contributeurs</h2><p class="video-description" style="color:#4a4a4a;font-size:15px;line-height:1.7;margin:0;max-width:650px;margin-left:auto;margin-right:auto;">Découvrez les interviews vidéo de nos grands contributeurs qui partagent leurs expériences, analyses et contributions pour rendre les contenus scientifiques accessibles au grand public.</p></td></tr><tr><td class="video-container" style="padding:0;margin:0;background-color:#000000;line-height:0;"><a href="VIDEO_URL_PLACEHOLDER" style="display:block;text-decoration:none;position:relative;line-height:0;"><img src="VIDEO_THUMBNAIL_PLACEHOLDER" alt="Interview Congo-Afrique" width="100%" style="width:100%;height:auto;display:block;margin:0;padding:0;border:0;line-height:0;"/><div style="position:absolute;top:0;left:0;width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:linear-gradient(to bottom,rgba(0,0,0,0.05),rgba(0,0,0,0.25));"><div class="play-button" style="width:100px;height:100px;background-color:rgba(255,255,255,0.95);border-radius:50%;display:flex;align-items:center;justify-content:center;box-shadow:0 10px 30px rgba(0,0,0,0.3);"><svg width="42" height="42" viewBox="0 0 24 24" fill="#039600" style="margin-left:4px;"><path d="M8 5v14l11-7z"/></svg></div></div></a></td></tr><tr><td style="padding:25px 30px 30px 30px;background-color:#ffffff;text-align:center;"><p style="color:#666666;font-size:13px;margin:0;line-height:1.6;">Cliquez sur l\'image pour regarder l\'interview complète</p></td></tr><tr><td class="signature-section" style="padding:30px;background-color:#f8f9fa;border-top:1px solid #e9ecef;text-align:center;"><p style="color:#1a1a1a;font-size:14px;line-height:1.6;margin:0 0 6px 0;">Bien cordialement,</p><p style="color:#1a1a1a;font-size:14px;line-height:1.6;margin:0;"><strong>L\'équipe de rédaction</strong><br><span style="color:#039600;font-weight:600;font-size:15px;">Congo-Afrique</span></p></td></tr><tr><td class="footer-section" style="background-color:#ffffff;padding:25px 30px;text-align:center;border-top:1px solid #e9ecef;"><p style="margin:0;font-size:12px;color:#6c757d;line-height:1.6;">© 2026 Congo-Afrique. Tous droits réservés.</p><p style="margin:8px 0 0 0;font-size:11px;color:#adb5bd;"><a href="https://congoafrique.cd" style="color:#039600;text-decoration:none;">congoafrique.cd</a></p></td></tr></table></td></tr></table></body></html>'
            }
        };
        
        const template = templates[templateType];
        if (template) {
            document.getElementById('title').value = template.title;
            
            // Afficher/masquer le champ vidéo selon le template
            const videoUrlGroup = document.getElementById('video_url_group');
            const videoUrlInput = document.getElementById('video_url');
            if (templateType === 'video_interviews') {
                videoUrlGroup.style.display = 'block';
                videoUrlInput.value = '';
                // Ajouter un listener pour générer la thumbnail automatiquement
                videoUrlInput.oninput = function() {
                    updateVideoThumbnail(this.value);
                };
            } else {
                videoUrlGroup.style.display = 'none';
                videoUrlInput.value = '';
            }
            
            // Si TinyMCE est initialisé, utiliser son API, sinon utiliser directement
            if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
                tinymce.get('content').setContent(template.content);
            } else {
                document.getElementById('content').value = template.content;
            }
            
            // Filtrer automatiquement les articles par catégorie si une catégorie est associée au template
            if (template.category && document.getElementById('filter_category')) {
                const categorySelect = document.getElementById('filter_category');
                // Chercher l'option correspondante (insensible à la casse)
                const options = categorySelect.options;
                let found = false;
                for (let i = 0; i < options.length; i++) {
                    if (options[i].text.toLowerCase() === template.category.toLowerCase() || 
                        options[i].value.toLowerCase() === template.category.toLowerCase()) {
                        categorySelect.value = options[i].value;
                        found = true;
                        break;
                    }
                }
                // Si pas de correspondance exacte, essayer une correspondance partielle
                if (!found) {
                    for (let i = 0; i < options.length; i++) {
                        if (options[i].text.toLowerCase().includes(template.category.toLowerCase()) ||
                            template.category.toLowerCase().includes(options[i].text.toLowerCase())) {
                            categorySelect.value = options[i].value;
                            found = true;
                            break;
                        }
                    }
                }
                // Déclencher le filtrage automatique
                if (found && typeof filterArticles === 'function') {
                    filterArticles();
                }
            }
            
            showNotification('success', 'Modèle de campagne appliqué avec succès !' + (template.category ? ' Les articles de la catégorie "' + template.category + '" ont été filtrés automatiquement.' : ''));
        }
    }
    
    // Fonction pour extraire l'ID vidéo et générer la thumbnail
    function updateVideoThumbnail(videoUrl) {
        if (!videoUrl || videoUrl.trim() === '') {
            return;
        }
        
        let videoId = '';
        let thumbnailUrl = '';
        let embedUrl = '';
        
        // Détecter YouTube
        const youtubeRegex = /(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/;
        const youtubeMatch = videoUrl.match(youtubeRegex);
        
        if (youtubeMatch) {
            videoId = youtubeMatch[1];
            thumbnailUrl = 'https://img.youtube.com/vi/' + videoId + '/maxresdefault.jpg';
            embedUrl = 'https://www.youtube.com/watch?v=' + videoId;
        } else {
            // Détecter Vimeo
            const vimeoRegex = /(?:vimeo\.com\/)(\d+)/;
            const vimeoMatch = videoUrl.match(vimeoRegex);
            
            if (vimeoMatch) {
                videoId = vimeoMatch[1];
                // Pour Vimeo, utiliser vumbnail.com pour obtenir la thumbnail
                thumbnailUrl = 'https://vumbnail.com/' + videoId + '.jpg';
                embedUrl = 'https://vimeo.com/' + videoId;
            } else {
                // Si ce n'est ni YouTube ni Vimeo, utiliser l'URL telle quelle
                thumbnailUrl = '';
                embedUrl = videoUrl;
            }
        }
        
        // Mettre à jour le contenu avec la thumbnail et le lien
        let content = '';
        if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
            content = tinymce.get('content').getContent();
        } else {
            content = document.getElementById('content').value;
        }
        
        // Remplacer les placeholders
        content = content.replace(/VIDEO_URL_PLACEHOLDER/g, embedUrl);
        if (thumbnailUrl) {
            content = content.replace(/VIDEO_THUMBNAIL_PLACEHOLDER/g, thumbnailUrl);
        } else {
            // Si pas de thumbnail, utiliser une image par défaut
            content = content.replace(/VIDEO_THUMBNAIL_PLACEHOLDER/g, 'https://via.placeholder.com/1280x720/039600/ffffff?text=Interview+Congo-Afrique');
        }
        
        // Mettre à jour le contenu
        if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
            tinymce.get('content').setContent(content);
        } else {
            document.getElementById('content').value = content;
        }
    }
    
    function nlEscapeHtml(str) {
        if (str == null || str === '') return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function nlEscapeAttr(str) {
        if (str == null || str === '') return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    var NL_CATALOG_FALLBACK_IMG = 'https://i.postimg.cc/RFhPMsvt/index.jpg';
    var NL_CATALOG_STRIKETHROUGH_REF_PRICE = '3 USD';

    /**
     * HTML compatible messagerie (tables + styles inline) pour un article dans le corps de la newsletter.
     */
    function nlBuildArticleEmailBlockHtml(opts) {
        opts = opts || {};
        const title = opts.title || '';
        const author = opts.author || '';
        const articleLink = opts.articleLink || 'https://congoafrique.cd/';
        const cover = opts.cover || NL_CATALOG_FALLBACK_IMG;
        const viewsStr = opts.viewsStr || '0';
        const price = opts.price || '2 USD';
        const refPrice = opts.refPrice || NL_CATALOG_STRIKETHROUGH_REF_PRICE;
        let h = '';
        h += '<table role="presentation" class="nl-sp-card" cellpadding="0" cellspacing="0" border="0" width="100%" style="max-width:340px;width:100%;margin:0 auto 22px auto;border-collapse:separate;border-spacing:0;background:#ffffff;border-radius:18px;overflow:hidden;border:1px solid #bbf7d0;box-shadow:0 10px 36px rgba(5,80,48,0.14);">';
        h += '<tr><td style="padding:10px 10px 0;background:#ecfdf5;line-height:0;">';
        h += '<img src="' + nlEscapeAttr(cover) + '" alt="" width="320" style="display:block;width:100%;max-width:320px;height:auto;max-height:220px;object-fit:cover;border:0;margin:0;border-radius:14px 14px 0 0;background:#f1f5f9;">';
        h += '</td></tr>';
        h += '<tr><td style="padding:16px 16px 18px;font-family:\'Segoe UI\',Roboto,Arial,Helvetica,sans-serif;background:linear-gradient(180deg,#ffffff 0%,#f7fef9 100%);">';
        h += '<p style="margin:0 0 10px 0;font-size:16px;line-height:1.35;color:#022c22;font-weight:800;"><a href="' + nlEscapeAttr(articleLink) + '" style="color:#022c22;text-decoration:none;">' + nlEscapeHtml(title) + '</a></p>';
        if (author) {
            h += '<p style="margin:0 0 10px 0;font-size:12px;color:#475569;">Par <span style="color:#0f766e;font-weight:600;">' + nlEscapeHtml(author) + '</span></p>';
        }
        h += '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%" style="margin:0 0 12px 0;"><tr><td style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:10px;padding:8px 12px;">';
        h += '<span style="font-size:12px;color:#64748b;">Consultations</span> <strong style="font-size:15px;color:#047857;">' + nlEscapeHtml(viewsStr) + '</strong>';
        h += '</td></tr></table>';
        h += '<p style="margin:0 0 6px 0;"><span style="font-size:26px;font-weight:900;color:#00A859;">' + nlEscapeHtml(price) + '</span> ';
        h += '<span style="font-size:13px;color:#94a3b8;text-decoration:line-through;">' + nlEscapeHtml(refPrice) + '</span></p>';
        h += '<p style="margin:0 0 14px 0;font-size:11px;color:#94a3b8;">Accès numérique · Paiement sécurisé</p>';
        h += '<table role="presentation" cellpadding="0" cellspacing="0" border="0" width="100%"><tr><td align="center" bgcolor="#00A859" style="background-color:#00A859;border-radius:999px;">';
        h += '<a href="' + nlEscapeAttr(articleLink) + '" target="_blank" rel="noopener" style="display:block;padding:14px 20px;font-size:15px;font-weight:800;color:#ffffff;text-decoration:none;text-align:center;">Acheter · Lire l\'article</a>';
        h += '</td></tr></table>';
        h += '</td></tr></table>';
        return h;
    }

    function nlFormatViewsFr(n) {
        const v = parseInt(n, 10);
        return (isNaN(v) ? 0 : v).toLocaleString('fr-FR');
    }

    function nlAuthorCatalogBanner(dispName, count) {
        return ''
            + '<div class="nl-catalog-banner d-flex flex-wrap justify-content-between align-items-center gap-2">'
            + '<span><strong>Publications :</strong> ' + nlEscapeHtml(dispName) + ' <span class="badge bg-light text-dark">' + count + '</span></span>'
            + '<button type="button" class="btn btn-sm btn-light" onclick="filterArticles(); var x=document.getElementById(\'nl_author_search\'); if(x) x.value=\'\';"><i class="fas fa-list"></i> Catalogue</button>'
            + '</div>';
    }

    function nlBuildArticleCatalogGridHtml(articles, bannerHtml) {
        bannerHtml = bannerHtml || '';
        if (!articles || articles.length === 0) {
            return bannerHtml + '<div class="alert text-center mb-0 border-0" style="background:rgba(255,255,255,.12);color:#fff;">Aucun article à afficher.</div>';
        }
        let html = bannerHtml + '<div class="nl-catalog-grid">';
        articles.forEach(function (article) {
            const id = String(article.id);
            const cover = article.cover_url || NL_CATALOG_FALLBACK_IMG;
            const price = article.price_label || '2 USD';
            const viewsStr = nlFormatViewsFr(article.views);
            const articleLink = 'https://congoafrique.cd/article/' + encodeURIComponent(id);
            let dateLine = '';
            if (article.citation_publication_date) {
                dateLine = new Date(article.citation_publication_date).toLocaleDateString('fr-FR');
            } else if (article.submitted_at) {
                dateLine = new Date(article.submitted_at).toLocaleDateString('fr-FR');
            }
            const badges = [];
            if (article.category) {
                badges.push('<span class="badge bg-secondary" style="font-size:0.65rem;">' + nlEscapeHtml(article.category) + '</span>');
            }
            if (article.status && String(article.status) !== 'published') {
                badges.push('<span class="badge bg-warning text-dark" style="font-size:0.65rem;">' + nlEscapeHtml(String(article.status)) + '</span>');
            }
            html += '<div class="nl-article-card" data-article-id="' + nlEscapeHtml(id) + '">';
            html += '<div class="form-check">';
            html += '<input class="form-check-input nl-article-card-check" type="checkbox" value="' + nlEscapeHtml(id) + '" id="article_' + nlEscapeHtml(id) + '" onchange="updateSelectedCount()"'
                + ' data-cover-url="' + nlEscapeAttr(cover) + '"'
                + ' data-views="' + nlEscapeAttr(viewsStr) + '"'
                + ' data-price="' + nlEscapeAttr(price) + '"'
                + ' data-ref-price="' + nlEscapeAttr(NL_CATALOG_STRIKETHROUGH_REF_PRICE) + '">';
            html += '<label class="form-check-label nl-article-card-label w-100" for="article_' + nlEscapeHtml(id) + '">';
            html += '<div class="nl-article-card-inner">';
            html += '<div class="nl-article-card-img-wrap">';
            html += '<img src="' + nlEscapeHtml(cover) + '" alt="" loading="lazy" onerror="this.onerror=null;this.src=\'' + NL_CATALOG_FALLBACK_IMG + '\'">';
            html += '</div>';
            html += '<div class="nl-article-card-body">';
            html += '<div class="nl-article-title">' + nlEscapeHtml(article.title || '') + '</div>';
            html += '<div class="nl-article-views"><i class="fas fa-eye me-1"></i>' + nlEscapeHtml(viewsStr) + ' vues</div>';
            if (dateLine) {
                html += '<div class="nl-article-views"><i class="fas fa-calendar me-1"></i>' + nlEscapeHtml(dateLine) + '</div>';
            }
            html += '<div class="nl-article-price-row">';
            html += '<span class="nl-article-price-primary">' + nlEscapeHtml(price) + '</span>';
            html += '<span class="nl-article-price-old">' + nlEscapeHtml(NL_CATALOG_STRIKETHROUGH_REF_PRICE) + '</span>';
            html += '</div>';
            if (article.author_name) {
                html += '<div class="text-muted nl-article-author-meta mt-1">Par ' + nlEscapeHtml(article.author_name) + '</div>';
            }
            if (badges.length) {
                html += '<div class="mt-1">' + badges.join(' ') + '</div>';
            }
            html += '<div class="px-0 pt-2 mt-1">';
            html += '<a href="' + articleLink + '" target="_blank" rel="noopener" class="btn btn-sm w-100 text-white fw-semibold" style="background:#00A859;font-size:0.72rem;border-radius:8px;border:none;">';
            html += '<i class="fas fa-shopping-cart me-1"></i>Acheter / Voir</a>';
            html += '</div>';
            html += '</div></div></label></div></div>';
        });
        html += '</div>';
        return html;
    }

    function nlHideAuthorSuggestions() {
        const el = document.getElementById('nl_author_suggestions');
        if (el) {
            el.classList.add('d-none');
            el.innerHTML = '';
        }
    }

    let nlAuthorSearchTimer = null;
    function nlSearchAuthorsDebounced() {
        clearTimeout(nlAuthorSearchTimer);
        nlAuthorSearchTimer = setTimeout(nlSearchAuthorsRun, 280);
    }

    function nlSearchAuthorsRun() {
        const input = document.getElementById('nl_author_search');
        const box = document.getElementById('nl_author_suggestions');
        if (!input || !box) return;
        const q = input.value.trim();
        if (q.length < 2) {
            nlHideAuthorSuggestions();
            return;
        }
        fetch('newsletter.php?ajax=search_newsletter_authors&q=' + encodeURIComponent(q))
            .then(r => r.json())
            .then(data => {
                if (!data.success || !data.authors || data.authors.length === 0) {
                    box.innerHTML = '<span class="list-group-item text-muted small">Aucun auteur trouvé.</span>';
                    box.classList.remove('d-none');
                    return;
                }
                box.textContent = '';
                data.authors.forEach(function (row) {
                    const name = row.name || '';
                    if (!name) return;
                    const c = row.contributions != null ? row.contributions : '';
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'list-group-item list-group-item-action py-2 d-flex justify-content-between align-items-center';
                    const spanName = document.createElement('span');
                    spanName.textContent = name;
                    const spanC = document.createElement('span');
                    spanC.className = 'badge rounded-pill';
                    spanC.style.background = '#00A859';
                    spanC.style.color = '#fff';
                    spanC.textContent = String(c);
                    btn.appendChild(spanName);
                    btn.appendChild(spanC);
                    btn.addEventListener('click', function () {
                        loadNlAuthorPublications(name);
                        nlHideAuthorSuggestions();
                        input.value = name;
                    });
                    box.appendChild(btn);
                });
                box.classList.remove('d-none');
            })
            .catch(function () {
                box.innerHTML = '<span class="list-group-item text-danger small">Erreur réseau.</span>';
                box.classList.remove('d-none');
            });
    }

    function loadNlAuthorPublications(authorName) {
        const container = document.getElementById('articles_list_container');
        if (!container) return;
        container.innerHTML = '<div class="text-center py-4" style="color:#fff;"><i class="fas fa-spinner fa-spin fa-2x"></i><div class="small mt-2 opacity-75">Chargement des publications…</div></div>';
        fetch('newsletter.php?ajax=author_publications_for_newsletter&author=' + encodeURIComponent(authorName))
            .then(r => r.json())
            .then(function (data) {
                if (!data.success || !data.articles || data.articles.length === 0) {
                    container.innerHTML = '<div class="alert text-center mb-0 border-0" style="background:rgba(255,255,255,.12);color:#fff;">Aucune publication pour cet auteur.</div>';
                    updateSelectedCount();
                    return;
                }
                const dispName = data.author || authorName;
                const banner = nlAuthorCatalogBanner(dispName, data.articles.length);
                container.innerHTML = nlBuildArticleCatalogGridHtml(data.articles, banner);
                updateSelectedCount();
            })
            .catch(function () {
                container.innerHTML = '<div class="alert alert-danger text-center">Erreur lors du chargement.</div>';
            });
    }

    function nlLoadSuggestedAuthorsChips() {
        const wrap = document.getElementById('nl_author_suggested_chips');
        if (!wrap) return;
        fetch('newsletter.php?ajax=suggested_newsletter_authors')
            .then(r => r.json())
            .then(function (data) {
                if (!data.success || !data.authors || data.authors.length === 0) {
                    wrap.innerHTML = '<span class="small text-white opacity-75">Aucune suggestion disponible.</span>';
                    return;
                }
                wrap.textContent = '';
                data.authors.forEach(function (row) {
                    const name = row.name || '';
                    if (!name) return;
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'btn btn-sm rounded-pill';
                    btn.style.border = '1px solid rgba(255,255,255,0.65)';
                    btn.style.color = '#fff';
                    btn.style.background = 'transparent';
                    btn.title = 'Voir les publications';
                    btn.textContent = name;
                    btn.addEventListener('click', function () {
                        const searchInp = document.getElementById('nl_author_search');
                        if (searchInp) searchInp.value = name;
                        loadNlAuthorPublications(name);
                    });
                    wrap.appendChild(btn);
                });
            })
            .catch(function () {
                wrap.innerHTML = '<span class="small text-white opacity-75">Impossible de charger les suggestions.</span>';
            });
    }

    document.addEventListener('DOMContentLoaded', function () {
        const inp = document.getElementById('nl_author_search');
        const sug = document.getElementById('nl_author_suggestions');
        if (inp) {
            inp.addEventListener('input', nlSearchAuthorsDebounced);
            inp.addEventListener('focus', function () {
                if (inp.value.trim().length >= 2) nlSearchAuthorsRun();
            });
            inp.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') nlHideAuthorSuggestions();
            });
        }
        document.addEventListener('click', function (e) {
            if (!sug || !inp) return;
            if (e.target === inp || sug.contains(e.target) || (inp.parentElement && inp.parentElement.contains(e.target))) return;
            const box = document.getElementById('nl_author_search_box');
            if (box && box.contains(e.target) && e.target.closest('#nl_author_suggestions')) return;
            if (!e.target.closest('#nl_author_search_box')) nlHideAuthorSuggestions();
        });
        nlLoadSuggestedAuthorsChips();
    });

    // Fonction pour charger et afficher les articles avec filtres
    function filterArticles() {
        const category = document.getElementById('filter_category').value;
        const year = document.getElementById('filter_year').value;
        const month = document.getElementById('filter_month').value;
        const issue = document.getElementById('filter_issue').value;
        
        // Construire les paramètres de recherche
        const params = new URLSearchParams();
        if (category) params.append('category', category);
        if (year) params.append('year', year);
        if (month) params.append('month', month);
        if (issue) params.append('issue', issue);
        params.append('ajax', 'get_filtered_articles');
        
        const container = document.getElementById('articles_list_container');
        if (!container) return;
        
        container.innerHTML = '<div class="text-center py-4" style="color:#fff;"><i class="fas fa-spinner fa-spin fa-2x"></i><div class="small mt-2 opacity-75">Chargement…</div></div>';
        
        // Faire la requête AJAX
        fetch('newsletter.php?' + params.toString())
            .then(response => response.json())
            .then(data => {
                if (data.success && data.articles && data.articles.length > 0) {
                    container.innerHTML = nlBuildArticleCatalogGridHtml(data.articles, '');
                    updateSelectedCount();
                } else {
                    container.innerHTML = '<div class="alert text-center border-0 mb-0" style="background:rgba(255,255,255,.12);color:#fff;">Aucun article trouvé avec ces critères de recherche.</div>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                container.innerHTML = '<div class="alert text-center border-0 mb-0" style="background:rgba(220,53,69,.25);color:#fff;">Erreur lors du chargement des articles. Veuillez réessayer.</div>';
            });
    }
    
    // Fonction pour ajouter les articles sélectionnés
    function addSelectedArticles() {
        const checkboxes = document.querySelectorAll('#articles_list_container input[type="checkbox"]:checked');
        if (checkboxes.length === 0) {
            showNotification('warning', 'Veuillez sélectionner au moins un article');
            return;
        }
        
        const contentTextarea = document.getElementById('content');
        if (!contentTextarea) {
            showNotification('danger', 'Erreur : champ de contenu introuvable');
            return;
        }
        
        let articlesHTML = '';
        
        checkboxes.forEach(checkbox => {
            const articleId = checkbox.value;
            const card = checkbox.closest('.nl-article-card, .list-group-item');
            if (!card) return;
            const label = card.querySelector('label');
            if (!label) return;
            let title = '';
            const titleEl = label.querySelector('.nl-article-title');
            if (titleEl) {
                title = titleEl.textContent.trim();
            } else {
                const s = label.querySelector('strong');
                if (s) title = s.textContent.trim();
            }
            let author = '';
            const authEl = label.querySelector('.nl-article-author-meta');
            if (authEl) {
                author = authEl.textContent.replace(/^Par\s+/i, '').trim();
            } else {
                const authorMatch = label.textContent.match(/Par (.+?)(?:\n|$)/);
                author = authorMatch ? authorMatch[1].trim() : '';
            }
            
            const articleLink = 'https://congoafrique.cd/article/' + encodeURIComponent(articleId);
            let cover = checkbox.getAttribute('data-cover-url');
            if (!cover && label) {
                const im = label.querySelector('img');
                cover = im ? (im.getAttribute('src') || '') : '';
            }
            if (!cover) {
                cover = NL_CATALOG_FALLBACK_IMG;
            }
            let viewsStr = checkbox.getAttribute('data-views');
            if (!viewsStr && label) {
                const ve = label.querySelector('.nl-article-views');
                if (ve && ve.textContent.indexOf('vues') !== -1) {
                    viewsStr = ve.textContent.replace(/[^\d\s]/g, '').replace(/\s+/g, ' ').trim();
                }
            }
            if (!viewsStr) {
                viewsStr = '0';
            }
            let price = checkbox.getAttribute('data-price') || '2 USD';
            let refPrice = checkbox.getAttribute('data-ref-price') || NL_CATALOG_STRIKETHROUGH_REF_PRICE;

            articlesHTML += nlBuildArticleEmailBlockHtml({
                title: title,
                author: author,
                articleLink: articleLink,
                cover: cover,
                viewsStr: viewsStr,
                price: price,
                refPrice: refPrice
            });
        });
        
        // Si TinyMCE est initialisé, utiliser son API
        if (typeof tinymce !== 'undefined' && tinymce.get('content')) {
            const currentContent = tinymce.get('content').getContent();
            tinymce.get('content').setContent(currentContent + articlesHTML);
        } else {
            const currentContent = contentTextarea.value;
            contentTextarea.value = currentContent + articlesHTML;
        }
        
        showNotification('success', checkboxes.length + ' article(s) ajouté(s) à la campagne');
        
        // Décocher les articles ajoutés
        checkboxes.forEach(checkbox => checkbox.checked = false);
        updateSelectedCount();
    }
    
    // Fonction pour mettre à jour le compteur d'articles sélectionnés
    function updateSelectedCount() {
        const checkboxes = document.querySelectorAll('#articles_list_container input[type="checkbox"]:checked');
        const countElement = document.getElementById('selected_count');
        if (countElement) {
            countElement.textContent = checkboxes.length;
        }
    }
    
    // Fonction pour sélectionner tous les articles
    function selectAllArticles() {
        const checkboxes = document.querySelectorAll('#articles_list_container input[type="checkbox"]');
        checkboxes.forEach(checkbox => checkbox.checked = true);
        updateSelectedCount();
    }
    
    // Fonction pour désélectionner tous les articles
    function deselectAllArticles() {
        const checkboxes = document.querySelectorAll('#articles_list_container input[type="checkbox"]');
        checkboxes.forEach(checkbox => checkbox.checked = false);
        updateSelectedCount();
    }
    
    // Fonction pour réinitialiser les filtres
    function clearFilters() {
        document.getElementById('filter_category').value = '';
        document.getElementById('filter_year').value = '';
        document.getElementById('filter_month').value = '';
        document.getElementById('filter_issue').value = '';
        const nlIn = document.getElementById('nl_author_search');
        if (nlIn) nlIn.value = '';
        if (typeof nlHideAuthorSuggestions === 'function') nlHideAuthorSuggestions();
        filterArticles(); // Recharger tous les articles
    }
    
    // Fonction pour mettre à jour le compteur d'articles sélectionnés dans l'onglet Articles Populaires
    function updateSelectedArticlesCount() {
        const checkboxes = document.querySelectorAll('.article-checkbox:checked');
        const countElement = document.getElementById('selected_articles_count');
        if (countElement) {
            countElement.textContent = checkboxes.length + ' article(s) sélectionné(s)';
        }
    }
    
    // Fonction pour sélectionner tous les articles populaires
    function selectAllPopularArticles() {
        const checkboxes = document.querySelectorAll('.article-checkbox');
        checkboxes.forEach(checkbox => checkbox.checked = true);
        updateSelectedArticlesCount();
        const selectAllCheckbox = document.getElementById('select_all_checkbox');
        if (selectAllCheckbox) selectAllCheckbox.checked = true;
    }
    
    // Fonction pour désélectionner tous les articles populaires
    function deselectAllPopularArticles() {
        const checkboxes = document.querySelectorAll('.article-checkbox');
        checkboxes.forEach(checkbox => checkbox.checked = false);
        updateSelectedArticlesCount();
        const selectAllCheckbox = document.getElementById('select_all_checkbox');
        if (selectAllCheckbox) selectAllCheckbox.checked = false;
    }
    
    // Fonction pour basculer la sélection de tous les articles
    function toggleAllArticles(checkbox) {
        const checkboxes = document.querySelectorAll('.article-checkbox');
        checkboxes.forEach(cb => cb.checked = checkbox.checked);
        updateSelectedArticlesCount();
    }
    
    // Fonction pour tester l'envoi d'articles (envoi à l'admin)
    function testSendArticles() {
        const checkboxes = document.querySelectorAll('.article-checkbox:checked');
        const marketingMessage = document.getElementById('marketing_message').value.trim();
        
        if (checkboxes.length === 0) {
            showNotification('warning', 'Veuillez sélectionner au moins un article');
            return;
        }
        
        const articleIds = Array.from(checkboxes).map(cb => parseInt(cb.value));
        
        const btn = document.getElementById('btn_test_articles');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
        btn.disabled = true;
        
        const formData = new FormData();
        formData.append('ajax', 'test_send_articles');
        formData.append('article_ids', JSON.stringify(articleIds));
        formData.append('marketing_message', marketingMessage);
        
        fetch('newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showNotification('success', data.message);
            } else {
                showNotification('danger', data.message || 'Erreur lors de l\'envoi du test');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('danger', 'Erreur lors de l\'envoi du test');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
    
    // Fonction pour envoyer les articles de manière asynchrone
    function sendArticlesAsync() {
        const checkboxes = document.querySelectorAll('.article-checkbox:checked');
        const marketingMessage = document.getElementById('marketing_message').value.trim();
        
        if (checkboxes.length === 0) {
            showNotification('warning', 'Veuillez sélectionner au moins un article');
            return;
        }
        
        // Afficher la modal de sélection des utilisateurs
        showSendArticlesConfirmation();
    }
    
    // Fonction pour afficher la confirmation d'envoi d'articles avec sélection d'utilisateurs
    function showSendArticlesConfirmation() {
        const checkboxes = document.querySelectorAll('.article-checkbox:checked');
        const articleIds = Array.from(checkboxes).map(cb => parseInt(cb.value));
        
        // Stocker les IDs des articles dans un champ caché
        document.getElementById('articles_to_send').value = JSON.stringify(articleIds);
        
        // Réinitialiser les sélections d'utilisateurs
        document.querySelectorAll('#articles_users_selection .user-checkbox').forEach(cb => {
            cb.checked = false;
        });
        document.getElementById('select_all_articles_users_checkbox').checked = false;
        updateSelectedArticlesUsersCount();
        
        // Afficher la modal
        const modal = new bootstrap.Modal(document.getElementById('sendArticlesConfirmationModal'));
        modal.show();
    }
    
    // Fonction pour confirmer l'envoi des articles aux utilisateurs sélectionnés
    function confirmSendArticles() {
        const checkboxes = document.querySelectorAll('#articles_users_selection .user-checkbox:checked');
        const articleIds = JSON.parse(document.getElementById('articles_to_send').value);
        const marketingMessage = document.getElementById('marketing_message').value.trim();
        
        if (checkboxes.length === 0) {
            showNotification('warning', 'Veuillez sélectionner au moins un utilisateur');
            return;
        }
        
        const selectedUserIds = Array.from(checkboxes).map(cb => parseInt(cb.value));
        
        const btn = document.getElementById('btn_send_articles');
        const progressDiv = document.getElementById('send_progress');
        const progressBar = document.getElementById('send_progress_bar');
        const statusText = document.getElementById('send_status');
        
        // Fermer la modal
        const modal = bootstrap.Modal.getInstance(document.getElementById('sendArticlesConfirmationModal'));
        if (modal) modal.hide();
        
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Envoi en cours...';
        btn.disabled = true;
        progressDiv.style.display = 'block';
        progressBar.style.width = '10%';
        statusText.textContent = 'Démarrage de l\'envoi...';
        
        const formData = new FormData();
        formData.append('ajax', 'send_articles_async');
        formData.append('article_ids', JSON.stringify(articleIds));
        formData.append('marketing_message', marketingMessage);
        formData.append('selected_users', JSON.stringify(selectedUserIds));
        formData.append('selected_users', JSON.stringify(selectedUserIds));
        
        fetch('newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                progressBar.style.width = '30%';
                statusText.textContent = 'Envoi démarré pour ' + data.total_users + ' utilisateurs...';
                
                // Surveiller la progression
                monitorSendProgress(data.campaign_id, data.total_users);
                
                showNotification('success', 'Envoi démarré avec succès. Le traitement se fait en arrière-plan.');
            } else {
                progressDiv.style.display = 'none';
                showNotification('danger', data.message || 'Erreur lors du démarrage de l\'envoi');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            progressDiv.style.display = 'none';
            showNotification('danger', 'Erreur lors du démarrage de l\'envoi');
        })
        .finally(() => {
            btn.innerHTML = originalText;
            btn.disabled = false;
        });
    }
    
    // Fonction pour surveiller la progression de l'envoi
    function monitorSendProgress(campaignId, totalUsers) {
        let attempts = 0;
        const maxAttempts = 60; // Surveiller pendant 5 minutes maximum
        
        const checkProgress = setInterval(function() {
            attempts++;
            
            fetch('newsletter.php?ajax=get_send_progress&campaign_id=' + campaignId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const progress = Math.min(100, Math.round((data.sent / totalUsers) * 100));
                        const progressBar = document.getElementById('send_progress_bar');
                        const statusText = document.getElementById('send_status');
                        
                        if (progressBar) progressBar.style.width = progress + '%';
                        if (statusText) {
                            statusText.textContent = data.sent + ' / ' + totalUsers + ' emails envoyés';
                        }
                        
                        if (data.sent >= totalUsers || data.status === 'completed') {
                            clearInterval(checkProgress);
                            if (statusText) statusText.textContent = 'Envoi terminé : ' + data.sent + ' emails envoyés avec succès';
                            showNotification('success', 'Envoi terminé : ' + data.sent + ' emails envoyés');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error checking progress:', error);
                });
            
            if (attempts >= maxAttempts) {
                clearInterval(checkProgress);
                const statusText = document.getElementById('send_status');
                if (statusText) statusText.textContent = 'Surveillance terminée. L\'envoi continue en arrière-plan.';
            }
        }, 5000); // Vérifier toutes les 5 secondes
    }
    
    // Fonction pour ajouter un article à la newsletter
    function addArticleToNewsletter(articleId, articleTitle) {
        const contentTextarea = document.getElementById('content');
        if (!contentTextarea) {
            // Activer l'onglet nouvelle campagne d'abord
            switchToTab('new-campaign-tab');
            setTimeout(() => {
                addArticleToNewsletter(articleId, articleTitle);
            }, 300);
            return;
        }
        
        const articleLink = 'https://congoafrique.cd/article/' + articleId;
        const articleHTML = '\n\n<div style="margin: 20px 0; padding: 15px; border-left: 4px solid #4e73df; background: #f8f9fa;">\n    <h3 style="color: #4e73df; margin-top: 0;">' + articleTitle + '</h3>\n    <p><a href="' + articleLink + '" style="color: #4e73df; text-decoration: none; font-weight: bold;">Lire l\'article →</a></p>\n</div>';
        
        const currentContent = contentTextarea.value;
        contentTextarea.value = currentContent + articleHTML;
        
        // Activer l'onglet nouvelle campagne
        switchToTab('new-campaign-tab');
        contentTextarea.focus();
        
        // Scroll vers le textarea
        contentTextarea.scrollIntoView({ behavior: 'smooth', block: 'center' });
        
        // Afficher une notification
        showNotification('success', 'Article ajouté à la newsletter !');
    }
    
    // Fonction pour afficher une notification
    function showNotification(type, message) {
        const alertDiv = document.createElement('div');
        alertDiv.className = 'alert alert-' + type + ' alert-dismissible fade show position-fixed';
        alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alertDiv.innerHTML = '<i class="fas fa-' + (type === 'success' ? 'check-circle' : 'exclamation-triangle') + '"></i> ' + message + '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        document.body.appendChild(alertDiv);
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
    }
    
    // Fonction pour désabonner un utilisateur
    function unsubscribe(id) {
        if (confirm('Êtes-vous sûr de vouloir désabonner cet utilisateur ?')) {
            // Vous pouvez utiliser AJAX pour effectuer cette action
            // Puis recharger la page ou mettre à jour le tableau
            alert('Fonction à implémenter: désabonnement de l\'utilisateur #' + id);
        }
    }
    
    // Fonction pour réabonner un utilisateur
    function resubscribe(id) {
        if (confirm('Êtes-vous sûr de vouloir réabonner cet utilisateur ?')) {
            // Vous pouvez utiliser AJAX pour effectuer cette action
            alert('Fonction à implémenter: réabonnement de l\'utilisateur #' + id);
        }
    }
    
    // Fonction pour renvoyer un email de confirmation
    function resendConfirmation(id) {
        if (confirm('Voulez-vous renvoyer l\'email de confirmation ?')) {
            // Vous pouvez utiliser AJAX pour effectuer cette action
            alert('Fonction à implémenter: renvoi de confirmation pour l\'utilisateur #' + id);
        }
    }
    
    // Fonction pour exporter les abonnés
    function exportSubscribers() {
        window.location.href = 'export_subscribers.php';
    }
    
    // Fonction pour afficher le modal d'importation
    function showImportModal() {
        alert('Fonction à implémenter: importation d\'abonnés');
    }
    
    // Fonctions pour les clients payants
    function selectAllPayingCustomers() {
        document.querySelectorAll('.paying-customer-checkbox').forEach(cb => {
            cb.checked = true;
        });
        const selectAllCheckbox = document.getElementById('select_all_paying');
        if (selectAllCheckbox) selectAllCheckbox.checked = true;
        updateSelectedPayingCount();
    }
    
    function deselectAllPayingCustomers() {
        document.querySelectorAll('.paying-customer-checkbox').forEach(cb => {
            cb.checked = false;
        });
        const selectAllCheckbox = document.getElementById('select_all_paying');
        if (selectAllCheckbox) selectAllCheckbox.checked = false;
        updateSelectedPayingCount();
    }
    
    function toggleAllPayingCustomers(checkbox) {
        document.querySelectorAll('.paying-customer-checkbox').forEach(cb => {
            cb.checked = checkbox.checked;
        });
        updateSelectedPayingCount();
    }
    
    function updateSelectedPayingCount() {
        const checkboxes = document.querySelectorAll('.paying-customer-checkbox:checked');
        const countElement = document.getElementById('selected_paying_count');
        const sendBtn = document.getElementById('sendPayingCustomersBtn');
        
        if (countElement) {
            countElement.textContent = checkboxes.length;
        }
        
        if (sendBtn) {
            sendBtn.disabled = checkboxes.length === 0;
        }
        
        // Mettre à jour la case "Tout sélectionner"
        const selectAllCheckbox = document.getElementById('select_all_paying');
        const allCheckboxes = document.querySelectorAll('.paying-customer-checkbox');
        if (selectAllCheckbox && allCheckboxes.length > 0) {
            selectAllCheckbox.checked = checkboxes.length === allCheckboxes.length;
        }
    }
    
    function testPayingCustomersEmail() {
        const subject = document.getElementById('paying_customers_subject');
        const message = document.getElementById('paying_customers_message');
        
        if (!subject || !message || !subject.value || !message.value) {
            alert('Veuillez remplir le sujet et le message avant de tester.');
            return;
        }
        
        // Email de test fixe
        const testEmail = 'isramavu@gmail.com';
        
        // Créer un message de test avec un nom fictif
        const testMessage = message.value.replace('[NOM]', 'Test Client');
        
        // Récupérer les articles sélectionnés
        const selectedArticles = Array.from(document.querySelectorAll('.paying-article-checkbox:checked')).map(cb => ({
            id: cb.value,
            title: cb.dataset.title,
            author_name: cb.dataset.author,
            views: parseInt(cb.dataset.views) || 0
        }));
        
        // Envoyer l'email de test via AJAX
        const formData = new FormData();
        formData.append('ajax', 'test_paying_customer_email');
        formData.append('email', testEmail);
        formData.append('subject', 'TEST - ' + subject.value);
        formData.append('message', testMessage);
        formData.append('articles', JSON.stringify(selectedArticles));
        
        fetch('newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Email de test envoyé avec succès à ' + testEmail);
            } else {
                alert('Échec de l\'envoi de l\'email de test : ' + (result.message || 'Erreur inconnue'));
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors de l\'envoi de l\'email de test.');
        });
    }
    
    // Fonctions pour gérer les articles des clients payants
    function loadPayingArticles() {
        const container = document.getElementById('paying_articles_list');
        if (!container) return;
        
        container.innerHTML = '<div class="text-center py-3"><i class="fas fa-spinner fa-spin"></i> Chargement des articles...</div>';
        
        fetch('newsletter.php?ajax=get_top_articles_for_paying&limit=50')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Réponse HTTP non OK: ' + response.status);
                }
                return response.json();
            })
            .then(data => {
                if (!data) {
                    throw new Error('Réponse vide du serveur');
                }
                
                if (data.success && data.articles && data.articles.length > 0) {
                    let html = '<div class="list-group">';
                    data.articles.forEach((article, index) => {
                        const articleLink = 'https://congoafrique.cd/article/' + article.id;
                        const articleDate = article.citation_publication_date ? new Date(article.citation_publication_date).toLocaleDateString('fr-FR') : '';
                        html += `
                            <div class="list-group-item">
                                <div class="form-check d-flex align-items-start">
                                    <input class="form-check-input paying-article-checkbox me-3 mt-2" 
                                           type="checkbox" 
                                           value="${article.id}" 
                                           id="paying_article_${article.id}" 
                                           onchange="updateSelectedPayingArticlesCount()"
                                           data-title="${escapeHtml(article.title)}"
                                           data-author="${escapeHtml(article.author_name || '')}"
                                           data-views="${article.views || 0}">
                                    <label class="form-check-label flex-grow-1" for="paying_article_${article.id}">
                                        <strong>${escapeHtml(article.title)}</strong>
                                        ${article.author_name ? '<br><small class="text-muted">Par ' + escapeHtml(article.author_name) + '</small>' : ''}
                                        ${article.category ? '<br><span class="badge bg-secondary">' + escapeHtml(article.category) + '</span>' : ''}
                                        <br><small class="text-muted"><i class="fas fa-eye"></i> ${numberFormat(article.views || 0)} vue${(article.views || 0) > 1 ? 's' : ''}</small>
                                        ${articleDate ? '<br><small class="text-muted"><i class="fas fa-calendar"></i> ' + articleDate + '</small>' : ''}
                                        <br><a href="${articleLink}" target="_blank" class="btn btn-sm btn-link p-0 mt-1"><i class="fas fa-external-link-alt"></i> Voir l'article</a>
                                    </label>
                                </div>
                            </div>
                        `;
                    });
                    html += '</div>';
                    container.innerHTML = html;
                    updateSelectedPayingArticlesCount();
                } else {
                    const message = data.message || 'Aucun article trouvé.';
                    container.innerHTML = '<div class="alert alert-warning text-center">' + escapeHtml(message) + '</div>';
                }
            })
            .catch(error => {
                console.error('Erreur lors du chargement des articles:', error);
                container.innerHTML = '<div class="alert alert-danger text-center">Erreur lors du chargement des articles. ' + escapeHtml(error.message || 'Erreur inconnue') + '</div>';
            });
    }
    
    function selectTopPayingArticles() {
        const checkboxes = document.querySelectorAll('.paying-article-checkbox');
        let selected = 0;
        checkboxes.forEach(cb => {
            if (selected < 20) {
                cb.checked = true;
                selected++;
            } else {
                cb.checked = false;
            }
        });
        updateSelectedPayingArticlesCount();
    }
    
    function deselectAllPayingArticles() {
        document.querySelectorAll('.paying-article-checkbox').forEach(cb => {
            cb.checked = false;
        });
        updateSelectedPayingArticlesCount();
    }
    
    function updateSelectedPayingArticlesCount() {
        const checkboxes = document.querySelectorAll('.paying-article-checkbox:checked');
        const countElement = document.getElementById('selected_paying_articles_count');
        
        if (countElement) {
            countElement.textContent = checkboxes.length;
            if (checkboxes.length > 20) {
                countElement.style.color = 'red';
                countElement.textContent += ' (maximum 20 autorisés)';
                // Décocher les articles en trop
                let count = 0;
                checkboxes.forEach(cb => {
                    if (count >= 20) {
                        cb.checked = false;
                    }
                    count++;
                });
                updateSelectedPayingArticlesCount();
            } else {
                countElement.style.color = '';
            }
        }
    }
    
    function preparePayingArticlesSubmit() {
        const checkboxes = document.querySelectorAll('.paying-article-checkbox:checked');
        const input = document.getElementById('selected_paying_articles_input');
        const articleIds = Array.from(checkboxes).map(cb => cb.value);
        
        // Créer des inputs cachés pour chaque article sélectionné
        const form = document.getElementById('payingCustomersForm');
        // Supprimer les anciens inputs
        form.querySelectorAll('input[name="selected_paying_articles[]"]').forEach(input => {
            if (input.id !== 'selected_paying_articles_input') {
                input.remove();
            }
        });
        
        // Ajouter les nouveaux inputs
        articleIds.forEach(id => {
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'selected_paying_articles[]';
            hiddenInput.value = id;
            form.appendChild(hiddenInput);
        });
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function numberFormat(num) {
        return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
    }
    
    // Fonctions pour l'onglet Communication et encouragement à la contribution
    function toggleAllContributionRecipients(checkbox) {
        const payingCheckbox = document.getElementById('select_paying_contribution');
        const nonPayingCheckbox = document.getElementById('select_non_paying_contribution');
        
        if (payingCheckbox) payingCheckbox.checked = checkbox.checked;
        if (nonPayingCheckbox) nonPayingCheckbox.checked = checkbox.checked;
        
        updateContributionCount();
    }
    
    function updateContributionCount() {
        const payingCheckbox = document.getElementById('select_paying_contribution');
        const nonPayingCheckbox = document.getElementById('select_non_paying_contribution');
        const sendToPayingInput = document.getElementById('send_to_paying_input');
        const sendToNonPayingInput = document.getElementById('send_to_non_paying_input');
        const sendBtn = document.getElementById('sendContributionBtn');
        const selectAllCheckbox = document.getElementById('select_all_contribution');
        
        const sendToPaying = payingCheckbox && payingCheckbox.checked;
        const sendToNonPaying = nonPayingCheckbox && nonPayingCheckbox.checked;
        
        if (sendToPayingInput) {
            sendToPayingInput.value = sendToPaying ? '1' : '0';
        }
        if (sendToNonPayingInput) {
            sendToNonPayingInput.value = sendToNonPaying ? '1' : '0';
        }
        
        if (sendBtn) {
            sendBtn.disabled = !sendToPaying && !sendToNonPaying;
        }
        
        if (selectAllCheckbox) {
            selectAllCheckbox.checked = sendToPaying && sendToNonPaying;
        }
    }
    
    function testContributionEmail() {
        const subject = document.getElementById('contribution_subject');
        const message = document.getElementById('contribution_message');
        
        if (!subject || !message || !subject.value || !message.value) {
            alert('Veuillez remplir le sujet et le message avant de tester.');
            return;
        }
        
        // Email de test fixe
        const testEmail = 'isramavu@gmail.com';
        
        // Créer un message de test avec un nom fictif
        const testMessage = message.value.replace('[NOM]', 'Test Utilisateur');
        
        // Générer le contenu HTML de l'email de test
        const testRecipient = {
            id: 0,
            email: testEmail,
            name: 'Test Utilisateur',
            type: 'test'
        };
        
        // Envoyer l'email de test via AJAX
        const formData = new FormData();
        formData.append('ajax', 'test_contribution_email');
        formData.append('email', testEmail);
        formData.append('subject', 'TEST - ' + subject.value);
        formData.append('message', testMessage);
        
        fetch('newsletter.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(result => {
            if (result.success) {
                alert('Email de test envoyé avec succès à ' + testEmail);
            } else {
                alert('Échec de l\'envoi de l\'email de test : ' + (result.message || 'Erreur inconnue'));
            }
        })
        .catch(error => {
            console.error('Erreur:', error);
            alert('Erreur lors de l\'envoi de l\'email de test.');
        });
    }
    
    // Initialiser les onglets Bootstrap 5 et charger les articles
    document.addEventListener('DOMContentLoaded', function() {
        // Charger les articles au chargement de la page
        setTimeout(function() {
            if (document.getElementById('articles_list_container')) {
                filterArticles();
            }
        }, 500);
        
        // Initialiser le compteur des clients payants
        if (document.getElementById('selected_paying_count')) {
            updateSelectedPayingCount();
        }
        
        // Initialiser le compteur de contribution
        if (document.getElementById('sendContributionBtn')) {
            updateContributionCount();
        }
        
        // Charger les articles pour les clients payants quand l'onglet est activé
        const payingTab = document.getElementById('paying-customers-tab');
        if (payingTab) {
            payingTab.addEventListener('shown.bs.tab', function() {
                if (document.getElementById('paying_articles_list')) {
                    loadPayingArticles();
                }
            });
        }
        
        // Vérifier que Bootstrap est chargé
        if (typeof bootstrap === 'undefined') {
            console.error('Bootstrap 5 n\'est pas chargé !');
            // Fallback manuel si Bootstrap n'est pas chargé
            initTabsManually();
            return;
        }
        
        // Gestionnaire de secours pour les onglets
        const tabLinks = document.querySelectorAll('#newsletterTab .nav-link[data-bs-toggle="tab"]');
        tabLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                const targetId = this.getAttribute('href');
                if (targetId && targetId.startsWith('#')) {
                    // S'assurer que l'onglet fonctionne même si Bootstrap a un problème
                    setTimeout(function() {
                        const targetTab = document.querySelector(targetId);
                        if (targetTab && !targetTab.classList.contains('show')) {
                            // Forcer l'activation si Bootstrap n'a pas fonctionné
                            document.querySelectorAll('.tab-pane').forEach(p => p.classList.remove('show', 'active'));
                            document.querySelectorAll('.nav-link').forEach(l => {
                                l.classList.remove('active');
                                l.setAttribute('aria-selected', 'false');
                            });
                            targetTab.classList.add('show', 'active');
                            link.classList.add('active');
                            link.setAttribute('aria-selected', 'true');
                        }
                    }, 100);
                }
            });
        });
    });
    
    // Fonction de secours pour initialiser les onglets manuellement
    function initTabsManually() {
        const tabLinks = document.querySelectorAll('#newsletterTab .nav-link');
        tabLinks.forEach(function(link) {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');
                if (targetId && targetId.startsWith('#')) {
                    const targetTab = document.querySelector(targetId);
                    if (targetTab) {
                        // Désactiver tous les onglets et panneaux
                        document.querySelectorAll('.tab-pane').forEach(p => {
                            p.classList.remove('show', 'active');
                        });
                        document.querySelectorAll('.nav-link').forEach(l => {
                            l.classList.remove('active');
                            l.setAttribute('aria-selected', 'false');
                        });
                        // Activer l'onglet et le panneau sélectionnés
                        targetTab.classList.add('show', 'active');
                        this.classList.add('active');
                        this.setAttribute('aria-selected', 'true');
                    }
                }
            });
        });
    }
    
    // Initialiser DataTables (nécessite jQuery)
    if (typeof $ !== 'undefined') {
    $(document).ready(function() {
            if ($.fn.DataTable) {
        $('#subscribersTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json"
            }
        });
        
        $('#campaignsTable').DataTable({
            "language": {
                "url": "//cdn.datatables.net/plug-ins/1.10.24/i18n/French.json"
            }
        });
            }
    });
    }
    
    // Fonction pour tester la connexion SMTP
    function testSMTPConnection() {
        if (confirm('Voulez-vous tester la connexion au serveur SMTP ?')) {
            const btn = event.target.closest('button');
            const originalHTML = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Test en cours...';
            
            fetch('newsletter.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'test_smtp=1'
            })
            .then(response => response.json())
            .then(data => {
                btn.disabled = false;
                btn.innerHTML = originalHTML;
                
                if (data.success) {
                    showNotification('success', data.message);
                } else {
                    showNotification('error', data.message);
                }
                if (data.diagnostic) {
                    console.log('Diagnostic SMTP', data.diagnostic);
                    let detail = 'Build Mailer: ' + (data.diagnostic.mailer_build || '?');
                    detail += '\nMot de passe: ' + (data.diagnostic.password_configured ? 'oui' : 'NON');
                    if (data.diagnostic.attempts && data.diagnostic.attempts.length) {
                        detail += '\nEssais:\n' + data.diagnostic.attempts.map(a =>
                            (a.ok ? '✅' : '❌') + ' ' + a.host + ':' + a.port + ' ' + (a.error || '')
                        ).join('\n');
                    }
                    alert(detail);
                }
            })
            .catch(error => {
                btn.disabled = false;
                btn.innerHTML = originalHTML;
                showNotification('error', 'Erreur lors du test: ' + error.message);
            });
        }
    }
    
    // Fonction pour voir les logs de debug
    function viewDebugLogs() {
        window.open('newsletter.php?view_logs=1', '_blank', 'width=900,height=700,scrollbars=yes');
    }
    
    // Fonction pour rafraîchir les stats de la file d'attente
    function refreshQueueStats() {
        fetch('newsletter.php?ajax=queue_stats')
            .then(response => response.json())
            .then(data => {
                if (data.success && data.stats) {
                    const s = data.stats;
                    
                    const elPending = document.getElementById('queue_pending');
                    if (elPending) elPending.textContent = s.pending;
                    
                    const elStatPending = document.getElementById('stat_pending');
                    if (elStatPending) elStatPending.textContent = s.pending;
                    
                    const elStatSent = document.getElementById('stat_sent');
                    if (elStatSent) elStatSent.textContent = s.sent;
                    
                    const elStatFailed = document.getElementById('stat_failed');
                    if (elStatFailed) elStatFailed.textContent = s.failed;
                    
                    const elStatTotal = document.getElementById('stat_total');
                    if (elStatTotal) elStatTotal.textContent = s.total;
                    
                    const processed = (s.sent || 0) + (s.failed || 0);
                    const total = s.total || 1;
                    const progressPct = total > 0 ? Math.round((processed / total) * 1000) / 10 : 0;
                    const elStatProgress = document.getElementById('stat_progress');
                    if (elStatProgress) elStatProgress.textContent = progressPct + '%';
                    
                    const totalForBar = s.total || 1;
                    let pctSent = totalForBar > 0 ? (s.sent / totalForBar) * 100 : 0;
                    let pctFailed = totalForBar > 0 ? (s.failed / totalForBar) * 100 : 0;
                    let pctPending = Math.max(0, 100 - pctSent - pctFailed);
                    
                    const progressBarSent = document.getElementById('progress_bar_sent');
                    if (progressBarSent) { progressBarSent.style.width = pctSent + '%'; progressBarSent.textContent = s.sent > 0 ? s.sent : ''; }
                    const progressBarFailed = document.getElementById('progress_bar_failed');
                    if (progressBarFailed) { progressBarFailed.style.width = pctFailed + '%'; progressBarFailed.textContent = s.failed > 0 ? s.failed : ''; }
                    const progressBarPending = document.getElementById('progress_bar_pending');
                    if (progressBarPending) { progressBarPending.style.width = pctPending + '%'; progressBarPending.textContent = s.pending > 0 ? s.pending : ''; }
                    
                    const elStatProcessedDisplay = document.getElementById('stat_processed_display');
                    if (elStatProcessedDisplay) elStatProcessedDisplay.textContent = processed;
                    
                    const elLastUpdate = document.getElementById('last_update');
                    if (elLastUpdate) elLastUpdate.textContent = new Date().toLocaleTimeString('fr-FR');
                    
                    // Si plus d'emails en attente, arrêter le rafraîchissement automatique
                    if (s.pending === 0 && s.total > 0) {
                        if (window.queueRefreshInterval) {
                            clearInterval(window.queueRefreshInterval);
                            window.queueRefreshInterval = null;
                        }
                    }
                }
            })
            .catch(error => console.error('Erreur refresh stats:', error));
    }
    
    // Fonction pour traiter la file maintenant
    function removeQueueDuplicates() {
        if (!confirm('Supprimer les doublons dans la file ? (Conserver une seule entrée par campagne + email.)')) return;
        const btn = document.getElementById('btn_remove_duplicates');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...'; }
        fetch('newsletter.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'ajax=remove_queue_duplicates'
        })
        .then(r => r.json())
        .then(data => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-broom"></i> Supprimer les doublons'; }
            if (data.success) {
                alert(data.message || data.deleted + ' doublon(s) supprimé(s).');
                refreshQueueStats();
            } else {
                alert('Erreur: ' + (data.error || ''));
            }
        })
        .catch(e => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-broom"></i> Supprimer les doublons'; }
            alert('Erreur: ' + e.message);
        });
    }
    
    function clearQueue() {
        if (!confirm('Vider complètement la file ?\n\nToutes les entrées (en attente, envoyés, échecs) seront supprimées. Les compteurs reviendront à zéro. Cette action est irréversible.')) return;
        const btn = document.getElementById('btn_clear_queue');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...'; }
        fetch('newsletter.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'ajax=clear_queue'
        })
        .then(r => r.json())
        .then(data => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash-alt"></i> Tout remettre à zéro'; }
            if (data.success) {
                alert(data.message || 'File vidée. Tout est à zéro.');
                if (typeof refreshQueueStats === 'function') refreshQueueStats();
                location.reload();
            } else {
                alert('Erreur: ' + (data.error || ''));
            }
        })
        .catch(e => {
            if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-trash-alt"></i> Tout remettre à zéro'; }
            alert('Erreur: ' + e.message);
        });
    }
    
    function resetQueue(type) {
        const isAll = (type === 'all');
        const msg = isAll 
            ? 'Remettre toute la file en attente (y compris les emails déjà envoyés) ? Ils pourront être renvoyés.'
            : 'Remettre les emails en échec en attente pour un nouvel essai ?';
        if (!confirm(msg)) return;
        
        const btn = document.getElementById(isAll ? 'btn_reset_all' : 'btn_reset_failed');
        if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ...'; }
        
        const formData = new URLSearchParams();
        formData.append('ajax', 'reset_queue');
        formData.append('reset_type', type);
        
        fetch('newsletter.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: formData.toString()
        })
        .then(response => response.json())
        .then(data => {
            if (btn) { btn.disabled = false; btn.innerHTML = isAll ? '<i class="fas fa-sync-alt"></i> Réinitialiser toute la file' : '<i class="fas fa-redo"></i> Réinitialiser les échecs'; }
            if (data.success) {
                alert(data.message || data.affected + ' email(s) remis en attente.');
                refreshQueueStats();
            } else {
                alert('Erreur: ' + (data.error || 'Erreur inconnue'));
            }
        })
        .catch(error => {
            if (btn) { btn.disabled = false; btn.innerHTML = isAll ? '<i class="fas fa-sync-alt"></i> Réinitialiser toute la file' : '<i class="fas fa-redo"></i> Réinitialiser les échecs'; }
            alert('Erreur: ' + error.message);
        });
    }
    
    async function processQueueNow() {
        const btn = document.getElementById('btn_process_queue');
        const originalHTML = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Traitement...';
        
        const overlay = document.getElementById('queueProgressOverlay');
        const progressBar = document.getElementById('queueProgressBar');
        const progressText = document.getElementById('queueProgressText');
        const closeBtn = document.getElementById('queueProgressClose');
        if (overlay) overlay.classList.remove('d-none');
        if (progressBar) { progressBar.style.width = '5%'; progressBar.textContent = '...'; }
        if (progressText) progressText.textContent = 'Envoi des emails en cours...';
        if (closeBtn) closeBtn.classList.add('d-none');
        
        const pollStats = setInterval(function() {
            if (typeof refreshQueueStats === 'function') refreshQueueStats();
        }, 2500);

        let totalSent = 0;
        let totalFailed = 0;
        let loopCount = 0;
        const maxLoops = 30; // sécurité anti-boucle infinie
        let lastPending = null;

        try {
            while (loopCount < maxLoops) {
                loopCount++;
                if (progressText) progressText.textContent = `Traitement du lot ${loopCount}...`;
                if (progressBar) {
                    const pct = Math.min(95, 5 + (loopCount * 3));
                    progressBar.style.width = pct + '%';
                    progressBar.textContent = pct + '%';
                }

                const response = await fetch('newsletter.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: 'ajax=process_queue'
                });
                const data = await response.json();

                if (!data.success) {
                    throw new Error(data.error || data.output || 'Erreur inconnue');
                }

                const sentThisRound = Number(data.result?.sent || 0);
                const failedThisRound = Number(data.result?.failed || 0);
                const pendingNow = Number(data.result?.pending || 0);
                totalSent += sentThisRound;
                totalFailed += failedThisRound;

                if (typeof refreshQueueStats === 'function') {
                    refreshQueueStats();
                }

                // Terminer quand il n'y a plus d'éléments en attente
                if (pendingNow <= 0) {
                    break;
                }

                // Si rien ne progresse entre 2 tours, on arrête proprement
                if (lastPending !== null && pendingNow >= lastPending && sentThisRound === 0) {
                    break;
                }
                lastPending = pendingNow;

                // Pause courte entre les lots
                await new Promise(resolve => setTimeout(resolve, 1200));
            }

            if (progressBar) { progressBar.style.width = '100%'; progressBar.textContent = '100%'; }
            if (progressText) {
                progressText.textContent = `Terminé: ${totalSent} envoyé(s), ${totalFailed} échec(s).`;
            }
        } catch (error) {
            if (progressText) progressText.textContent = 'Erreur: ' + error.message;
            alert('Erreur lors du traitement: ' + error.message);
        } finally {
            clearInterval(pollStats);
            btn.disabled = false;
            btn.innerHTML = originalHTML;
            if (closeBtn) {
                closeBtn.classList.remove('d-none');
                closeBtn.onclick = function() {
                    if (overlay) overlay.classList.add('d-none');
                    if (typeof refreshQueueStats === 'function') refreshQueueStats();
                };
            }
            if (typeof refreshQueueStats === 'function') refreshQueueStats();
        }
    }
    
    // Initialiser l'éditeur Quill pour la création manuelle de campagne
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-refresh des stats si il y a des emails en attente
        const pendingCount = <?php echo $stats['queue_pending']; ?>;
        if (pendingCount > 0) {
            // Rafraîchir toutes les 3 secondes pour que la barre de progression bouge
            window.queueRefreshInterval = setInterval(refreshQueueStats, 3000);
            setTimeout(refreshQueueStats, 1000);
        }

        // Éditeur riche pour "Ajouter une campagne manuellement" (Quill.js)
        if (typeof Quill !== 'undefined') {
            const editorContainer = document.getElementById('manual_editor');
            const toolbar = document.getElementById('manual_toolbar');
            const textarea = document.getElementById('manual_content');
            const form = document.getElementById('form_manual_campaign');

            if (editorContainer && toolbar && textarea && form) {
                const quillManual = new Quill('#manual_editor', {
                    modules: {
                        toolbar: '#manual_toolbar'
                    },
                    theme: 'snow',
                    placeholder: 'Rédigez ici le contenu de votre newsletter...'
                });

                // Fonction pour récupérer un HTML propre depuis Quill
                function getManualHTML() {
                    let html = quillManual.root.innerHTML || '';
                    html = html.replace(/<p[^>]*><\/p>/g, '');
                    html = html.replace(/<p[^>]*>&nbsp;<\/p>/g, '');
                    return html.trim();
                }

                // Synchroniser en temps réel
                quillManual.on('text-change', function () {
                    textarea.value = getManualHTML();
                });

                // S'assurer que le contenu est à jour au moment de l'envoi
                form.addEventListener('submit', function () {
                    textarea.value = getManualHTML();
                });
            }
        }
    });
</script>

<?php
// Inclure le pied de page
include __DIR__ . '/includes/footer.php';
?> 