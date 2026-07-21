<?php
/**
 * MedTrack - Authentication & Role-Based Access Control
 */

function currentUser(): ?array
{
    return $_SESSION['user'] ?? null;
}

function isLoggedIn(): bool
{
    if (!isset($_SESSION['user'])) {
        return false;
    }
    // Session idle timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        logoutUser();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        redirect(BASE_URL . '/pages/auth/login.php');
    }
}

/**
 * Restrict a page to one or more roles. Call after requireLogin().
 * @param string[] $roles
 */
function requireRole(array $roles): void
{
    requireLogin();
    $user = currentUser();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        echo '<h2 style="font-family:sans-serif;text-align:center;margin-top:4rem;">403 - Access Denied</h2>';
        echo '<p style="text-align:center;"><a href="' . BASE_URL . '/pages/dashboard/index.php">Return to dashboard</a></p>';
        exit;
    }
}

function attemptLogin(string $email, string $password): array
{
    $pdo = getDB();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND status = "active" LIMIT 1');
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        logAudit(null, 'login_failed', 'user', null, "Failed login attempt for email: {$email}");
        return ['success' => false, 'message' => 'Invalid email or password.'];
    }

    unset($user['password_hash']);
    $_SESSION['user'] = $user;
    $_SESSION['last_activity'] = time();
    session_regenerate_id(true);

    $update = $pdo->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
    $update->execute([$user['id']]);

    logAudit($user['id'], 'login_success', 'user', $user['id'], "User logged in");

    return ['success' => true, 'user' => $user];
}

function logoutUser(): void
{
    $user = currentUser();
    if ($user) {
        logAudit($user['id'], 'logout', 'user', $user['id'], "User logged out");
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function logAudit(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare('INSERT INTO audit_log (user_id, action, entity_type, entity_id, details, ip_address) VALUES (?,?,?,?,?,?)');
        $stmt->execute([$userId, $action, $entityType, $entityId, $details, $_SERVER['REMOTE_ADDR'] ?? null]);
    } catch (Throwable $e) {
        error_log('Audit log failed: ' . $e->getMessage());
    }
}
