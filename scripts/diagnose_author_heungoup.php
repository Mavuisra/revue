<?php
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/author_user_conversion_helper.php';

header('Content-Type: text/plain; charset=utf-8');

echo "=== Variantes author_name (HEUNGOUP / Hans / anseh) ===\n";
$stmt = $pdo->query("
    SELECT author_name, COUNT(*) AS c
    FROM article_submissions
    WHERE author_name LIKE '%heungoup%'
       OR author_name LIKE '%Heungoup%'
       OR author_name LIKE '%HEUNGOUP%'
       OR author_name LIKE '%anseh%'
       OR author_name LIKE '%Anseh%'
       OR author_name LIKE '%Hans De%'
       OR author_name LIKE '%Hans de%'
    GROUP BY author_name
    ORDER BY c DESC
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    echo $r['author_name'] . " => " . $r['c'] . " article(s)\n";
}

echo "\n=== Comptes users liés ===\n";
$stmt = $pdo->query("
    SELECT id, username, email, full_name
    FROM users
    WHERE full_name LIKE '%heungoup%'
       OR full_name LIKE '%Hans%'
       OR username LIKE '%anseh%'
       OR email LIKE '%heungoup%'
    LIMIT 30
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    echo "id={$r['id']} user={$r['username']} email={$r['email']} full_name={$r['full_name']}\n";
}

echo "\n=== Articles avec user_id (si lié à mauvais compte) ===\n";
$stmt = $pdo->query("
    SELECT s.id, s.title, s.author_name, s.user_id, u.username, u.full_name
    FROM article_submissions s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.author_name LIKE '%heungoup%'
       OR s.author_name LIKE '%Hans De%'
       OR s.author_name LIKE '%anseh%'
    ORDER BY s.id DESC
    LIMIT 25
");
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    echo "#{$r['id']} | {$r['author_name']} | user_id={$r['user_id']} ({$r['username']}/{$r['full_name']}) | " . mb_substr($r['title'], 0, 50) . "\n";
}

echo "\n=== Test similarité (risque fusion) ===\n";
$targets = [
    'Dr Hans De Marie HEUNGOUP',
    'Hans De Marie HEUNGOUP',
    'anseh',
    'Anseh',
];
$others = $pdo->query("SELECT DISTINCT author_name FROM article_submissions WHERE author_name IS NOT NULL AND author_name != '' LIMIT 200")->fetchAll(PDO::FETCH_COLUMN);
foreach ($targets as $t) {
    foreach ($others as $o) {
        if ($t === $o) continue;
        $sim = calculateNameSimilarity($t, $o);
        if ($sim > 85) {
            echo "ALERTE: '$t' ~ '$o' => {$sim}%\n";
        }
    }
}
