<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../vendor/tecnickcom/tcpdf/tcpdf.php';

// Vérifier si l'utilisateur est un administrateur
if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

// Créer un nouveau document PDF
class MYPDF extends TCPDF {
    // En-tête de page
    public function Header() {
        // Couleur de fond pour l'en-tête
        $this->SetFillColor(0, 156, 61); // #009c3d
        $this->Rect(0, 0, 297, 30, 'F'); // Largeur ajustée pour le mode paysage
        
        // Logo
        $image_file = __DIR__ . '/../assets/images/logo.png';
        if (file_exists($image_file)) {
            $this->Image($image_file, 10, 5, 25);
        }
        
        // Police
        $this->SetFont('helvetica', 'B', 20);
        $this->SetTextColor(255, 255, 255);
        
        // Titre
        $this->Cell(0, 15, 'REVUE CONGO-AFRIQUE', 0, false, 'C', 0, '', 0, false, 'M', 'M');
        
        // Ligne de séparation
        $this->SetLineWidth(0.5);
        $this->Line(10, 30, 287, 30);
        
        // Espacement
        $this->Ln(20);
    }

    // Pied de page
    public function Footer() {
        // Couleur de fond pour le pied de page
        $this->SetFillColor(0, 156, 61); // #009c3d
        $this->Rect(0, 190, 297, 20, 'F'); // Position ajustée pour le mode paysage
        
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->SetTextColor(255, 255, 255);
        $this->Cell(0, 10, 'Page '.$this->getAliasNumPage().'/'.$this->getAliasNbPages(), 0, false, 'C', 0, '', 0, false, 'T', 'M');
    }
}

// Créer un nouveau document PDF en mode paysage
$pdf = new MYPDF('L', PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Définir les informations du document
$pdf->SetCreator('Revue Congo-Afrique');
$pdf->SetAuthor('Administration');
$pdf->SetTitle('Liste des Articles');

// Définir les marges
$pdf->SetMargins(15, 40, 15);
$pdf->SetHeaderMargin(5);
$pdf->SetFooterMargin(10);

// Ajouter une page
$pdf->AddPage();

// Récupérer les articles avec filtrage
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$month = isset($_GET['month']) ? $_GET['month'] : date('m');

$query = "SELECT * FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ? ORDER BY submitted_at DESC";
$stmt = $pdo->prepare($query);
$stmt->execute([$year, $month]);
$articles = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Titre principal avec période
$pdf->SetFont('helvetica', 'B', 16);
$pdf->SetTextColor(0, 156, 61); // #009c3d
$pdf->Cell(0, 10, 'LISTE DES ARTICLES', 0, 1, 'C');

// Période sélectionnée
$pdf->SetFont('helvetica', 'I', 12);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, 'Période : ' . date('F Y', mktime(0, 0, 0, $month, 1, $year)), 0, 1, 'C');
$pdf->Ln(5);

// Statistiques en haut
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetTextColor(0, 0, 0);
$pdf->Cell(0, 10, 'Statistiques', 0, 1, 'L');

$pdf->SetFont('helvetica', '', 9);

// Statistiques pour la période sélectionnée
$stats = [];

// Total des articles
$stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ?");
$stmt->execute([$year, $month]);
$stats['Total'] = $stmt->fetchColumn();

// Articles en attente
$stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ? AND status = 'pending'");
$stmt->execute([$year, $month]);
$stats['En attente'] = $stmt->fetchColumn();

// Articles validés
$stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ? AND status = 'accepted'");
$stmt->execute([$year, $month]);
$stats['Validés'] = $stmt->fetchColumn();

// Articles publiés
$stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ? AND status = 'published'");
$stmt->execute([$year, $month]);
$stats['Publiés'] = $stmt->fetchColumn();

// Articles rejetés
$stmt = $pdo->prepare("SELECT COUNT(*) FROM article_submissions WHERE YEAR(submitted_at) = ? AND MONTH(submitted_at) = ? AND status = 'rejected'");
$stmt->execute([$year, $month]);
$stats['Rejetés'] = $stmt->fetchColumn();

// Créer un tableau de statistiques avec des couleurs
$pdf->SetFillColor(240, 240, 240);
$pdf->SetLineWidth(0.1);
foreach ($stats as $label => $value) {
    $pdf->Cell(40, 7, $label, 1, 0, 'L', true);
    $pdf->Cell(20, 7, $value, 1, 1, 'C', true);
}

$pdf->Ln(10);

// En-têtes des colonnes (dimensions ajustées pour le mode paysage)
$pdf->SetFillColor(0, 156, 61); // #009c3d
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetLineWidth(0.2); // Épaisseur des lignes du tableau

// Définition des largeurs de colonnes
$col_widths = [
    'title' => 120,    // Titre plus large pour les titres longs
    'author' => 45,    // Auteur
    'institution' => 50, // Institution
    'category' => 35,  // Catégorie
    'date' => 25      // Date
];

// En-têtes avec lignes plus épaisses
$pdf->Cell($col_widths['title'], 7, 'Titre', 1, 0, 'L', true);
$pdf->Cell($col_widths['author'], 7, 'Auteur', 1, 0, 'L', true);
$pdf->Cell($col_widths['institution'], 7, 'Institution', 1, 0, 'L', true);
$pdf->Cell($col_widths['category'], 7, 'Catégorie', 1, 0, 'L', true);
$pdf->Cell($col_widths['date'], 7, 'Date', 1, 1, 'L', true);

// Contenu du tableau
$pdf->SetTextColor(0, 0, 0);
$pdf->SetFont('helvetica', '', 9);
$pdf->SetFillColor(255, 255, 255);
$pdf->SetLineWidth(0.1); // Lignes plus fines pour le contenu

foreach ($articles as $article) {
    // Calculer la hauteur nécessaire pour le titre
    $title = $article['title'];
    $title_length = strlen($title);
    $chars_per_line = 100;
    $lines = ceil($title_length / $chars_per_line);
    $max_height = max(6, $lines * 6);
    
    // Titre avec gestion de la hauteur
    $pdf->MultiCell($col_widths['title'], 6, $title, 1, 'L', true, 0);
    
    // Ajuster la hauteur des autres cellules pour correspondre au titre
    $pdf->Cell($col_widths['author'], $max_height, $article['author_name'], 1, 0, 'L', true);
    $pdf->Cell($col_widths['institution'], $max_height, $article['institution'], 1, 0, 'L', true);
    $pdf->Cell($col_widths['category'], $max_height, $article['category'], 1, 0, 'L', true);
    $pdf->Cell($col_widths['date'], $max_height, date('d/m/Y', strtotime($article['submitted_at'])), 1, 1, 'L', true);
}

// Date de génération
$pdf->Ln(10);
$pdf->SetFont('helvetica', 'I', 8);
$pdf->SetTextColor(128, 128, 128);
$pdf->Cell(0, 6, 'Généré le ' . date('d/m/Y H:i:s'), 0, 1, 'R');

// Générer le PDF
$pdf->Output('liste_articles.pdf', 'D'); 