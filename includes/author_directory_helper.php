<?php

/**
 * Agrégation article_submissions pour un auteur (TRIM(author_name)), même logique que l’annuaire admin.
 *
 * @return array<string,mixed>|null
 */
function author_directory_aggregate_one(PDO $pdo, string $authorName): ?array
{
    $authorName = trim($authorName);
    if ($authorName === '') {
        return null;
    }

    try {
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'article_submissions'");
        if (!$tblCheck || $tblCheck->rowCount() === 0) {
            return null;
        }

        $subCols = $pdo->query("SHOW COLUMNS FROM article_submissions")->fetchAll(PDO::FETCH_COLUMN);
        $authorsDirectoryColumns = is_array($subCols) ? $subCols : [];
        $hasCol = static function (array $cols, string $name): bool {
            return in_array($name, $cols, true);
        };
        $c = $authorsDirectoryColumns;

        $select = [
            'TRIM(s.author_name) AS author_name',
            'COUNT(*) AS total_publications',
        ];
        if ($hasCol($c, 'status')) {
            $select[] = "SUM(CASE WHEN s.status = 'published' THEN 1 ELSE 0 END) AS nb_published";
            $select[] = "SUM(CASE WHEN s.status = 'pending' THEN 1 ELSE 0 END) AS nb_pending";
            $select[] = "SUM(CASE WHEN s.status = 'accepted' THEN 1 ELSE 0 END) AS nb_accepted";
            $select[] = "SUM(CASE WHEN s.status = 'rejected' THEN 1 ELSE 0 END) AS nb_rejected";
        }
        if ($hasCol($c, 'author_email') && $hasCol($c, 'email')) {
            $select[] = "MAX(COALESCE(NULLIF(TRIM(s.author_email), ''), NULLIF(TRIM(s.email), ''))) AS contact_email";
        } elseif ($hasCol($c, 'author_email')) {
            $select[] = "MAX(NULLIF(TRIM(s.author_email), '')) AS contact_email";
        } elseif ($hasCol($c, 'email')) {
            $select[] = "MAX(NULLIF(TRIM(s.email), '')) AS contact_email";
        }
        foreach (['author_photo', 'institution', 'department', 'affiliation', 'organization', 'institution_city', 'institution_country', 'author_title', 'author_orcid'] as $col) {
            if ($hasCol($c, $col)) {
                $select[] = 'MAX(s.' . $col . ') AS `' . $col . '`';
            }
        }
        if ($hasCol($c, 'category')) {
            $select[] = "GROUP_CONCAT(DISTINCT NULLIF(TRIM(s.category), '') ORDER BY s.category SEPARATOR ', ') AS categories_list";
        }
        if ($hasCol($c, 'submitted_at')) {
            $select[] = 'MIN(s.submitted_at) AS first_submission_at';
            $select[] = 'MAX(s.submitted_at) AS last_submission_at';
        }
        if ($hasCol($c, 'title')) {
            $orderTitles = $hasCol($c, 'submitted_at') ? 's.submitted_at DESC' : 's.id DESC';
            $select[] = "GROUP_CONCAT(DISTINCT NULLIF(TRIM(s.title), '') ORDER BY $orderTitles SEPARATOR ' | ') AS titles_sample";
        }
        if ($hasCol($c, 'user_id')) {
            $select[] = 'MAX(s.user_id) AS linked_user_id';
        }

        $joinUsers = '';
        if ($hasCol($c, 'user_id')) {
            $joinUsers = ' LEFT JOIN users u ON u.id = s.user_id AND s.user_id IS NOT NULL AND s.user_id > 0 ';
            $userCols = [];
            try {
                $ucStmt = $pdo->query("SHOW COLUMNS FROM users");
                $userCols = $ucStmt ? $ucStmt->fetchAll(PDO::FETCH_COLUMN) : [];
            } catch (Throwable $e) {
                $userCols = [];
            }
            foreach (['name', 'full_name', 'username', 'email', 'status', 'created_at', 'last_login'] as $uc) {
                if (is_array($userCols) && in_array($uc, $userCols, true)) {
                    $select[] = 'MAX(u.' . $uc . ') AS member_' . $uc;
                }
            }
        }

        $sqlAuthors = 'SELECT ' . implode(",\n                ", $select) . '
                FROM article_submissions s
                ' . $joinUsers . '
                WHERE s.author_name IS NOT NULL AND TRIM(s.author_name) = :aname
                GROUP BY TRIM(s.author_name)';

        $stmtAuthors = $pdo->prepare($sqlAuthors);
        $stmtAuthors->execute([':aname' => $authorName]);
        $row = $stmtAuthors->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    } catch (Throwable $e) {
        error_log('author_directory_aggregate_one: ' . $e->getMessage());
        return null;
    }
}

/**
 * Liste des soumissions pour un nom d’auteur (ordre récent).
 *
 * @return list<array<string,mixed>>
 */
