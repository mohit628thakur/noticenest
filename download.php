<?php
/**
 * Secure PDF Download & Inline Preview Handler
 * Serves from disk if present, otherwise falls back to persistent database storage (attachment_data)
 * so PDFs survive ephemeral container redeploys (e.g., Render).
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
$stmt = $pdo->prepare('SELECT title, attachment, attachment_data FROM notices WHERE id = ? LIMIT 1');
$stmt->execute([$noticeId]);
$notice = $stmt->fetch();

if (!$notice || empty($notice['attachment'])) {
    http_response_code(404);
    die('Attachment not found.');
}

$safeFile = basename($notice['attachment']);
$filePath = __DIR__ . '/uploads/notices/' . $safeFile;

// Create a clean download filename from notice title
$downloadName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $notice['title']);
$downloadName = trim($downloadName, '_') ?: 'notice';
$downloadName .= '.pdf';

$isInline = isset($_GET['inline']) && $_GET['inline'] === '1';
$disposition = $isInline ? 'inline' : 'attachment';

// 1. Prefer database-stored PDF bytes if available (survives redeploys)
$dbData = $notice['attachment_data'] ?? null;
if ($dbData !== null && $dbData !== '') {
    $pdfContent = is_resource($dbData) ? stream_get_contents($dbData) : $dbData;
    if ($pdfContent !== false && strlen($pdfContent) > 0) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
        header('Content-Length: ' . strlen($pdfContent));
        header('X-Content-Type-Options: nosniff');
        echo $pdfContent;
        exit;
    }
}

// 2. Fallback to disk file if present
if (is_file($filePath)) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: ' . $disposition . '; filename="' . $downloadName . '"');
    header('Content-Length: ' . filesize($filePath));
    header('X-Content-Type-Options: nosniff');
    readfile($filePath);
    exit;
}

http_response_code(404);
die('The requested PDF file was uploaded before persistent storage was enabled and is no longer on the ephemeral server. Please re-upload the PDF via Admin → Edit Notice.');
