<?php
/**
 * Secure PDF Download Handler
 * Ensures only logged-in users can download valid notice attachments.
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

requireAuth();

$noticeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$noticeId) {
    http_response_code(400);
    die('Invalid notice ID.');
}

$pdo = getDBConnection();
$stmt = $pdo->prepare('SELECT title, attachment FROM notices WHERE id = ? LIMIT 1');
$stmt->execute([$noticeId]);
$notice = $stmt->fetch();

if (!$notice || empty($notice['attachment'])) {
    http_response_code(404);
    die('Attachment not found.');
}

$safeFile = basename($notice['attachment']);
$filePath = __DIR__ . '/uploads/notices/' . $safeFile;

if (!is_file($filePath)) {
    http_response_code(404);
    die('The requested PDF file no longer exists on the server.');
}

// Create a clean download filename from notice title
$downloadName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $notice['title']);
$downloadName = trim($downloadName, '_') ?: 'notice';
$downloadName .= '.pdf';

$isInline = isset($_GET['inline']) && $_GET['inline'] === '1';
$disposition = $isInline ? 'inline' : 'attachment';

header('Content-Type: application/pdf');
header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');

readfile($filePath);
exit;
