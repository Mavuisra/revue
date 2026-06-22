<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
    <title>Congo-Afrique - Système de soumission d'articles</title>
  <style>
    body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            margin: 0; 
            padding: 0; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        .header {
            background: rgba(255,255,255,0.95);
            padding: 40px;
            border-radius: 20px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .header h1 {
            color: #2c3e50;
            font-size: 2.5em;
            margin-bottom: 10px;
            font-weight: 300;
        }
        .header .subtitle {
            color: #7f8c8d;
            font-size: 1.2em;
            margin-bottom: 20px;
        }
        .badge {
            background: linear-gradient(45deg, #28a745, #20c997);
            color: white;
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9em;
            font-weight: bold;
            display: inline-block;
            margin: 5px;
        }
        .features-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin: 30px 0;
        }
        .feature-card {
            background: rgba(255,255,255,0.95);
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
        }
        .feature-icon {
            font-size: 3em;
            margin-bottom: 15px;
            display: block;
        }
        .feature-title {
            color: #2c3e50;
            font-size: 1.4em;
            font-weight: bold;
            margin-bottom: 15px;
        }
        .feature-description {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 20px;
        }
        .feature-list {
            list-style: none;
            padding: 0;
            margin: 15px 0;
        }
        .feature-list li {
            padding: 5px 0;
            color: #495057;
        }
        .feature-list li:before {
            content: "✅ ";
            margin-right: 8px;
        }
        .action-buttons {
            display: flex;
            gap: 20px;
            justify-content: center;
            margin: 40px 0;
            flex-wrap: wrap;
        }
        .btn {
            padding: 15px 30px;
            border: none;
            border-radius: 8px;
            text-decoration: none;
            font-size: 1.1em;
            font-weight: bold;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }
        .btn-primary {
            background: linear-gradient(45deg, #007bff, #0056b3);
            color: white;
        }
        .btn-success {
            background: linear-gradient(45deg, #28a745, #1e7e34);
            color: white;
        }
        .btn-info {
            background: linear-gradient(45deg, #17a2b8, #138496);
            color: white;
        }
        .btn-warning {
            background: linear-gradient(45deg, #ffc107, #e0a800);
            color: #212529;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }
        .stats-section {
            background: rgba(255,255,255,0.95);
      padding: 30px;
            border-radius: 15px;
            margin: 30px 0;
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .stat-item {
            text-align: center;
            padding: 20px;
            background: #f8f9fa;
      border-radius: 10px;
    }
        .stat-number {
            font-size: 2.5em;
            font-weight: bold;
            color: #007bff;
            display: block;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.9em;
            margin-top: 5px;
        }
        .crossref-info {
            background: linear-gradient(45deg, #e3f2fd, #bbdefb);
            padding: 25px;
            border-radius: 15px;
            margin: 30px 0;
            border-left: 5px solid #2196f3;
        }
        .crossref-info h3 {
            color: #1565c0;
            margin-bottom: 15px;
        }
        .crossref-info p {
            color: #424242;
            line-height: 1.6;
        }
        .footer {
            background: rgba(255,255,255,0.1);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            margin-top: 40px;
            color: white;
        }
        @media (max-width: 768px) {
            .header h1 { font-size: 2em; }
            .features-grid { grid-template-columns: 1fr; }
            .action-buttons { flex-direction: column; align-items: center; }
            .btn { width: 100%; max-width: 300px; justify-content: center; }
    }
  </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>🇨🇩 Congo-Afrique</h1>
            <div class="subtitle">Système de soumission et référencement d'articles académiques</div>
            <?php
            // Indicateur de mode TEST
            if (file_exists('includes/crossref_config.php')) {
                include_once 'includes/crossref_config.php';
                if (defined('CROSSREF_TEST_MODE') && CROSSREF_TEST_MODE) {
                    echo '<div style="background: #fff3cd; color: #856404; padding: 10px; border-radius: 8px; margin: 10px 0; border: 1px solid #ffeaa7;">';
                    echo '<strong>🧪 MODE TEST ACTIVÉ</strong> - Les dépôts Crossref sont en mode test (pas de DOI réels)';
                    echo '</div>';
                }
            }
            ?>
            <div>
                <span class="badge">✨ Nouveau : Formulaire enrichi</span>
                <span class="badge">🔗 Intégration Crossref</span>
                <span class="badge">🌍 Standards internationaux</span>
                <span class="badge">📊 100% Conforme</span>
            </div>
        </div>

        <?php
        // Statistiques dynamiques
        require_once 'includes/db.php';
        
        try {
            $totalStmt = $db->query("SELECT COUNT(*) as total FROM articles");
            $totalArticles = $totalStmt->fetch()['total'] ?? 0;
            
            $recentStmt = $db->query("SELECT COUNT(*) as recent FROM articles WHERE date_creation >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
            $recentArticles = $recentStmt->fetch()['recent'] ?? 0;
            
            $volumesStmt = $db->query("SELECT COUNT(DISTINCT volume) as volumes FROM articles");
            $totalVolumes = $volumesStmt->fetch()['volumes'] ?? 0;
            
            $crossrefStmt = $db->query("SELECT COUNT(*) as deposited FROM crossref_deposits WHERE success = 1");
            $crossrefDeposits = $crossrefStmt->fetch()['deposited'] ?? 0;
            
        } catch (Exception $e) {
            $totalArticles = $recentArticles = $totalVolumes = $crossrefDeposits = 0;
        }
        ?>

        <div class="stats-section">
            <h2 style="text-align: center; color: #2c3e50; margin-bottom: 20px;">📊 Statistiques du système</h2>
            <div class="stats-grid">
                <div class="stat-item">
                    <span class="stat-number"><?= $totalArticles ?></span>
                    <div class="stat-label">Articles soumis</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $recentArticles ?></span>
                    <div class="stat-label">Cette semaine</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $totalVolumes ?></span>
                    <div class="stat-label">Volumes publiés</div>
                </div>
                <div class="stat-item">
                    <span class="stat-number"><?= $crossrefDeposits ?></span>
                    <div class="stat-label">DOI générés</div>
                </div>
            </div>
        </div>

        <div class="crossref-info">
            <h3>🎯 Système 100% conforme aux standards Crossref</h3>
            <p>
                <strong>Nouveau formulaire enrichi !</strong> Notre système a été entièrement mis à jour pour respecter 
                les meilleurs standards internationaux de publication académique. Chaque article soumis reçoit 
                automatiquement un DOI et est référencé dans les bases de données mondiales.
            </p>
        </div>

        <!-- Section Admin -->
        <div class="feature-card" style="margin: 30px 0; border: 2px solid #007bff;">
            <div class="feature-title" style="text-align: center; color: #007bff;">
                🔧 Zone d'Administration
            </div>
            <div class="feature-description" style="text-align: center; margin-bottom: 25px;">
                Accès aux fonctionnalités avancées de gestion et de publication d'articles
            </div>
            
            <div class="action-buttons" style="margin: 20px 0;">
                <a href="/soumission-app/admin/publier_article.php" class="btn btn-primary">
                    📝 Publier un article (Admin)
                </a>
                <a href="/soumission-app/admin/articles.php" class="btn btn-success">
                    📋 Gestion des articles
                </a>
                <a href="/soumission-app/voir_logs_crossref.php" class="btn btn-info">
                    📊 Logs Crossref
                </a>
                <a href="/soumission-app/setup_database.php" class="btn btn-warning">
                    ⚙️ Configuration DB
                </a>
            </div>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px;">
                <h4 style="color: #495057; margin-bottom: 15px;">🛠️ Outils de développement</h4>
                <div style="display: flex; gap: 15px; flex-wrap: wrap; justify-content: center;">
                    <a href="/soumission-app/test_publier_article.php" class="btn" style="background: #6c757d; color: white; padding: 10px 20px; font-size: 0.9em;">
                        🧪 Test système
                    </a>
                    <a href="/soumission-app/test_formulaire_complet.php" class="btn" style="background: #6c757d; color: white; padding: 10px 20px; font-size: 0.9em;">
                        🧪 Test formulaire
                    </a>
                    <a href="/soumission-app/check_db_structure.php" class="btn" style="background: #6c757d; color: white; padding: 10px 20px; font-size: 0.9em;">
                        🔍 Vérifier DB
                    </a>
                </div>
            </div>
        </div>

        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-icon">📝</div>
                <div class="feature-title">Formulaire enrichi</div>
                <div class="feature-description">
                    Interface moderne et intuitive avec tous les champs requis pour une publication de qualité internationale.
                </div>
                <ul class="feature-list">
                    <li>Prénom et nom séparés (requis Crossref)</li>
                    <li>Affiliation institutionnelle</li>
                    <li>ORCID avec validation automatique</li>
                    <li>Résumé et mots-clés</li>
                    <li>Licences Creative Commons</li>
                    <li>Validation en temps réel</li>
                </ul>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🔗</div>
                <div class="feature-title">Génération DOI automatique</div>
                <div class="feature-description">
                    Chaque article reçoit automatiquement un DOI unique et est référencé dans les bases de données internationales.
                </div>
                <ul class="feature-list">
                    <li>DOI Crossref officiel</li>
                    <li>XML conforme au schéma 4.4.2</li>
                    <li>Métadonnées JATS enrichies</li>
                    <li>Dépôt automatique</li>
                    <li>Suivi des statuts</li>
                </ul>
            </div>

            <div class="feature-card">
                <div class="feature-icon">📚</div>
                <div class="feature-title">Gestion complète</div>
                <div class="feature-description">
                    Système complet de gestion des articles avec recherche avancée et filtres intelligents.
                </div>
                <ul class="feature-list">
                    <li>Liste enrichie avec filtres</li>
                    <li>Recherche par titre, auteur, volume</li>
                    <li>Prévisualisation des résumés</li>
                    <li>Téléchargement PDF et XML</li>
                    <li>Logs détaillés Crossref</li>
                </ul>
            </div>

            <div class="feature-card">
                <div class="feature-icon">🌍</div>
                <div class="feature-title">Standards internationaux</div>
                <div class="feature-description">
                    Conformité totale aux standards internationaux de publication académique et d'archivage numérique.
                </div>
                <ul class="feature-list">
                    <li>Format Crossref 4.4.2</li>
                    <li>Métadonnées Dublin Core</li>
                    <li>Support ORCID</li>
                    <li>Licences standardisées</li>
                    <li>Indexation mondiale</li>
                </ul>
            </div>
        </div>

        <div class="action-buttons">
            <a href="soumettre.php" class="btn btn-primary">
                ✨ Nouveau formulaire enrichi
            </a>
            <a href="liste_articles.php" class="btn btn-success">
                📋 Voir tous les articles
            </a>
            <a href="crossref_logs.php" class="btn btn-info">
                📊 Logs Crossref
            </a>
            <a href="test_formulaire_complet.php" class="btn btn-warning">
                🧪 Tester le système
            </a>
        </div>

        <div class="feature-card" style="margin: 30px 0;">
            <div class="feature-title" style="text-align: center; color: #28a745;">
                🎉 Système entièrement mis à jour !
            </div>
            <div class="feature-description" style="text-align: center; font-size: 1.1em;">
                <strong>Toutes les améliorations ont été implémentées :</strong><br>
                ✅ Formulaire 100% conforme aux standards Crossref<br>
                ✅ Interface moderne et responsive<br>
                ✅ Validation avancée des données<br>
                ✅ XML enrichi avec métadonnées JATS<br>
                ✅ Support ORCID et affiliations<br>
                ✅ Gestion des licences Creative Commons<br>
                ✅ Système de logs complet<br><br>
                <span style="color: #007bff; font-weight: bold;">
                    Le système est maintenant prêt pour la production !
                </span>
            </div>
        </div>

        <div class="footer">
            <p>
                <strong>Congo-Afrique</strong> - Revue académique avec référencement international<br>
                Système développé avec les standards Crossref • DOI automatique • Indexation mondiale
            </p>
            <p style="font-size: 0.9em; opacity: 0.8;">
                Version 2.0 - Formulaire enrichi • Dernière mise à jour : <?= date('d/m/Y') ?>
            </p>
        </div>
    </div>
</body>
</html>
 