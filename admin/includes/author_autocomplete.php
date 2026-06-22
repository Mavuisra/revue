<?php
// Composant d'auto-complétion intelligent pour les auteurs
// Usage: include ce fichier dans les pages où vous voulez utiliser l'auto-complétion

function renderAuthorAutocomplete($index = 0, $existing_data = null) {
    $author_name = $existing_data['name'] ?? '';
    $author_institution = $existing_data['institution'] ?? '';
    $author_email = $existing_data['email'] ?? '';
    ?>
    
    <div class="author-autocomplete-container" data-author-index="<?php echo $index; ?>">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label">Nom de l'auteur <span class="text-danger">*</span></label>
                <div class="position-relative">
                    <input type="text" 
                           class="form-control author-name-input" 
                           name="authors[<?php echo $index; ?>][name]" 
                           value="<?php echo htmlspecialchars($author_name); ?>"
                           placeholder="Commencez à taper le nom..." 
                           autocomplete="off"
                           required>
                    <div class="author-suggestions-dropdown" style="display: none;"></div>
                    <div class="author-loading-indicator" style="display: none;">
                        <div class="spinner-border spinner-border-sm" role="status">
                            <span class="visually-hidden">Recherche...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <label class="form-label">Institution</label>
                <input type="text" 
                       class="form-control author-institution-input" 
                       name="authors[<?php echo $index; ?>][institution]"
                       value="<?php echo htmlspecialchars($author_institution); ?>"
                       placeholder="Nom de l'institution">
            </div>
            <div class="col-md-3">
                <label class="form-label">Email</label>
                <input type="email" 
                       class="form-control author-email-input" 
                       name="authors[<?php echo $index; ?>][email]"
                       value="<?php echo htmlspecialchars($author_email); ?>"
                       placeholder="email@exemple.com">
            </div>
            <?php if ($index > 0): ?>
            <div class="col-md-1 d-flex align-items-end">
                <button type="button" class="btn btn-outline-danger remove-author-btn" title="Supprimer cet auteur">
                    <i class="bi bi-trash"></i>
                </button>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Informations détaillées de l'auteur sélectionné -->
        <div class="selected-author-details mt-3" style="display: none;">
            <div class="alert alert-info">
                <div class="row align-items-center">
                    <div class="col-auto">
                        <div class="author-avatar-placeholder"></div>
                    </div>
                    <div class="col">
                        <h6 class="mb-1 author-detail-name"></h6>
                        <p class="mb-1 text-muted author-detail-institution"></p>
                        <small class="text-muted">
                            <span class="author-detail-articles"></span> • 
                            <span class="author-detail-categories"></span>
                        </small>
                    </div>
                    <div class="col-auto">
                        <button type="button" class="btn btn-sm btn-outline-secondary use-author-data-btn">
                            <i class="bi bi-arrow-down-circle"></i> Utiliser ces données
                        </button>
                        <button type="button" class="btn btn-sm btn-outline-danger clear-selection-btn ms-2">
                            <i class="bi bi-x-circle"></i> Effacer
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Champs cachés pour les données supplémentaires -->
        <input type="hidden" class="selected-author-data" name="authors[<?php echo $index; ?>][selected_data]" value="">
    </div>

    <style>
    .author-autocomplete-container {
        position: relative;
        margin-bottom: 1rem;
    }
    
    .author-suggestions-dropdown {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: white;
        border: 1px solid #ddd;
        border-radius: 0.375rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
        z-index: 1000;
        max-height: 400px;
        overflow-y: auto;
    }
    
    .author-suggestion-item {
        padding: 0.75rem;
        border-bottom: 1px solid #eee;
        cursor: pointer;
        transition: background-color 0.2s;
    }
    
    .author-suggestion-item:hover,
    .author-suggestion-item.active {
        background-color: #f8f9fa;
    }
    
    .author-suggestion-photo {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        object-fit: cover;
        border: 2px solid #009d3d;
    }
    
    .author-suggestion-initials {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        font-size: 0.875rem;
        border: 2px solid #009d3d;
    }
    
    .author-loading-indicator {
        position: absolute;
        top: 50%;
        right: 10px;
        transform: translateY(-50%);
    }
    
    .match-type-badge {
        font-size: 0.7rem !important;
    }
    
    .relevance-score {
        font-size: 0.75rem;
        opacity: 0.7;
    }
    
    .author-avatar-placeholder {
        width: 50px;
        height: 50px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: bold;
        border: 2px solid #009d3d;
    }
    </style>
    <?php
}

