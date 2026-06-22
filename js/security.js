/**
 * Gestion de la sécurité côté client
 * Version: 1.0
 * Date: 2025-01-18
 */

// ============================================================================
// 1. GESTION DU TOKEN CSRF
// ============================================================================

/**
 * Récupère le token CSRF depuis la page
 * @returns {string|null} Le token CSRF ou null
 */
function getCSRFToken() {
    // Essayer depuis un input hidden
    const csrfInput = document.querySelector('input[name="csrf_token"]');
    if (csrfInput) {
        return csrfInput.value;
    }
    
    // Essayer depuis un meta tag
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta) {
        return csrfMeta.getAttribute('content');
    }
    
    // Essayer depuis une variable globale
    if (typeof window.csrfToken !== 'undefined') {
        return window.csrfToken;
    }
    
    console.warn('Token CSRF non trouvé');
    return null;
}

/**
 * Ajoute le token CSRF à un objet de données
 * @param {Object} data - Les données à envoyer
 * @returns {Object} Les données avec le token CSRF
 */
function addCSRFToken(data) {
    const token = getCSRFToken();
    if (token) {
        data.csrf_token = token;
    }
    return data;
}

/**
 * Configure fetch pour inclure automatiquement le token CSRF
 */
function setupCSRFForFetch() {
    const originalFetch = window.fetch;
    
    window.fetch = function(url, options = {}) {
        // Seulement pour les requêtes POST, PUT, DELETE vers notre API
        if (options.method && ['POST', 'PUT', 'DELETE'].includes(options.method.toUpperCase())) {
            // Si on envoie du JSON
            if (options.body && typeof options.body === 'string') {
                try {
                    const data = JSON.parse(options.body);
                    const dataWithToken = addCSRFToken(data);
                    options.body = JSON.stringify(dataWithToken);
                } catch (e) {
                    // Pas du JSON, ignorer
                }
            }
        }
        
        return originalFetch(url, options);
    };
}

// ============================================================================
// 2. GESTION DES ERREURS DE SÉCURITÉ
// ============================================================================

/**
 * Affiche une erreur de sécurité à l'utilisateur
 * @param {string} message - Le message d'erreur
 */
function showSecurityError(message) {
    // Chercher un conteneur d'erreur existant
    let errorContainer = document.getElementById('security-error-container');
    
    if (!errorContainer) {
        errorContainer = document.createElement('div');
        errorContainer.id = 'security-error-container';
        errorContainer.className = 'alert alert-danger alert-dismissible fade show';
        errorContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;';
        document.body.appendChild(errorContainer);
    }
    
    errorContainer.innerHTML = `
        <strong>Erreur de sécurité:</strong> ${escapeHtml(message)}
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    `;
    
    // Auto-fermeture après 5 secondes
    setTimeout(() => {
        errorContainer.remove();
    }, 5000);
}

/**
 * Échappe les caractères HTML pour éviter XSS
 * @param {string} text - Le texte à échapper
 * @returns {string} Le texte échappé
 */
function escapeHtml(text) {
    const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
    };
    return text.replace(/[&<>"']/g, m => map[m]);
}

// ============================================================================
// 3. GESTION DU RATE LIMITING CLIENT
// ============================================================================

/**
 * Vérifie si une action peut être effectuée (rate limiting côté client)
 * @param {string} action - Nom de l'action
 * @param {number} maxAttempts - Nombre max de tentatives
 * @param {number} timeWindow - Fenêtre de temps en ms
 * @returns {boolean} True si autorisé
 */
function checkClientRateLimit(action, maxAttempts = 5, timeWindow = 60000) {
    const storageKey = `rate_limit_${action}`;
    const now = Date.now();
    
    // Récupérer l'historique
    let history = JSON.parse(localStorage.getItem(storageKey) || '[]');
    
    // Nettoyer les anciennes tentatives
    history = history.filter(timestamp => now - timestamp < timeWindow);
    
    // Vérifier la limite
    if (history.length >= maxAttempts) {
        const oldestAttempt = Math.min(...history);
        const waitTime = Math.ceil((timeWindow - (now - oldestAttempt)) / 1000);
        showSecurityError(`Trop de tentatives. Veuillez attendre ${waitTime} secondes.`);
        return false;
    }
    
    // Ajouter la nouvelle tentative
    history.push(now);
    localStorage.setItem(storageKey, JSON.stringify(history));
    
    return true;
}

// ============================================================================
// 4. FONCTION UTILITAIRE POUR LES PAIEMENTS
// ============================================================================

/**
 * Effectue une requête de paiement sécurisée
 * @param {number} articleId - ID de l'article
 * @returns {Promise} Promesse de la requête
 */
async function initiateSecurePayment(articleId) {
    // Vérifier le rate limit client
    if (!checkClientRateLimit('payment', 3, 60000)) {
        return {
            success: false,
            error: 'Trop de tentatives. Veuillez patienter.'
        };
    }
    
    try {
        const data = addCSRFToken({
            article_id: articleId
        });
        
        const response = await fetch('/api/pay.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data)
        });
        
        const result = await response.json();
        
        if (!response.ok) {
            throw new Error(result.error || 'Erreur de paiement');
        }
        
        return result;
        
    } catch (error) {
        console.error('Erreur paiement:', error);
        showSecurityError(error.message);
        return {
            success: false,
            error: error.message
        };
    }
}

// ============================================================================
// 5. INITIALISATION AUTOMATIQUE
// ============================================================================

// Initialiser quand le DOM est prêt
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSecurity);
} else {
    initializeSecurity();
}

function initializeSecurity() {
    // Configurer fetch avec CSRF automatique
    setupCSRFForFetch();
    
    console.log('✅ Système de sécurité initialisé');
}

// ============================================================================
// 6. EXPORT DES FONCTIONS
// ============================================================================

// Rendre les fonctions disponibles globalement
window.CongoAfriqueSecurity = {
    getCSRFToken,
    addCSRFToken,
    showSecurityError,
    checkClientRateLimit,
    initiateSecurePayment
};


