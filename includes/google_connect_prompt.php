<?php
/**
 * Notification discrète style Google One Tap — page d'accueil, visiteurs non connectés.
 * Détection du compte Google actif dans le navigateur via Google Identity Services.
 */

if (!empty($user_logged_in)) {
    return;
}

$googlePromptAuthUrl = '';
$googlePromptHost = 'congoafrique.cd';
$googleClientId = '';
$googlePromptCss = '/assets/css/google-connect-prompt.css';

try {
    if (!isset($pdo)) {
        require_once __DIR__ . '/../config/database.php';
    }

    require_once __DIR__ . '/../config/google_config.php';
    require_once __DIR__ . '/../admin/includes/google_auth.php';

    $googleClientId = GOOGLE_CLIENT_ID;
    $googleAuth = new GoogleAuth($pdo);
    $googlePromptAuthUrl = $googleAuth->getAuthUrl();

    if (!empty($_SERVER['HTTP_HOST'])) {
        $googlePromptHost = preg_replace('/:\d+$/', '', (string) $_SERVER['HTTP_HOST']);
    }

    if (defined('BASE_URL')) {
        $googlePromptCss = rtrim(BASE_URL, '/') . '/assets/css/google-connect-prompt.css';
    }
} catch (Throwable $e) {
    error_log('Google connect prompt: ' . $e->getMessage());
    return;
}

if ($googlePromptAuthUrl === '' || $googleClientId === '') {
    return;
}
?>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?php echo htmlspecialchars($googlePromptCss, ENT_QUOTES, 'UTF-8'); ?>?v=3">
<script src="https://accounts.google.com/gsi/client" async defer></script>

<div
    id="ca-google-prompt"
    class="ca-google-prompt"
    role="dialog"
    aria-labelledby="ca-google-prompt-title"
    aria-describedby="ca-google-prompt-desc"
    aria-live="polite"
    hidden
>
    <div
        class="ca-google-prompt__card"
        style="background:#1f1f1f;color:#e8eaed;border-radius:12px;"
    >
        <div class="ca-google-prompt__header">
            <svg class="ca-google-prompt__logo" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 48" aria-hidden="true" focusable="false">
                <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/>
                <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.51-4.18 7.09-10.36 7.09-17.65z"/>
                <path fill="#FBBC05" d="M10.53 28.59c-.48-1.45-.76-2.99-.76-4.59s.27-3.14.76-4.59l-7.98-6.19C.92 16.46 0 20.12 0 24c0 3.88.92 7.54 2.56 10.78l7.97-6.19z"/>
                <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.81l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.47-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48z"/>
            </svg>
            <div id="ca-google-prompt-title" class="ca-google-prompt__header-text">
                Se connecter à <?php echo htmlspecialchars($googlePromptHost, ENT_QUOTES, 'UTF-8'); ?> avec google.com
            </div>
            <button type="button" class="ca-google-prompt__close" id="ca-google-prompt-close" aria-label="Fermer la notification">
                <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                    <path fill="currentColor" d="M18.3 5.71a1 1 0 0 0-1.41 0L12 10.59 7.11 5.7A1 1 0 0 0 5.7 7.11L10.59 12l-4.89 4.89a1 1 0 1 0 1.41 1.41L12 13.41l4.89 4.89a1 1 0 0 0 1.41-1.41L13.41 12l4.89-4.89a1 1 0 0 0 0-1.4z"/>
                </svg>
            </button>
        </div>

        <div class="ca-google-prompt__divider" aria-hidden="true"></div>

        <div id="ca-google-onetap-host" class="ca-google-prompt__onetap" hidden></div>

        <div id="ca-google-prompt-fallback">
            <div class="ca-google-prompt__body">
                <div class="ca-google-prompt__avatar" id="ca-google-prompt-avatar" aria-hidden="true">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M12 12c2.7 0 4.8-2.1 4.8-4.8S14.7 2.4 12 2.4 7.2 4.5 7.2 7.2 9.3 12 12 12zm0 2.4c-3.2 0-9.6 1.6-9.6 4.8v2.4h19.2v-2.4c0-3.2-6.4-4.8-9.6-4.8z"/>
                    </svg>
                </div>
                <div class="ca-google-prompt__info">
                    <div class="ca-google-prompt__name" id="ca-google-prompt-name">Connexion Google</div>
                    <div id="ca-google-prompt-desc" class="ca-google-prompt__desc">
                        Connectez-vous rapidement avec votre compte Google pour accéder à toutes les fonctionnalités.
                    </div>
                </div>
            </div>

            <a
                href="<?php echo htmlspecialchars($googlePromptAuthUrl, ENT_QUOTES, 'UTF-8'); ?>"
                class="ca-google-prompt__btn"
                id="ca-google-prompt-continue"
            >
                Continuer avec Google
            </a>
        </div>
    </div>
</div>

