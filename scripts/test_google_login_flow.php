<?php
/**
 * Test d'intégration local du flux Google OAuth (sans compte Google réel).
 */
declare(strict_types=1);

$base = 'http://localhost/congoafrique';
$loginUrl = $base . '/members/login.php';
$callbackPretty = $base . '/membre/google-callback';
$callbackDirect = $base . '/members/google-callback.php';
$failures = 0;
$cookieFile = sys_get_temp_dir() . '/congoafrique_google_test_cookies.txt';

function fail(string $message): void {
    global $failures;
    echo "FAIL: $message\n";
    $failures++;
}

function pass(string $message): void {
    echo "OK: $message\n";
}

function httpRequest(string $url, string $method = 'GET'): array {
    global $cookieFile;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_HEADER => true,
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_COOKIEJAR => $cookieFile,
        CURLOPT_COOKIEFILE => $cookieFile,
        CURLOPT_TIMEOUT => 20,
    ]);
    $raw = curl_exec($ch);
    $info = curl_getinfo($ch);
    $error = curl_error($ch);
    curl_close($ch);

    if ($raw === false) {
        return ['ok' => false, 'error' => $error, 'status' => 0, 'headers' => '', 'body' => ''];
    }

    $headerSize = (int) ($info['header_size'] ?? 0);
    return [
        'ok' => true,
        'status' => (int) ($info['http_code'] ?? 0),
        'headers' => substr($raw, 0, $headerSize),
        'body' => substr($raw, $headerSize),
    ];
}

function extractLocation(string $headers): ?string {
    if (preg_match('/^Location:\s*(.+)$/mi', $headers, $m)) {
        return trim($m[1]);
    }
    return null;
}

@unlink($cookieFile);

echo "=== Test 1: Page login (members/login.php) ===\n";
$login = httpRequest($loginUrl);
if (!$login['ok'] || $login['status'] !== 200) {
    fail('Page login inaccessible (HTTP ' . $login['status'] . ')');
} else {
    pass('Page login accessible');
}

if (!preg_match('/href="([^"]*accounts\.google\.com[^"]*)"/', $login['body'], $authMatch)) {
    fail('Bouton Google: URL OAuth introuvable');
} else {
    $authUrl = html_entity_decode($authMatch[1], ENT_QUOTES | ENT_HTML5);
    pass('Bouton Google: URL OAuth présente');
}

if (strpos($authUrl, 'state=') === false) {
    fail('URL OAuth sans state');
} else {
    pass('URL OAuth contient state');
}

$expectedRedirect = 'http://localhost/congoafrique/membre/google-callback';
if (strpos(urldecode($authUrl), $expectedRedirect) === false) {
    fail('redirect_uri inattendu dans: ' . urldecode($authUrl));
} else {
    pass('redirect_uri local correct');
}

echo "\n=== Test 2: Endpoint Google (pré-vol) ===\n";
$google = httpRequest($authUrl);
if ($google['status'] < 300 || $google['status'] >= 400) {
    fail('Google OAuth endpoint HTTP ' . $google['status']);
} else {
    pass('Google répond avec redirection HTTP ' . $google['status']);
}

echo "\n=== Test 3: Callback direct sans code ===\n";
$noCode = httpRequest($callbackDirect);
$locNoCode = extractLocation($noCode['headers']);
if ($noCode['status'] !== 302 || $locNoCode !== '/membre/connexion') {
    fail('Callback direct sans code: redirection incorrecte (' . ($locNoCode ?? 'none') . ')');
} else {
    pass('Callback direct sans code redirige vers /membre/connexion');
}

echo "\n=== Test 4: Callback pretty URL (rewrite local) ===\n";
$pretty = httpRequest($callbackPretty);
$prettyLoc = extractLocation($pretty['headers']);
if ($pretty['status'] === 302 && $prettyLoc === '/membre/connexion') {
    pass('URL pretty /membre/google-callback fonctionne en local');
} else {
    echo "WARN: URL pretty /membre/google-callback non routée en local (HTTP {$pretty['status']}) — normal si .htaccess limité à congoafrique.cd\n";
}

echo "\n=== Test 5: Erreurs affichées sur login ===\n";
$loginAfterNoCode = httpRequest($loginUrl);
if (strpos($loginAfterNoCode['body'], 'autorisation manquant') === false) {
    fail('Message erreur callback non affiché sur login');
} else {
    pass('Message erreur callback affiché sur login');
}

echo "\n=== Test 6: MySQL + google_id ===\n";
require_once __DIR__ . '/../config/database.php';
$cols = $pdo->query('SHOW COLUMNS FROM users')->fetchAll(PDO::FETCH_COLUMN);
pass('MySQL connecté');
if (!in_array('google_id', $cols, true)) {
    fail('Colonne google_id absente');
} else {
    pass('Colonne google_id présente');
}

echo "\n=== Test 7: GoogleAuth backend ===\n";
require_once __DIR__ . '/../admin/includes/google_auth.php';
$ga = new GoogleAuth($pdo);
$url = $ga->getAuthUrl();
if (strpos($url, 'accounts.google.com') === false) {
    fail('GoogleAuth::getAuthUrl invalide');
} else {
    pass('GoogleAuth backend opérationnel');
}

echo "\n";
if ($failures > 0) {
    echo "RÉSULTAT: $failures échec(s).\n";
    exit(1);
}
echo "RÉSULTAT: tests automatisés locaux OK.\n";
echo "Limite: connexion Google complète (choix compte + retour OAuth) nécessite un navigateur et identifiants Google.\n";
exit(0);
