<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Vous devez être connecté pour créer un événement";
    header('Location: /membre/connexion');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $date = $_POST['date'];
    $location = trim($_POST['location']);
    $max_participants = (int)$_POST['max_participants'];
    $user_id = $_SESSION['user_id'];

    // Validation des données
    if (empty($title) || empty($description) || empty($date) || empty($location)) {
        $error = "Tous les champs sont obligatoires.";
    } else {
        try {
            $sql = "INSERT INTO events (title, description, date, location, max_participants, created_by, status) 
                    VALUES (:title, :description, :date, :location, :max_participants, :user_id, 'pending')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':description' => $description,
                ':date' => $date,
                ':location' => $location,
                ':max_participants' => $max_participants,
                ':user_id' => $user_id
            ]);

            $message = "Votre événement a été soumis avec succès et est en attente de validation par l'administrateur.";
            header('Location: /membre/evenements');
            exit;
        } catch (PDOException $e) {
            $error = "Une erreur est survenue lors de la création de l'événement.";
        }
    }
}
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">
                    <h1 class="h3 mb-0">Créer un nouvel événement</h1>
                </div>
                <div class="card-body">
                    <?php if ($message): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <?php echo $message; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?php echo $error; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <nav aria-label="breadcrumb">
                        <ol class="breadcrumb">
                            <li class="breadcrumb-item"><a href="/">Accueil</a></li>
                            <li class="breadcrumb-item"><a href="/membre/tableau-de-bord">Espace Membre</a></li>
                            <li class="breadcrumb-item active" aria-current="page">Créer un Événement</li>
                        </ol>
                    </nav>

                    <form method="post" action="/membre/creer-evenement" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre de l'événement</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control" id="description" name="description" rows="5" required></textarea>
                        </div>

                        <div class="mb-3">
                            <label for="date" class="form-label">Date et heure</label>
                            <input type="datetime-local" class="form-control" id="date" name="date" required>
                        </div>

                        <div class="mb-3">
                            <label for="location" class="form-label">Lieu</label>
                            <input type="text" class="form-control" id="location" name="location" required>
                        </div>

                        <div class="mb-3">
                            <label for="max_participants" class="form-label">Nombre maximum de participants</label>
                            <input type="number" class="form-control" id="max_participants" name="max_participants" min="1" required>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>Créer l'événement
                            </button>
                            <a href="/membre/tableau-de-bord" class="btn btn-secondary">
                                <i class="bi bi-arrow-left me-1"></i>Retour au tableau de bord
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once '../includes/footer.php'; ?> 