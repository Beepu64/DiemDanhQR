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

function accountIsActive(array $user): bool
{
    $role = $user['role'] ?? '';
    return (int) ($user['is_active'] ?? 1) === 1
        && in_array($role, ['admin', 'teacher', 'student'], true);
}

function userHasRole(?array $user, string $role): bool
{
    return $user !== null
        && accountIsActive($user)
        && ($user['role'] ?? null) === $role;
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
        http_response_code(403);
        $homeUrl = authContextUrl(roleHome($user['role']));
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>403 - Không có quyền truy cập</title></head>';
        echo '<body style="font-family:system-ui,-apple-system,sans-serif;background:#f4f6f9;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0;padding:16px;">';
        echo '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:32px;max-width:460px;width:100%;text-align:center;box-shadow:0 4px 12px rgba(0,0,0,0.06);">';
        echo '<div style="font-size:42px;font-weight:700;color:#dc2626;margin-bottom:8px;">403</div>';
        echo '<h1 style="font-size:20px;margin:0 0 10px;color:#0f172a;">Không có quyền truy cập</h1>';
        echo '<p style="font-size:14px;color:#475569;margin:0 0 24px;line-height:1.5;">Tài khoản của bạn không được phép truy cập trang này. Vui lòng quay về trang chủ phù hợp với vai trò của bạn.</p>';
        echo '<a href="' . html($homeUrl) . '" style="display:inline-block;background:#2563eb;color:#fff;text-decoration:none;padding:10px 20px;border-radius:8px;font-size:14px;font-weight:500;">Quay về trang chủ</a>';
        echo '</div></body></html>';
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
