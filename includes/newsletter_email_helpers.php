<?php

/**
 * Helpers partagés pour le HTML des newsletters (sans session admin).
 * Utilisés par admin/newsletter.php, admin/process_newsletter_queue.php, etc.
 */

if (!function_exists('convertRelativeLinksToAbsolute')) {
    /**
     * @param string $content
     * @return string
     */
    function convertRelativeLinksToAbsolute($content)
    {
        $baseUrl = getenv('APP_URL') ?: 'https://congoafrique.cd';

        $content = preg_replace_callback(
            '/href=["\']([^"\']*\/article\/(\d+))["\']/i',
            function ($matches) use ($baseUrl) {
                $articleId = $matches[2];
                return 'href="' . $baseUrl . '/article/' . $articleId . '"';
            },
            $content
        );

        $content = preg_replace_callback(
            '/href=["\']\.\.\/article\/(\d+)["\']/i',
            function ($matches) use ($baseUrl) {
                return 'href="' . $baseUrl . '/article/' . $matches[1] . '"';
            },
            $content
        );

        $content = preg_replace_callback(
            '/href=["\']\/article\/(\d+)["\']/i',
            function ($matches) use ($baseUrl) {
                return 'href="' . $baseUrl . '/article/' . $matches[1] . '"';
            },
            $content
        );

        $content = preg_replace_callback(
            '/href=["\']article\/(\d+)["\']/i',
            function ($matches) use ($baseUrl) {
                return 'href="' . $baseUrl . '/article/' . $matches[1] . '"';
            },
            $content
        );

        $content = preg_replace_callback(
            '/href=["\']http:\/\/\.\.\/article\/(\d+)["\']/i',
            function ($matches) use ($baseUrl) {
                return 'href="' . $baseUrl . '/article/' . $matches[1] . '"';
            },
            $content
        );

        $rechercheAbsolute = rtrim($baseUrl, '/') . '/recherche?q=';
        $content = preg_replace_callback(
            '/href=["\'](?:\.\.\/|\.\/)?recherche(?:\?q=)?["\']/i',
            function () use ($rechercheAbsolute) {
                return 'href="' . $rechercheAbsolute . '"';
            },
            $content
        );
        $content = preg_replace_callback(
            '/href=["\']\/(?:recherche(?:\?q=)?)?["\']/i',
            function () use ($rechercheAbsolute) {
                return 'href="' . $rechercheAbsolute . '"';
            },
            $content
        );
        $content = preg_replace_callback(
            '/href=["\']http:\/\/\.\.\/recherche["\']/i',
            function () use ($rechercheAbsolute) {
                return 'href="' . $rechercheAbsolute . '"';
            },
            $content
        );

        return $content;
    }
}

if (!function_exists('newsletterRecipientDisplayName')) {
    /**
     * Nom affiché dans « Bonjour … » : aligné sur la liste admin (full_name en priorité).
     *
     * @param array<string, mixed> $user Ligne users (full_name, name, username, email)
     */
    function newsletterRecipientDisplayName(array $user)
    {
        if (!function_exists('userAccountDisplayName')) {
            require_once __DIR__ . '/author_user_conversion_helper.php';
        }
        $label = userAccountDisplayName($user);
        if ($label === 'Utilisateur #0' || preg_match('/^Utilisateur #\d+$/', $label)) {
            return '';
        }

        return $label;
    }
}

if (!function_exists('personalizeEmailContent')) {
    /**
     * @param string $content
     * @param string $userName
     * @return string
     */
    function personalizeEmailContent($content, $userName = '')
    {
        $content = convertRelativeLinksToAbsolute($content);

        if (empty($userName)) {
            return $content;
        }

        $greeting = 'Bonjour ' . htmlspecialchars($userName, ENT_QUOTES, 'UTF-8') . ',';

        $content = preg_replace(
            '/(<p[^>]*>)\s*Bonjour\s*,(\s*<\/p>)/i',
            '$1' . $greeting . '$2',
            $content,
            1
        );

        $content = preg_replace(
            '/Bonjour\s*,(\s*<br\s*\/?>|\s*<\/p>|\s*$)/i',
            $greeting . '$1',
            $content,
            1
        );

        $content = preg_replace(
            '/<p[^>]*>\s*Bonjour\s*,<\/p>/i',
            '<p>' . $greeting . '</p>',
            $content,
            1
        );

        $content = preg_replace(
            '/Bonjour\s*,/i',
            $greeting,
            $content,
            1
        );

        return $content;
    }
}

if (!function_exists('newsletter_public_base_url')) {
    /**
     * URL publique du site (pour curl / liens) — tient compte du proxy TLS (X-Forwarded-Proto).
     */
    function newsletter_public_base_url(): string
    {
        $fromEnv = getenv('APP_URL');
        if (is_string($fromEnv) && $fromEnv !== '') {
            $fromEnv = trim($fromEnv);
            if (preg_match('#^https?://#i', $fromEnv)) {
                return rtrim($fromEnv, '/');
            }
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string) $_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && (string) $_SERVER['HTTP_X_FORWARDED_SSL'] === '1')
            || (isset($_SERVER['SERVER_PORT']) && (string) $_SERVER['SERVER_PORT'] === '443');
        $host = isset($_SERVER['HTTP_HOST']) ? (string) $_SERVER['HTTP_HOST'] : 'localhost';

        return ($https ? 'https' : 'http') . '://' . $host;
    }
}

if (!function_exists('newsletter_subscribe_url')) {
    /**
     * Endpoint public d'inscription (sans .php — évite la redirection 301 POST→GET).
     */
    function newsletter_subscribe_url(): string
    {
        return rtrim(newsletter_public_base_url(), '/') . '/newsletter_subscribe';
    }
}

if (!function_exists('newsletter_confirm_url')) {
    function newsletter_confirm_url(string $token): string
    {
        return rtrim(newsletter_public_base_url(), '/') . '/newsletter_confirm?token=' . rawurlencode($token);
    }
}
