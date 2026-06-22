// Fichier JavaScript principal pour le site

/**
 * Congo-Afrique - Fichier JavaScript principal
 * 
 * Ce fichier contient les fonctionnalités principales du site
 * y compris les animations, les interactions et les fonctionnalités dynamiques.
 */

// Attendre que le DOM soit complètement chargé
document.addEventListener('DOMContentLoaded', function() {
    console.log('Congo-Afrique - Chargement terminé');
    
    // Initialiser les composants
    initHeaderComponents();
    initAnimations();
    initFormValidation();
    
    // Détecter les performances et ajuster en conséquence
    detectPerformance();

    // Gestion des modals d'auteurs
    const authorModals = document.querySelectorAll('.modal');
    authorModals.forEach(modal => {
        modal.addEventListener('show.bs.modal', function() {
            const card = document.querySelector(`[data-bs-target="#${this.id}"]`);
            if (card) {
                card.style.pointerEvents = 'none';
            }
        });

        modal.addEventListener('hidden.bs.modal', function() {
            const card = document.querySelector(`[data-bs-target="#${this.id}"]`);
            if (card) {
                // Petit délai pour éviter le re-clic accidentel
                setTimeout(() => {
                    card.style.pointerEvents = 'auto';
                }, 300);
            }
        });

        // Empêcher la fermeture de la modal lors du clic à l'intérieur
        modal.querySelector('.modal-content').addEventListener('click', function(e) {
            e.stopPropagation();
        });
    });
});

/**
 * Initialise les composants d'en-tête (menu mobile, recherche, etc.)
 */
function initHeaderComponents() {
    // Menu mobile
    const menuToggle = document.querySelector('.ca-menu-toggle');
    const navbarMenu = document.querySelector('.ca-navbar-menu');
    
    if (menuToggle && navbarMenu) {
        menuToggle.addEventListener('click', function() {
            navbarMenu.classList.toggle('is-active');
            menuToggle.setAttribute('aria-expanded', 
                menuToggle.getAttribute('aria-expanded') === 'true' ? 'false' : 'true'
            );
        });
    }
    
    // Recherche
    const searchForm = document.querySelector('.ca-search-form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const input = this.querySelector('input');
            if (input && !input.value.trim()) {
                e.preventDefault();
            }
        });
    }
}

/**
 * Initialise les animations du site
 */
function initAnimations() {
    // Animation des éléments au défilement
    const animatedElements = document.querySelectorAll('.animate-on-scroll');
    
    if ('IntersectionObserver' in window && animatedElements.length > 0) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.1 });
        
        animatedElements.forEach(el => observer.observe(el));
    } else {
        // Fallback pour les navigateurs qui ne supportent pas IntersectionObserver
        animatedElements.forEach(el => el.classList.add('animated'));
    }
}

/**
 * Initialise la validation des formulaires
 */
function initFormValidation() {
    const forms = document.querySelectorAll('form.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                e.stopPropagation();
            }
            
            this.classList.add('was-validated');
        });
    });
}

/**
 * Détecte les performances du navigateur et ajuste le site en conséquence
 */
function detectPerformance() {
    // Mesurer le temps de chargement
    const loadTime = window.performance.timing.domContentLoadedEventEnd - 
                     window.performance.timing.navigationStart;
    
    // Envoyer les données de performance au serveur (si nécessaire)
    // Utiliser fetch au lieu de sendBeacon pour pouvoir envoyer du JSON correctement
    if (window.fetch) {
        const perfData = {
            pageUrl: window.location.href,
            loadTime: loadTime / 1000, // Convertir en secondes
            userAgent: navigator.userAgent,
            timestamp: new Date().toISOString(),
            screenSize: window.screen.width + 'x' + window.screen.height,
            referrer: document.referrer || ''
        };
        
        // Envoyer de manière asynchrone sans bloquer
        fetch('/api/performance.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(perfData),
            keepalive: true // Permet d'envoyer même si la page se ferme
        }).catch(function(error) {
            // Ignorer silencieusement les erreurs pour ne pas polluer la console
            console.debug('Performance tracking:', error.message);
        });
    }
    
    // Ajuster l'interface en fonction des performances
    if (loadTime > 3000) {
        // Réduire les animations pour les appareils lents
        document.documentElement.classList.add('reduce-animations');
    }
}