<script>
(function () {
    var STORAGE_KEY = 'ca_google_prompt_dismissed';
    var DISMISS_DAYS = 30;
    var DELAY_MS = 3500;
    var GOOGLE_CLIENT_ID = <?php echo json_encode($googleClientId); ?>;
    var OAUTH_URL = <?php echo json_encode($googlePromptAuthUrl); ?>;

    var prompt = document.getElementById('ca-google-prompt');
    if (!prompt) {
        return;
    }

    if (prompt.parentNode !== document.body) {
        document.body.appendChild(prompt);
    }

    var oneTapHost = document.getElementById('ca-google-onetap-host');
    var fallback = document.getElementById('ca-google-prompt-fallback');
    var closeBtn = document.getElementById('ca-google-prompt-close');
    var continueBtn = document.getElementById('ca-google-prompt-continue');
    var avatarEl = document.getElementById('ca-google-prompt-avatar');
    var nameEl = document.getElementById('ca-google-prompt-name');
    var descEl = document.getElementById('ca-google-prompt-desc');

    function parseJwt(token) {
        var base64 = token.split('.')[1].replace(/-/g, '+').replace(/_/g, '/');
        var json = decodeURIComponent(atob(base64).split('').map(function (c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));
        return JSON.parse(json);
    }

    function appendLoginHint(url, email) {
        var sep = url.indexOf('?') >= 0 ? '&' : '?';
        return url + sep + 'login_hint=' + encodeURIComponent(email);
    }

    function applyDetectedAccount(payload) {
        if (!payload || !payload.email) {
            return;
        }

        var firstName = (payload.given_name || String(payload.name || '').split(' ')[0] || '').trim();

        nameEl.textContent = payload.name || payload.email;
        descEl.textContent = payload.email;
        continueBtn.textContent = firstName
            ? ('Continuer en tant que ' + firstName)
            : 'Continuer avec Google';
        continueBtn.href = appendLoginHint(OAUTH_URL, payload.email);

        if (payload.picture) {
            avatarEl.innerHTML = '<img src="' + payload.picture.replace(/"/g, '&quot;') + '" alt="" width="40" height="40" referrerpolicy="no-referrer">';
        }
    }

    function showOneTapHost() {
        oneTapHost.hidden = false;
        fallback.hidden = true;
    }

    function showFallback() {
        oneTapHost.hidden = true;
        fallback.hidden = false;
    }

    function isDismissed() {
        var now = Date.now();
        var maxAge = DISMISS_DAYS * 86400000;

        try {
            var raw = localStorage.getItem(STORAGE_KEY);
            if (raw) {
                var ts = parseInt(raw, 10);
                if (!isNaN(ts) && now - ts < maxAge) {
                    return true;
                }
            }
        } catch (e) {}

        var match = document.cookie.match(/(?:^|;\s*)ca_google_prompt_dismissed=(\d+)/);
        if (match) {
            var cookieTs = parseInt(match[1], 10);
            if (!isNaN(cookieTs) && now - cookieTs < maxAge) {
                return true;
            }
        }

        return false;
    }

    function persistDismiss() {
        var ts = String(Date.now());
        try {
            localStorage.setItem(STORAGE_KEY, ts);
        } catch (e) {}
        document.cookie = 'ca_google_prompt_dismissed=' + ts +
            ';path=/;max-age=' + (DISMISS_DAYS * 86400) + ';SameSite=Lax';
    }

    function hidePrompt() {
        if (window.google && google.accounts && google.accounts.id) {
            google.accounts.id.cancel();
        }
        prompt.classList.remove('ca-google-prompt--visible');
        window.setTimeout(function () {
            prompt.setAttribute('hidden', 'hidden');
        }, 350);
    }

    function dismissPrompt() {
        persistDismiss();
        hidePrompt();
    }

    function handleGoogleCredential(response) {
        persistDismiss();
        try {
            var payload = parseJwt(response.credential);
            if (payload.email) {
                window.location.href = appendLoginHint(OAUTH_URL, payload.email);
                return;
            }
        } catch (e) {}
        window.location.href = OAUTH_URL;
    }

    function tryFedcmAccountDetection() {
        if (!navigator.credentials || typeof navigator.credentials.get !== 'function') {
            return;
        }

        navigator.credentials.get({
            identity: {
                providers: [{
                    configURL: 'https://accounts.google.com/gsi/fedcm.json',
                    clientId: GOOGLE_CLIENT_ID
                }]
            },
            mediation: 'optional'
        }).then(function (credential) {
            if (!credential) {
                return;
            }
            var token = credential.token || null;
            if (!token && typeof credential.get === 'function') {
                token = credential.get('token');
            }
            if (!token) {
                return;
            }
            applyDetectedAccount(parseJwt(token));
        }).catch(function () {});
    }

    function initGoogleIdentity() {
        if (!window.google || !google.accounts || !google.accounts.id) {
            showFallback();
            tryFedcmAccountDetection();
            return;
        }

        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: handleGoogleCredential,
            auto_select: false,
            cancel_on_tap_outside: false,
            context: 'signin',
            itp_support: true,
            use_fedcm_for_prompt: true,
            prompt_parent_id: 'ca-google-onetap-host',
            color_scheme: 'dark'
        });

        google.accounts.id.prompt(function (notification) {
            if (notification.isDisplayed()) {
                showOneTapHost();
                return;
            }

            showFallback();

            if (notification.isNotDisplayed && notification.isNotDisplayed()) {
                var reason = notification.getNotDisplayedReason
                    ? notification.getNotDisplayedReason()
                    : '';
                if (reason === 'opt_out_or_no_session') {
                    return;
                }
            }

            tryFedcmAccountDetection();
        });
    }

    function waitForGis(callback, attempts) {
        if (window.google && google.accounts && google.accounts.id) {
            callback();
            return;
        }
        if (attempts <= 0) {
            callback();
            return;
        }
        window.setTimeout(function () {
            waitForGis(callback, attempts - 1);
        }, 200);
    }

    if (isDismissed()) {
        prompt.remove();
        return;
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', dismissPrompt);
    }

    if (continueBtn) {
        continueBtn.addEventListener('click', function () {
            persistDismiss();
        });
    }

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && prompt.classList.contains('ca-google-prompt--visible')) {
            dismissPrompt();
        }
    });

    window.setTimeout(function () {
        if (!document.body.contains(prompt)) {
            return;
        }
        prompt.removeAttribute('hidden');
        window.requestAnimationFrame(function () {
            prompt.classList.add('ca-google-prompt--visible');
            waitForGis(initGoogleIdentity, 25);
        });
    }, DELAY_MS);
})();
</script>
