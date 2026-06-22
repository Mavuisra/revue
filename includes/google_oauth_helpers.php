<?php

/**
 * Helpers OAuth Google partagés entre login, callback et GoogleAuth.
 * Fonctions procédurales pour éviter les erreurs si la classe GoogleAuth
 * en production n'est pas synchronisée avec google-callback.php.
 */

if (!function_exists('google_oauth_begin_state')) {
    function google_oauth_begin_state($client) {
        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;
        $client->setState($state);

        return $state;
    }
}

if (!function_exists('google_oauth_state_required')) {
    function google_oauth_state_required() {
        return !empty($_SESSION['google_oauth_state']);
    }
}

if (!function_exists('google_oauth_validate_state')) {
    function google_oauth_validate_state($state) {
        if (!google_oauth_state_required()) {
            return true;
        }

        if (
            $state === null
            || $state === ''
            || !hash_equals((string) $_SESSION['google_oauth_state'], (string) $state)
        ) {
            return false;
        }

        unset($_SESSION['google_oauth_state']);
        return true;
    }
}

if (!function_exists('google_oauth_establish_user_session')) {
    function google_oauth_establish_user_session(array $user) {
        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_role'] = $user['role'] ?? 'user';
        $_SESSION['user_name'] = $user['username'];
    }
}
