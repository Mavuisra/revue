<?php
/**
 * Configuration de sécurité pour le système de paiement
 * Version: 1.0
 * Date: 2025-01-18
 */

// ============================================================================
// CONFIGURATION FLEXPAY
// ============================================================================

// IPs autorisées pour les callbacks FlexPay
// IMPORTANT: Mettre à jour avec les IPs réelles de FlexPay
// Contactez FlexPay pour obtenir leurs IPs officielles
// 
// MODE TEMPORAIRE: Si vous ne pouvez pas contacter FlexPay maintenant,
// le système fonctionnera avec la signature uniquement et loguera
// automatiquement les IPs reçues pour identification ultérieure.
define('FLEXPAY_ALLOWED_IPS', [
    // IPs temporaires (seront remplacées par les IPs officielles)
    // Le système loguera toutes les IPs reçues pour identification
    '127.0.0.1',        // Localhost pour développement
    '::1'               // Localhost IPv6
    // NOTE: Les IPs FlexPay seront ajoutées ici une fois obtenues
    // En attendant, le système utilise la vérification par signature uniquement
]);

// Mode de vérification du callback (signature ou IP)
// Options: 'signature', 'ip', 'both', 'disabled'
// 
// MODE TEMPORAIRE: 'signature' - Fonctionne sans IPs FlexPay
// Le système vérifie uniquement la signature HMAC
// Les IPs seront loguées automatiquement pour identification
// 
// MODE RECOMMANDÉ (après obtention des IPs): 'both' - Signature + IP
define('FLEXPAY_VERIFICATION_MODE', 'signature');

// Mode temporaire: Loguer toutes les IPs reçues pour identification
// Activez ceci pour identifier les IPs FlexPay automatiquement
// Les IPs seront loguées dans logs/security.log
define('LOG_ALL_CALLBACK_IPS', true);

// ============================================================================
// RATE LIMITING
// ============================================================================

// Nombre maximum de tentatives de paiement par utilisateur
define('MAX_PAYMENT_ATTEMPTS', 5);

// Fenêtre de temps pour le rate limiting (en secondes)
define('PAYMENT_RATE_LIMIT_WINDOW', 3600); // 1 heure

// ============================================================================
// VALIDATION DES MONTANTS
// ============================================================================

// Prix fixe pour un article (en USD)
define('ARTICLE_PRICE', 2.0);

// Tolérance pour la validation des montants (en USD)
define('AMOUNT_VALIDATION_TOLERANCE', 0.01);

// ============================================================================
// CSRF PROTECTION
// ============================================================================

// Durée de validité d'un token CSRF (en secondes)
define('CSRF_TOKEN_LIFETIME', 7200); // 2 heures

// ============================================================================
// LOGGING
// ============================================================================

// Activer le logging de sécurité détaillé
define('SECURITY_LOGGING_ENABLED', true);

// Niveau de log minimum (DEBUG, INFO, WARNING, CRITICAL)
define('SECURITY_LOG_LEVEL', 'INFO');

// Chemin du fichier de log de sécurité
define('SECURITY_LOG_FILE', __DIR__ . '/../logs/security.log');

// ============================================================================
// DOMAINES AUTORISÉS
// ============================================================================

// Liste des domaines autorisés pour les requêtes
define('ALLOWED_ORIGINS', [
    'https://congoafrique.cd',
    'https://www.congoafrique.cd',
    'http://localhost',      // Développement
    'http://127.0.0.1',      // Développement
    'http://localhost:8000'  // Développement
]);

// ============================================================================
// MODE MAINTENANCE / DEBUG
// ============================================================================

// Mode développement (permet localhost)
// IMPORTANT: Mettre à FALSE en production
define('SECURITY_DEV_MODE', false);

// Afficher les détails d'erreur (désactiver en production)
define('SECURITY_SHOW_ERRORS', false);

// ============================================================================
// PARAMÈTRES AVANCÉS
// ============================================================================

// Temps max d'exécution pour éviter les attaques DoS
define('MAX_EXECUTION_TIME', 30);

// Taille maximale des données JSON acceptées (en bytes)
define('MAX_JSON_SIZE', 1048576); // 1MB

// ============================================================================
// ALERTES
// ============================================================================

// Email pour recevoir les alertes de sécurité
define('SECURITY_ALERT_EMAIL', 'admin@congoafrique.cd');

// Activer les alertes par email
define('SECURITY_ALERTS_ENABLED', true);

// ============================================================================
// NOTES IMPORTANTES
// ============================================================================

/*
 * AVANT LA MISE EN PRODUCTION:
 * 
 * 1. Vérifier les IPs de FlexPay auprès de leur support
 * 2. Mettre SECURITY_DEV_MODE à false
 * 3. Mettre SECURITY_SHOW_ERRORS à false
 * 4. Configurer SECURITY_ALERT_EMAIL avec votre email
 * 5. Tester le callback avec FlexPay en environnement de test
 * 6. Vérifier que les logs sont écrits correctement
 * 7. S'assurer que le dossier /logs/ existe et est accessible en écriture
 */


