/**
 * Performance Tracker for Congo-Afrique
 * Collecte les données de performance et les envoie à l'API
 */

(function() {
    // Attendre que la page soit complètement chargée
    window.addEventListener('load', function() {
        // Permettre au navigateur de finir le rendu
        setTimeout(collectPerformanceData, 300);
    });

    /**
     * Collecter les données de performance
     */
    function collectPerformanceData() {
        // Vérifier si l'API Performance est disponible
        if (!window.performance || !window.performance.timing) {
            console.warn('API Performance non supportée par ce navigateur');
            return;
        }

        // Récupérer les données de timing
        const timing = window.performance.timing;
        
        // Calculer le temps de chargement total (en secondes)
        const loadTime = (timing.loadEventEnd - timing.navigationStart) / 1000;
        
        // Collecter les informations sur les ressources
        let resources = [];
        
        if (window.performance.getEntriesByType) {
            resources = window.performance.getEntriesByType('resource').map(function(resource) {
                return {
                    name: resource.name,
                    duration: resource.duration,
                    size: resource.transferSize || 0,
                    type: resource.initiatorType
                };
            });
        }
        
        // Préparer les données à envoyer
        const performanceData = {
            pageUrl: window.location.href,
            loadTime: loadTime,
            userAgent: navigator.userAgent,
            resources: resources,
            screenSize: window.innerWidth + 'x' + window.innerHeight,
            referrer: document.referrer || ''
        };
        
        // Envoyer les données
        sendPerformanceData(performanceData);
    }

    /**
     * Envoyer les données de performance à l'API
     * @param {Object} data Les données à envoyer
     */
    function sendPerformanceData(data) {
        // Créer une requête fetch avec gestion des redirections
        fetch('/api/performance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(data),
            keepalive: true, // Permet d'envoyer même si la page se ferme
            redirect: 'follow' // Suivre les redirections automatiquement
        })
        .then(function(response) {
            // Vérifier si la réponse est OK (200-299)
            if (!response.ok && response.status !== 200) {
                // Ne pas lancer d'erreur pour les codes 4xx/5xx, juste logger
                return response.json().catch(function() {
                    return { success: false, message: 'Erreur ' + response.status };
                });
            }
            return response.json();
        })
        .then(function(responseData) {
            if (responseData && responseData.success) {
                console.debug('Données de performance envoyées avec succès');
            } else if (responseData && responseData.message) {
                // Logger seulement en mode debug
                console.debug('Performance tracking:', responseData.message);
            }
        })
        .catch(function(error) {
            // Utiliser console.debug pour ne pas polluer la console en production
            // Ignorer les erreurs réseau silencieusement
            if (error.name !== 'TypeError' && error.name !== 'NetworkError') {
                console.debug('Performance tracking:', error.message);
            }
        });
    }
})(); 