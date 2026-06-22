<?php
// Modal de modification d'article
function renderEditArticleModal($article) {
    ?>
    <div class="modal fade" id="editArticleModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Modifier l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form method="POST" enctype="multipart/form-data" action="publish_articles.php">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        
                        <div class="row">
                            <div class="col-md-8">
                                <div class="mb-3">
                                    <label for="title_<?php echo $article['id']; ?>" class="form-label">Titre</label>
                                    <input type="text" class="form-control" id="title_<?php echo $article['id']; ?>" 
                                           name="title" value="<?php echo htmlspecialchars($article['title']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="mb-3">
                                    <label for="category_<?php echo $article['id']; ?>" class="form-label">Catégorie</label>
                                    <select class="form-select" id="category_<?php echo $article['id']; ?>" name="category" required>
                                        <option value="">Sélectionnez une catégorie</option>
                                        <option value="actualite" <?php echo $article['category'] === 'actualite' ? 'selected' : ''; ?>>Actualité</option>
                                        <option value="economie" <?php echo $article['category'] === 'economie' ? 'selected' : ''; ?>>Économie</option>
                                        <option value="politique" <?php echo $article['category'] === 'politique' ? 'selected' : ''; ?>>Politique</option>
                                        <option value="droit" <?php echo $article['category'] === 'droit' ? 'selected' : ''; ?>>Droit</option>
                                        <option value="social" <?php echo $article['category'] === 'social' ? 'selected' : ''; ?>>Vie Sociale</option>
                                        <option value="culture" <?php echo $article['category'] === 'culture' ? 'selected' : ''; ?>>Culture</option>
                                        <option value="recension" <?php echo $article['category'] === 'recension' ? 'selected' : ''; ?>>RECENSION</option>
                                        <option value="bnb" <?php echo $article['category'] === 'bnb' ? 'selected' : ''; ?>>Basic Needs Basket (BNB)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="author_name_<?php echo $article['id']; ?>" class="form-label">Auteur</label>
                                    <input type="text" class="form-control" id="author_name_<?php echo $article['id']; ?>" 
                                           name="author_name" value="<?php echo htmlspecialchars($article['author_name']); ?>" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="institution_<?php echo $article['id']; ?>" class="form-label">Institution</label>
                                    <input type="text" class="form-control" id="institution_<?php echo $article['id']; ?>" 
                                           name="institution" value="<?php echo htmlspecialchars($article['institution']); ?>" required>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="abstract_<?php echo $article['id']; ?>" class="form-label">Résumé</label>
                            <textarea class="form-control" id="abstract_<?php echo $article['id']; ?>" 
                                      name="abstract" rows="3" required><?php echo htmlspecialchars($article['abstract']); ?></textarea>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="author_photo_<?php echo $article['id']; ?>" class="form-label">Photo de l'auteur</label>
                                    <?php if ($article['author_photo']): ?>
                                        <div class="mb-2">
                                            <img src="<?php echo htmlspecialchars($article['author_photo']); ?>" 
                                                 alt="Photo de l'auteur" 
                                                 class="img-thumbnail" 
                                                 style="max-width: 100px;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" id="author_photo_<?php echo $article['id']; ?>" 
                                           name="author_photo" accept=".jpg,.jpeg,.png">
                                    <div class="form-text">Formats acceptés : JPG, PNG. Taille maximum : 10KB</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="article_image_<?php echo $article['id']; ?>" class="form-label">Image descriptive</label>
                                    <?php if ($article['article_image']): ?>
                                        <div class="mb-2">
                                            <img src="<?php echo htmlspecialchars($article['article_image']); ?>" 
                                                 alt="Image de l'article" 
                                                 class="img-thumbnail" 
                                                 style="max-width: 200px;">
                                        </div>
                                    <?php endif; ?>
                                    <input type="file" class="form-control" id="article_image_<?php echo $article['id']; ?>" 
                                           name="article_image" accept=".jpg,.jpeg,.png">
                                    <div class="form-text">Formats acceptés : JPG, PNG. Taille maximum : 20KB</div>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                            <button type="submit" name="edit_article" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Enregistrer
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// Modal de suppression d'article
function renderDeleteArticleModal($article) {
    ?>
    <div class="modal fade" id="deleteArticleModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Confirmer la suppression</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Êtes-vous sûr de vouloir supprimer cet article ? Cette action est irréversible.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <form method="POST" class="d-inline">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <button type="submit" name="delete_article" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i>Supprimer
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <?php
}

// Modales pour les actions sur les articles
if (isset($articles) && is_array($articles)):
    foreach ($articles as $article):
?>
    <!-- Modal d'acceptation -->
    <div class="modal fade" id="acceptModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Accepter l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <input type="hidden" name="action" value="accept">
                        <p>Voulez-vous accepter l'article "<?php echo htmlspecialchars($article['title']); ?>" ?</p>
                        <div class="mb-3">
                            <label for="message_accept_<?php echo $article['id']; ?>" class="form-label">Message à l'auteur (optionnel)</label>
                            <textarea class="form-control" id="message_accept_<?php echo $article['id']; ?>" name="message" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-success">Accepter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de rejet -->
    <div class="modal fade" id="rejectModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rejeter l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <input type="hidden" name="action" value="reject">
                        <p>Voulez-vous rejeter l'article "<?php echo htmlspecialchars($article['title']); ?>" ?</p>
                        <div class="mb-3">
                            <label for="message_reject_<?php echo $article['id']; ?>" class="form-label">Message à l'auteur (optionnel)</label>
                            <textarea class="form-control" id="message_reject_<?php echo $article['id']; ?>" name="message" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Rejeter</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de publication -->
    <div class="modal fade" id="publishModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Publier l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <input type="hidden" name="action" value="publish">
                        <p>Voulez-vous publier l'article "<?php echo htmlspecialchars($article['title']); ?>" ?</p>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i> L'article sera visible publiquement après la publication.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-primary">Publier</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de suppression -->
    <div class="modal fade" id="deleteModal<?php echo $article['id']; ?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Supprimer l'article</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <input type="hidden" name="article_id" value="<?php echo $article['id']; ?>">
                        <input type="hidden" name="action" value="delete">
                        <p>Êtes-vous sûr de vouloir supprimer l'article "<?php echo htmlspecialchars($article['title']); ?>" ?</p>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle"></i> Cette action est irréversible.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                        <button type="submit" class="btn btn-danger">Supprimer</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php
    endforeach;
endif;

// Modal d'ajout d'utilisateur
?>
<!-- Modal d'ajout d'utilisateur -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Ajouter un utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="user_type" value="user">
                    <div class="mb-3">
                        <label for="name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">Mot de passe</label>
                        <input type="password" class="form-control" id="password" name="password" required>
                    </div>
                    <div class="mb-3 status-field">
                        <label for="status" class="form-label">Statut</label>
                        <select class="form-select" id="status" name="status" required>
                            <option value="active">Actif</option>
                            <option value="inactive">Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="add_user" class="btn btn-primary">Ajouter l'utilisateur</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de modification d'utilisateur -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Modifier l'utilisateur</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="user_id" id="edit_user_id">
                    <input type="hidden" name="user_type" id="edit_user_type">
                    <div class="mb-3">
                        <label for="edit_name" class="form-label">Nom</label>
                        <input type="text" class="form-control" id="edit_name" name="name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">Email</label>
                        <input type="email" class="form-control" id="edit_email" name="email" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">Nouveau mot de passe (optionnel)</label>
                        <input type="password" class="form-control" id="edit_password" name="password">
                    </div>
                    <div class="mb-3">
                        <label for="edit_status" class="form-label">Statut</label>
                        <select class="form-select" id="edit_status" name="status" required>
                            <option value="active">Actif</option>
                            <option value="inactive">Inactif</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="edit_user" class="btn btn-primary">Enregistrer</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de suppression d'utilisateur -->
<div class="modal fade" id="deleteUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Confirmer la suppression</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Êtes-vous sûr de vouloir supprimer l'utilisateur <span id="delete_user_name"></span> ?</p>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-triangle"></i> Cette action est irréversible.
                </div>
            </div>
            <div class="modal-footer">
                <form method="POST">
                    <input type="hidden" name="user_id" id="delete_user_id">
                    <input type="hidden" name="user_type" id="delete_user_type">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                    <button type="submit" name="delete_user" class="btn btn-danger">Supprimer</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Gestion de la modification d'utilisateur
    const editUserModal = document.getElementById('editUserModal');
    if (editUserModal) {
        editUserModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const userData = JSON.parse(button.getAttribute('data-user'));
            const userType = button.getAttribute('data-user-type');
            
            document.getElementById('edit_user_id').value = userData.id;
            document.getElementById('edit_user_type').value = userType;
            document.getElementById('edit_name').value = userData.name;
            document.getElementById('edit_email').value = userData.email;
            document.getElementById('edit_status').value = userData.status;
        });
    }
    
    // Gestion de la suppression d'utilisateur
    const deleteUserModal = document.getElementById('deleteUserModal');
    if (deleteUserModal) {
        deleteUserModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            const userId = button.getAttribute('data-user-id');
            const userName = button.getAttribute('data-user-name');
            const userType = button.getAttribute('data-user-type');
            
            document.getElementById('delete_user_id').value = userId;
            document.getElementById('delete_user_type').value = userType;
            document.getElementById('delete_user_name').textContent = userName;
        });
    }

    // Gestion du type d'utilisateur dans le formulaire d'ajout
    const addUserModal = document.getElementById('addUserModal');
    const addUserButtons = document.querySelectorAll('[data-bs-target="#addUserModal"]');
    
    addUserButtons.forEach(button => {
        button.addEventListener('click', function() {
            const userType = this.getAttribute('data-user-type');
            const modalTitle = addUserModal.querySelector('.modal-title');
            const userTypeInput = addUserModal.querySelector('input[name="user_type"]');
            const statusField = addUserModal.querySelector('.status-field');
            const submitButton = addUserModal.querySelector('button[type="submit"]');
            
            // Mettre à jour le titre de la modale
            modalTitle.textContent = userType === 'admin' ? 
                'Ajouter un administrateur' : 
                'Ajouter un utilisateur';
            
            // Mettre à jour le type d'utilisateur dans le formulaire
            userTypeInput.value = userType;
            
            // Afficher/masquer le champ status
            statusField.style.display = userType === 'admin' ? 'none' : 'block';
            
            // Mettre à jour le texte du bouton de soumission
            submitButton.textContent = userType === 'admin' ? 
                'Ajouter l\'administrateur' : 
                'Ajouter l\'utilisateur';
        });
    });
});
</script>