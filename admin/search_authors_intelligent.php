<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Accès non autorisé']);
    exit();
}

// Vérifier la méthode de requête
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode non autorisée']);
    exit();
}

// Récupérer le terme de recherche
$search_term = isset($_GET['term']) ? trim($_GET['term']) : '';
$search_type = isset($_GET['type']) ? $_GET['type'] : 'all'; // all, exact, partial

// Valider le paramètre
if (empty($search_term) || strlen($search_term) < 2) {
    echo json_encode([
        'success' => false,
        'message' => 'Le terme de recherche doit comporter au moins 2 caractères'
    ]);
    exit();
}

// Fonction pour calculer la similarité entre deux chaînes
function calculateSimilarity($str1, $str2) {
    return similar_text(strtolower($str1), strtolower($str2));
}

// Fonction pour nettoyer et normaliser les noms
function normalizeName($name) {
    $name = trim($name);
    $name = preg_replace('/\s+/', ' ', $name); // Normaliser les espaces
    $name = mb_convert_case($name, MB_CASE_TITLE, 'UTF-8'); // Capitaliser
    return $name;
}

try {
    // Recherche intelligente avec plusieurs niveaux de correspondance
    $authors_data = [];
    
    // 1. Recherche exacte (priorité la plus haute)
    if ($search_type === 'all' || $search_type === 'exact') {
        $stmt = $pdo->prepare("
            SELECT 
                author_name,
                author_photo,
                institution,
                department,
                institution_city,
                institution_country,
                category,
                COUNT(*) as nb_articles,
                MAX(submitted_at) as derniere_publication,
                GROUP_CONCAT(DISTINCT category) as categories,
                'exact' as match_type,
                100 as relevance_score
            FROM article_submissions 
            WHERE LOWER(TRIM(author_name)) = LOWER(TRIM(?))
            AND status = 'published'
            GROUP BY author_name, institution, department, institution_city, institution_country
            ORDER BY nb_articles DESC, derniere_publication DESC
        ");
        $stmt->execute([$search_term]);
        $exact_matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $authors_data = array_merge($authors_data, $exact_matches);
    }
    
    // 2. Recherche partielle par nom (mots contenus)
    if ($search_type === 'all' || $search_type === 'partial') {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                author_name,
                author_photo,
                institution,
                department,
                institution_city,
                institution_country,
                category,
                COUNT(*) as nb_articles,
                MAX(submitted_at) as derniere_publication,
                GROUP_CONCAT(DISTINCT category) as categories,
                'partial' as match_type
            FROM article_submissions 
            WHERE LOWER(author_name) LIKE LOWER(?)
            AND LOWER(TRIM(author_name)) != LOWER(TRIM(?))
            AND status = 'published'
            GROUP BY author_name, institution, department, institution_city, institution_country
            ORDER BY nb_articles DESC, derniere_publication DESC
            LIMIT 10
        ");
        $stmt->execute(['%' . $search_term . '%', $search_term]);
        $partial_matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculer le score de pertinence pour les correspondances partielles
        foreach ($partial_matches as &$author) {
            $similarity = calculateSimilarity($search_term, $author['author_name']);
            $author['relevance_score'] = min(90, $similarity * 2); // Score max 90 pour partiel
        }
        
        $authors_data = array_merge($authors_data, $partial_matches);
    }
    
    // 3. Recherche phonétique/similaire (utilise SOUNDEX)
    if ($search_type === 'all' && count($authors_data) < 5) {
        $stmt = $pdo->prepare("
            SELECT DISTINCT
                author_name,
                author_photo,
                institution,
                department,
                institution_city,
                institution_country,
                category,
                COUNT(*) as nb_articles,
                MAX(submitted_at) as derniere_publication,
                GROUP_CONCAT(DISTINCT category) as categories,
                'phonetic' as match_type
            FROM article_submissions 
            WHERE SOUNDEX(author_name) = SOUNDEX(?)
            AND LOWER(author_name) NOT LIKE LOWER(?)
            AND status = 'published'
            GROUP BY author_name, institution, department, institution_city, institution_country
            ORDER BY nb_articles DESC, derniere_publication DESC
            LIMIT 5
        ");
        $stmt->execute([$search_term, '%' . $search_term . '%']);
        $phonetic_matches = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Score plus faible pour correspondances phonétiques
        foreach ($phonetic_matches as &$author) {
            $author['relevance_score'] = 60;
        }
        
        $authors_data = array_merge($authors_data, $phonetic_matches);
    }
    
    // Supprimer les doublons et trier par score de pertinence
    $seen_authors = [];
    $unique_authors = [];
    
    foreach ($authors_data as $author) {
        $key = strtolower(trim($author['author_name'])) . '|' . strtolower(trim($author['institution'] ?? ''));
        if (!isset($seen_authors[$key])) {
            $seen_authors[$key] = true;
            
            // Enrichir les données de l'auteur
            $author['normalized_name'] = normalizeName($author['author_name']);
            $author['initials'] = getInitials($author['author_name']);
            $author['color'] = getColorFromName($author['author_name']);
            $author['institution_formatted'] = formatInstitution(
                $author['institution'] ?? '',
                $author['department'] ?? '',
                $author['institution_city'] ?? '',
                $author['institution_country'] ?? ''
            );
            
            // Convertir les catégories en tableau
            if (!empty($author['categories'])) {
                $author['categories_array'] = array_unique(explode(',', $author['categories']));
            } else {
                $author['categories_array'] = [];
            }
            
            $unique_authors[] = $author;
        }
    }
    
    // Trier par score de pertinence et nombre d'articles
    usort($unique_authors, function($a, $b) {
        $scoreA = $a['relevance_score'] ?? 50;
        $scoreB = $b['relevance_score'] ?? 50;
        
        if ($scoreA === $scoreB) {
            return $b['nb_articles'] - $a['nb_articles']; // Plus d'articles en premier
        }
        return $scoreB - $scoreA; // Score plus élevé en premier
    });
    
    // Limiter à 15 résultats maximum
    $unique_authors = array_slice($unique_authors, 0, 15);
    
    // Préparer la réponse
    if (count($unique_authors) > 0) {
        echo json_encode([
            'success' => true,
            'authors' => $unique_authors,
            'total_found' => count($unique_authors),
            'search_term' => $search_term,
            'search_type' => $search_type
        ]);
    } else {
        echo json_encode([
            'success' => false,
            'message' => 'Aucun auteur trouvé pour cette recherche',
            'suggestions' => getSuggestions($pdo, $search_term)
        ]);
    }
    
} catch (PDOException $e) {
    error_log("Erreur de recherche d'auteur intelligente: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'message' => 'Une erreur est survenue lors de la recherche'
    ]);
}

// Fonction pour obtenir des suggestions en cas d'aucun résultat
function getSuggestions($pdo, $search_term) {
    try {
        $stmt = $pdo->prepare("
            SELECT DISTINCT author_name, COUNT(*) as nb_articles
            FROM article_submissions 
            WHERE status = 'published'
            GROUP BY author_name
            ORDER BY nb_articles DESC
            LIMIT 5
        ");
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        return [];
    }
}

// Fonction pour générer les initiales
function getInitials($name) {
    $words = explode(' ', $name);
    $initials = '';
    foreach ($words as $word) {
        if (!empty($word[0])) {
            $initials .= strtoupper($word[0]);
        }
    }
    return substr($initials, 0, 2);
}

// Fonction pour générer une couleur basée sur le nom
function getColorFromName($name) {
    $colors = [
        '#009d3d', '#3498db', '#9b59b6', '#e74c3c', '#f39c12',
        '#1abc9c', '#2ecc71', '#34495e', '#16a085', '#d35400'
    ];
    
    $sum = 0;
    for ($i = 0; $i < strlen($name); $i++) {
        $sum += ord($name[$i]);
    }
    
    return $colors[$sum % count($colors)];
}

// Fonction pour formater l'institution
function formatInstitution($main_institution, $department, $city, $country) {
    $parts = [];
    if (!empty($main_institution)) $parts[] = $main_institution;
    if (!empty($department)) $parts[] = $department;
    if (!empty($city)) $parts[] = $city;
    if (!empty($country)) $parts[] = $country;
    return implode(', ', $parts);
}
?> 