<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit;
}

// Vérifier si le formulaire a été soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $category = trim($_POST['category'] ?? '');
    $user_id = $_SESSION['user_id'];

    // Traitement de l'upload d'image
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newname = uniqid() . '.' . $filetype;
            $upload_path = '../uploads/articles/' . $newname;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = 'uploads/articles/' . $newname;
            }
        }
    }

    // Validation des données
    if (empty($title) || empty($content) || empty($category)) {
        $_SESSION['error'] = "Tous les champs obligatoires doivent être remplis.";
    } else {
        try {
            $sql = "INSERT INTO articles (title, content, category, image_path, user_id, status) 
                    VALUES (:title, :content, :category, :image_path, :user_id, 'pending')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':content' => $content,
                ':category' => $category,
                ':image_path' => $image_path,
                ':user_id' => $user_id
            ]);

            $_SESSION['success'] = "Votre article a été soumis avec succès et est en attente de validation par l'administrateur.";
            header('Location: /membre/mes-articles');
            exit;
        } catch (PDOException $e) {
            error_log("Erreur lors de la création de l'article : " . $e->getMessage());
            $_SESSION['error'] = "Une erreur est survenue lors de la création de l'article.";
        }
    }
}

$pageTitle = "Soumettre un article";
include '../includes/header.php';
?>

<main class="container py-5 mt-5">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <h2 class="h4 mb-0">Soumettre un article</h2>
                </div>
                <div class="card-body">
                    <?php if (isset($_SESSION['error'])): ?>
                        <div class="alert alert-danger">
                            <?php 
                                echo $_SESSION['error']; 
                                unset($_SESSION['error']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success'])): ?>
                        <div class="alert alert-success">
                            <?php 
                                echo $_SESSION['success']; 
                                unset($_SESSION['success']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="/membre/soumettre" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre de l'article</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label">Catégorie</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Sélectionnez une catégorie</option>
                                <option value="actualites">Actualités</option>
                                <option value="analyses">Analyses</option>
                                <option value="opinions">Opinions</option>
                                <option value="recherches">Recherches</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label">Image principale</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <div class="form-text">Formats acceptés : JPG, JPEG, PNG, GIF</div>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Contenu</label>
                            <textarea class="form-control" id="content" name="content" rows="15" required></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send me-2"></i>Soumettre l'article
                            </button>
                            <a href="/membre/tableau-de-bord" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Retour au tableau de bord
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Initialiser l'éditeur TinyMCE pour le contenu
    if (typeof tinymce !== 'undefined') {
        tinymce.init({
            selector: '#content',
            height: 500,
            plugins: 'link image code table lists',
            toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist | link image | code',
            language: 'fr_FR'
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?> 