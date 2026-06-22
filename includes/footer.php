<?php
require_once __DIR__ . '/../config/links.php';
require_once __DIR__ . '/../config/database.php';

$newsletterSubscribeUrl = rtrim(BASE_URL, '/') . '/newsletter_subscribe';
require_once __DIR__ . '/newsletter_email_helpers.php';

$newsletterSubscribeUrl = newsletter_subscribe_url();

// Récupérer les 3 derniers articles publiés
try {
    $stmt = $pdo->query("
        SELECT id, title, citation_title, citation_publication_date, views 
        FROM article_submissions 
        WHERE status = 'published' 
        ORDER BY citation_publication_date DESC 
        LIMIT 3
    ");
    $latest_articles = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log("Erreur de récupération des derniers articles : " . $e->getMessage());
    $latest_articles = [];
}

// Définir l'année en cours pour le copyright
$current_year = date('Y');
?>

<!-- NOUVEAU FOOTER AVEC ANIMATIONS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>/css/footer.css">

<footer id="simple-footer">
        
    <div class="footer-container">
        <!-- Logo et description -->
        <div class="footer-brand footer-anim">
            <img src="<?php echo BASE_URL; ?>/assets/images/Logo-officiel-blanc.png" alt="<?php echo SITE_NAME; ?>" class="footer-logo">
            <p>Revue mensuelle du Centre d'Etudes Pour l'Action Sociale</p>
            
            <!-- Réseaux sociaux -->
            <div class="footer-social">
                <?php foreach ($site_links['social'] as $social): ?>
                <a href="<?php echo $social['url']; ?>" target="_blank" rel="noopener noreferrer">
                    <i class="bi <?php echo $social['icon']; ?>"></i>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        
        <!-- Liens utiles -->
        <div class="footer-links footer-anim">
            <h4>Liens utiles</h4>
            <ul>
                <?php foreach ($site_links['menu'] as $link): ?>
                <li><a href="<?php echo generateLink($link, BASE_URL); ?>"><?php echo $link['title']; ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>
        
        <!-- Contact -->
        <div class="footer-contact footer-anim">
            <h4>Contact</h4>
            <?php 
            $contact_address = '9, Avenue Père Boka, Kinshasa – Gombe, RD Congo';
            $contact_email = 'contact@congoafrique.cd';
            $contact_phone = '+243 82 289 39 92';
            
            // Utiliser les valeurs du tableau $site_links si elles existent
            if (isset($site_links) && isset($site_links['contact_info'])) {
                if (isset($site_links['contact_info']['address'])) {
                    $contact_address = $site_links['contact_info']['address'];
                }
                if (isset($site_links['contact_info']['email'])) {
                    $contact_email = $site_links['contact_info']['email'];
                }
                if (isset($site_links['contact_info']['phone']) && isset($site_links['contact_info']['phone']['secretariat'])) {
                    $contact_phone = $site_links['contact_info']['phone']['secretariat'];
                }
            }
            ?>
            <p><i class="bi bi-geo-alt"></i> <?php echo htmlspecialchars($contact_address); ?></p>
            <p><i class="bi bi-telephone"></i> <?php echo htmlspecialchars($contact_phone); ?></p>
            <p><i class="bi bi-envelope"></i> <?php echo htmlspecialchars($contact_email); ?></p>
        </div>
        
        <!-- Newsletter -->        
        <div class="footer-newsletter footer-anim">
            <h4>S'abonner à notre newsletter</h4>
            <form id="footer-newsletter-form" action="<?php echo htmlspecialchars($newsletterSubscribeUrl); ?>" method="post" class="newsletter-form">
                <input type="hidden" name="name" value="">
                <input type="email" name="email" placeholder="Votre email" required>
                <button type="submit">S'abonner</button>
            </form>
            <div id="footer-newsletter-message"></div>
        </div>
        
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const footerForm = document.getElementById('footer-newsletter-form');
            const footerMessageDiv = document.getElementById('footer-newsletter-message');
            
            if (footerForm) {
                footerForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    
                    const emailInput = this.querySelector('input[type="email"]');
                    const nameInput = this.querySelector('input[name="name"]');
                    
                    // Validation simple de l'email
                    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!emailPattern.test(emailInput.value)) {
                        footerMessageDiv.innerHTML = '<span class="error-message">Veuillez entrer une adresse email valide.</span>';
                        return;
                    }

                    footerMessageDiv.innerHTML = '<span class="success-message">Inscription en cours...</span>';
                    
                    // Envoi des données via AJAX
                    const formData = new FormData();
                    formData.append('email', emailInput.value);
                    formData.append('name', nameInput.value);
                    
                    fetch(<?php echo json_encode($newsletterSubscribeUrl); ?>, {
                        method: 'POST',
                        body: formData,
                        credentials: 'same-origin'
                    })
                    .then(function(response) {
                        return response.text().then(function(text) {
                            try {
                                return JSON.parse(text);
                            } catch (error) {
                                console.error('Réponse newsletter non JSON:', text);
                                throw new Error('invalid_json');
                            }
                        });
                    })
                    .then(function(data) {
                        const cssClass = data.success ? 'success-message' : 'error-message';
                        footerMessageDiv.innerHTML = '<span class="' + cssClass + '">' + (data.message || 'Réponse inattendue.') + '</span>';
                        if (data.success) {
                            footerForm.reset();
                        }
                    })
                    .catch(error => {
                        console.error('Erreur:', error);
                        footerMessageDiv.innerHTML = '<span class="error-message">Une erreur est survenue. Veuillez réessayer.</span>';
                    });
                });
            }
        });
        </script>
    </div>
    <!-- Bloc des moyens de paiement -->
    <div class="payment-block">
        <div class="container">
            <!-- Moyens de paiement -->
            <div class="payment-methods footer-anim">
                <span class="payment-label">Moyens de paiement acceptés :</span>
                <div class="payment-icons">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/visa.png" alt="Visa" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/mastercard.png" alt="MasterCard" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/paypal.png" alt="PayPal" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/orange-money.png" alt="Orange Money" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/m-pesa.png" alt="M-Pesa" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/airtel-money.png" alt="Airtel Money" class="payment-icon">
                    <img src="<?php echo BASE_URL; ?>/assets/images/payment/afrimoney.png" alt="Afrimoney" class="payment-icon">
                </div>
            </div>
        </div>
    </div>
    
    <!-- Copyright -->
    <div class="footer-bottom">
        <div class="container">
            <p>&copy; <?php echo $current_year; ?> <?php echo SITE_NAME; ?>. Tous droits réservés.</p>
            
            <div class="footer-legal">
                <?php foreach ($site_links['legal'] as $link): ?>
                <a href="<?php echo generateLink($link, BASE_URL); ?>"><?php echo $link['title']; ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</footer>

