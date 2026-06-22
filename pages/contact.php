<?php
// Tracking des visites - Congo-Afrique
if (file_exists(__DIR__ . "/admin/includes/visit_tracker.php")) {
    try {
        require_once __DIR__ . "/admin/includes/visit_tracker.php";
        if (isset($pdo)) {
            $tracker = new VisitTracker($pdo);
            $tracker->trackVisit();
        }
    } catch (Exception $e) {
        // Silencieux - ne pas interrompre le chargement de la page
        error_log("Erreur tracking visites : " . $e->getMessage());
    }
}
require_once '../config/links.php';
require_once '../config/smtp.php';
require_once '../includes/functions.php';
require_once '../includes/header.php';
require_once '../vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = filter_input(INPUT_POST, 'name', FILTER_SANITIZE_STRING);
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $subject = filter_input(INPUT_POST, 'subject', FILTER_SANITIZE_STRING);
    $message = filter_input(INPUT_POST, 'message', FILTER_SANITIZE_STRING);
    
    if ($name && $email && $subject && $message) {
        try {
            $mail = new PHPMailer(true);

            // Configuration du serveur
            $mail->isSMTP();
            $mail->Host = SMTP_HOST;
            $mail->SMTPAuth = true;
            $mail->Username = SMTP_USERNAME;
            $mail->Password = SMTP_PASSWORD;
            $mail->SMTPSecure = SMTP_SECURE;
            $mail->Port = SMTP_PORT;
            $mail->CharSet = SMTP_CHARSET;
            
            // Désactiver la vérification SSL si nécessaire
            if (!SMTP_VERIFY_PEER) {
                $mail->SMTPOptions = array(
                    'ssl' => array(
                        'verify_peer' => false,
                        'verify_peer_name' => false,
                        'allow_self_signed' => true
                    )
                );
            }

            // Expéditeur et destinataire
            $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
            $mail->addAddress($site_links['contact_info']['email'], 'Congo-Afrique');
            $mail->addReplyTo($email, $name);

            // Contenu
            $mail->isHTML(true);
            $mail->Subject = "[Contact Congo-Afrique] $subject";
            
            $email_content = "<h2>Nouveau message de contact</h2>";
            $email_content .= "<p><strong>Nom :</strong> $name</p>";
            $email_content .= "<p><strong>Email :</strong> $email</p>";
            $email_content .= "<p><strong>Sujet :</strong> $subject</p>";
            $email_content .= "<p><strong>Message :</strong></p>";
            $email_content .= "<p>" . nl2br(htmlspecialchars($message)) . "</p>";
            
            $mail->Body = $email_content;
            $mail->AltBody = strip_tags($email_content);

            // Activer le débogage si nécessaire
            if (SMTP_DEBUG) {
                $mail->SMTPDebug = 2;
            }

            $mail->send();
            $success_message = "Votre message a été envoyé avec succès. Nous vous répondrons dans les plus brefs délais.";
        } catch (Exception $e) {
            $error_message = "Une erreur est survenue lors de l'envoi du message. Veuillez réessayer plus tard.";
            // Log l'erreur pour le débogage
            error_log("Erreur d'envoi d'email : " . $mail->ErrorInfo);
        }
    } else {
        $error_message = "Veuillez remplir tous les champs du formulaire.";
    }
}
?>

<!-- Section Héro -->
<section class="hero position-relative overflow-hidden py-5">
    <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-10" style="background-size: cover; z-index: 1;"></div>
    
    <div class="position-absolute rounded-circle bg-success opacity-10" style="width: 300px; height: 300px; top: -100px; right: -100px; z-index: 1;"></div>
    <div class="position-absolute rounded-circle bg-primary opacity-10" style="width: 200px; height: 200px; bottom: -50px; left: -50px; z-index: 1;"></div>
    
    <div class="container position-relative" style="z-index: 5;">
        <div class="row align-items-center">
            <div class="col-lg-6" data-aos="fade-right" data-aos-delay="100">
                <div class="hero-content p-4 backdrop-blur rounded-4 border border-1 border-light">
                    <span class="badge bg-primary mb-2" data-aos="fade-down" data-aos-delay="200">Contactez-nous</span>
                    <h1 class="display-5 fw-bold mb-3">
                        <span class="text-white">Besoin </span>
                        <span class="text-primary">d'aide?</span>
                    </h1>
                    <p class="lead mb-4" data-aos="fade-up" data-aos-delay="300">Nous sommes à votre écoute pour toute question concernant la revue Congo-Afrique, les soumissions d'articles ou les abonnements.</p>
                    
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <div class="bg-white rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="bi bi-envelope-paper-heart-fill text-primary"></i>
                        </div>
                        <span class="text-white">contact@congoafrique.cd</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
                <div class="hero-image-container p-3 rounded-4 border border-2 border-primary border-opacity-25 position-relative">
                    <div class="position-absolute top-0 start-0 w-100 h-100 rounded-4" style="background: radial-gradient(circle at 30% 30%, rgba(0, 157, 61, 0.08) 0%, rgba(255, 255, 255, 0) 70%); z-index: -1;"></div>
                    <img src="../assets/images/contact.png" class="img-fluid rounded-4 shadow-sm" alt="Contact Congo-Afrique" style="max-height: 450px;">
                    <div class="position-absolute border border-2 border-dashed border-primary border-opacity-50 rounded-4 top-0 start-0 w-100 h-100 translate-middle-sm" style="transform: translate(8px, 8px); z-index: -1;"></div>
                </div>
            </div>
        </div>
    </div>
