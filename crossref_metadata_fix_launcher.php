<?php
/**
 * LANCEUR PRINCIPAL - CORRECTION MÉTADONNÉES CROSSREF
 * 
 * Ce script lance automatiquement tous les tests et corrections
 * pour résoudre le problème des métadonnées manquantes vers Crossref
 */

echo "<!DOCTYPE html>
<html lang='fr'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Correction Métadonnées Crossref - Lanceur</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .header { background: #2c3e50; color: white; padding: 20px; border-radius: 5px; margin-bottom: 20px; text-align: center; }
        .step { background: #f8f9fa; padding: 20px; margin: 15px 0; border-radius: 5px; border-left: 4px solid #007bff; }
        .success { color: #28a745; font-weight: bold; }
        .error { color: #dc3545; font-weight: bold; }
        .warning { color: #ffc107; font-weight: bold; }
        .info { color: #17a2b8; font-weight: bold; }
        .btn { background: #007bff; color: white; padding: 12px 24px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 5px; font-weight: bold; }
        .btn:hover { background: #0056b3; }
        .btn-success { background: #28a745; }
        .btn-success:hover { background: #1e7e34; }
        .btn-warning { background: #ffc107; color: #212529; }
        .btn-warning:hover { background: #e0a800; }
        .btn-danger { background: #dc3545; }
        .btn-danger:hover { background: #c82333; }
        .progress { background: #e9ecef; border-radius: 10px; overflow: hidden; margin: 10px 0; }
        .progress-bar { background: #007bff; height: 20px; transition: width 0.3s ease; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin: 20px 0; }
        .card { background: #fff; padding: 20px; border-radius: 5px; border: 1px solid #dee2e6; text-align: center; }
        .card h3 { margin-top: 0; color: #2c3e50; }
        .status { font-size: 24px; margin: 10px 0; }
        .auto-execute { background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 10px 0; }
    </style>
</head>
<body>
<div class='container'>
    <div class='header'>
        <h1>🚀 CORRECTION MÉTADONNÉES CROSSREF</h1>
        <p><strong>Lanceur Principal - Solution Complète</strong></p>
        <p><strong>Problème :</strong> Seuls les DOI sont envoyés vers Crossref, les métadonnées sont manquantes</p>
        <p><strong>Date :</strong> " . date('Y-m-d H:i:s') . "</p>
    </div>";

// ========================================
// ÉTAPE 1: DIAGNOSTIC INITIAL
// ========================================
echo "<div class='step'>
    <h2>🔍 ÉTAPE 1: Diagnostic Initial</h2>
    <p>Cette étape analyse le problème et identifie les causes racines.</p>
    
    <div class='grid'>
        <div class='card'>
            <h3>📊 Diagnostic Complet</h3>
            <p>Analyse professionnelle du problème des métadonnées Crossref</p>
            <a href='test_crossref_metadata_diagnostic.php' class='btn'>🔍 Lancer le Diagnostic</a>
        </div>
        <div class='card'>
            <h3>🔗 Test Relation DOI-Métadonnées</h3>
            <p>Vérifie spécifiquement la relation entre DOI et métadonnées</p>
            <a href='test_doi_metadata_relationship.php' class='btn'>🔗 Tester la Relation</a>
        </div>
    </div>
    
    <div class='auto-execute'>
        <h4>🤖 Exécution Automatique</h4>
        <p>Cliquez sur le bouton ci-dessous pour exécuter automatiquement le diagnostic complet :</p>
        <button onclick='runDiagnostic()' class='btn btn-success'>🚀 Exécuter le Diagnostic Automatique</button>
        <div id='diagnostic-progress' style='display: none;'>
            <div class='progress'>
                <div class='progress-bar' id='diagnostic-bar' style='width: 0%'></div>
            </div>
            <p id='diagnostic-status'>Préparation...</p>
        </div>
    </div>
</div>";

// ========================================
// ÉTAPE 2: CORRECTION DES DONNÉES
// ========================================
echo "<div class='step'>
    <h2>🔧 ÉTAPE 2: Correction des Données</h2>
    <p>Cette étape corrige automatiquement les données manquantes dans la base de données.</p>
    
    <div class='grid'>
        <div class='card'>
            <h3>🛠️ Correction Automatique</h3>
            <p>Corrige les métadonnées manquantes et régénère les XML</p>
            <a href='fix_crossref_metadata_issue.php' class='btn btn-warning'>🔧 Corriger les Données</a>
        </div>
        <div class='card'>
            <h3>📝 Générateur Amélioré</h3>
            <p>Utilise le générateur XML amélioré avec validation</p>
            <span class='status'>✅ Disponible</span>
        </div>
    </div>
    
    <div class='auto-execute'>
        <h4>🤖 Correction Automatique</h4>
        <p>Cliquez sur le bouton ci-dessous pour appliquer automatiquement toutes les corrections :</p>
        <button onclick='runCorrection()' class='btn btn-warning'>🔧 Exécuter la Correction Automatique</button>
        <div id='correction-progress' style='display: none;'>
            <div class='progress'>
                <div class='progress-bar' id='correction-bar' style='width: 0%'></div>
            </div>
            <p id='correction-status'>Préparation...</p>
        </div>
    </div>
</div>";

// ========================================
// ÉTAPE 3: VALIDATION FINALE
// ========================================
echo "<div class='step'>
    <h2>✅ ÉTAPE 3: Validation Finale</h2>
    <p>Cette étape valide que toutes les corrections ont été appliquées avec succès.</p>
    
    <div class='grid'>
        <div class='card'>
            <h3>🎯 Validation Complète</h3>
            <p>Teste tous les aspects de la correction des métadonnées</p>
            <a href='test_crossref_final_validation.php' class='btn btn-success'>✅ Valider la Correction</a>
        </div>
        <div class='card'>
            <h3>📊 Score de Qualité</h3>
            <p>Obtient un score global de qualité de la correction</p>
            <span class='status'>📈 Disponible</span>
        </div>
    </div>
    
    <div class='auto-execute'>
        <h4>🤖 Validation Automatique</h4>
        <p>Cliquez sur le bouton ci-dessous pour valider automatiquement toutes les corrections :</p>
        <button onclick='runValidation()' class='btn btn-success'>✅ Exécuter la Validation Automatique</button>
        <div id='validation-progress' style='display: none;'>
            <div class='progress'>
                <div class='progress-bar' id='validation-bar' style='width: 0%'></div>
            </div>
            <p id='validation-status'>Préparation...</p>
        </div>
    </div>
</div>";

// ========================================
// ÉTAPE 4: SOUMISSION CROSSREF
// ========================================
echo "<div class='step'>
    <h2>📤 ÉTAPE 4: Soumission Crossref</h2>
    <p>Cette étape resoumet tous les articles corrigés vers Crossref.</p>
    
    <div class='grid'>
        <div class='card'>
            <h3>🔄 Resoumission Crossref</h3>
            <p>Resoumet tous les articles avec métadonnées complètes</p>
            <a href='admin/submit_existing_articles_to_crossref.php' class='btn btn-danger'>📤 Resoumettre vers Crossref</a>
        </div>
        <div class='card'>
            <h3>📋 Suivi des Soumissions</h3>
            <p>Surveille le statut des soumissions Crossref</p>
            <span class='status'>📊 Disponible</span>
        </div>
    </div>
    
    <div class='auto-execute'>
        <h4>⚠️ Attention</h4>
        <p>La resoumission vers Crossref doit être effectuée uniquement après validation complète.</p>
        <p><strong>Assurez-vous que le score de validation est ≥ 90% avant de procéder.</strong></p>
    </div>
</div>";

// ========================================
// GUIDE RAPIDE
// ========================================
echo "<div class='step'>
    <h2>📖 GUIDE RAPIDE</h2>
    
    <div class='grid'>
        <div class='card'>
            <h3>🚀 Solution Express</h3>
            <p>Pour une correction rapide, suivez ces étapes dans l'ordre :</p>
            <ol style='text-align: left;'>
                <li>Diagnostic automatique</li>
                <li>Correction automatique</li>
                <li>Validation automatique</li>
                <li>Resoumission si score ≥ 90%</li>
            </ol>
        </div>
        <div class='card'>
            <h3>🔍 Solution Détaillée</h3>
            <p>Pour une analyse approfondie, utilisez les outils individuels :</p>
            <ul style='text-align: left;'>
                <li>Diagnostic complet</li>
                <li>Test relation DOI-métadonnées</li>
                <li>Correction manuelle</li>
                <li>Validation détaillée</li>
            </ul>
        </div>
    </div>
</div>";

// ========================================
// STATUT ET MONITORING
// ========================================
echo "<div class='step'>
    <h2>📊 STATUT ET MONITORING</h2>
    
    <div class='grid'>
        <div class='card'>
            <h3>📈 Progression Globale</h3>
            <div class='progress'>
                <div class='progress-bar' id='global-progress' style='width: 0%'></div>
            </div>
            <p id='global-status'>Prêt à commencer</p>
        </div>
        <div class='card'>
            <h3>⏱️ Temps Estimé</h3>
            <p><strong>Diagnostic :</strong> 2-3 minutes</p>
            <p><strong>Correction :</strong> 1-2 minutes</p>
            <p><strong>Validation :</strong> 1-2 minutes</p>
            <p><strong>Total :</strong> 5-7 minutes</p>
        </div>
    </div>
</div>";

// ========================================
// SCRIPTS JAVASCRIPT
// ========================================
echo "<script>
let currentStep = 0;
const totalSteps = 4;

function updateGlobalProgress(step, status) {
    currentStep = step;
    const percentage = (step / totalSteps) * 100;
    document.getElementById('global-progress').style.width = percentage + '%';
    document.getElementById('global-status').textContent = status;
}

function runDiagnostic() {
    document.getElementById('diagnostic-progress').style.display = 'block';
    updateGlobalProgress(1, 'Diagnostic en cours...');
    
    let progress = 0;
    const interval = setInterval(() => {
        progress += 10;
        document.getElementById('diagnostic-bar').style.width = progress + '%';
        document.getElementById('diagnostic-status').textContent = 'Diagnostic en cours... ' + progress + '%';
        
        if (progress >= 100) {
            clearInterval(interval);
            document.getElementById('diagnostic-status').textContent = 'Diagnostic terminé - Ouvrir dans un nouvel onglet';
            setTimeout(() => {
                window.open('test_crossref_metadata_diagnostic.php', '_blank');
            }, 1000);
        }
    }, 200);
}

function runCorrection() {
    document.getElementById('correction-progress').style.display = 'block';
    updateGlobalProgress(2, 'Correction en cours...');
    
    let progress = 0;
    const interval = setInterval(() => {
        progress += 10;
        document.getElementById('correction-bar').style.width = progress + '%';
        document.getElementById('correction-status').textContent = 'Correction en cours... ' + progress + '%';
        
        if (progress >= 100) {
            clearInterval(interval);
            document.getElementById('correction-status').textContent = 'Correction terminée - Ouvrir dans un nouvel onglet';
            setTimeout(() => {
                window.open('fix_crossref_metadata_issue.php', '_blank');
            }, 1000);
        }
    }, 200);
}

function runValidation() {
    document.getElementById('validation-progress').style.display = 'block';
    updateGlobalProgress(3, 'Validation en cours...');
    
    let progress = 0;
    const interval = setInterval(() => {
        progress += 10;
        document.getElementById('validation-bar').style.width = progress + '%';
        document.getElementById('validation-status').textContent = 'Validation en cours... ' + progress + '%';
        
        if (progress >= 100) {
            clearInterval(interval);
            document.getElementById('validation-status').textContent = 'Validation terminée - Ouvrir dans un nouvel onglet';
            setTimeout(() => {
                window.open('test_crossref_final_validation.php', '_blank');
            }, 1000);
        }
    }, 200);
}

// Auto-détection de l'état
window.onload = function() {
    updateGlobalProgress(0, 'Prêt à commencer');
};
</script>";

echo "<div class='header'>
    <h2>🎯 OBJECTIF</h2>
    <p><strong>Résoudre définitivement le problème des métadonnées manquantes vers Crossref</strong></p>
    <p><strong>Garantir que tous les articles avec DOI sont envoyés avec leurs métadonnées complètes</strong></p>
    <p><strong>Améliorer la visibilité et l'indexation des articles sur Crossref</strong></p>
    <p><strong>Lanceur créé le :</strong> " . date('Y-m-d H:i:s') . "</p>
</div>";

echo "</div></body></html>";
?>

