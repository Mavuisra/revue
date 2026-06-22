<?php
session_start();
require_once '../config/database.php';
require_once '../includes/functions.php';
require_once '../includes/auth.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: /membre/connexion');
    exit();
}

// Fonction pour créer un slug à partir d'une chaîne
function createSlug($string) {
    // Remplacer les caractères non alphanumériques par des tirets
    $slug = preg_replace('/[^a-z0-9]+/i', '-', strtolower(trim($string)));
    // Supprimer les tirets en début et fin de chaîne
    $slug = trim($slug, '-');
    // S'assurer que le slug n'est pas vide
    if (empty($slug)) {
        $slug = 'categorie-' . time(); // Utiliser un timestamp pour garantir l'unicité
    }
    return $slug;
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title']);
    $content = trim($_POST['content']);
    $category = trim($_POST['category']); // Récupérer la catégorie saisie par l'utilisateur
    $tags = !empty($_POST['tags']) ? trim($_POST['tags']) : '';

    $errors = [];

    // Validation
    if (empty($title)) {
        $errors[] = "Le titre est requis.";
    }
    if (empty($content)) {
        $errors[] = "Le contenu est requis.";
    }
    if (empty($category)) {
        $errors[] = "La catégorie est requise.";
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Générer un slug unique pour la catégorie
            $categorySlug = createSlug($category);
            
            // Vérifier si la catégorie existe déjà par son nom
            $stmt = $pdo->prepare("SELECT id FROM forum_categories WHERE name = ?");
            $stmt->execute([$category]);
            $existingCategory = $stmt->fetch();
            
            // Si la catégorie n'existe pas, la créer avec un slug
            if (!$existingCategory) {
                // Vérifier si le slug existe déjà
                $stmt = $pdo->prepare("SELECT id FROM forum_categories WHERE slug = ?");
                $stmt->execute([$categorySlug]);
                $existingSlug = $stmt->fetch();
                
                // Si le slug existe déjà, le rendre unique
                if ($existingSlug) {
                    $categorySlug = $categorySlug . '-' . time();
                }
                
                // Insérer la nouvelle catégorie avec son slug
                $stmt = $pdo->prepare("INSERT INTO forum_categories (name, slug, description, is_active) VALUES (?, ?, ?, 1)");
                $stmt->execute([$category, $categorySlug, 'Catégorie créée par un utilisateur']);
                $category_id = $pdo->lastInsertId();
            } else {
                $category_id = $existingCategory['id'];
            }
            
            // Insérer le nouveau sujet avec l'ID de catégorie
            $stmt = $pdo->prepare("
                INSERT INTO forum_topics (title, content, user_id, category_id, tags, created_at, last_reply_at, status)
                VALUES (?, ?, ?, ?, ?, NOW(), NOW(), 'open')
            ");
            $stmt->execute([$title, $content, $_SESSION['user_id'], $category_id, $tags]);
            
            $pdo->commit();
            
            $_SESSION['success_message'] = "Votre sujet a été créé avec succès.";
            header('Location: /forum');
            exit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log("Erreur lors de la création du sujet : " . $e->getMessage());
            $errors[] = "Une erreur est survenue lors de la création du sujet: " . $e->getMessage();
        }
    }
}

