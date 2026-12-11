<?php
/**
 * Shared PDF Attachment Upload & Validation Helper
 */

define('MAX_PDF_SIZE_BYTES', 5 * 1024 * 1024); // 5 MB
define('NOTICE_UPLOAD_DIR', dirname(__DIR__) . '/uploads/notices/');

/**
 * Validate and store an uploaded PDF file.
 *
 * @param array $file The $_FILES['attachment'] array.
 * @return array{success: bool, filename: ?string, error: ?string}
 */
function handlePdfUpload(array $file): array
{
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'File upload failed with error code ' . $file['error'] . '.'];
    }

    if ($file['size'] > MAX_PDF_SIZE_BYTES) {
        return ['success' => false, 'filename' => null, 'error' => 'PDF file size must not exceed 5 MB.'];
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['success' => false, 'filename' => null, 'error' => 'Only PDF (.pdf) files are allowed.'];
    }

    // Verify MIME type using fileinfo
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    if ($mimeType !== 'application/pdf') {
        return ['success' => false, 'filename' => null, 'error' => 'Invalid file content. Only valid PDF documents are allowed.'];
    }

    if (!is_dir(NOTICE_UPLOAD_DIR) && !mkdir(NOTICE_UPLOAD_DIR, 0755, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'Failed to create upload directory.'];
    }

    $safeFilename = 'notice_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.pdf';
    $destination = NOTICE_UPLOAD_DIR . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'filename' => null, 'error' => 'Failed to save uploaded PDF file.'];
    }

    return ['success' => true, 'filename' => $safeFilename, 'error' => null];
}

/**
 * Delete an existing notice PDF file if it exists on disk.
 */
function deleteNoticePdf(?string $filename): void
{
    if (empty($filename)) {
        return;
    }

    $safeName = basename($filename);
    $filePath = NOTICE_UPLOAD_DIR . $safeName;
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}
