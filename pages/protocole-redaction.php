<?php 
$pageTitle = "Protocole de Rédaction";
include '../includes/header.php';
?>

<main>
    <section class="hero py-5 mt-5">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-md-8">
                    <h1 class="display-4">Protocole de Rédaction</h1>
                    <p class="lead">Guide pour la soumission et la publication d'articles dans Congo-Afrique</p>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row">
                <div class="col-lg-8">
                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title mb-4">Présentation Générale</h2>
                            <p>Congo-Afrique est une revue mensuelle d'information et de réflexion sur les grands problèmes du développement intégral et intégré de la RDC et de l'Afrique. Elle publie des articles scientifiques dans les domaines suivants :</p>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Économie</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Politique</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Droit</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Vie sociale</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Culture</li>
                            </ul>
                        </div>
                    </div>

                    <div class="card mb-4">
                        <div class="card-body">
                            <h2 class="card-title mb-4">Format de Soumission</h2>
                            <h3 class="h5 mb-3">Longueur et Structure</h3>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Longueur maximale : 6000 mots (environ 15 pages)</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Résumé (abstract) : 6 à 8 lignes</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Format de soumission : fichier .doc envoyé à congoafrique2@gmail.com</li>
                            </ul>

                            <h3 class="h5 mb-3 mt-4">Mise en forme</h3>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Police : Times New Roman</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Taille : 12 pour le corps du texte, 14 pour les titres</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Interligne : simple (1.0)</li>
                            </ul>

                            <h3 class="h5 mb-3 mt-4">Notes et Citations</h3>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Les notes explicatives de bas de page ne dépasseront pas 3 lignes</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Toutes les références apparaissent en notes de bas de page dans le corps de l'article</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Numérotation continue des notes de bas de page pour l'ensemble de l'article</li>
                                <li class="mb-2"><i class="bi bi-check-circle-fill text-success"></i> Les citations longues (plus de 4 lignes) sont placées dans un paragraphe en retrait à droite en taille 10</li>
                            </ul>

                            <h3 class="h5 mb-3 mt-4">Format des Notes de Bas de Page</h3>
                            <div class="bg-light p-3 rounded">
                                <p class="mb-3">Pour un livre :</p>
                                <p class="text-muted">Jean-Marc ELA, Ma foi d'Africain, Paris, Éditions Karthala, 1985, p. 224.</p>
                                
                                <p class="mb-3">Pour un article :</p>
                                <p class="text-muted">Elie NGOMA-BINDA, « Hommes et femmes en démocratie. Questions d'égalité, de parité, d'équité ou de justice ? », in Congo-Afrique (avril 2006), n° 404, pp. 85-97.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4">
                    <div class="card">
                        <div class="card-body">
                            <h3 class="card-title h5 mb-4">Contact</h3>
                            <p>Pour toute question concernant la soumission d'articles :</p>
                            <ul class="list-unstyled">
                                <li class="mb-2">
                                    <i class="bi bi-envelope"></i> Email : <?php echo $site_links['contact_info']['email']; ?>
                                </li>
                                <li class="mb-2">
                                    <i class="bi bi-telephone"></i> Secrétariat : <?php echo $site_links['contact_info']['phone']['secretariat']; ?>
                                </li>
                                <li class="mb-2">
                                    <i class="bi bi-telephone"></i> Marketing : <?php echo $site_links['contact_info']['phone']['marketing']; ?>
                                </li>
                                <li>
                                    <i class="bi bi-geo-alt"></i> Adresse : <?php echo $site_links['contact_info']['address']; ?>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<?php include '../includes/footer.php'; ?> 