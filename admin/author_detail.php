<?php
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/author_directory_helper.php';

if (!isAdmin()) {
    header('Location: /admin/connexion');
    exit();
}

$authorParam = isset($_GET['author']) ? trim((string) $_GET['author']) : '';
$authorRow = $authorParam !== '' ? author_directory_aggregate_one($pdo, $authorParam) : null;
$submissionsList = $authorRow ? author_directory_submissions_for_author($pdo, (string) ($authorRow['author_name'] ?? $authorParam), 400) : [];
$titleCards = [];

$labelFr = [
    'author_name' => 'Nom affiché',
    'total_publications' => 'Soumissions (total)',
    'nb_published' => 'Publiées',
    'nb_pending' => 'En attente',
    'nb_accepted' => 'Acceptées',
    'nb_rejected' => 'Rejetées',
    'contact_email' => 'Email de contact',
    'categories_list' => 'Catégories',
    'first_submission_at' => 'Première soumission',
    'last_submission_at' => 'Dernière soumission',
    'titles_sample' => 'Titres (échantillon)',
    'linked_user_id' => 'ID membre lié',
    'member_name' => 'Membre — nom',
    'member_full_name' => 'Membre — nom complet',
    'member_username' => 'Membre — identifiant',
    'member_email' => 'Membre — email',
    'member_status' => 'Membre — statut',
    'member_created_at' => 'Membre — inscription',
    'member_last_login' => 'Membre — dernière connexion',
    'author_photo' => 'Photo (URL)',
    'institution' => 'Institution',
    'department' => 'Département / service',
    'affiliation' => 'Affiliation',
    'organization' => 'Organisation',
    'institution_city' => 'Ville',
    'institution_country' => 'Pays',
    'author_title' => 'Titre (civilité / grade)',
    'author_orcid' => 'ORCID',
];

$h = static function ($v): string {
    if ($v === null || $v === '') {
        return '—';
    }
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
};

$n = static function ($v): int {
    return isset($v) && $v !== '' ? (int) $v : 0;
};

$fmtDate = static function ($v) use ($h): string {
    if ($v === null || $v === '') {
        return '—';
    }
    $t = strtotime((string) $v);
    return $t ? $h(date('d/m/Y H:i', $t)) : '—';
};

$statusBadgeClass = static function (string $status): string {
    switch (strtolower(trim($status))) {
        case 'published':
            return 'badge-status-pub';
        case 'pending':
            return 'badge-status-pen';
        case 'accepted':
            return 'badge-status-acc';
        case 'rejected':
            return 'badge-status-rej';
        default:
            return 'badge-status-def';
    }
};

$statusLabelFr = static function (string $status): string {
    switch (strtolower(trim($status))) {
        case 'published':
            return 'Publiée';
        case 'pending':
            return 'En attente';
        case 'accepted':
            return 'Acceptée';
        case 'rejected':
            return 'Rejetée';
        default:
            return $status !== '' ? $status : '—';
    }
};

$backUrl = '/admin/utilisateurs?authors_tab=1';

require_once __DIR__ . '/includes/header.php';
?>

