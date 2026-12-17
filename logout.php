<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
verifyCsrf($_POST['csrf_token'] ?? null);
startAppSession();
if (requestAuthContext() !== null) {
    unset($_SESSION['auth_contexts'][requestAuthContext()]);
} else {
    unset($_SESSION['auth_contexts']);
}
if (empty($_SESSION['auth_contexts'])) {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires' => time() - 3600,
                'path' => $params['path'],
                'domain' => $params['domain'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => 'Lax',
            ]
        );
    }
    session_destroy();
}
header('Location: login.php');