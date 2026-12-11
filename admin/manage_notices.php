<?php
$pageTitle = 'Manage Notices';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
$stmt = $pdo->query(
    'SELECT n.*, c.category_name, d.department_name, u.name AS author_name
     FROM notices n
     INNER JOIN categories c ON n.category_id = c.id
     INNER JOIN departments d ON n.department_id = d.id
     INNER JOIN users u ON n.created_by = u.id
     ORDER BY n.created_at DESC'
);
$notices = $stmt->fetchAll();
$today = date('Y-m-d');
$csrfToken = getCsrfToken();
?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-0">All Published Notices</h5>
            <small class="text-muted">Edit, download PDFs, or delete notices dynamically.</small>
        </div>
        <a href="/noticenest/admin/add_notice.php" class="btn btn-primary btn-sm rounded-3">
            <i class="bi bi-plus-lg me-1"></i> Add New Notice
        </a>
    </div>

    <div class="card-body p-0">
        <?php if (empty($notices)): ?>
            <div class="p-5 text-center text-muted" id="emptyNoticesState">
                <i class="bi bi-inbox fs-1 d-block mb-2 text-primary opacity-50"></i>
                No notices found. <a href="/noticenest/admin/add_notice.php">Create one now</a>.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="manageNoticesTable">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Department</th>
                            <th>Publish Date</th>
                            <th>Expiry Date</th>
                            <th>Status</th>
                            <th>PDF</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($notices as $index => $notice): ?>
                            <?php $isExpired = ($notice['expiry_date'] < $today); ?>
                            <tr id="notice-row-<?php echo (int) $notice['id']; ?>">
                                <td class="text-muted small"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?php echo e($notice['title']); ?></div>
                                    <small class="text-muted">By <?php echo e($notice['author_name']); ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-cat-<?php echo (int) $notice['category_id']; ?> rounded-pill px-3"><?php echo e($notice['category_name']); ?></span>
                                </td>
                                <td>
                                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3"><?php echo e($notice['department_name']); ?></span>
                                </td>
                                <td class="small text-muted"><?php echo e($notice['publish_date']); ?></td>
                                <td class="small text-muted"><?php echo e($notice['expiry_date']); ?></td>
                                <td>
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-danger-subtle text-danger">Expired</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (!empty($notice['attachment'])): ?>
                                        <a href="/noticenest/download.php?id=<?php echo (int) $notice['id']; ?>" class="btn btn-sm btn-outline-secondary" title="Download PDF">
                                            <i class="bi bi-file-earmark-pdf text-danger"></i> PDF
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted small">&mdash;</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="/noticenest/admin/edit_notice.php?id=<?php echo (int) $notice['id']; ?>" class="btn btn-sm btn-outline-primary me-1">
                                        <i class="bi bi-pencil-square"></i> Edit
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-delete-notice"
                                            data-id="<?php echo (int) $notice['id']; ?>"
                                            data-title="<?php echo e($notice['title']); ?>"
                                            data-csrf="<?php echo e($csrfToken); ?>">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