function renderAuthorAutocompleteScript() {
    ?>
    <script>
    class AuthorAutocomplete {
        constructor(container) {
            this.container = container;
            this.index = container.dataset.authorIndex;
            this.nameInput = container.querySelector('.author-name-input');
            this.institutionInput = container.querySelector('.author-institution-input');
            this.emailInput = container.querySelector('.author-email-input');
            this.suggestionsDropdown = container.querySelector('.author-suggestions-dropdown');
            this.loadingIndicator = container.querySelector('.author-loading-indicator');
            this.selectedDetails = container.querySelector('.selected-author-details');
            this.selectedDataInput = container.querySelector('.selected-author-data');
            
            this.searchTimeout = null;
            this.currentSelection = -1;
            this.suggestions = [];
            this.selectedAuthor = null;
            
            this.init();
        }
        
        init() {
            // Événements de saisie
            this.nameInput.addEventListener('input', (e) => {
                this.handleInputChange(e.target.value);
            });
            
            // Navigation au clavier
            this.nameInput.addEventListener('keydown', (e) => {
                this.handleKeyDown(e);
            });
            
            // Clic en dehors pour fermer
            document.addEventListener('click', (e) => {
                if (!this.container.contains(e.target)) {
                    this.hideSuggestions();
                }
            });
            
            // Boutons d'action
            const useDataBtn = this.container.querySelector('.use-author-data-btn');
            const clearBtn = this.container.querySelector('.clear-selection-btn');
            
            if (useDataBtn) {
                useDataBtn.addEventListener('click', () => {
                    this.useAuthorData();
                });
            }
            
            if (clearBtn) {
                clearBtn.addEventListener('click', () => {
                    this.clearSelection();
                });
            }
        }
        
        handleInputChange(query) {
            clearTimeout(this.searchTimeout);
            
            if (query.length < 2) {
                this.hideSuggestions();
                this.clearSelection();
                return;
            }
            
            this.searchTimeout = setTimeout(() => {
                this.searchAuthors(query);
            }, 300);
        }
        
        async searchAuthors(query) {
            this.showLoading();
            
            try {
                const response = await fetch(`/admin/search_authors_intelligent.php?term=${encodeURIComponent(query)}&type=all`);
                const data = await response.json();
                
                this.hideLoading();
                
                if (data.success && data.authors) {
                    this.suggestions = data.authors;
                    this.showSuggestions();
                } else {
                    this.hideSuggestions();
                    if (data.suggestions && data.suggestions.length > 0) {
                        this.showNoResultsWithSuggestions(data.suggestions);
                    }
                }
            } catch (error) {
                console.error('Erreur lors de la recherche d\'auteurs:', error);
                this.hideLoading();
                this.hideSuggestions();
            }
        }
        
        showSuggestions() {
            let html = '';
            
            this.suggestions.forEach((author, index) => {
                const matchTypeBadge = this.getMatchTypeBadge(author.match_type);
                const relevanceScore = author.relevance_score || 50;
                
                html += `
                    <div class="author-suggestion-item" data-index="${index}">
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                ${author.author_photo ? 
                                    `<img src="${author.author_photo}" class="author-suggestion-photo" alt="${author.author_name}">` :
                                    `<div class="author-suggestion-initials" style="background-color: ${author.color};">${author.initials}</div>`
                                }
                            </div>
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center justify-content-between">
                                    <h6 class="mb-1">${author.normalized_name}</h6>
                                    <div>
                                        ${matchTypeBadge}
                                        <span class="badge bg-light text-dark relevance-score">${relevanceScore}%</span>
                                    </div>
                                </div>
                                ${author.institution_formatted ? 
                                    `<p class="mb-1 text-muted small">${author.institution_formatted}</p>` : ''
                                }
                                <small class="text-muted">
                                    ${author.nb_articles} article${author.nb_articles > 1 ? 's' : ''} publié${author.nb_articles > 1 ? 's' : ''}
                                    ${author.categories_array && author.categories_array.length > 0 ? 
                                        ` • ${author.categories_array.slice(0, 3).join(', ')}` : ''
                                    }
                                </small>
                            </div>
                        </div>
                    </div>
                `;
            });
            
            this.suggestionsDropdown.innerHTML = html;
            this.suggestionsDropdown.style.display = 'block';
            
            // Ajouter les événements de clic
            this.suggestionsDropdown.querySelectorAll('.author-suggestion-item').forEach((item, index) => {
                item.addEventListener('click', () => {
                    this.selectAuthor(index);
                });
            });
        }
        
        showNoResultsWithSuggestions(suggestions) {
            let html = '<div class="p-3 text-center text-muted">';
            html += '<p class="mb-2">Aucun résultat trouvé.</p>';
            
            if (suggestions.length > 0) {
                html += '<p class="mb-2"><strong>Suggestions :</strong></p>';
                suggestions.forEach(suggestion => {
                    html += `<button type="button" class="btn btn-sm btn-outline-primary me-2 mb-1 suggestion-btn" data-name="${suggestion.author_name}">${suggestion.author_name}</button>`;
                });
            }
            
            html += '</div>';
            
            this.suggestionsDropdown.innerHTML = html;
            this.suggestionsDropdown.style.display = 'block';
            
            // Événements pour les suggestions
            this.suggestionsDropdown.querySelectorAll('.suggestion-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    this.nameInput.value = btn.dataset.name;
                    this.handleInputChange(btn.dataset.name);
                });
            });
        }
        
        getMatchTypeBadge(matchType) {
            const badges = {
                'exact': '<span class="badge bg-success match-type-badge">Exact</span>',
                'partial': '<span class="badge bg-warning match-type-badge">Partiel</span>',
                'phonetic': '<span class="badge bg-info match-type-badge">Similaire</span>'
            };
            return badges[matchType] || '';
        }
        
        selectAuthor(index) {
            if (index >= 0 && index < this.suggestions.length) {
                const author = this.suggestions[index];
                this.selectedAuthor = author;
                
                // Remplir le nom
                this.nameInput.value = author.normalized_name;
                
                // Stocker les données complètes
                this.selectedDataInput.value = JSON.stringify(author);
                
                // Afficher les détails
                this.showAuthorDetails(author);
                
                // Masquer les suggestions
                this.hideSuggestions();
            }
        }
        
        showAuthorDetails(author) {
            const detailsContainer = this.selectedDetails;
            
            // Avatar
            const avatarContainer = detailsContainer.querySelector('.author-avatar-placeholder');
            if (author.author_photo) {
                avatarContainer.innerHTML = `<img src="${author.author_photo}" class="author-suggestion-photo" alt="${author.author_name}">`;
            } else {
                avatarContainer.style.backgroundColor = author.color;
                avatarContainer.textContent = author.initials;
            }
            
            // Informations
            detailsContainer.querySelector('.author-detail-name').textContent = author.normalized_name;
            detailsContainer.querySelector('.author-detail-institution').textContent = author.institution_formatted || 'Institution non spécifiée';
            detailsContainer.querySelector('.author-detail-articles').textContent = `${author.nb_articles} article${author.nb_articles > 1 ? 's' : ''}`;
            detailsContainer.querySelector('.author-detail-categories').textContent = 
                author.categories_array && author.categories_array.length > 0 ? 
                author.categories_array.slice(0, 3).join(', ') : 'Catégories variées';
            
            detailsContainer.style.display = 'block';
        }
        
        useAuthorData() {
            if (this.selectedAuthor) {
                // Remplir automatiquement les champs avec les données de l'auteur
                if (this.selectedAuthor.institution && !this.institutionInput.value) {
                    this.institutionInput.value = this.selectedAuthor.institution;
                }
                
                // Déclencher des événements pour d'autres champs si nécessaire
                this.triggerAuthorDataUsed();
            }
        }
        
        triggerAuthorDataUsed() {
            const event = new CustomEvent('authorDataUsed', {
                detail: {
                    authorIndex: this.index,
                    authorData: this.selectedAuthor
                }
            });
            this.container.dispatchEvent(event);
        }
        
        clearSelection() {
            this.selectedAuthor = null;
            this.selectedDataInput.value = '';
            this.selectedDetails.style.display = 'none';
        }
        
        handleKeyDown(e) {
            if (this.suggestionsDropdown.style.display === 'none') return;
            
            const items = this.suggestionsDropdown.querySelectorAll('.author-suggestion-item');
            
            switch (e.key) {
                case 'ArrowDown':
                    e.preventDefault();
                    this.currentSelection = Math.min(this.currentSelection + 1, items.length - 1);
                    this.updateSelection(items);
                    break;
                    
                case 'ArrowUp':
                    e.preventDefault();
                    this.currentSelection = Math.max(this.currentSelection - 1, -1);
                    this.updateSelection(items);
                    break;
                    
                case 'Enter':
                    e.preventDefault();
                    if (this.currentSelection >= 0) {
                        this.selectAuthor(this.currentSelection);
                    }
                    break;
                    
                case 'Escape':
                    this.hideSuggestions();
                    break;
            }
        }
        
        updateSelection(items) {
            items.forEach((item, index) => {
                if (index === this.currentSelection) {
                    item.classList.add('active');
                    item.scrollIntoView({ block: 'nearest' });
                } else {
                    item.classList.remove('active');
                }
            });
        }
        
        showLoading() {
            this.loadingIndicator.style.display = 'block';
        }
        
        hideLoading() {
            this.loadingIndicator.style.display = 'none';
        }
        
        hideSuggestions() {
            this.suggestionsDropdown.style.display = 'none';
            this.currentSelection = -1;
        }
    }
    
    // Initialiser tous les composants d'auto-complétion
    document.addEventListener('DOMContentLoaded', function() {
        const containers = document.querySelectorAll('.author-autocomplete-container');
        containers.forEach(container => {
            new AuthorAutocomplete(container);
        });
    });
    
    // Gérer l'ajout dynamique d'auteurs
    window.initAuthorAutocomplete = function(container) {
        new AuthorAutocomplete(container);
    };
    </script>
    <?php
}
?> 