function author_directory_submissions_for_author(PDO $pdo, string $authorName, int $limit = 150): array
{
    $authorName = trim($authorName);
    if ($authorName === '') {
        return [];
    }
    try {
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'article_submissions'");
        if (!$tblCheck || $tblCheck->rowCount() === 0) {
            return [];
        }
        $cols = $pdo->query("SHOW COLUMNS FROM article_submissions")->fetchAll(PDO::FETCH_COLUMN);
        $has = static function (array $c, string $n): bool {
            return in_array($n, $c, true);
        };
        $pick = ['id'];
        foreach (['title', 'status', 'submitted_at', 'category', 'user_id'] as $p) {
            if ($has($cols, $p)) {
                $pick[] = $p;
            }
        }
        if ($has($cols, 'views')) {
            $pick[] = 'COALESCE(views, 0) AS views';
        } else {
            $pick[] = '0 AS views';
        }
        if ($has($cols, 'article_image')) {
            $pick[] = 'article_image';
        }
        $sql = 'SELECT ' . implode(', ', $pick) . ' FROM article_submissions WHERE TRIM(author_name) = ? ORDER BY ';
        if ($has($cols, 'submitted_at')) {
            $sql .= 'submitted_at DESC, id DESC';
        } else {
            $sql .= 'id DESC';
        }
        $sql .= ' LIMIT ' . max(1, min(500, $limit));
        $st = $pdo->prepare($sql);
        $st->execute([$authorName]);
        return $st->fetchAll(PDO::FETCH_ASSOC) ?: [];
    } catch (Throwable $e) {
        error_log('author_directory_submissions_for_author: ' . $e->getMessage());
        return [];
    }
}

/**
 * Auteurs les plus actifs + extraits de contributions (pour newsletters / campagnes).
 *
 * @return list<array{author_name:string,total_publications:int,nb_published:int,contact_email:string,titles:list<array{id:?int,title:string,status:string,category:string,views:int,article_image:string}>}>
 */
function author_directory_spotlight_for_newsletter(PDO $pdo, int $maxAuthors = 18, int $titlesPerAuthor = 4): array
{
    $maxAuthors = max(3, min(80, $maxAuthors));
    $titlesPerAuthor = max(1, min(12, $titlesPerAuthor));
    $out = [];

    try {
        $tblCheck = $pdo->query("SHOW TABLES LIKE 'article_submissions'");
        if (!$tblCheck || $tblCheck->rowCount() === 0) {
            return $out;
        }

        $subCols = $pdo->query('SHOW COLUMNS FROM article_submissions')->fetchAll(PDO::FETCH_COLUMN);
        $c = is_array($subCols) ? $subCols : [];
        $hasCol = static function (array $cols, string $name): bool {
            return in_array($name, $cols, true);
        };

        $select = [
            'TRIM(s.author_name) AS author_name',
            'COUNT(*) AS total_publications',
        ];
        if ($hasCol($c, 'status')) {
            $select[] = "SUM(CASE WHEN s.status = 'published' THEN 1 ELSE 0 END) AS nb_published";
        }
        if ($hasCol($c, 'author_email') && $hasCol($c, 'email')) {
            $select[] = "MAX(COALESCE(NULLIF(TRIM(s.author_email), ''), NULLIF(TRIM(s.email), ''))) AS contact_email";
        } elseif ($hasCol($c, 'author_email')) {
            $select[] = "MAX(NULLIF(TRIM(s.author_email), '')) AS contact_email";
        } elseif ($hasCol($c, 'email')) {
            $select[] = "MAX(NULLIF(TRIM(s.email), '')) AS contact_email";
        }

        $lim = (int) $maxAuthors;
        $sql = 'SELECT ' . implode(",\n                ", $select) . '
                FROM article_submissions s
                WHERE s.author_name IS NOT NULL AND TRIM(s.author_name) != \'\'
                GROUP BY TRIM(s.author_name)
                ORDER BY total_publications DESC, author_name ASC
                LIMIT ' . $lim;

        $agg = $pdo->query($sql);
        $rows = $agg ? $agg->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($rows as $r) {
            $name = trim((string) ($r['author_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $titles = [];
            $subs = author_directory_submissions_for_author($pdo, $name, $titlesPerAuthor);
            foreach ($subs as $s) {
                $t = trim((string) ($s['title'] ?? ''));
                if ($t === '') {
                    continue;
                }
                $titles[] = [
                    'id' => isset($s['id']) ? (int) $s['id'] : null,
                    'title' => $t,
                    'status' => trim((string) ($s['status'] ?? '')),
                    'category' => trim((string) ($s['category'] ?? '')),
                    'views' => isset($s['views']) ? (int) $s['views'] : 0,
                    'article_image' => isset($s['article_image']) ? trim((string) $s['article_image']) : '',
                ];
            }

            $out[] = [
                'author_name' => $name,
                'total_publications' => (int) ($r['total_publications'] ?? 0),
                'nb_published' => (int) ($r['nb_published'] ?? 0),
                'contact_email' => trim((string) ($r['contact_email'] ?? '')),
                'titles' => $titles,
            ];
        }
    } catch (Throwable $e) {
        error_log('author_directory_spotlight_for_newsletter: ' . $e->getMessage());
        return [];
    }

    return $out;
}
