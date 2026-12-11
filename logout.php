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
    session_destroy();
}
header('Location: login.php');