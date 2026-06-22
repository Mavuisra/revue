/**
 * Fichier JavaScript principal pour remplacer les fonctionnalités de Bootstrap
 */
document.addEventListener('DOMContentLoaded', function() {
    // Fonction utilitaire pour détecter les appareils mobiles
    const isMobile = function() {
        return window.innerWidth < 768;
    };

    // Fonction utilitaire pour détecter les tablettes
    const isTablet = function() {
        return window.innerWidth >= 768 && window.innerWidth < 992;
    };

    // Fonction utilitaire pour détecter les écrans de bureau
    const isDesktop = function() {
        return window.innerWidth >= 992;
    };

    // Gestion du menu hamburger
    const navbarToggler = document.querySelector('.navbar-toggler');
    const navbarCollapse = document.querySelector('.navbar-collapse');
    
    if (navbarToggler && navbarCollapse) {
        navbarToggler.addEventListener('click', function() {
            navbarCollapse.classList.toggle('show');
            // Ajouter une classe au body pour éviter le défilement
            if (navbarCollapse.classList.contains('show')) {
                document.body.style.overflow = 'hidden';
            } else {
                document.body.style.overflow = '';
            }
        });
    }
    
    // Gestion des dropdowns
    const dropdowns = document.querySelectorAll('.dropdown');
    
    dropdowns.forEach(function(dropdown) {
        const dropdownToggle = dropdown.querySelector('.dropdown-toggle');
        const dropdownMenu = dropdown.querySelector('.dropdown-menu');
        
        if (dropdownToggle && dropdownMenu) {
            dropdownToggle.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Fermer tous les autres dropdowns
                document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
                    if (menu !== dropdownMenu) {
                        menu.classList.remove('show');
                    }
                });
                
                dropdownMenu.classList.toggle('show');
            });
        }
    });
    
    // Fermer les dropdowns quand on clique ailleurs
    document.addEventListener('click', function(e) {
        document.querySelectorAll('.dropdown-menu.show').forEach(function(menu) {
            if (!menu.parentElement.contains(e.target)) {
                menu.classList.remove('show');
            }
        });
    });
    
    // Gestion des carousels
    const carousels = document.querySelectorAll('.carousel');
    
    carousels.forEach(function(carousel) {
        const items = carousel.querySelectorAll('.carousel-item');
        const indicators = carousel.querySelectorAll('.carousel-indicators button');
        const prevButton = carousel.querySelector('.carousel-control-prev');
        const nextButton = carousel.querySelector('.carousel-control-next');
        
        // Si aucun élément, ne pas initialiser
        if (items.length === 0) return;

        let activeIndex = 0;
        
        // Initialisation
        items[activeIndex].classList.add('active');
        if (indicators.length > 0) {
            indicators[activeIndex].classList.add('active');
        }
        
        // Fonction pour changer de slide
        const goToSlide = function(index) {
            items[activeIndex].classList.remove('active');
            if (indicators.length > 0) {
                indicators[activeIndex].classList.remove('active');
            }
            
            activeIndex = (index + items.length) % items.length;
            
            items[activeIndex].classList.add('active');
            if (indicators.length > 0) {
                indicators[activeIndex].classList.add('active');
            }
        };
        
        // Navigation avec les boutons
        if (prevButton) {
            prevButton.addEventListener('click', function() {
                goToSlide(activeIndex - 1);
            });
        }
        
        if (nextButton) {
            nextButton.addEventListener('click', function() {
                goToSlide(activeIndex + 1);
            });
        }
        
        // Navigation avec les indicateurs
        if (indicators.length > 0) {
            indicators.forEach(function(indicator, index) {
                indicator.addEventListener('click', function() {
                    goToSlide(index);
                });
            });
        }
        
        // Auto-rotation si data-ride="carousel"
        if (carousel.getAttribute('data-ride') === 'carousel' || carousel.getAttribute('data-bs-ride') === 'carousel') {
            const interval = parseInt(carousel.getAttribute('data-interval') || carousel.getAttribute('data-bs-interval') || 5000, 10);
            setInterval(function() {
                goToSlide(activeIndex + 1);
            }, interval);
        }

        // Gestion du swipe sur mobile
        let touchStartX = 0;
        let touchEndX = 0;

        carousel.addEventListener('touchstart', function(e) {
            touchStartX = e.changedTouches[0].screenX;
        }, { passive: true });

        carousel.addEventListener('touchend', function(e) {
            touchEndX = e.changedTouches[0].screenX;
            handleSwipe();
        }, { passive: true });

        function handleSwipe() {
            // Détection du swipe (seuil de 50px)
            if (touchEndX < touchStartX - 50) {
                // Swipe gauche -> Next slide
                goToSlide(activeIndex + 1);
            } else if (touchEndX > touchStartX + 50) {
                // Swipe droit -> Previous slide
                goToSlide(activeIndex - 1);
            }
        }
    });
    
    // Animations de défilement (remplace AOS)
    const animatedElements = document.querySelectorAll('[data-aos]');
    
    const isElementInViewport = function(el) {
        const rect = el.getBoundingClientRect();
        return (
            rect.top <= (window.innerHeight || document.documentElement.clientHeight) * 0.85 &&
            rect.bottom >= 0
        );
    };
    
    const animateElements = function() {
        animatedElements.forEach(function(element) {
            if (isElementInViewport(element) && !element.classList.contains('aos-animate')) {
                // Ajout d'un délai optionnel basé sur l'attribut data-aos-delay
                const delay = element.getAttribute('data-aos-delay') || 0;
                setTimeout(function() {
                    element.classList.add('aos-animate');
                }, delay);
            }
        });
    };
    
    // Animation initiale
    setTimeout(animateElements, 100);
    
    // Animation au défilement
    window.addEventListener('scroll', animateElements);
    
    // Tooltips (remplace Bootstrap Tooltips)
    const tooltipTriggers = document.querySelectorAll('[title]');
    
    // Créer un conteneur unique pour tous les tooltips
    const tooltipContainer = document.createElement('div');
    tooltipContainer.className = 'tooltip-container';
    tooltipContainer.style.position = 'absolute';
    tooltipContainer.style.top = '0';
    tooltipContainer.style.left = '0';
    tooltipContainer.style.width = '0';
    tooltipContainer.style.height = '0';
    tooltipContainer.style.overflow = 'visible';
    tooltipContainer.style.pointerEvents = 'none';
    tooltipContainer.style.zIndex = '9999';
    document.body.appendChild(tooltipContainer);
    
    // Un seul élément tooltip qui sera réutilisé
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.style.position = 'absolute';
    tooltip.style.display = 'none';
    tooltipContainer.appendChild(tooltip);
    
    tooltipTriggers.forEach(function(trigger) {
        const title = trigger.getAttribute('title');
        if (title) {
            // Supprimer l'attribut title pour éviter le tooltip natif
            trigger.removeAttribute('title');
            trigger.dataset.tooltip = title;
            
            // Gestionnaires d'événements
            trigger.addEventListener('mouseenter', function() {
                tooltip.innerHTML = trigger.dataset.tooltip;
                tooltip.style.display = 'block';
                
                const rect = trigger.getBoundingClientRect();
                
                // Position responsive du tooltip
                if (isMobile()) {
                    // Sur mobile, positionner le tooltip au-dessus de l'élément
                    tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 5) + 'px';
                    tooltip.style.left = '50%';
                    tooltip.style.transform = 'translateX(-50%)';
                } else {
                    // Sur desktop, positionner selon l'espace disponible
                    tooltip.style.top = (rect.top + window.scrollY - tooltip.offsetHeight - 10) + 'px';
                    tooltip.style.left = (rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2)) + 'px';
                }
                
                tooltip.classList.add('show');
            });
            
            trigger.addEventListener('mouseleave', function() {
                tooltip.classList.remove('show');
                setTimeout(() => {
                    if (!tooltip.classList.contains('show')) {
                        tooltip.style.display = 'none';
                    }
                }, 300); // Délai correspondant à la durée de transition CSS
            });
        }
    });
    
    // Gestion des modals
    const modalTriggers = document.querySelectorAll('[data-toggle="modal"], [data-bs-toggle="modal"]');
    
    modalTriggers.forEach(function(trigger) {
        const modalId = trigger.getAttribute('data-target') || trigger.getAttribute('data-bs-target');
        const modal = document.querySelector(modalId);
        
        if (modal) {
            const closeButtons = modal.querySelectorAll('[data-dismiss="modal"], [data-bs-dismiss="modal"], .btn-close');
            
            trigger.addEventListener('click', function(e) {
                e.preventDefault();
                modal.classList.add('show');
                document.body.classList.add('modal-open');
            });
            
            closeButtons.forEach(function(button) {
                button.addEventListener('click', function() {
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');
                });
            });
            
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    modal.classList.remove('show');
                    document.body.classList.remove('modal-open');
                }
            });
        }
    });
    
    // Gestion des onglets/tabs
    const tabTriggers = document.querySelectorAll('[data-toggle="tab"], [data-bs-toggle="tab"]');
    
    tabTriggers.forEach(function(trigger) {
        trigger.addEventListener('click', function(e) {
            e.preventDefault();
            
            const target = document.querySelector(trigger.getAttribute('href') || trigger.getAttribute('data-bs-target'));
            const tabPane = trigger.closest('.nav-tabs, .nav-pills');
            const tabContent = document.querySelector('.tab-content');
            
            if (tabPane && tabContent && target) {
                // Désactiver tous les onglets
                tabPane.querySelectorAll('.nav-link').forEach(function(tab) {
                    tab.classList.remove('active');
                });
                
                // Désactiver tous les contenus
                tabContent.querySelectorAll('.tab-pane').forEach(function(pane) {
                    pane.classList.remove('active', 'show');
                });
                
                // Activer l'onglet cliqué
                trigger.classList.add('active');
                target.classList.add('active', 'show');
            }
        });
    });

    // Effet de scroll sur la navbar
    const navbar = document.querySelector('.navbar');
    
    if (navbar) {
        const handleScroll = function() {
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        };
        
        // Vérifier au chargement initial
        handleScroll();
        
        // Surveiller le scroll
        window.addEventListener('scroll', handleScroll);
    }

    // Smooth scroll pour les liens d'ancrage
    const smoothScrollLinks = document.querySelectorAll('a[href^="#"]:not([href="#"])');
    
    smoothScrollLinks.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            
            if (targetElement) {
                // Fermer le menu mobile si ouvert
                if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                    navbarCollapse.classList.remove('show');
                }
                
                // Calculer l'offset pour la navbar fixe
                const navbarHeight = navbar ? navbar.offsetHeight : 0;
                const offset = targetElement.getBoundingClientRect().top + window.pageYOffset - navbarHeight - 20;

                window.scrollTo({
                    top: offset,
                    behavior: 'smooth'
                });
            }
        });
    });

    // Gestion responsive des écrans
    const handleResponsiveChanges = function() {
        // Sur mobile, ajuster automatiquement les menus dropdown
        if (isMobile()) {
            // Fermer la navbar si elle est ouverte
            if (navbarCollapse && navbarCollapse.classList.contains('show')) {
                navbarCollapse.classList.remove('show');
            }
        }
    };

    // Appliquer les ajustements responsifs au chargement
    handleResponsiveChanges();

    // Réajuster lors du redimensionnement de la fenêtre
    window.addEventListener('resize', handleResponsiveChanges);

    // Gestionnaire d'effet de scroll pour le header
    function handleScrollEffect() {
        const scrolled = window.scrollY > 50;
        document.body.classList.toggle('scrolled', scrolled);
        
        // Ajuster la taille du header et son apparence
        const header = document.querySelector('.main-header');
        if (header) {
            if (scrolled) {
                header.classList.add('scrolled');
                header.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.15)';
            } else {
                header.classList.remove('scrolled');
                header.style.boxShadow = '0 2px 8px rgba(0, 0, 0, 0.1)';
            }
        }
        
        // Ajuster le padding-top du contenu principal
        adjustContentPadding();
    }
    
    // Fonction pour ajuster le padding du contenu en fonction de la hauteur réelle du header
    function adjustContentPadding() {
        const header = document.querySelector('.ca-header-wrapper') || document.querySelector('.main-header');
        if (header) {
            const headerHeight = header.offsetHeight;
            document.body.style.paddingTop = headerHeight + 'px';
            
            // Ajuster aussi les éléments with main avec des classes
            const mainElements = document.querySelectorAll('main');
            if (mainElements.length > 0) {
                mainElements.forEach(main => {
                    // Supprimer toutes les classes mt-*
                    const classes = main.className.split(' ');
                    const newClasses = classes.filter(cls => !cls.startsWith('mt-'));
                    main.className = newClasses.join(' ');
                    
                    // Ajouter les classes nécessaires
                    main.classList.add('m-0');
                    main.classList.add('p-0');
                });
            }
            
            // Ajuster aussi les sections hero
            const heroSections = document.querySelectorAll('.hero');
            if (heroSections.length > 0) {
                heroSections.forEach(hero => {
                    // Supprimer la marge par défaut
                    hero.style.marginTop = '0';
                });
            }
            
            // Ajuster les premiers enfants de main
            const mainFirstChildren = document.querySelectorAll('main > *:first-child');
            if (mainFirstChildren.length > 0) {
                mainFirstChildren.forEach(child => {
                    if (child.classList.contains('hero')) return; // Les hero ont déjà été traités
                    
                    // Supprimer les classes mt-*
                    const classes = child.className.split(' ');
                    const newClasses = classes.filter(cls => !cls.startsWith('mt-'));
                    child.className = newClasses.join(' ');
                });
            }
        }
    }

    // Appliquer l'effet au chargement et au scroll
    handleScrollEffect();
    window.addEventListener('scroll', handleScrollEffect);
    
    // Ajuster le padding au redimensionnement de la fenêtre
    window.addEventListener('resize', adjustContentPadding);

    // Gestion du formulaire de newsletter dans le footer
    const newsletterForm = document.querySelector('.newsletter-form');
    
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const emailInput = this.querySelector('input[type="email"]');
            const submitButton = this.querySelector('button[type="submit"]');
            
            if (emailInput && emailInput.value.trim() !== '') {
                // Sauvegarder le texte d'origine
                const originalText = submitButton.textContent;
                
                // Changer le texte du bouton
                submitButton.textContent = 'Envoi...';
                submitButton.disabled = true;
                
                // Simuler un délai d'envoi (à remplacer par une vraie requête AJAX)
                setTimeout(function() {
                    // Afficher un message de succès
                    submitButton.textContent = 'Merci !';
                    emailInput.value = '';
                    
                    // Rétablir le bouton après quelques secondes
                    setTimeout(function() {
                        submitButton.textContent = originalText;
                        submitButton.disabled = false;
                    }, 2000);
                }, 1000);
            }
        });
    }

    // Initialisation du pied de page
    initFooter();
});

/**
 * Création et exportation des fonctionnalités pour le pied de page
 */
function initFooter() {
    console.log('Initialisation du pied de page');
    
    // Gestion du formulaire d'abonnement à la newsletter
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = this.querySelector('input[type="email"]');
            if (emailInput && emailInput.value) {
                // Logique d'abonnement à la newsletter
                console.log('Abonnement à la newsletter avec email:', emailInput.value);
                // Ici, vous pourriez envoyer une requête AJAX
                
                // Affichage d'un message de succès
                const successMessage = document.createElement('div');
                successMessage.className = 'alert alert-success mt-2';
                successMessage.textContent = 'Merci pour votre abonnement!';
                this.appendChild(successMessage);
                
                // Réinitialisation du formulaire
                this.reset();
                
                // Suppression du message après 3 secondes
                setTimeout(() => {
                    successMessage.remove();
                }, 3000);
            }
        });
    }
    
    // Gestion des liens sociaux dans le pied de page
    const socialLinks = document.querySelectorAll('.footer-social a');
    socialLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Tracking d'analyse (exemple)
            console.log('Clic sur lien social:', this.getAttribute('href'));
        });
    });
} 