<?php
/**
 * Session & Role-Based Access Control Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if a user is currently logged in.
 */
function isLoggedIn(): bool
{
    return isset($_SESSION['user_id'], $_SESSION['user_role']);
}

/**
 * Get the current logged-in user's role ('admin' or 'student').
 */
function currentUserRole(): ?string
{
    return $_SESSION['user_role'] ?? null;
}

/**
 * Require authentication; optionally require a specific role.
 * Redirects to login page if not authorized.
 */
function requireAuth(?string $requiredRole = null, string $loginPath = '/noticenest/login.php'): void
{
    if (!isLoggedIn()) {
        $_SESSION['flash_error'] = 'Please log in to continue.';
        header('Location: ' . $loginPath);
        exit;
    }

    if ($requiredRole !== null && currentUserRole() !== $requiredRole) {
        if (currentUserRole() === 'admin') {
            header('Location: /noticenest/admin/dashboard.php');
        } else {
            header('Location: /noticenest/student/dashboard.php');
        }
        exit;
    }
}

/**
 * Require authentication for AJAX endpoints (returns JSON 401/403 instead of redirecting).
 */
function requireAjaxAuth(?string $requiredRole = null): void
{
    header('Content-Type: application/json; charset=utf-8');

    if (!isLoggedIn()) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Authentication required.']);
        exit;
    }

    if ($requiredRole !== null && currentUserRole() !== $requiredRole) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Access denied. Unauthorized role.']);
        exit;
    }
}

/**
 * Escape HTML output safely.
 */
function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Generate or retrieve CSRF token for forms and AJAX requests.
 */
function getCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verify CSRF token.
 */
function verifyCsrfToken(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
