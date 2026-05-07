<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function requireLogin(): void
{
    $timeoutSeconds = 30 * 60;

    if (!empty($_SESSION['id'])) {
        $lastActivity = $_SESSION['last_activity'] ?? 0;
        if ($lastActivity > 0 && (time() - $lastActivity) > $timeoutSeconds) {
            session_unset();
            session_destroy();
            session_start();
            flash_set('danger', 'Session expired. Please login again.');
            header('Location: ../auth/login.php');
            exit;
        }

        $_SESSION['last_activity'] = time();
        return;
    }

    if (empty($_SESSION['id'])) {
        header('Location: ../auth/login.php');
        exit;
    }
}

function requireAdmin(): void
{
    requireLogin();

    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../dashboard/index.php');
        exit;
    }
}

function isAdmin(): bool
{
    return (($_SESSION['role'] ?? '') === 'admin');
}

function currentUser(): array
{
    return [
        'id' => $_SESSION['id'] ?? null,
        'name' => $_SESSION['name'] ?? '',
        'email' => $_SESSION['email'] ?? '',
        'role' => $_SESSION['role'] ?? '',
    ];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function csrf_validate(?string $token): bool
{
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if ($sessionToken === '' || $token === null || $token === '') {
        return false;
    }

    return hash_equals($sessionToken, $token);
}

function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function flash_get(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}
