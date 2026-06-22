<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';
require_once '../includes/header.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    $_SESSION['error'] = "Vous devez être connecté pour créer un article";
    header('Location: /membre/connexion');
    exit;
}

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = trim($_POST['category']);
    $user_id = $_SESSION['user_id'];

    // Gestion de l'upload d'image
    $image_path = '';
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['image']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newname = uniqid() . '.' . $filetype;
            $upload_path = '../uploads/blog/' . $newname;
            
            if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                $image_path = 'uploads/blog/' . $newname;
            }
        }
    }

    // Validation des données
    if (empty($title) || empty($content) || empty($category)) {
        $error = "Tous les champs obligatoires doivent être remplis.";
    } else {
        try {
            $sql = "INSERT INTO blog_posts (title, content, category, image_path, author_id, status) 
                    VALUES (:title, :content, :category, :image_path, :user_id, 'pending')";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':title' => $title,
                ':content' => $content,
                ':category' => $category,
                ':image_path' => $image_path,
                ':user_id' => $user_id
            ]);

            $message = "Votre article a été soumis avec succès et est en attente de validation par l'administrateur.";
            header('Location: /membre/articles');
        } catch (PDOException $e) {
            $error = "Une erreur est survenue lors de la création de l'article.";
        }
    }
}
?>

<main class="container py-4">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h1 class="h3 mb-0">Créer un nouvel article</h1>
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
                            <li class="breadcrumb-item active" aria-current="page">Créer un Article</li>
                        </ol>
                    </nav>

                    <form method="post" action="/membre/creer-article" enctype="multipart/form-data" class="needs-validation" novalidate>
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre de l'article</label>
                            <input type="text" class="form-control" id="title" name="title" required>
                        </div>

                        <div class="mb-3">
                            <label for="category" class="form-label">Catégorie</label>
                            <select class="form-select" id="category" name="category" required>
                                <option value="">Sélectionnez une catégorie</option>
                                <option value="actualites">Actualités</option>
                                <option value="tutoriels">Tutoriels</option>
                                <option value="ressources">Ressources</option>
                                <option value="autres">Autres</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="image" class="form-label">Image principale</label>
                            <input type="file" class="form-control" id="image" name="image" accept="image/*">
                            <div class="form-text">Formats acceptés : JPG, JPEG, PNG, GIF</div>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Contenu</label>
                            <textarea class="form-control" id="content" name="content" rows="10" required></textarea>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-plus-circle me-1"></i>Publier l'article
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

<!-- TinyMCE -->
<script src="https://cdn.tiny.cloud/1/no-api-key/tinymce/5/tinymce.min.js"></script>
<script>
    tinymce.init({
        selector: '#content',
        height: 400,
        plugins: 'link image code table lists',
        toolbar: 'undo redo | formatselect | bold italic | alignleft aligncenter alignright | bullist numlist | link image | code',
        language: 'fr_FR'
    });
</script>

<?php require_once '../includes/footer.php'; ?> 