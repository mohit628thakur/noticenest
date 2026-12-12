<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/upload.php';

requireAuth('admin');

$pageTitle = 'Add New Notice';
$pdo = getDBConnection();
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY id ASC')->fetchAll();
$departments = $pdo->query('SELECT id, department_name FROM departments ORDER BY id ASC')->fetchAll();

$error = '';
$title = '';
$description = '';
$categoryId = '';
$departmentId = 1;
$publishDate = date('Y-m-d');
$expiryDate = date('Y-m-d', strtotime('+14 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title        = trim($_POST['title'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $categoryId   = filter_input(INPUT_POST, 'category_id', FILTER_VALIDATE_INT);
    $departmentId = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT) ?: 1;
    $publishDate  = trim($_POST['publish_date'] ?? '');
    $expiryDate   = trim($_POST['expiry_date'] ?? '');
    $csrfToken    = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($title === '' || !$categoryId || !$departmentId || $publishDate === '' || $expiryDate === '') {
        $error = 'Please fill in all required fields.';
    } elseif ($expiryDate < $publishDate) {
        $error = 'Expiry date cannot be earlier than the publish date.';
    } else {
        // Verify category and department exist
        $catStmt = $pdo->prepare('SELECT id FROM categories WHERE id = ? LIMIT 1');
        $catStmt->execute([$categoryId]);
        $deptStmt = $pdo->prepare('SELECT id FROM departments WHERE id = ? LIMIT 1');
        $deptStmt->execute([$departmentId]);

        if (!$catStmt->fetch()) {
            $error = 'Selected category is invalid.';
        } elseif (!$deptStmt->fetch()) {
            $error = 'Selected department is invalid.';
        } else {
            $pdfBytes = null;
            if (!empty($_FILES['attachment']['tmp_name']) && ($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $pdfBytes = file_get_contents($_FILES['attachment']['tmp_name']);
            }

            $uploadResult = handlePdfUpload($_FILES['attachment'] ?? []);
            if (!$uploadResult['success']) {
                $error = $uploadResult['error'];
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO notices (title, description, category_id, department_id, attachment, attachment_data, publish_date, expiry_date, created_by)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bindValue(1, $title);
                $stmt->bindValue(2, $description);
                $stmt->bindValue(3, $categoryId, PDO::PARAM_INT);
                $stmt->bindValue(4, $departmentId, PDO::PARAM_INT);
                $stmt->bindValue(5, $uploadResult['filename']);
                if ($pdfBytes !== null && $uploadResult['filename'] !== null) {
                    $stmt->bindValue(6, $pdfBytes, PDO::PARAM_LOB);
                } else {
                    $stmt->bindValue(6, null, PDO::PARAM_NULL);
                }
                $stmt->bindValue(7, $publishDate);
                $stmt->bindValue(8, $expiryDate);
                $stmt->bindValue(9, (int) $_SESSION['user_id'], PDO::PARAM_INT);
                $stmt->execute();

                $_SESSION['flash_success'] = 'Notice published successfully!';
                header('Location: /noticenest/admin/manage_notices.php');
                exit;
            }
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-plus-circle text-primary me-2"></i>Publish New Notice</h5>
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

                <form method="POST" action="/noticenest/admin/add_notice.php" enctype="multipart/form-data" class="notice-upload-form" data-loading-text="Publishing Notice...">
                    <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label fw-semibold">Notice Title <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title"
                               value="<?php echo e($title); ?>" placeholder="e.g., End Semester Examination Timetable 2026" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="category_id" class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">-- Select Category --</option>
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

                    <div class="mb-4">
                        <label for="attachment" class="form-label fw-semibold">PDF Attachment (Optional)</label>
                        <input type="file" class="form-control" id="attachment" name="attachment" accept=".pdf,application/pdf">
                        <div class="form-text">Only PDF files are allowed. Maximum size: 5 MB.</div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-send me-1"></i> Publish Notice
                        </button>
                        <a href="/noticenest/admin/dashboard.php" class="btn btn-light border">Cancel</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
