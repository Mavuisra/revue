/**
 * JavaScript pour le header Congo-Afrique
 * Gère le menu mobile et les interactions
 */
document.addEventListener('DOMContentLoaded', function() {
    // Sélection des éléments
    const menuToggle = document.querySelector('.ca-menu-toggle');
    const navbarMenu = document.querySelector('.ca-navbar-menu');
    const profileBtn = document.querySelector('.ca-profile-btn');
    const dropdownMenu = document.querySelector('.ca-dropdown-menu');
    
    // Fonction pour vérifier si l'appareil est mobile (largeur d'écran inférieure à 768px)
    const isMobile = function() {
        return window.innerWidth < 768;
    };
    
    // Fonction pour ouvrir/fermer le menu mobile
    if (menuToggle && navbarMenu) {
        menuToggle.addEventListener('click', function() {
            const expanded = menuToggle.getAttribute('aria-expanded') === 'true';
            menuToggle.setAttribute('aria-expanded', !expanded);
            
            if (!expanded) {
                navbarMenu.style.transform = 'translateX(0)';
                document.body.style.overflow = 'hidden';
            } else {
                navbarMenu.style.transform = '';
                document.body.style.overflow = '';
            }
        });
    }
    
    // Gestion du dropdown sur mobile et tablette
    if (profileBtn && dropdownMenu) {
        profileBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const expanded = profileBtn.getAttribute('aria-expanded') === 'true';
            profileBtn.setAttribute('aria-expanded', !expanded);
            
            if (!expanded) {
                dropdownMenu.classList.add('show');
            } else {
                dropdownMenu.classList.remove('show');
            }
        });
        
        // Supporter la navigation au clavier
        dropdownMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('keydown', function(event) {
                if (event.key === 'Escape') {
                    dropdownMenu.classList.remove('show');
                    profileBtn.setAttribute('aria-expanded', 'false');
                    profileBtn.focus();
                }
            });
        });
    }
    
    // Fermer les menus en cliquant à l'extérieur
    document.addEventListener('click', function(e) {
        if (navbarMenu && menuToggle && !navbarMenu.contains(e.target) && !menuToggle.contains(e.target)) {
            menuToggle.setAttribute('aria-expanded', 'false');
            navbarMenu.style.transform = '';
            document.body.style.overflow = '';
        }
        
        if (dropdownMenu && profileBtn && !dropdownMenu.contains(e.target) && !profileBtn.contains(e.target)) {
            profileBtn.setAttribute('aria-expanded', 'false');
            dropdownMenu.classList.remove('show');
        }
    });
    
    // Créer la barre de navigation mobile en bas
    function createMobileNavBar() {
        if (!isMobile()) return;
        
        // Vérifier si la barre existe déjà
        if (document.querySelector('.ca-mobile-nav')) return;
        
        // Créer la barre de navigation
        const mobileNav = document.createElement('nav');
        mobileNav.className = 'ca-mobile-nav';
        mobileNav.setAttribute('role', 'navigation');
        mobileNav.setAttribute('aria-label', 'Navigation principale mobile');
        
        // Déterminer la page active
        const currentPage = document.body.getAttribute('data-page') || '';
        
        // Définir les éléments du menu mobile (utilisation du menu principal existant)
        const navItems = [
            { icon: 'bi-house-fill', text: 'Accueil', url: '/', active: currentPage === 'index' },
            { icon: 'bi-journal-richtext', text: 'Archives', url: '/archives', active: currentPage === 'archives' },
            { icon: 'bi-info-circle', text: 'À propos', url: '/a-propos', active: currentPage === 'a-propos' },
            { icon: 'bi-send', text: 'Soumettre', url: '/soumettre-article', active: currentPage === 'soumettre-article' },
            { icon: 'bi-envelope', text: 'Contact', url: '/contact', active: currentPage === 'contact' },
            { icon: 'bi-cart', text: 'Mes achats', url: '/membre/mes-achats', active: currentPage === 'mes-achats' },
            { icon: 'bi-person', text: 'Profil', url: '/membre/profil', active: currentPage === 'profil', special: 'profile' }
        ];
        
        // Construire les éléments de navigation
        navItems.forEach((item, index) => {
            const navItem = document.createElement('a');
            navItem.className = 'ca-mobile-nav-item' + (item.active ? ' active' : '');
            // Ajouter un indice pour l'animation séquentielle
            navItem.style.setProperty('--item-index', index);
            
            // Obtenir le chemin de base
            const basePath = getBasePath();
            navItem.href = item.url;
            
            // Actions spéciales pour certains boutons
            if (item.special === 'profile') {
                navItem.addEventListener('click', function(e) {
                    e.preventDefault();
                    const profileBtn = document.querySelector('.ca-profile-btn');
                    const isLoggedIn = document.body.hasAttribute('data-user-logged-in');
                    
                    if (!isLoggedIn) {
                        // Utilisateur non connecté, afficher le modal de connexion/inscription
                        showLoginModal();
                    } else if (profileBtn) {
                        // Utilisateur connecté, afficher le menu utilisateur
                        showUserModal();
                    } else {
                        window.location.href = this.href;
                    }
                });
            }
            
            // Ajouter l'effet de vague (ripple) sur les éléments du menu
            navItem.addEventListener('click', createRippleEffect);
            
            const icon = document.createElement('i');
            icon.className = 'bi ' + item.icon;
            navItem.appendChild(icon);
            
            const span = document.createElement('span');
            span.textContent = item.text;
            navItem.appendChild(span);
            
            mobileNav.appendChild(navItem);
        });
        
        // Ajouter la barre à la page
        document.body.appendChild(mobileNav);
        
        // Appliquer des effets tactiles
        applyTouchEffects();
    }
    
    // Fonction pour créer l'effet de vague quand on clique sur un élément
    function createRippleEffect(event) {
        const navItem = this;
        const ripple = document.createElement('span');
        ripple.className = 'ca-ripple';
        
        // Calculer la position du clic par rapport à l'élément
        const rect = navItem.getBoundingClientRect();
        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;
        
        // Positionner la vague à l'endroit du clic
        ripple.style.left = x + 'px';
        ripple.style.top = y + 'px';
        
        // Ajouter l'élément de vague
        navItem.appendChild(ripple);
        
        // Supprimer l'élément après l'animation
        setTimeout(() => {
            ripple.remove();
        }, 600);
    }
    
    // Fonction utilitaire pour obtenir le chemin de base
    function getBasePath() {
        // Utiliser un chemin absolu depuis la racine du site
        const host = window.location.origin;
        return host + '/';
    }
    
    // Appliquer des effets tactiles pour simuler le comportement d'une app
    function applyTouchEffects() {
        const touchElements = document.querySelectorAll('.ca-mobile-nav-item, .ca-btn, .ca-menu-toggle');
        
        touchElements.forEach(el => {
            el.addEventListener('touchstart', function() {
                this.style.transform = 'scale(0.96)';
            });
            
            el.addEventListener('touchend', function() {
                this.style.transform = '';
            });
        });
    }
    
    // Créer la barre mobile au chargement
    createMobileNavBar();
    
    // Recréer la barre si la taille de l'écran change
    window.addEventListener('resize', function() {
        const mobileNav = document.querySelector('.ca-mobile-nav');
        
        if (isMobile() && !mobileNav) {
            createMobileNavBar();
        } else if (!isMobile() && mobileNav) {
            mobileNav.remove();
        }
    });
    
    // Initialiser AOS si disponible
    if (typeof AOS !== 'undefined') {
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true
        });
    }
    
    // Créer et afficher le modal de connexion/inscription
    function showLoginModal() {
        // Vérifier si le modal existe déjà
        let loginModal = document.getElementById('ca-login-modal');
        
        if (!loginModal) {
            // Créer le modal
            loginModal = document.createElement('div');
            loginModal.id = 'ca-login-modal';
            loginModal.className = 'ca-modal';
            loginModal.setAttribute('role', 'dialog');
            loginModal.setAttribute('aria-labelledby', 'loginModalTitle');
            loginModal.setAttribute('aria-modal', 'true');
            
            // Obtenir le chemin de base pour les liens
            const basePath = getBasePath();
            
            // Contenu du modal
            loginModal.innerHTML = `
                <div class="ca-modal-content">
                    <div class="ca-modal-header">
                        <h4 id="loginModalTitle"><i class="bi bi-person-circle"></i> Espace membre</h4>
                        <button type="button" class="ca-modal-close" aria-label="Fermer">×</button>
                    </div>
                    <div class="ca-modal-body">
                        <p class="ca-modal-text">Connectez-vous pour accéder à votre espace personnel ou créez un compte pour rejoindre notre communauté.</p>
                        <div class="ca-login-options">
                            <a href="/membre/connexion" class="ca-btn ca-btn-lg ca-btn-primary w-100 mb-3">
                                <i class="bi bi-box-arrow-in-right"></i> Connexion
                            </a>
                            <a href="/membre/inscription" class="ca-btn ca-btn-lg ca-btn-outline w-100">
                                <i class="bi bi-person-plus"></i> Inscription
                            </a>
                        </div>
                    </div>
                </div>
            `;
            
            // Ajouter le modal au body
            document.body.appendChild(loginModal);
            
            // Gestionnaire pour fermer le modal
            const closeBtn = loginModal.querySelector('.ca-modal-close');
            closeBtn.addEventListener('click', function() {
                loginModal.classList.remove('show');
                // Retirer le fond assombri
                document.body.classList.remove('modal-open');
                setTimeout(() => {
                    loginModal.style.display = 'none';
                }, 300);
            });
            
            // Fermer le modal en cliquant en dehors
            loginModal.addEventListener('click', function(e) {
                if (e.target === loginModal) {
                    closeBtn.click();
                }
            });
            
            // Fermer avec la touche Echap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && loginModal.classList.contains('show')) {
                    closeBtn.click();
                }
            });
            
            // Accent sur le premier bouton pour l'accessibilité
            setTimeout(() => {
                const firstButton = loginModal.querySelector('a.ca-btn');
                if (firstButton) {
                    firstButton.focus();
                }
            }, 100);
        }
        
        // Afficher le modal
        loginModal.style.display = 'block';
        document.body.classList.add('modal-open');
        // Une petite pause pour permettre à l'animation de transition
        setTimeout(() => {
            loginModal.classList.add('show');
        }, 10);
    }
    
    // Créer et afficher le modal utilisateur connecté
    function showUserModal() {
        // Vérifier si le modal existe déjà
        let userModal = document.getElementById('ca-user-modal');
        
        if (!userModal) {
            // Créer le modal
            userModal = document.createElement('div');
            userModal.id = 'ca-user-modal';
            userModal.className = 'ca-modal ca-user-modal';
            userModal.setAttribute('role', 'dialog');
            userModal.setAttribute('aria-labelledby', 'userModalTitle');
            userModal.setAttribute('aria-modal', 'true');
            
            // Obtenir le chemin de base pour les liens
            const basePath = getBasePath();
            
            // Récupérer le nom d'utilisateur (à adapter selon votre système)
            const userName = document.body.getAttribute('data-user-name') || 'Utilisateur';
            
            // Contenu du modal
            userModal.innerHTML = `
                <div class="ca-modal-content">
                    <div class="ca-modal-header">
                        <h4 id="userModalTitle">
                            <i class="bi bi-person-circle"></i>
                            <span class="user-name">${userName}</span>
                        </h4>
                        <button type="button" class="ca-modal-close" aria-label="Fermer">×</button>
                    </div>
                    <div class="ca-modal-body p-0">
                        <div class="ca-user-menu">
                            <a href="${basePath}membre/profil" class="ca-user-menu-item">
                                <i class="bi bi-person-vcard"></i>
                                <span>Mon compte</span>
                            </a>
                            <a href="${basePath}membre/tableau-de-bord" class="ca-user-menu-item">
                                <i class="bi bi-speedometer2"></i>
                                <span>Tableau de bord</span>
                            </a>
                            <a href="${basePath}membre/messages" class="ca-user-menu-item">
                                <i class="bi bi-envelope"></i>
                                <span>Messages</span>
                                <span class="ca-badge">3</span>
                            </a>
                            <a href="${basePath}membre/mes-articles" class="ca-user-menu-item">
                                <i class="bi bi-journal-text"></i>
                                <span>Mes articles</span>
                            </a>
                            <a href="${basePath}membre/mes-articles" class="ca-user-menu-item">
                                <i class="bi bi-mortarboard"></i>
                                <span>Scientifiques</span>
                            </a>
                            <a href="${basePath}membre/profil" class="ca-user-menu-item">
                                <i class="bi bi-person-gear"></i>
                                <span>Mon profil</span>
                            </a>
                        </div>
                    </div>
                    <div class="ca-modal-footer">
                        <a href="${basePath}membre/deconnexion" class="ca-user-menu-item ca-logout-item">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Se déconnecter</span>
                        </a>
                    </div>
                </div>
            `;
            
            // Ajouter le modal au body
            document.body.appendChild(userModal);
            
            // Gestionnaire pour fermer le modal
            const closeBtn = userModal.querySelector('.ca-modal-close');
            closeBtn.addEventListener('click', function() {
                userModal.classList.remove('show');
                // Retirer le fond assombri
                document.body.classList.remove('modal-open');
                setTimeout(() => {
                    userModal.style.display = 'none';
                }, 300);
            });
            
            // Fermer le modal en cliquant en dehors
            userModal.addEventListener('click', function(e) {
                if (e.target === userModal) {
                    closeBtn.click();
                }
            });
            
            // Fermer avec la touche Echap
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && userModal.classList.contains('show')) {
                    closeBtn.click();
                }
            });
            
            // Effet ripple sur les éléments du menu
            const menuItems = userModal.querySelectorAll('.ca-user-menu-item');
            menuItems.forEach(item => {
                item.addEventListener('click', createRippleEffect);
            });
        }
        
        // Afficher le modal
        userModal.style.display = 'block';
        document.body.classList.add('modal-open');
        // Une petite pause pour permettre à l'animation de transition
        setTimeout(() => {
            userModal.classList.add('show');
        }, 10);
    }

    // Fonction pour créer et afficher le modal de recherche d'archives
    function showArchiveSearchModal() {
        // Supprimer l'ancien modal s'il existe
        const oldModal = document.getElementById('ca-archive-search-modal');
        if (oldModal) {
            oldModal.parentNode.removeChild(oldModal);
        }
        
        // Obtenir l'année courante
        const currentYear = new Date().getFullYear();
        
        // Créer le contenu HTML complet pour le modal
        const modalHTML = `
        <div id="ca-archive-search-modal" style="
            position: fixed;
            top: 0;
            right: 0;
            bottom: 0;
            width: 400px;
            background-color: white;
            box-shadow: -5px 0px 25px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            display: flex;
            flex-direction: column;
            transform: translateX(100%);
            transition: transform 0.3s ease-out;">
            
            <div style="
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 1rem;
                border-bottom: 1px solid rgba(0, 0, 0, 0.1);">
                
                <h4 style="
                    margin: 0;
                    color: #333;
                    font-size: 1.25rem;
                    display: flex;
                    align-items: center;
                    gap: 0.5rem;">
                    <i class="bi bi-search" style="color: #009d3d;"></i>
                    <span>Rechercher dans les archives</span>
                </h4>
                
                <button type="button" id="ca-modal-close" style="
                    background: none;
                    border: none;
                    font-size: 1.5rem;
                    line-height: 1;
                    padding: 0;
                    cursor: pointer;
                    color: #999;">×</button>
            </div>
            
            <div style="
                padding: 1.5rem;
                overflow-y: auto;
                flex: 1;">
                
                <form id="archiveSearchForm" method="GET" action="${getBasePath()}recherche">
                    <div style="margin-bottom: 1.5rem;">
                        <div style="position: relative;">
                            <i class="bi bi-search" style="
                                position: absolute;
                                left: 12px;
                                top: 50%;
                                transform: translateY(-50%);
                                color: #009d3d;"></i>
                            
                            <input type="text" 
                                   name="q" 
                                   class="form-control" 
                                   placeholder="Rechercher un article, un auteur..."
                                   style="
                                    height: 50px;
                                    border-radius: 25px;
                                    padding-left: 40px;
                                    border: 2px solid rgba(0, 157, 61, 0.1);
                                    width: 100%;
                                    box-sizing: border-box;">
                        </div>
                    </div>
                    
                    <div>
                        <div style="margin-bottom: 1.5rem;">
                            <label style="
                                display: flex;
                                align-items: center;
                                gap: 8px;
                                margin-bottom: 8px;
                                font-weight: 500;
                                color: #555;">
                                <i class="bi bi-tags" style="color: #009d3d;"></i>
                                Catégorie
                            </label>
                            
                            <select name="category" class="form-select" style="
                                height: 45px;
                                border-radius: 12px;
                                border: 2px solid rgba(0, 157, 61, 0.1);
                                padding: 0 15px;
                                width: 100%;
                                box-sizing: border-box;">
                                <option value="">Toutes les catégories</option>
                                <option value="Economie">Économie</option>
                                <option value="Politique">Politique</option>
                                <option value="Social">Social</option>
                                <option value="Culture">Culture</option>
                                <option value="Education">Éducation</option>
                            </select>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <label style="
                                display: flex;
                                align-items: center;
                                gap: 8px;
                                margin-bottom: 8px;
                                font-weight: 500;
                                color: #555;">
                                <i class="bi bi-calendar" style="color: #009d3d;"></i>
                                Année
                            </label>
                            
                            <select name="year" class="form-select" style="
                                height: 45px;
                                border-radius: 12px;
                                border: 2px solid rgba(0, 157, 61, 0.1);
                                padding: 0 15px;
                                width: 100%;
                                box-sizing: border-box;">
                                <option value="">Toutes les années</option>
                                ${Array.from({length: currentYear - 1960 + 1}, (_, i) => {
                                    const year = currentYear - i;
                                    return `<option value="${year}">${year}</option>`;
                                }).join('')}
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn" style="
                        height: 50px;
                        border-radius: 25px;
                        background-color: #009d3d;
                        color: white;
                        border: none;
                        font-weight: 500;
                        display: flex;
                        align-items: center;
                        justify-content: center;
                        gap: 8px;
                        width: 100%;
                        cursor: pointer;">
                        <i class="bi bi-search"></i>
                        Rechercher
                    </button>
                </form>
            </div>
        </div>
        
        <div id="ca-modal-overlay" style="
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 9998;
            opacity: 0;
            transition: opacity 0.3s ease-out;"></div>
        `;
        
        // Ajouter le HTML au body
        const tempDiv = document.createElement('div');
        tempDiv.innerHTML = modalHTML;
        
        // Ajouter les éléments au DOM
        const overlay = tempDiv.querySelector('#ca-modal-overlay');
        const modal = tempDiv.querySelector('#ca-archive-search-modal');
        
        document.body.appendChild(overlay);
        document.body.appendChild(modal);
        
        // Animation d'entrée
        setTimeout(() => {
            overlay.style.opacity = '1';
            modal.style.transform = 'translateX(0)';
            
            // Focus sur le champ de recherche
            const searchInput = modal.querySelector('input[name="q"]');
            if (searchInput) searchInput.focus();
        }, 50);
        
        // Comportement mobile
        const isMobile = window.innerWidth < 768;
        if (isMobile) {
            modal.style.width = '85%';
        }
        
        // Gestionnaire pour fermer le modal
        const closeModal = () => {
            overlay.style.opacity = '0';
            modal.style.transform = 'translateX(100%)';
            
            setTimeout(() => {
                if (document.body.contains(overlay)) document.body.removeChild(overlay);
                if (document.body.contains(modal)) document.body.removeChild(modal);
            }, 300);
        };
        
        // Attacher les événements de fermeture
        const closeBtn = modal.querySelector('#ca-modal-close');
        if (closeBtn) closeBtn.addEventListener('click', closeModal);
        
        overlay.addEventListener('click', closeModal);
        
        // Fermer avec la touche Echap
        const handleEsc = (e) => {
            if (e.key === 'Escape') {
                closeModal();
                document.removeEventListener('keydown', handleEsc);
            }
        };
        
        document.addEventListener('keydown', handleEsc);
    }

    // Ajouter le bouton de recherche à la barre de navigation mobile
    function addSearchButtonToMobileNav() {
        const mobileNav = document.querySelector('.ca-mobile-nav');
        if (!mobileNav) return;

        // Créer le bouton de recherche flottant s'il n'existe pas déjà
        if (!document.querySelector('.ca-search-fab')) {
            const searchFab = document.createElement('button');
            searchFab.className = 'ca-search-fab';
            searchFab.innerHTML = '<i class="bi bi-search"></i>';
            searchFab.setAttribute('aria-label', 'Rechercher dans les archives');
            
            // Styles du bouton
            const fabStyles = {
                position: 'fixed',
                bottom: '80px',
                right: '20px',
                width: '56px',
                height: '56px',
                borderRadius: '50%',
                backgroundColor: '#009d3d',
                color: 'white',
                border: 'none',
                boxShadow: '0 4px 12px rgba(0, 157, 61, 0.3)',
                display: 'flex',
                alignItems: 'center',
                justifyContent: 'center',
                fontSize: '1.25rem',
                zIndex: '1000',
                cursor: 'pointer',
                transition: 'transform 0.3s, box-shadow 0.3s'
            };
            
            // Appliquer les styles
            Object.assign(searchFab.style, fabStyles);
            
            // Ajouter le bouton au body
            document.body.appendChild(searchFab);
            
            // Gestionnaire de clic
            searchFab.addEventListener('click', showArchiveSearchModal);
            
            // Effet hover
            searchFab.addEventListener('mouseenter', function() {
                this.style.transform = 'scale(1.1)';
                this.style.boxShadow = '0 6px 16px rgba(0, 157, 61, 0.4)';
            });
            
            searchFab.addEventListener('mouseleave', function() {
                this.style.transform = 'scale(1)';
                this.style.boxShadow = '0 4px 12px rgba(0, 157, 61, 0.3)';
            });
        }
    }

    // Styles pour l'interface de recherche mobile
    const searchStyles = document.createElement('style');
    searchStyles.textContent = `
        .ca-modal {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 1050;
            display: none;
            overflow-y: auto;
        }

        .ca-modal.show {
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .ca-search-fab {
            position: fixed;
            bottom: 80px;
            right: 20px;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: var(--ca-primary, #009d3d);
            color: white;
            border: none;
            box-shadow: 0 4px 12px rgba(0, 157, 61, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            z-index: 1000;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .ca-search-fab:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 16px rgba(0, 157, 61, 0.4);
        }

        .ca-archive-search-modal .ca-modal-content {
            width: 90%;
            max-width: 450px;
            background: white;
            margin: 0 auto;
            border-radius: 16px;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
            position: relative;
            transform: translateY(0);
            transition: transform 0.3s ease;
        }

        .ca-modal-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            border-bottom: 1px solid rgba(0, 0, 0, 0.1);
        }

        .ca-modal-header h4 {
            margin: 0;
            color: #333;
            font-size: 1.25rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .ca-modal-body {
            padding: 1.5rem;
        }

        .ca-modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
            padding: 0;
            color: #999;
            transition: color 0.2s;
        }

        .ca-modal-close:hover {
            color: #333;
        }

        .archive-search-form .search-input-wrapper {
            position: relative;
        }

        .archive-search-form .search-input-wrapper i {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: var(--ca-primary, #009d3d);
        }

        .archive-search-form .search-input-wrapper input {
            height: 50px;
            border-radius: 25px;
            padding-left: 40px;
            border: 2px solid rgba(0, 157, 61, 0.1);
            transition: all 0.3s;
            width: 100%;
        }

        .archive-search-form .search-input-wrapper input:focus {
            border-color: var(--ca-primary, #009d3d);
            box-shadow: 0 0 0 3px rgba(0, 157, 61, 0.1);
            outline: none;
        }

        .archive-search-form .filter-label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 8px;
            font-weight: 500;
            color: #555;
        }

        .archive-search-form .form-select {
            height: 45px;
            border-radius: 12px;
            border: 2px solid rgba(0, 157, 61, 0.1);
            padding: 0 15px;
            width: 100%;
            background-color: white;
            transition: all 0.3s;
        }

        .archive-search-form .form-select:focus {
            border-color: var(--ca-primary, #009d3d);
            box-shadow: 0 0 0 3px rgba(0, 157, 61, 0.1);
            outline: none;
        }

        .btn-ca-primary {
            height: 50px;
            border-radius: 25px;
            background: var(--ca-primary, #009d3d);
            color: white;
            border: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-ca-primary:hover {
            background: var(--ca-primary-dark, #008031);
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 157, 61, 0.3);
        }

        .text-ca-primary {
            color: var(--ca-primary, #009d3d) !important;
        }

        @media (max-width: 767px) {
            .ca-archive-search-modal .ca-modal-content {
                width: 100%;
                max-width: none;
                margin: 0;
                border-radius: 16px 16px 0 0;
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
            }
            
            .ca-modal.show {
                align-items: flex-end;
            }
        }
    `;

    document.head.appendChild(searchStyles);

    // Ajouter le bouton de recherche lors du chargement de la page
    if (document.body.getAttribute('data-page') === 'archives') {
        addSearchButtonToMobileNav();
    }
}); 