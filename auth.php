<?php

declare(strict_types=1);

require_once __DIR__ . '/db.php';
appConfig();

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();

    $legacyUser = $_SESSION['user'] ?? null;
    if (is_array($legacyUser)) {
        $legacyContext = bin2hex(random_bytes(32));
        $_SESSION['auth_contexts'][$legacyContext] = $legacyUser;
        unset($_SESSION['user']);
    }

    $context = requestAuthContext();
    if ($context === null && is_array($legacyUser)) {
        $context = $legacyContext;
    }
    if ($context === null) {
        $authenticatedContexts = array_filter(
            $_SESSION['auth_contexts'] ?? [],
            static fn (mixed $user): bool => is_array($user)
        );
        if (count($authenticatedContexts) === 1) {
            $context = (string) array_key_first($authenticatedContexts);
        }
    }
    $GLOBALS['appAuthContext'] = $context;
}

function requestAuthContext(): ?string
{
    $context = $_POST['auth_context'] ?? $_GET['auth_context'] ?? $_SERVER['HTTP_X_AUTH_CONTEXT'] ?? null;
    if (!is_string($context) || !preg_match('/^[a-f0-9]{64}$/', $context)) {
        return null;
    }
    return $context;
}

function hasExplicitAuthContext(): bool
{
    return requestAuthContext() !== null;
}

function authContextId(): ?string
{
    startAppSession();
    $context = $GLOBALS['appAuthContext'] ?? null;
    return is_string($context) ? $context : null;
}

function createAuthContext(): string
{
    startAppSession();
    $context = bin2hex(random_bytes(32));
    $_SESSION['auth_contexts'][$context] = null;
    $GLOBALS['appAuthContext'] = $context;
    return $context;
}

function authContextUrl(string $url): string
{
    $context = authContextId();
    if ($context === null) {
        return $url;
    }
    $separator = str_contains($url, '?') ? '&' : '?';
    return $url . $separator . 'auth_context=' . rawurlencode($context);
}

function authContextField(): string
{
    $context = authContextId();
    return $context === null ? '' : '<input type="hidden" name="auth_context" value="' . html($context) . '">';
}

function currentUser(): ?array
{
    startAppSession();
    $context = authContextId();
    if ($context !== null) {
        $user = $_SESSION['auth_contexts'][$context] ?? null;
        return is_array($user) ? $user : null;
    }
    return null;
}

function updateCurrentUser(array $updates): void
{
    startAppSession();
    $context = authContextId();
    if ($context === null || !array_key_exists($context, $_SESSION['auth_contexts'] ?? [])) {
        return;
    }
    $currentUser = $_SESSION['auth_contexts'][$context];
    $_SESSION['auth_contexts'][$context] = is_array($currentUser)
        ? array_merge($currentUser, $updates)
        : $updates;
}

function roleHome(string $role): string
{
    return match ($role) {
        'admin' => 'admin.php',
        'student' => 'student.php',
        default => 'teacher.php',
    };
}

function requireRole(string $role): array
{
    $user = currentUser();
    if (!$user) {
        header('Location: ' . authContextUrl('login.php'));
        exit;
    }
    if ($user['role'] !== $role) {
        header('Location: ' . authContextUrl(roleHome($user['role'])));
        exit;
    }
    return $user;
}

function csrfToken(): string
{
    startAppSession();
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(?string $token): void
{
    startAppSession();
    if (!$token || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        exit('Phiên làm việc không hợp lệ. Hãy tải lại trang.');
    }
}

function html(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}