<!-- Scripts JavaScript -->
<script src="<?php echo BASE_URL; ?>/js/script.js"></script>
<script>
// Animation au défilement pour le footer
document.addEventListener('DOMContentLoaded', function() {
    const footerElements = document.querySelectorAll('.footer-anim');
    
    // Observer pour détecter quand le footer est visible
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, {
        threshold: 0.1
    });
    
    // Observer tous les éléments à animer
    footerElements.forEach(element => {
        observer.observe(element);
    });
    
    // Ajouter des effets sur les liens au survol
    const footerLinks = document.querySelectorAll('.footer-links a, .footer-legal a');
    footerLinks.forEach(link => {
        link.addEventListener('mouseenter', function() {
            this.style.letterSpacing = '0.5px';
        });
        
        link.addEventListener('mouseleave', function() {
            this.style.letterSpacing = 'normal';
        });
    });
    
    // Effet de vague sur les icônes sociales
    const socialLinks = document.querySelectorAll('.footer-social a');
    let delay = 0;
    
    // Animation initiale
    socialLinks.forEach(link => {
        setTimeout(() => {
            link.style.transform = 'translateY(-3px)';
            setTimeout(() => {
                link.style.transform = 'translateY(0)';
            }, 200);
        }, delay);
        delay += 100;
    });
    
    // Animation des icônes de paiement
    const paymentIcons = document.querySelectorAll('.payment-icon');
    paymentIcons.forEach(icon => {
        icon.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        
        icon.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    });
});
</script>

<style>
/* Styles pour les moyens de paiement */
.payment-block {
    background-color: rgba(0, 0, 0, 0.15);
    padding: 15px 0;
    border-top: 1px solid rgba(255, 255, 255, 0.1);
    margin-bottom: 0; /* Assurer qu'il n'y a pas de marge en bas */
}

.payment-methods {
    margin: 0;
    text-align: center;
}

.payment-label {
    display: block;
    margin-bottom: 8px;
    font-size: 14px;
    color: rgba(255, 255, 255, 0.8);
    font-weight: 500;
}

.payment-icons {
    display: flex;
    justify-content: center;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.payment-icon {
    height: 30px;
    background-color: white;
    padding: 3px;
    border-radius: 4px;
    transition: transform 0.2s ease;
    box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
}

/* Correction de l'espace excessif dans le footer-bottom */
.footer-bottom {
    padding: 15px 0;
    margin-top: 0; /* Supprimer la marge du haut */
    border-top: 1px solid rgba(255, 255, 255, 0.1);
}

.footer-bottom .container {
    padding-top: 0;
    padding-bottom: 0;
}

.footer-bottom p {
    margin-bottom: 10px;
}

.footer-legal {
    margin-top: 0;
}

@media (max-width: 768px) {
    .payment-icons {
        gap: 10px;
    }
    
    .payment-icon {
        height: 24px;
    }
    
    .footer-bottom {
        padding: 10px 0;
    }
}
</style>
</body>
</html> 