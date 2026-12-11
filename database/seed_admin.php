<?php
/**
 * Secure Database Seed Script for Default Administrator Account
 *
 * Usage:
 *   1. Import database/notice_board.sql first.
 *   2. Run via browser: http://localhost/noticenest/database/seed_admin.php
 *      OR via CLI: php database/seed_admin.php
 *   3. Delete or restrict access to this file in production.
 */

require_once __DIR__ . '/../config/database.php';

$pdo = getDBConnection();

// Default administrator details (change password after first login)
$adminName     = 'System Administrator';
$adminEmail    = getenv('NOTICENEST_ADMIN_EMAIL') ?: 'admin@noticenest.edu';
$adminPassword = getenv('NOTICENEST_ADMIN_PASSWORD') ?: 'Admin@1234';

$isCli = (php_sapi_name() === 'cli');

try {
    // Check if an admin account already exists
    $stmt = $pdo->prepare('SELECT id, email FROM users WHERE email = ? OR role = ? LIMIT 1');
    $stmt->execute([$adminEmail, 'admin']);
    $existingAdmin = $stmt->fetch();

    if ($existingAdmin) {
        $message = 'An administrator account already exists (' . $existingAdmin['email'] . '). No changes made.';
    } else {
        $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
        $insert = $pdo->prepare('INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$adminName, $adminEmail, $hashedPassword, 'admin']);
        $message = 'Default administrator account created successfully! Email: ' . $adminEmail;
    }
} catch (PDOException $e) {
    $message = 'Error seeding administrator: ' . $e->getMessage();
}

if ($isCli) {
    echo $message . PHP_EOL;
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Seed Admin - NoticeNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card shadow-sm border-0 rounded-4 p-4" style="max-width: 520px; width: 100%;">
        <h4 class="fw-bold text-primary mb-3">NoticeNest Database Setup</h4>
        <div class="alert alert-info mb-3"><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div>
        <p class="small text-muted mb-3">
            For security, please change the default password after logging in and remove or restrict <code>database/seed_admin.php</code> on live servers.
        </p>
        <a href="../login.php" class="btn btn-primary">Go to Login</a>
    </div>
</body>
</html>
