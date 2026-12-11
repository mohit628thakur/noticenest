<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';

requireAjaxAuth('admin');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$noticeId  = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
$csrfToken = $_POST['csrf_token'] ?? '';

if (!verifyCsrfToken($csrfToken)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid security token.']);
    exit;
}

if (!$noticeId) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid notice ID.']);
    exit;
}

try {
    $pdo = getDBConnection();

    $stmt = $pdo->prepare('SELECT id, attachment FROM notices WHERE id = ? LIMIT 1');
    $stmt->execute([$noticeId]);
    $notice = $stmt->fetch();

    if (!$notice) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Notice not found.']);
        exit;
    }

    $del = $pdo->prepare('DELETE FROM notices WHERE id = ?');
    $del->execute([$noticeId]);

    if (!empty($notice['attachment'])) {
        deleteNoticePdf($notice['attachment']);
    }

    echo json_encode([
        'success' => true,
        'message' => 'Notice deleted successfully.',
    ]);
} catch (Throwable $e) {
    error_log('Delete notice error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Failed to delete notice. Please try again.',
    ]);
}
