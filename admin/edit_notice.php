<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';

requireAuth('admin');

$pageTitle = 'Edit Notice';

$noticeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$noticeId) {
    $_SESSION['flash_error'] = 'Invalid notice ID.';
    header('Location: /noticenest/admin/manage_notices.php');
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare('SELECT * FROM notices WHERE id = ? LIMIT 1');
$stmt->execute([$noticeId]);
$notice = $stmt->fetch();

if (!$notice) {
    $_SESSION['flash_error'] = 'Notice not found.';
    header('Location: /noticenest/admin/manage_notices.php');
    exit;
}

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY id ASC')->fetchAll();
$departments = $pdo->query('SELECT id, department_name FROM departments ORDER BY id ASC')->fetchAll();

$error = '';
$title        = $notice['title'];
$description  = $notice['description'];
$categoryId   = $notice['category_id'];
$departmentId = $notice['department_id'] ?? 1;
$publishDate  = $notice['publish_date'];
$expiryDate   = $notice['expiry_date'];
$attachment   = $notice['attachment'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $categoryId   = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $departmentId = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT) ?: 1;
    $publishDate  = trim($_POST['publish_date'] ?? '');
    $expiryDate   = trim($_POST['expiry_date'] ?? '');
    $removePdf    = isset($_POST['remove_pdf']);
    $csrfToken    = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($title === '' || !$categoryId || !$departmentId || $publishDate === '' || $expiryDate === '') {
        $error = 'Please fill in all required fields.';
    } elseif ($expiryDate < $publishDate) {
        $error = 'Expiry date cannot be earlier than the publish date.';
    } else {
        $newAttachment = $attachment;
        $updatePdfData = false;
        $newPdfBytes = null;

        if ($removePdf && !empty($attachment)) {
            deleteNoticePdf($attachment);
            $newAttachment = null;
            $updatePdfData = true;
            $newPdfBytes = null;
        }

        if (!empty($_FILES['attachment']['tmp_name']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $newPdfBytes = file_get_contents($_FILES['attachment']['tmp_name']);
        }

        $uploadResult = handlePdfUpload($_FILES['attachment'] ?? []);
        if (!$uploadResult['success']) {
            $error = $uploadResult['error'];
        } else {
            if (!empty($uploadResult['filename'])) {
                if (!empty($newAttachment)) {
                    deleteNoticePdf($newAttachment);
                }
                $newAttachment = $uploadResult['filename'];
                $updatePdfData = true;
            }

            if ($updatePdfData) {
                $updateStmt = $pdo->prepare(
                    'UPDATE notices
                     SET title = ?, description = ?, category_id = ?, department_id = ?, attachment = ?, attachment_data = ?, publish_date = ?, expiry_date = ?
                     WHERE id = ?'
                );
                $updateStmt->bindValue(1, $title);
                $updateStmt->bindValue(2, $description);
                $updateStmt->bindValue(3, $categoryId, PDO::PARAM_INT);
                $updateStmt->bindValue(4, $departmentId, PDO::PARAM_INT);
                $updateStmt->bindValue(5, $newAttachment);
                if ($newPdfBytes !== null && $newAttachment !== null) {
                    $updateStmt->bindValue(6, $newPdfBytes, PDO::PARAM_LOB);
                } else {
                    $updateStmt->bindValue(6, null, PDO::PARAM_NULL);
                }
                $updateStmt->bindValue(7, $publishDate);
                $updateStmt->bindValue(8, $expiryDate);
                $updateStmt->bindValue(9, (int) $noticeId, PDO::PARAM_INT);
                $updateStmt->execute();
            } else {
                $updateStmt = $pdo->prepare(
                    'UPDATE notices
                     SET title = ?, description = ?, category_id = ?, department_id = ?, attachment = ?, publish_date = ?, expiry_date = ?
                     WHERE id = ?'
                );
                $updateStmt->execute([
                    $title,
                    $description,
                    $categoryId,
                    $departmentId,
                    $newAttachment,
                    $publishDate,
                    $expiryDate,
                    $noticeId
                ]);
            }

            $_SESSION['flash_success'] = 'Notice updated successfully!';
            header('Location: /noticenest/admin/manage_notices.php');
            exit;
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-pencil-square text-primary me-2"></i>Edit Notice</h5>
                <a href="/noticenest/admin/manage_notices.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-left me-1"></i> Back to Notices
                </a>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/noticenest/admin/edit_notice.php?id=<?php echo (int) $noticeId; ?>" enctype="multipart/form-data" class="notice-upload-form" data-loading-text="Updating Notice...">
                    <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Notice Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title"
                               value="<?php echo e($title); ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category_id" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo (int) $cat['id']; ?>" <?php echo ((int) $categoryId === (int) $cat['id']) ? 'selected' : ''; ?>>
                                        <?php echo e($cat['category_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="department_id" class="form-label fw-semibold">Department <span class="text-danger">*</span></label>
                            <select class="form-select" id="department_id" name="department_id" required>
                                <?php foreach ($departments as $dept): ?>
                                    <option value="<?php echo (int) $dept['id']; ?>" <?php echo ((int) $departmentId === (int) $dept['id']) ? 'selected' : ''; ?>>
                                        <?php echo e($dept['department_name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label for="publish_date" class="form-label fw-semibold">Publish Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="publish_date" name="publish_date"
                                   value="<?php echo e($publishDate); ?>" required>
                        </div>

                        <div class="col-md-6">
                            <label for="expiry_date" class="form-label fw-semibold">Expiry Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="expiry_date" name="expiry_date"
                                   value="<?php echo e($expiryDate); ?>" required>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-semibold">Notice Description <span class="text-muted fw-normal small">(Optional)</span></label>
                        <textarea class="form-control" id="description" name="description" rows="5"
                                  placeholder="Write additional notice details here (optional)..."><?php echo e($description); ?></textarea>
                    </div>

                    <?php if (!empty($attachment)): ?>
                        <div class="mb-3 p-3 bg-light rounded-3 border d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <div>
                                <i class="bi bi-file-earmark-pdf text-danger me-1"></i>
                                <span class="fw-semibold small">Current Attachment:</span>
                                <a href="/noticenest/download.php?id=<?php echo (int) $noticeId; ?>" class="small text-decoration-none">Download Current PDF</a>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="remove_pdf" name="remove_pdf" value="1">
                                <label class="form-check-label small text-danger" for="remove_pdf">Remove existing PDF</label>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="mb-4">
                        <label for="attachment" class="form-label fw-semibold">Upload New PDF Attachment (Optional)</label>
                        <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,application/pdf">
                        <div class="form-text">Uploading a new PDF will replace the current attachment. Max size: 5 MB.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-lg me-1"></i> Update Notice
                        </button>
                        <a href="/noticenest/admin/manage_notices.php" class="btn btn-light border">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
