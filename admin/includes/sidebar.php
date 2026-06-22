<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<nav id="sidebarMenu" class="col-md-3 col-lg-2 d-md-block bg-light sidebar collapse">
    <div class="position-sticky pt-3">
        <ul class="nav flex-column">
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active' : ''; ?>" href="dashboard.php">
                    <i class="bi bi-speedometer2 me-2"></i>
                    Tableau de bord
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'manage_articles.php' ? 'active' : ''; ?>" href="manage_articles.php">
                    <i class="bi bi-file-text me-2"></i>
                    Gestion des articles
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'publish_articles.php' ? 'active' : ''; ?>" href="publish_articles.php">
                    <i class="bi bi-globe me-2"></i>
                    Publication
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?php echo $current_page === 'manage_users.php' ? 'active' : ''; ?>" href="manage_users.php">
                    <i class="bi bi-people me-2"></i>
                    Utilisateurs
                </a>
            </li>
                <li class="nav-item">                <a class="nav-link <?php echo $current_page === 'newsletter.php' ? 'active' : ''; ?>" href="newsletter.php">                    <i class="bi bi-envelope me-2"></i>                    Newsletter                </a>            </li>            <li class="nav-item">                <a class="nav-link <?php echo $current_page === 'settings.php' ? 'active' : ''; ?>" href="settings.php">                    <i class="bi bi-gear me-2"></i>                    Paramètres                </a>            </li>
        </ul>
    </div>
</nav>

<style>
.sidebar {
    position: fixed;
    top: 0;
    bottom: 0;
    left: 0;
    z-index: 100;
    padding: 48px 0 0;
    box-shadow: inset -1px 0 0 rgba(0, 0, 0, .1);
}

.sidebar .nav-link {
    font-weight: 500;
    color: #333;
    padding: 0.5rem 1rem;
    margin: 0.2rem 0;
    border-radius: 4px;
    transition: all 0.3s ease;
}

.sidebar .nav-link:hover {
    color: #1a237e;
    background-color: rgba(26, 35, 126, 0.1);
}

.sidebar .nav-link.active {
    color: #1a237e;
    background-color: rgba(26, 35, 126, 0.2);
}

.sidebar .nav-link i {
    width: 20px;
    text-align: center;
}

@media (max-width: 767.98px) {
    .sidebar {
        position: static;
        padding-top: 0;
    }
}
</style> 