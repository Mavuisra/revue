<?php
require_once 'includes/header.php';
require_once __DIR__ . '/../config/database.php';

// Vérifier si l'ID de l'article est fourni
$post_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$post_id) {
    header('Location: /admin/blog');
    exit();
}

// Récupérer l'article
$stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
$stmt->execute([$post_id]);
$post = $stmt->fetch();

if (!$post) {
    header('Location: /admin/blog');
    exit();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = filter_input(INPUT_POST, 'title', FILTER_SANITIZE_STRING);
    $excerpt = filter_input(INPUT_POST, 'excerpt', FILTER_SANITIZE_STRING);
    $content = $_POST['content'];
    $category = filter_input(INPUT_POST, 'category', FILTER_SANITIZE_STRING);
    $tags = filter_input(INPUT_POST, 'tags', FILTER_SANITIZE_STRING);
    $status = filter_input(INPUT_POST, 'status', FILTER_SANITIZE_STRING);
    
    // Générer le slug à partir du titre
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $title)));
    
    try {
        // Mettre à jour l'article
        $stmt = $pdo->prepare("
            UPDATE blog_posts 
            SET title = ?, slug = ?, excerpt = ?, content = ?, 
                category = ?, tags = ?, status = ? 
            WHERE id = ?
        ");
        
        $stmt->execute([
            $title, $slug, $excerpt, $content,
            $category, $tags, $status, $post_id
        ]);
        
        // Gestion de l'image
        if (isset($_FILES['featured_image']) && $_FILES['featured_image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = __DIR__ . '/../uploads/blog/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $file_extension = strtolower(pathinfo($_FILES['featured_image']['name'], PATHINFO_EXTENSION));
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
            
            if (in_array($file_extension, $allowed_extensions)) {
                $new_filename = uniqid() . '.' . $file_extension;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($_FILES['featured_image']['tmp_name'], $upload_path)) {
                    // Supprimer l'ancienne image si elle existe
                    if ($post['featured_image']) {
                        $old_image_path = __DIR__ . '/../' . $post['featured_image'];
                        $old_og_image_path = __DIR__ . '/../' . str_replace('uploads/blog/', 'uploads/blog/og_', $post['featured_image']);
                        
                        if (file_exists($old_image_path)) {
                            unlink($old_image_path);
                        }
                        if (file_exists($old_og_image_path)) {
                            unlink($old_og_image_path);
                        }
                    }
                    
                    // Créer la version Open Graph
                    $og_filename = 'og_' . $new_filename;
                    $og_upload_path = $upload_dir . $og_filename;
                    
                    // Copier l'image pour la version OG
                    copy($upload_path, $og_upload_path);
                    
                    // Mettre à jour le chemin de l'image dans la base de données
                    $image_path = 'uploads/blog/' . $new_filename;
                    $stmt = $pdo->prepare("UPDATE blog_posts SET featured_image = ? WHERE id = ?");
                    $stmt->execute([$image_path, $post_id]);
                }
            }
        }
        
        $success = "L'article a été mis à jour avec succès.";
        
        // Récupérer l'article mis à jour
        $stmt = $pdo->prepare("SELECT * FROM blog_posts WHERE id = ?");
        $stmt->execute([$post_id]);
        $post = $stmt->fetch();
        
    } catch(PDOException $e) {
        $error = "Une erreur est survenue lors de la mise à jour de l'article.";
    }
}
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3">Modifier l'article</h1>
        <a href="/admin/blog" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-2"></i>Retour
        </a>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger"><?php echo $error; ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST" enctype="multipart/form-data">
                <div class="row">
                    <div class="col-md-8">
                        <div class="mb-3">
                            <label for="title" class="form-label">Titre</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo htmlspecialchars($post['title']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="excerpt" class="form-label">Extrait</label>
                            <textarea class="form-control" id="excerpt" name="excerpt" rows="3"><?php echo htmlspecialchars($post['excerpt']); ?></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label for="content" class="form-label">Contenu</label>
                            <textarea class="form-control" id="content" name="content" rows="10"><?php echo htmlspecialchars($post['content']); ?></textarea>
                        </div>
                    </div>
                    
                    <div class="col-md-4">
                        <div class="mb-3">
                            <label for="category" class="form-label">Catégorie</label>
                            <input type="text" class="form-control" id="category" name="category" 
                                   value="<?php echo htmlspecialchars($post['category']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="tags" class="form-label">Tags (séparés par des virgules)</label>
                            <input type="text" class="form-control" id="tags" name="tags" 
                                   value="<?php echo htmlspecialchars($post['tags']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="status" class="form-label">Statut</label>
                            <select class="form-select" id="status" name="status">
                                <option value="draft" <?php echo $post['status'] === 'draft' ? 'selected' : ''; ?>>Brouillon</option>
                                <option value="published" <?php echo $post['status'] === 'published' ? 'selected' : ''; ?>>Publié</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="featured_image" class="form-label">Image principale</label>
                            <?php if ($post['featured_image']): ?>
                                <div class="mb-2">
                                    <img src="<?php echo htmlspecialchars($post['featured_image']); ?>" 
                                         alt="Image actuelle" 
                                         class="img-thumbnail" 
                                         style="max-height: 200px;">
                                </div>
                            <?php endif; ?>
                            <input type="file" class="form-control" id="featured_image" name="featured_image" 
                                   accept="image/*">
                            <div class="form-text">
                                Formats acceptés : JPG, JPEG, PNG, GIF. 
                                L'image sera automatiquement redimensionnée pour les partages sociaux.
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="text-end">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.tiny.cloud/1/e7edw95wjvt9wokpshus7txmyh61g50lh9thjvsurvhq296e/tinymce/6/tinymce.min.js"></script>
<script>
tinymce.init({
    selector: '#content',
    plugins: 'anchor autolink charmap codesample emoticons image link lists media searchreplace table visualblocks wordcount',
    toolbar: 'undo redo | blocks fontfamily fontsize | bold italic underline strikethrough | link image media table | align lineheight | numlist bullist indent outdent | emoticons charmap | removeformat',
    height: 500,
    language: 'fr_FR',
    relative_urls: false,
    remove_script_host: false,
    convert_urls: true,
    images_upload_url: 'upload_image.php',
    images_upload_handler: function (blobInfo, success, failure) {
        var xhr, formData;
        xhr = new XMLHttpRequest();
        xhr.withCredentials = false;
        xhr.open('POST', 'upload_image.php');
        xhr.onload = function() {
            var json;
            if (xhr.status != 200) {
                failure('HTTP Error: ' + xhr.status);
                return;
            }
            json = JSON.parse(xhr.responseText);
            if (!json || typeof json.location != 'string') {
                failure('Invalid JSON: ' + xhr.responseText);
                return;
            }
            success(json.location);
        };
        formData = new FormData();
        formData.append('file', blobInfo.blob(), blobInfo.filename());
        xhr.send(formData);
    }
});
</script>

<?php require_once 'includes/footer.php'; ?> 