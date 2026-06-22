<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once 'includes/header.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Récupérer l'ID de Congo-Afrique
$stmt = $pdo->query("SELECT id FROM users WHERE username = 'Congo-Afrique'");
$congo_afrique = $stmt->fetch(PDO::FETCH_ASSOC);
$organizer_id = $congo_afrique['id'];

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Récupération et nettoyage des données
        $title = trim($_POST['title']);
        $description = trim($_POST['description']);
        $location = trim($_POST['location']);
        $event_date = $_POST['event_date'];
        $event_time = $_POST['event_time'];
        $max_participants = (int)$_POST['max_participants'];
        $status = $_POST['status'];
        $category = trim($_POST['category']);
        $tags = trim($_POST['tags']);
        $slug = generateSlug($title);

        // Validation des données
        if (empty($title) || empty($description) || empty($location) || empty($event_date) || empty($event_time)) {
            throw new Exception("Tous les champs obligatoires doivent être remplis.");
        }

        // Insertion de l'événement
        $stmt = $pdo->prepare("
            INSERT INTO events (
                title, description, location, event_date, event_time, 
                max_participants, status, category, tags, slug, organizer_id
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $title, $description, $location, $event_date, $event_time,
            $max_participants, $status, $category, $tags, $slug, $organizer_id
        ]);
        $event_id = $pdo->lastInsertId();

        // Gestion de l'image principale
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/events/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }

            $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];

            if (!in_array($file_extension, $allowed_extensions)) {
                throw new Exception("Format de fichier non autorisé. Utilisez JPG, JPEG, PNG ou GIF.");
            }

            $new_filename = uniqid() . '.' . $file_extension;
            $file_path = $upload_dir . $new_filename;

            if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $file_path)) {
                // Mise à jour de l'événement avec le chemin de l'image
                $stmt = $pdo->prepare("UPDATE events SET featured_image = ? WHERE id = ?");
                $stmt->execute(['uploads/events/' . $new_filename, $event_id]);
            }
        }

        $pdo->commit();
        $_SESSION['success_message'] = "Événement créé avec succès.";
        header('Location: /admin/evenements');
        exit();

    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error_message'] = $e->getMessage();
    }
}
?>

<main class="container py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h1>Créer un événement</h1>
                <a href="/admin/evenements" class="btn btn-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Retour
                </a>
            </div>

            <?php if (isset($_SESSION['error_message'])): ?>
                <div class="alert alert-danger">
                    <?php 
                    echo $_SESSION['error_message'];
                    unset($_SESSION['error_message']);
                    ?>
                </div>
            <?php endif; ?>

            <div class="card">
                <div class="card-body">
                    <form method="POST" enctype="multipart/form-data">
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title" class="form-label">Titre de l'événement *</label>
                                    <input type="text" class="form-control" id="title" name="title" required>
                                </div>

                                <div class="mb-3">
                                    <label for="description" class="form-label">Description *</label>
                                    <textarea class="form-control" id="description" name="description" rows="6" required></textarea>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="event_date" class="form-label">Date de l'événement *</label>
                                            <input type="date" class="form-control" id="event_date" name="event_date" required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label for="event_time" class="form-label">Heure de l'événement *</label>
                                            <input type="time" class="form-control" id="event_time" name="event_time" required>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label for="location" class="form-label">Lieu *</label>
                                    <input type="text" class="form-control" id="location" name="location" required>
                                </div>

                                <div class="mb-3">
                                    <label for="category" class="form-label">Catégorie</label>
                                    <input type="text" class="form-control" id="category" name="category">
                                </div>

                                <div class="mb-3">
                                    <label for="tags" class="form-label">Tags (séparés par des virgules)</label>
                                    <input type="text" class="form-control" id="tags" name="tags">
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="featured_image" class="form-label">Image principale</label>
                                    <input type="file" class="form-control" id="featured_image" name="featured_image" accept="image/*">
                                    <div class="form-text">Formats acceptés : JPG, JPEG, PNG, GIF</div>
                                </div>

                                <div class="mb-3">
                                    <label for="max_participants" class="form-label">Nombre maximum de participants</label>
                                    <input type="number" class="form-control" id="max_participants" name="max_participants" min="0">
                                </div>

                                <div class="mb-3">
                                    <label for="status" class="form-label">Statut</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="draft">Brouillon</option>
                                        <option value="published">Publié</option>
                                        <option value="cancelled">Annulé</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Créer l'événement
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once 'includes/footer.php'; ?> 