// Récupérer quelques catégories populaires comme suggestions
try {
    $stmt = $pdo->query("
        SELECT * FROM forum_categories 
        WHERE is_active = 1
        ORDER BY id DESC
        LIMIT 5
    ");
    $popular_categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $popular_categories = [];
}

$pageTitle = "Nouveau sujet - Forum Scientifique";
require_once '../includes/header.php';
?>

<main class="container-fluid px-4">
    <section class="hero-section py-4 position-relative overflow-hidden">
        <!-- Motif d'arrière-plan -->
        <div class="hero-bg-pattern position-absolute top-0 start-0 w-100 h-100 opacity-15"></div>

        <!-- Cercles décoratifs -->
        <div class="position-absolute top-0 start-0 translate-middle-y opacity-25 d-none d-lg-block">
            <div class="rounded-circle bg-primary animate-pulse" style="width: 150px; height: 150px;"></div>
        </div>
        <div class="position-absolute top-100 end-0 translate-middle opacity-15 d-none d-lg-block">
            <div class="rounded-circle bg-success animate-float" style="width: 180px; height: 180px;"></div>
        </div>

        <div class="container py-5">
            <div class="row align-items-center">
                <div class="col-lg-12 text-center">
                    <span class="badge bg-success py-2 px-3 rounded-pill mb-3" data-aos="fade-up">
                        <i class="bi bi-plus-circle me-1"></i> Nouveau sujet
                    </span>
                    <h1 class="display-5 fw-bold mb-4">
                        <span class="text-dark">Créer un nouveau </span>
                        <span class="text-success">sujet</span>
                    </h1>
                </div>
            </div>
        </div>
    </section>

    <div class="row justify-content-center">
        <div class="col-12 col-xl-8">
            <?php if (!empty($errors)): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0 rounded-4">
                <div class="card-body p-4">
                    <form method="POST" action="" class="needs-validation" novalidate>
                        <div class="mb-4">
                            <label for="title" class="form-label fw-medium">Titre du sujet</label>
                            <input type="text" class="form-control form-control-lg" id="title" name="title" required 
                                   value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                            <div class="invalid-feedback">Le titre est requis.</div>
                        </div>

                        <div class="mb-4">
                            <label for="category" class="form-label fw-medium">Catégorie</label>
                            <input type="text" class="form-control form-control-lg" id="category" name="category" required 
                                   value="<?php echo isset($_POST['category']) ? htmlspecialchars($_POST['category']) : ''; ?>"
                                   placeholder="Saisissez votre propre catégorie">
                            <div class="invalid-feedback">La catégorie est requise.</div>
                            
                            <?php if (!empty($popular_categories)): ?>
                            <div class="mt-2">
                                <small class="text-muted">Suggestions de catégories :</small>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php foreach ($popular_categories as $cat): ?>
                                        <span class="badge bg-light text-dark category-suggestion" role="button" 
                                              onclick="document.getElementById('category').value='<?php echo htmlspecialchars($cat['name']); ?>'">
                                            <?php echo htmlspecialchars($cat['name']); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <div class="mb-4">
                            <label for="content" class="form-label fw-medium">Contenu</label>
                            <textarea class="form-control" id="content" name="content" rows="12" required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                            <div class="invalid-feedback">Le contenu est requis.</div>
                        </div>

                        <div class="mb-4">
                            <label for="tags" class="form-label fw-medium">Tags (séparés par des virgules)</label>
                            <input type="text" class="form-control" id="tags" name="tags" 
                                   value="<?php echo isset($_POST['tags']) ? htmlspecialchars($_POST['tags']) : ''; ?>"
                                   placeholder="Ex: recherche, science, méthodologie">
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <a href="forum.php" class="btn btn-outline-secondary rounded-pill px-4">
                                <i class="bi bi-arrow-left me-2"></i>Retour
                            </a>
                            <button type="submit" class="btn btn-primary rounded-pill px-5">
                                <i class="bi bi-send me-2"></i>Publier
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Validation des formulaires Bootstrap
(function () {
    'use strict'
    var forms = document.querySelectorAll('.needs-validation')
    Array.prototype.slice.call(forms).forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!form.checkValidity()) {
                event.preventDefault()
                event.stopPropagation()
            }
            form.classList.add('was-validated')
        }, false)
    })
})()

// Style pour les suggestions de catégories
document.addEventListener('DOMContentLoaded', function() {
    const suggestions = document.querySelectorAll('.category-suggestion');
    suggestions.forEach(suggestion => {
        suggestion.style.cursor = 'pointer';
        suggestion.addEventListener('mouseover', function() {
            this.classList.replace('bg-light', 'bg-primary');
            this.classList.replace('text-dark', 'text-white');
        });
        suggestion.addEventListener('mouseout', function() {
            this.classList.replace('bg-primary', 'bg-light');
            this.classList.replace('text-white', 'text-dark');
        });
    });
});
</script>

<style>
.category-suggestion {
    transition: all 0.2s ease;
}
.category-suggestion:hover {
    transform: translateY(-2px);
}
</style>

<?php require_once '../includes/footer.php'; ?>