<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireAuth('student');

$pageTitle = 'Notice Details';

$noticeId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$noticeId) {
    $_SESSION['flash_error'] = 'Invalid notice ID.';
    header('Location: /noticenest/student/dashboard.php');
    exit;
}

$pdo = getDBConnection();
$stmt = $pdo->prepare(
    'SELECT n.*, c.category_name, d.department_name, u.name AS author_name
     FROM notices n
     INNER JOIN categories c ON n.category_id = c.id
     INNER JOIN departments d ON n.department_id = d.id
     INNER JOIN users u ON n.created_by = u.id
     WHERE n.id = ?
     LIMIT 1'
);
$stmt->execute([$noticeId]);
$notice = $stmt->fetch();

if (!$notice) {
    $_SESSION['flash_error'] = 'Notice not found.';
    header('Location: /noticenest/student/dashboard.php');
    exit;
}

$isExpired = ($notice['expiry_date'] < date('Y-m-d'));

require_once __DIR__ . '/includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-9">
        <div class="mb-3">
            <a href="/noticenest/student/dashboard.php" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Back to Notice Board
            </a>
        </div>

        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div class="d-flex flex-wrap gap-2">
                        <span class="badge badge-cat-<?php echo (int) $notice['category_id']; ?> rounded-pill px-3 py-2">
                            <i class="bi bi-tag me-1"></i><?php echo e($notice['category_name']); ?>
                        </span>
                        <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-2">
                            <i class="bi bi-building me-1"></i><?php echo e($notice['department_name']); ?>
                        </span>
                    </div>
                    <?php if ($isExpired): ?>
                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2">
                            <i class="bi bi-clock-history me-1"></i>Expired
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2">
                            <i class="bi bi-check-circle me-1"></i>Active Notice
                        </span>
                    <?php endif; ?>
                </div>

                <h2 class="fw-bold text-dark mb-3"><?php echo e($notice['title']); ?></h2>

                <div class="d-flex flex-wrap gap-4 text-muted small border-top border-bottom py-3 mb-4">
                    <span><i class="bi bi-person me-1 text-primary"></i>Published by: <strong><?php echo e($notice['author_name']); ?></strong></span>
                    <span><i class="bi bi-calendar-event me-1 text-primary"></i>Publish Date: <strong><?php echo e($notice['publish_date']); ?></strong></span>
                    <span><i class="bi bi-hourglass-split me-1 text-primary"></i>Expiry Date: <strong><?php echo e($notice['expiry_date']); ?></strong></span>
                </div>

                <div class="notice-body text-dark lh-lg mb-4">
                    <?php if (trim($notice['description']) !== ''): ?>
                        <?php echo nl2br(e($notice['description'])); ?>
                    <?php else: ?>
                        <span class="text-muted fst-italic">No additional description provided.</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($notice['attachment'])): ?>
                    <div class="bg-light rounded-4 border overflow-hidden">
                        <div class="p-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="icon-box bg-danger-subtle text-danger rounded-3">
                                    <i class="bi bi-file-earmark-pdf fs-4"></i>
                                </div>
                                <div>
                                    <div class="fw-bold text-dark">Official PDF Attachment</div>
                                    <div class="small text-muted">Live preview below, or open / download the document.</div>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                <a href="/noticenest/download.php?id=<?php echo (int) $notice['id']; ?>&inline=1" target="_blank" class="btn btn-outline-secondary rounded-3 px-3">
                                    <i class="bi bi-box-arrow-up-right me-1"></i> View Fullscreen
                                </a>
                                <a href="/noticenest/download.php?id=<?php echo (int) $notice['id']; ?>" class="btn btn-primary rounded-3 px-4">
                                    <i class="bi bi-download me-2"></i>Download PDF
                                </a>
                            </div>
                        </div>
                        <div style="height: 580px; background: #e2e8f0;">
                            <iframe src="/noticenest/download.php?id=<?php echo (int) $notice['id']; ?>&inline=1"
                                    title="PDF Preview"
                                    class="w-100 h-100 border-0"></iframe>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
