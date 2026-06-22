<?php

/**
 * Expansion sémantique de requête via IA (optionnelle).
 * - Ne casse jamais la recherche: fallback [] en cas d'erreur.
 * - Active seulement si OPENAI_API_KEY est disponible.
 */
function getAiExpandedTerms(string $query): array
{
    $query = trim($query);
    if ($query === '') {
        return [];
    }

    $apiKey = $_ENV['OPENAI_API_KEY'] ?? getenv('OPENAI_API_KEY') ?: '';
    if ($apiKey === '') {
        return [];
    }

    $payload = [
        'model' => 'gpt-4o-mini',
        'temperature' => 0.1,
        'response_format' => ['type' => 'json_object'],
        'messages' => [
            [
                'role' => 'system',
                'content' => 'Tu es un moteur de reformulation pour recherche scientifique. Retourne uniquement un JSON.'
            ],
            [
                'role' => 'user',
                'content' => "Requête utilisateur: \"{$query}\". " .
                    "Retourne un JSON avec la clé \"terms\" (tableau de 3 à 10 mots/expressions utiles en français, sans phrases longues). " .
                    "Inclure synonymes et variantes orthographiques pertinentes."
            ]
        ]
    ];

    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_TIMEOUT => 4,
        CURLOPT_CONNECTTIMEOUT => 2,
    ]);

    $response = curl_exec($ch);
    $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false || $httpCode < 200 || $httpCode >= 300) {
        error_log('AI Search expansion error: HTTP ' . $httpCode . ' ' . $curlError);
        return [];
    }

    $decoded = json_decode($response, true);
    $content = $decoded['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') {
        return [];
    }

    $json = json_decode($content, true);
    if (!is_array($json) || !isset($json['terms']) || !is_array($json['terms'])) {
        return [];
    }

    $terms = [];
    foreach ($json['terms'] as $term) {
        $term = trim((string)$term);
        if ($term !== '' && mb_strlen($term, 'UTF-8') >= 2) {
            $terms[] = $term;
        }
    }

    return array_values(array_unique($terms));
}
