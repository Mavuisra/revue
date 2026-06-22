<?php
$pageTitle = "Interviews & Lives YouTube";
require_once '../includes/header.php';
?>

<!-- Ajouter le CSS spécifique à la page -->
<link rel="stylesheet" href="<?php echo $base_path; ?>css/interviews.css">

<main class="container py-5">
    <h1 class="text-center mb-5">Interviews & Lives YouTube</h1>

    <!-- Section des dernières interviews -->
    <section class="mb-5">
        <h2 class="mb-4">Dernières Interviews</h2>
        <div class="row">
            <!-- Interview 1 -->
            <div class="col-md-6 mb-4">
                <div class="card interview-card">
                    <div class="card-body">
                        <div class="ratio ratio-16x9 mb-3">
                            <iframe src="https://www.youtube.com/embed/VIDEO_ID" 
                                    title="Interview Congo Afrique" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        </div>
                        <h3 class="h5 interview-title">L'avenir de la recherche en RDC</h3>
                        <p class="interview-date">Publié le 15 mars 2024</p>
                        <p class="interview-description">Une discussion approfondie sur les défis et les opportunités de la recherche scientifique en République Démocratique du Congo.</p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted"><i class="bi bi-eye"></i> 1,234 vues</span>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-play-fill"></i> Regarder</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Interview 2 -->
            <div class="col-md-6 mb-4">
                <div class="card interview-card">
                    <div class="card-body">
                        <div class="ratio ratio-16x9 mb-3">
                            <iframe src="https://www.youtube.com/embed/VIDEO_ID" 
                                    title="Interview Congo Afrique" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        </div>
                        <h3 class="h5 interview-title">Innovation et Développement</h3>
                        <p class="interview-date">Publié le 10 mars 2024</p>
                        <p class="interview-description">Exploration des innovations technologiques et leur impact sur le développement en Afrique.</p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted"><i class="bi bi-eye"></i> 987 vues</span>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-play-fill"></i> Regarder</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section des lives récents -->
    <section class="mb-5">
        <h2 class="mb-4">Lives Récents</h2>
        <div class="row">
            <!-- Live 1 -->
            <div class="col-md-6 mb-4">
                <div class="card live-card">
                    <div class="card-body">
                        <div class="ratio ratio-16x9 mb-3">
                            <iframe src="https://www.youtube.com/embed/VIDEO_ID" 
                                    title="Live Congo Afrique" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        </div>
                        <h3 class="h5 live-title">Table ronde : L'éducation en Afrique</h3>
                        <p class="live-date">Diffusé le 5 mars 2024</p>
                        <p class="live-description">Discussion interactive sur les enjeux de l'éducation en Afrique avec nos experts.</p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted"><i class="bi bi-eye"></i> 2,567 vues</span>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-play-fill"></i> Revoir</a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Live 2 -->
            <div class="col-md-6 mb-4">
                <div class="card live-card">
                    <div class="card-body">
                        <div class="ratio ratio-16x9 mb-3">
                            <iframe src="https://www.youtube.com/embed/VIDEO_ID" 
                                    title="Live Congo Afrique" 
                                    frameborder="0" 
                                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                    allowfullscreen>
                            </iframe>
                        </div>
                        <h3 class="h5 live-title">Débat : Économie et Développement</h3>
                        <p class="live-date">Diffusé le 1er mars 2024</p>
                        <p class="live-description">Échange enrichissant sur les perspectives économiques en Afrique centrale.</p>
                        <div class="d-flex justify-content-between align-items-center mt-3">
                            <span class="text-muted"><i class="bi bi-eye"></i> 1,890 vues</span>
                            <a href="#" class="btn btn-outline-primary btn-sm"><i class="bi bi-play-fill"></i> Revoir</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section Calendrier des prochains lives -->
    <section class="mt-5">
        <h2 class="mb-4">Prochains Lives Programmés</h2>
        <div class="table-responsive">
            <table class="table table-hover upcoming-lives-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Heure</th>
                        <th>Sujet</th>
                        <th>Invité(s)</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>25 mars 2024</td>
                        <td>15:00 (CAT)</td>
                        <td>L'impact des nouvelles technologies en Afrique</td>
                        <td>Dr. Jean Mukendi</td>
                        <td><span class="status-badge status-upcoming">À venir</span></td>
                        <td>
                            <button class="btn btn-primary btn-sm reminder-btn">
                                <i class="bi bi-bell"></i> Rappel
                            </button>
                        </td>
                    </tr>
                    <tr>
                        <td>28 mars 2024</td>
                        <td>14:00 (CAT)</td>
                        <td>Développement durable en RDC</td>
                        <td>Prof. Marie Kalonda</td>
                        <td><span class="status-badge status-upcoming">À venir</span></td>
                        <td>
                            <button class="btn btn-primary btn-sm reminder-btn">
                                <i class="bi bi-bell"></i> Rappel
                            </button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- Section d'abonnement à la chaîne -->
    <section class="text-center mt-5 py-4 bg-light rounded-3">
        <h2 class="mb-3">Ne manquez aucun de nos contenus !</h2>
        <p class="mb-4">Abonnez-vous à notre chaîne YouTube pour être notifié de nos prochaines publications</p>
        <a href="<?php echo YOUTUBE_URL; ?>" target="_blank" rel="noopener" class="btn btn-danger btn-lg">
            <i class="bi bi-youtube"></i> S'abonner à notre chaîne
        </a>
    </section>
</main>

<!-- Script pour la gestion des rappels -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const reminderButtons = document.querySelectorAll('.reminder-btn');
    
    reminderButtons.forEach(button => {
        button.addEventListener('click', function() {
            // Changer l'état du bouton
            this.innerHTML = '<i class="bi bi-bell-fill"></i> Rappel activé';
            this.classList.remove('btn-primary');
            this.classList.add('btn-success');
            this.disabled = true;
            
            // Ici, vous pouvez ajouter la logique pour enregistrer le rappel
            // Par exemple, envoyer une requête AJAX au serveur
        });
    });
});
</script>

<?php
require_once '../includes/footer.php';
?> 