</section>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-8 mx-auto text-center mb-5" data-aos="fade-up">
            <h2 class="fw-bold mb-3">Nos Informations de Contact</h2>
            <p class="text-muted">N'hésitez pas à nous contacter par l'un des moyens suivants:</p>
        </div>
    </div>
    
    <div class="row mb-5 g-4">
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="100">
            <div class="contact-info-item text-center">
                <div class="contact-icon-wrapper mx-auto mb-3 d-flex align-items-center justify-content-center">
                    <i class="bi bi-geo-alt-fill text-primary"></i>
                </div>
                <h5 class="mb-2">Adresse</h5>
                <p class="mb-0"><?php echo $site_links['contact_info']['address']; ?></p>
            </div>
        </div>
        
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
            <div class="contact-info-item text-center">
                <div class="contact-icon-wrapper mx-auto mb-3 d-flex align-items-center justify-content-center">
                    <i class="bi bi-envelope-fill text-primary"></i>
                </div>
                <h5 class="mb-2">Email</h5>
                <p class="mb-0"><?php echo $site_links['contact_info']['email']; ?></p>
            </div>
        </div>
        
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
            <div class="contact-info-item text-center">
                <div class="contact-icon-wrapper mx-auto mb-3 d-flex align-items-center justify-content-center">
                    <i class="bi bi-telephone-fill text-primary"></i>
                </div>
                <h5 class="mb-2">Téléphone</h5>
                <p class="mb-0">
                    Secrétariat: <?php echo $site_links['contact_info']['phone']['secretariat']; ?><br>
                    Marketing: <?php echo $site_links['contact_info']['phone']['marketing']; ?>
                </p>
            </div>
        </div>
    </div>
    
    <div class="row">
        <div class="col-lg-6" data-aos="fade-right" data-aos-delay="100">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-body p-4">
                    <h3 class="card-title fw-bold mb-4">Envoyez-nous un message</h3>
                    
                    <?php if (isset($success_message)): ?>
                        <div class="alert alert-success d-flex align-items-center" role="alert">
                            <i class="bi bi-check-circle-fill me-2 flex-shrink-0" style="font-size: 1.5rem;"></i>
                            <div><?php echo $success_message; ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (isset($error_message)): ?>
                        <div class="alert alert-danger d-flex align-items-center" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2 flex-shrink-0" style="font-size: 1.5rem;"></i>
                            <div><?php echo $error_message; ?></div>
                        </div>
                    <?php endif; ?>
                    
                    <form id="contactForm" class="needs-validation" novalidate>
                        <div class="row g-3">
                            <div class="col-md-6" data-aos="fade-up" data-aos-delay="150">
                                <div class="form-floating mb-3">
                                    <input type="text" class="form-control" id="name" placeholder="Votre nom" required>
                                    <label for="name">Votre nom</label>
                                    <div class="invalid-feedback">Veuillez entrer votre nom.</div>
                                </div>
                            </div>
                            <div class="col-md-6" data-aos="fade-up" data-aos-delay="200">
                                <div class="form-floating mb-3">
                                    <input type="email" class="form-control" id="email" placeholder="Votre email" required>
                                    <label for="email">Votre email</label>
                                    <div class="invalid-feedback">Veuillez entrer une adresse email valide.</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-floating mb-3" data-aos="fade-up" data-aos-delay="250">
                            <input type="text" class="form-control" id="subject" placeholder="Sujet" required>
                            <label for="subject">Sujet</label>
                            <div class="invalid-feedback">Veuillez entrer un sujet.</div>
                        </div>
                        
                        <div class="form-floating mb-3" data-aos="fade-up" data-aos-delay="300">
                            <textarea class="form-control" placeholder="Votre message" id="message" style="height: 150px" required></textarea>
                            <label for="message">Votre message</label>
                            <div class="invalid-feedback">Veuillez entrer votre message.</div>
                        </div>
                        
                        <div class="d-grid" data-aos="fade-up" data-aos-delay="350">
                            <button class="btn btn-primary py-3" type="submit">
                                <span id="submitSpinner" class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true"></span>
                                Envoyer le message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-6" data-aos="fade-left" data-aos-delay="200">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body p-4">
                    <h3 class="card-title fw-bold mb-4">Notre Localisation</h3>
                    <div class="map-responsive" data-aos="zoom-in" data-aos-delay="300">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d63613.76546938495!2d15.271070249999998!3d-4.33544935!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x1a6a3130fe4a2609%3A0x154d2a4832d1e697!2sKinshasa%2C%20Democratic%20Republic%20of%20the%20Congo!5e0!3m2!1sen!2sus!4v1623336288901!5m2!1sen!2sus" width="600" height="450" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Styles pour la page de contact */
    .hero {
        min-height: 50vh;
        display: flex;
        align-items: center;
    }
    
    .backdrop-blur {
        backdrop-filter: blur(5px);
        -webkit-backdrop-filter: blur(5px);
    }
    
    /* Styles pour le nouveau bloc d'infos de contact */
    .contact-info-container {
        border-radius: 16px;
        box-shadow: 0 3px 15px rgba(0,0,0,0.05);
    }
    
    .contact-icon-wrapper {
        width: 36px;
        height: 36px;
        font-size: 1.25rem;
        position: relative;
    }
    
    .contact-icon-wrapper::after {
        content: '';
        position: absolute;
        width: 42px;
        height: 42px;
        background-color: rgba(0, 157, 61, 0.08);
        border-radius: 50%;
        z-index: -1;
    }
    
    .contact-info-item {
        position: relative;
        padding: 1.25rem;
        border-radius: 12px;
        background-color: rgba(255, 255, 255, 0.7);
        box-shadow: 0 3px 10px rgba(0,0,0,0.03);
        height: 100%;
        transition: all 0.3s ease;
    }
    
    .contact-info-item:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 15px rgba(0,0,0,0.08);
    }
    
    .form-control:focus {
        border-color: rgba(0, 157, 61, 0.5);
        box-shadow: 0 0 0 0.25rem rgba(0, 157, 61, 0.25);
    }
    
    .form-control {
        border: 1px solid #dee2e6;
        padding: 0.75rem 1rem;
    }
    
    .form-floating label {
        padding-left: 1rem;
    }
    
    .form-floating > .form-control {
        padding: 1rem;
    }
    
    .btn-primary {
        background-color: #009d3d;
        border-color: #009d3d;
        transition: all 0.3s ease;
    }
    
    .btn-primary:hover {
        background-color: #008533;
        border-color: #008533;
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(0, 157, 61, 0.3);
    }
    
    .map-responsive {
        overflow: hidden;
        position: relative;
        height: 100%;
        min-height: 300px;
    }
    
    .map-responsive iframe {
        left: 0;
        top: 0;
        height: 100%;
        width: 100%;
        position: absolute;
        border-radius: 8px;
    }
    
    .bg-primary {
        background-color: #009d3d !important;
    }
    
    .text-primary {
        color: #009d3d !important;
    }
    
    .border-primary {
        border-color: #009d3d !important;
    }
    
    /* Animations */
    .animate-pulse {
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% {
            transform: scale(1);
            opacity: 1;
        }
        50% {
            transform: scale(1.05);
            opacity: 0.8;
        }
        100% {
            transform: scale(1);
            opacity: 1;
        }
    }
    
    .animate-float {
        animation: float 6s ease-in-out infinite;
    }
    
    @keyframes float {
        0% {
            transform: translateY(0px);
        }
        50% {
            transform: translateY(-20px);
        }
        100% {
            transform: translateY(0px);
        }
    }
    
    .animate-bounce {
        animation: bounce 2s ease infinite;
    }
    
    @keyframes bounce {
        0%, 20%, 50%, 80%, 100% {
            transform: translateY(0);
        }
        40% {
            transform: translateY(-8px);
        }
        60% {
            transform: translateY(-4px);
        }
    }
    
    .animate-tilt:hover {
        transform: perspective(1000px) rotateY(2deg) rotateX(1deg);
        transition: transform 0.5s ease;
    }
    
    .hero-image-container img {
        transition: transform 0.3s ease;
    }
    
    .hero-image-container:hover img {
        transform: scale(1.02);
    }
    
    .contact-icon-wrapper i {
        transition: transform 0.3s ease;
    }
    
    .contact-info-item:hover .contact-icon-wrapper i {
        transform: scale(1.2);
        color: #008533;
    }