<style>
.author-page-hero {
    background: linear-gradient(115deg, #312e81 0%, #6d28d9 40%, #be185d 100%);
    color: #fff;
    border-radius: 1rem;
    padding: 2rem 1.75rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 16px 48px rgba(76, 29, 149, 0.35);
}
.author-page-stat {
    border-radius: 1rem;
    padding: 1rem 1.1rem;
    color: #fff;
    font-weight: 700;
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
}
.author-page-card {
    border-radius: 1rem;
    background: #fff;
    border: 1px solid rgba(99, 102, 241, 0.12);
    box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);
}
.author-page-dl dt {
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #64748b;
    font-weight: 700;
}
.author-page-dl dd {
    margin-bottom: 0.75rem;
    color: #0f172a;
    font-weight: 500;
}
.author-titles-hub {
    background: linear-gradient(160deg, #f8fafc 0%, #eef2ff 35%, #fdf4ff 100%);
    border-radius: 1rem;
    padding: 1.25rem;
    border: 1px solid rgba(99, 102, 241, 0.18);
}
.author-titles-toolbar .form-control {
    border-radius: 0.75rem 0 0 0.75rem;
    border: 2px solid rgba(99, 102, 241, 0.35);
}
.author-titles-toolbar .btn-search-titles {
    border-radius: 0 0.75rem 0.75rem 0;
    background: linear-gradient(135deg, #6366f1, #a855f7);
    border: none;
    color: #fff;
    font-weight: 700;
    padding-left: 1.25rem;
    padding-right: 1.25rem;
}
.author-titles-toolbar .btn-search-titles:hover {
    filter: brightness(1.08);
    color: #fff;
}
.article-title-card-wrap { transition: opacity 0.2s ease, transform 0.2s ease; }
.article-title-card-wrap.is-hidden { display: none !important; }
.article-title-card {
    position: relative;
    border-radius: 1.1rem;
    overflow: hidden;
    background: #fff;
    border: 1px solid rgba(148, 163, 184, 0.25);
    box-shadow:
        0 4px 6px -1px rgba(15, 23, 42, 0.08),
        0 12px 24px -8px rgba(99, 102, 241, 0.25);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.article-title-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 5px;
    background: linear-gradient(180deg, #6366f1, #ec4899, #f97316);
}
.article-title-card:hover {
    transform: translateY(-4px);
    box-shadow:
        0 12px 24px -6px rgba(99, 102, 241, 0.35),
        0 20px 40px -12px rgba(236, 72, 153, 0.2);
}
.article-title-card-inner { padding: 1.1rem 1.15rem 1.15rem 1.35rem; }
.article-title-card-kicker {
    font-size: 0.68rem;
    letter-spacing: 0.14em;
    text-transform: uppercase;
    font-weight: 800;
    color: #64748b;
}
.article-title-card h3 {
    font-size: 1.05rem;
    font-weight: 700;
    line-height: 1.45;
    color: #0f172a;
    margin: 0.35rem 0 0.75rem;
}
.article-title-card-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 0.4rem;
    align-items: center;
}
.article-title-card .badge-status-pub { background: linear-gradient(135deg, #059669, #10b981) !important; }
.article-title-card .badge-status-pen { background: linear-gradient(135deg, #f59e0b, #fbbf24) !important; color: #1c1917 !important; }
.article-title-card .badge-status-acc { background: linear-gradient(135deg, #2563eb, #6366f1) !important; }
.article-title-card .badge-status-rej { background: linear-gradient(135deg, #e11d48, #fb7185) !important; }
.article-title-card .badge-status-def { background: #64748b !important; }
.article-title-card .badge-cat {
    background: linear-gradient(90deg, #ede9fe, #fce7f3);
    color: #5b21b6;
    font-weight: 600;
    border: 1px solid rgba(168, 85, 247, 0.35);
}
.article-title-card .doc-id {
    font-family: ui-monospace, monospace;
    font-size: 0.75rem;
    color: #64748b;
}
.author-page-back {
    background: linear-gradient(135deg, #6366f1, #a855f7);
    color: #fff !important;
    font-weight: 600;
    border: none;
}
.author-page-back:hover { filter: brightness(1.08); color: #fff !important; }
</style>

<div class="container-fluid py-4">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-lg rounded-pill px-4 author-page-back">
            <i class="bi bi-arrow-left me-2"></i>Retour à l’annuaire
        </a>
        <?php if ($authorRow): ?>
            <span class="badge bg-dark rounded-pill px-3 py-2">Fiche auteur</span>
        <?php endif; ?>
    </div>

    <?php if ($authorParam === ''): ?>
        <div class="alert alert-warning rounded-4 shadow-sm">
            <strong>Paramètre manquant.</strong> Indiquez un auteur dans l’URL, par exemple <code>?author=Nom%20Prénom</code>.
        </div>
    <?php elseif (!$authorRow): ?>
        <div class="author-page-hero">
            <h1 class="h3 fw-bold mb-2">Auteur introuvable</h1>
            <p class="mb-3 opacity-90">Aucune soumission pour « <?php echo $h($authorParam); ?> » (nom exact après espaces normalisés).</p>
            <a href="<?php echo htmlspecialchars($backUrl, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-light rounded-pill">Retour à l’annuaire</a>
        </div>
    <?php else: ?>
        <?php
        $a = $authorRow;
        $total = $n($a['total_publications'] ?? 0);
        $pub = $n($a['nb_published'] ?? 0);
        $pen = $n($a['nb_pending'] ?? 0);
        $acc = $n($a['nb_accepted'] ?? 0);
        $rej = $n($a['nb_rejected'] ?? 0);
        foreach ($submissionsList as $sub) {
            $t = trim((string) ($sub['title'] ?? ''));
            if ($t === '') {
                continue;
            }
            $titleCards[] = [
                'id' => isset($sub['id']) ? (int) $sub['id'] : null,
                'title' => $t,
                'status' => trim((string) ($sub['status'] ?? '')),
                'category' => trim((string) ($sub['category'] ?? '')),
                'submitted_at' => $sub['submitted_at'] ?? null,
            ];
        }
        if ($titleCards === [] && !empty($a['titles_sample'])) {
            foreach (preg_split('/\s*\|\s*/', (string) $a['titles_sample']) as $chunk) {
                $chunk = trim($chunk);
                if ($chunk !== '') {
                    $titleCards[] = [
                        'id' => null,
                        'title' => $chunk,
                        'status' => '',
                        'category' => '',
                        'submitted_at' => null,
                    ];
                }
            }
        }
        $skipOther = array_flip([
            'author_name', 'total_publications', 'nb_published', 'nb_pending', 'nb_accepted', 'nb_rejected', 'titles_sample',
            'contact_email', 'categories_list', 'first_submission_at', 'last_submission_at',
            'institution', 'department', 'affiliation', 'organization', 'institution_city', 'institution_country', 'author_title', 'author_orcid', 'author_photo',
            'linked_user_id', 'member_name', 'member_full_name', 'member_username', 'member_email', 'member_status', 'member_created_at', 'member_last_login',
        ]);
        ?>
        <div class="author-page-hero">
            <p class="small text-white-50 text-uppercase fw-bold mb-1">Congo Afrique — Studio</p>
            <h1 class="h2 fw-bold mb-2"><?php echo $h($a['author_name'] ?? ''); ?></h1>
            <p class="mb-0 opacity-90">
                <?php if (!empty($a['contact_email'])): ?>
                    <i class="bi bi-envelope me-1"></i><?php echo $h($a['contact_email']); ?>
                <?php endif; ?>
                <?php if (!empty($a['linked_user_id'])): ?>
                    <span class="ms-2 badge bg-light text-dark rounded-pill">Membre #<?php echo $n($a['linked_user_id']); ?></span>
                <?php endif; ?>
            </p>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-6 col-md-4 col-lg">
                <div class="author-page-stat" style="background:linear-gradient(135deg,#6366f1,#8b5cf6);">
                    <div class="small text-white-50 text-uppercase">Total</div>
                    <div class="fs-3"><?php echo $total; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <div class="author-page-stat" style="background:linear-gradient(135deg,#059669,#10b981);">
                    <div class="small text-white-50 text-uppercase">Publiées</div>
                    <div class="fs-3"><?php echo $pub; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <div class="author-page-stat" style="background:linear-gradient(135deg,#2563eb,#6366f1);">
                    <div class="small text-white-50 text-uppercase">Acceptées</div>
                    <div class="fs-3"><?php echo $acc; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <div class="author-page-stat" style="background:linear-gradient(135deg,#f59e0b,#fbbf24);color:#1c1917 !important;">
                    <div class="small opacity-75 text-uppercase">Attente</div>
                    <div class="fs-3"><?php echo $pen; ?></div>
                </div>
            </div>
            <div class="col-6 col-md-4 col-lg">
                <div class="author-page-stat" style="background:linear-gradient(135deg,#e11d48,#f43f5e);">
                    <div class="small text-white-50 text-uppercase">Rejetées</div>
                    <div class="fs-3"><?php echo $rej; ?></div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-4">
            <div class="col-lg-6">
                <div class="author-page-card p-4 h-100">
                    <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-envelope-heart me-2"></i>Contact &amp; parcours</h2>
                    <dl class="author-page-dl mb-0">
                        <?php foreach (['contact_email', 'categories_list', 'first_submission_at', 'last_submission_at', 'institution', 'department', 'affiliation', 'organization', 'institution_city', 'institution_country', 'author_title', 'author_orcid', 'author_photo'] as $k): ?>
                            <?php if (!array_key_exists($k, $a)) {
                                continue;
                            } ?>
                            <dt><?php echo $h($labelFr[$k] ?? $k); ?></dt>
                            <dd><?php echo strpos($k, 'submission') !== false || strpos($k, '_at') !== false ? $fmtDate($a[$k]) : $h($a[$k]); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="author-page-card p-4 h-100">
                    <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-person-badge me-2"></i>Compte membre lié</h2>
                    <dl class="author-page-dl mb-0">
                        <?php foreach (['linked_user_id', 'member_name', 'member_full_name', 'member_username', 'member_email', 'member_status', 'member_created_at', 'member_last_login'] as $k): ?>
                            <?php if (!array_key_exists($k, $a)) {
                                continue;
                            } ?>
                            <dt><?php echo $h($labelFr[$k] ?? $k); ?></dt>
                            <dd><?php echo (strpos($k, 'created') !== false || strpos($k, 'login') !== false || strpos($k, '_at') !== false) ? $fmtDate($a[$k]) : $h($a[$k]); ?></dd>
                        <?php endforeach; ?>
                    </dl>
                </div>
            </div>
        </div>

        <div class="author-page-card p-4 mb-4">
            <h2 class="h5 fw-bold mb-3" style="color:#312e81;">
                <i class="bi bi-journal-richtext me-2 text-primary"></i>Titres des articles
            </h2>
            <p class="text-muted small mb-3">Recherchez par mot-clé dans le titre, le statut ou la rubrique. Chaque carte correspond à une soumission réelle lorsque les données sont disponibles.</p>

            <?php if ($titleCards === []): ?>
                <div class="author-titles-hub text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                    Aucun titre enregistré pour cet auteur.
                </div>
            <?php else: ?>
                <div class="author-titles-hub mb-3">
                    <div class="author-titles-toolbar d-flex flex-wrap gap-2 align-items-stretch">
                        <div class="input-group flex-grow-1" style="min-width: min(100%, 280px);">
                            <span class="input-group-text bg-white border-2 border-end-0" style="border-color: rgba(99, 102, 241, 0.35);"><i class="bi bi-search-heart text-primary"></i></span>
                            <input type="search" class="form-control border-2" id="articleTitlesSearch" placeholder="Ex. méthodologie, climat, pending…" autocomplete="off" aria-label="Rechercher un titre">
                            <button type="button" class="btn btn-search-titles" id="articleTitlesSearchBtn">
                                <i class="bi bi-funnel me-1"></i>Rechercher
                            </button>
                        </div>
                        <button type="button" class="btn btn-outline-secondary rounded-3 px-3" id="articleTitlesResetBtn" title="Afficher toutes les cartes">
                            <i class="bi bi-arrow-counterclockwise me-1"></i>Tout afficher
                        </button>
                        <span class="badge rounded-pill align-self-center px-3 py-2" style="background:linear-gradient(90deg,#6366f1,#c026d3);color:#fff;font-weight:600;" id="articleTitlesCountBadge"></span>
                    </div>
                </div>

                <div id="articleTitlesGrid" class="row g-3">
                    <?php foreach ($titleCards as $card): ?>
                        <?php
                        $tid = $card['id'];
                        $tTitle = $card['title'];
                        $tStatus = $card['status'];
                        $tCat = $card['category'];
                        $tAt = $card['submitted_at'];
                        $searchHaystack = function_exists('mb_strtolower')
                            ? mb_strtolower($tTitle . ' ' . $tStatus . ' ' . $tCat . ' ' . ($tid !== null ? (string) $tid : ''), 'UTF-8')
                            : strtolower($tTitle . ' ' . $tStatus . ' ' . $tCat . ' ' . ($tid !== null ? (string) $tid : ''));
                        ?>
                        <div class="col-md-6 col-xl-4 article-title-card-wrap" data-search-text="<?php echo htmlspecialchars($searchHaystack, ENT_QUOTES, 'UTF-8'); ?>">
                            <article class="article-title-card h-100">
                                <div class="article-title-card-inner">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="article-title-card-kicker">Article</span>
                                        <?php if ($tid !== null): ?>
                                            <span class="doc-id" title="Identifiant soumission">#<?php echo (int) $tid; ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h3><?php echo $h($tTitle); ?></h3>
                                    <div class="article-title-card-meta">
                                        <?php if ($tStatus !== ''): ?>
                                            <span class="badge rounded-pill <?php echo $h($statusBadgeClass($tStatus)); ?>"><?php echo $h($statusLabelFr($tStatus)); ?></span>
                                        <?php endif; ?>
                                        <?php if ($tCat !== ''): ?>
                                            <span class="badge rounded-pill badge-cat"><?php echo $h($tCat); ?></span>
                                        <?php endif; ?>
                                        <?php if ($tAt !== null && $tAt !== ''): ?>
                                            <span class="small text-muted ms-auto"><i class="bi bi-calendar3 me-1"></i><?php echo $fmtDate($tAt); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($tid !== null): ?>
                                        <div class="mt-3 pt-2 border-top border-light-subtle">
                                            <a href="/admin/voir-article/<?php echo (int) $tid; ?>/" class="btn btn-sm rounded-pill w-100" style="background:linear-gradient(135deg,#eef2ff,#fdf4ff);color:#4c1d95;font-weight:600;border:1px solid rgba(99,102,241,0.35);">
                                                <i class="bi bi-box-arrow-up-right me-1"></i>Ouvrir dans l’admin
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p class="text-center text-muted mt-3 mb-0 d-none" id="articleTitlesEmpty" role="status">
                    <i class="bi bi-emoji-neutral me-1"></i>Aucun titre ne correspond à votre recherche.
                </p>
            <?php endif; ?>
        </div>

        <div class="author-page-card p-4 mb-4">
            <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-database me-2"></i>Champs complémentaires</h2>
            <dl class="author-page-dl row mb-0">
                <?php
                $keys = array_keys($a);
                sort($keys);
                $any = false;
                foreach ($keys as $k):
                    if (isset($skipOther[$k])) {
                        continue;
                    }
                    $any = true;
                    ?>
                    <dt class="col-sm-4"><?php echo $h($labelFr[$k] ?? $k); ?></dt>
                    <dd class="col-sm-8"><?php echo (strpos($k, '_at') !== false || strpos($k, 'submission') !== false) ? $fmtDate($a[$k]) : $h($a[$k]); ?></dd>
                <?php endforeach; ?>
                <?php if (!$any): ?>
                    <dd class="col-12 text-muted mb-0">Aucun champ supplémentaire.</dd>
                <?php endif; ?>
            </dl>
        </div>

        <?php if (!empty($submissionsList)): ?>
            <div class="author-page-card p-4">
                <h2 class="h6 fw-bold text-primary mb-3"><i class="bi bi-list-ul me-2"></i>Soumissions récentes (<?php echo count($submissionsList); ?>)</h2>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <?php foreach (array_keys($submissionsList[0]) as $col): ?>
                                    <th><?php echo $h($col); ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($submissionsList as $sub): ?>
                                <tr>
                                    <?php foreach ($sub as $key => $val): ?>
                                        <td><?php
                                        $keyStr = (string) $key;
                                        $isDateCol = (substr($keyStr, -3) === '_at');
                                        echo $isDateCol ? $fmtDate($val) : $h($val);
                                        ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (!empty($authorRow) && isset($titleCards) && count($titleCards) > 0): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var grid = document.getElementById('articleTitlesGrid');
    var input = document.getElementById('articleTitlesSearch');
    var btn = document.getElementById('articleTitlesSearchBtn');
    var reset = document.getElementById('articleTitlesResetBtn');
    var empty = document.getElementById('articleTitlesEmpty');
    var countEl = document.getElementById('articleTitlesCountBadge');
    if (!grid || !input) {
        return;
    }

    function applyArticleTitleFilter() {
        var q = (input.value || '').trim().toLowerCase();
        var wraps = grid.querySelectorAll('.article-title-card-wrap');
        var visible = 0;
        wraps.forEach(function (w) {
            var hay = (w.getAttribute('data-search-text') || '').toLowerCase();
            var ok = !q || hay.indexOf(q) !== -1;
            w.classList.toggle('is-hidden', !ok);
            if (ok) {
                visible++;
            }
        });
        if (empty) {
            empty.classList.toggle('d-none', visible !== 0);
        }
        if (countEl) {
            var plural = (visible === 1) ? '' : 's';
            countEl.textContent = visible + ' carte' + plural;
        }
    }

    if (btn) {
        btn.addEventListener('click', applyArticleTitleFilter);
    }
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            applyArticleTitleFilter();
        }
    });
    if (reset) {
        reset.addEventListener('click', function () {
            input.value = '';
            applyArticleTitleFilter();
            input.focus();
        });
    }
    applyArticleTitleFilter();
});
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