</style>

<script>
    // Validation du formulaire
    document.addEventListener('DOMContentLoaded', function() {
        // Form validation
        const form = document.getElementById('contactForm');
        
        if (form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                } else {
                    // Montrer le spinner pendant la soumission
                    document.getElementById('submitSpinner').classList.remove('d-none');
                }
                
                form.classList.add('was-validated');
            });
        }
        
        // Animation au scroll avec AOS
        if (typeof AOS !== 'undefined') {
            AOS.init({
                duration: 800,
                once: false,
                offset: 100,
                easing: 'ease-in-out-cubic',
                mirror: true
            });
        }
        
        // Animation pour les cercles décoratifs
        const circles = document.querySelectorAll('.position-absolute.rounded-circle');
        circles.forEach((circle, index) => {
            if (index === 0) {
                circle.classList.add('animate-pulse');
            } else {
                circle.classList.add('animate-float');
            }
        });
        
        // Animation pour l'icône d'enveloppe
        const envelopeIcon = document.querySelector('.bi-envelope-paper-heart-fill');
        if (envelopeIcon) {
            envelopeIcon.classList.add('animate-bounce');
        }
        
        // Animation pour l'image
        const heroImage = document.querySelector('.hero-image-container');
        if (heroImage) {
            heroImage.classList.add('animate-tilt');
        }
    });
</script>

<?php require_once '../includes/footer.php'; ?> 