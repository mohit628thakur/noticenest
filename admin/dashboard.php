<?php
$pageTitle = 'Dashboard';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();

// Fetch dashboard statistics
$totalNotices   = (int) $pdo->query('SELECT COUNT(*) FROM notices')->fetchColumn();
$activeNotices  = (int) $pdo->query('SELECT COUNT(*) FROM notices WHERE expiry_date >= CURRENT_DATE')->fetchColumn();
$expiredNotices = (int) $pdo->query('SELECT COUNT(*) FROM notices WHERE expiry_date < CURRENT_DATE')->fetchColumn();
$totalStudents  = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'student'")->fetchColumn();

// Category breakdown
$catStatsStmt = $pdo->query(
    'SELECT c.id, c.category_name, COUNT(n.id) AS notice_count
     FROM categories c
     LEFT JOIN notices n ON n.category_id = c.id
     GROUP BY c.id, c.category_name
     ORDER BY c.id ASC'
);
$categoryStats = $catStatsStmt->fetchAll();

// Fetch notices for initial render
$departments = $pdo->query('SELECT id, department_name FROM departments ORDER BY id ASC')->fetchAll();
$recentStmt = $pdo->query(
    'SELECT n.id, n.title, n.description, n.category_id, n.department_id, n.publish_date, n.expiry_date, n.attachment,
            c.category_name, d.department_name, u.name AS author_name
     FROM notices n
     INNER JOIN categories c ON n.category_id = c.id
     INNER JOIN departments d ON n.department_id = d.id
     INNER JOIN users u ON n.created_by = u.id
     ORDER BY n.publish_date DESC, n.created_at DESC'
);
$notices = $recentStmt->fetchAll();
$today = date('Y-m-d');
$csrfToken = getCsrfToken();
?>

<!-- Interactive Summary Cards -->
<div class="row g-4 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 hover-card stat-filter-card stat-accent-indigo active-stat"
             data-status="all" role="button" title="Click to show all notices">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Total Notices</div>
                    <div class="fs-2 fw-bold text-dark" id="statTotalNotices"><?php echo $totalNotices; ?></div>
                    <small class="text-primary">Click to view all</small>
                </div>
                <div class="icon-box bg-primary-subtle text-primary rounded-3">
                    <i class="bi bi-megaphone fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 hover-card stat-filter-card stat-accent-teal"
             data-status="active" role="button" title="Click to filter active notices">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Active Notices</div>
                    <div class="fs-2 fw-bold text-success" id="statActiveNotices"><?php echo $activeNotices; ?></div>
                    <small class="text-success">Click to filter active</small>
                </div>
                <div class="icon-box bg-success-subtle text-success rounded-3">
                    <i class="bi bi-check-circle fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 hover-card stat-filter-card stat-accent-coral"
             data-status="expired" role="button" title="Click to filter expired notices">
            <div class="card-body d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-semibold mb-1">Expired Notices</div>
                    <div class="fs-2 fw-bold text-danger" id="statExpiredNotices"><?php echo $expiredNotices; ?></div>
                    <small class="text-danger">Click to filter expired</small>
                </div>
                <div class="icon-box bg-danger-subtle text-danger rounded-3">
                    <i class="bi bi-clock-history fs-4"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-sm-6 col-xl-3">
        <a href="/noticenest/admin/students.php" class="text-decoration-none">
            <div class="card border-0 shadow-sm rounded-4 h-100 hover-card stat-accent-amber">
                <div class="card-body d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small fw-semibold mb-1">Total Students</div>
                        <div class="fs-2 fw-bold text-primary"><?php echo $totalStudents; ?></div>
                        <small class="text-primary">View student list &rarr;</small>
                    </div>
                    <div class="icon-box bg-info-subtle text-info rounded-3">
                        <i class="bi bi-people fs-4"></i>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- Category Breakdown Pills -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body py-3 px-4">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
            <span class="small fw-bold text-muted text-uppercase">Quick Filter by Category</span>
            <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none" id="resetAdminFiltersBtn">
                Reset Filters
            </button>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-sm btn-primary rounded-pill admin-cat-pill active" data-category="">
                All <span class="badge bg-white text-primary ms-1"><?php echo $totalNotices; ?></span>
            </button>
            <?php foreach ($categoryStats as $cat): ?>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill admin-cat-pill"
                        data-category="<?php echo (int) $cat['id']; ?>">
                    <?php echo e($cat['category_name']); ?>
                    <span class="badge bg-primary-subtle text-primary ms-1"><?php echo (int) $cat['notice_count']; ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<!-- Interactive Notices Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3">
        <div class="row g-3 align-items-center">
            <div class="col-lg-3 d-flex align-items-center gap-2">
                <h5 class="fw-bold mb-0">Notices Explorer</h5>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill" id="adminNoticesCount">
                    <?php echo count($notices); ?>
                </span>
            </div>

            <div class="col-lg-3">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-primary"></i></span>
                    <input type="text" id="adminSearchInput" class="form-control" placeholder="Search notices by title...">
                </div>
            </div>

            <div class="col-lg-3">
                <select id="adminDepartmentFilter" class="form-select form-select-sm">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <?php if ((int) $dept['id'] === 1) continue; ?>
                        <option value="<?php echo (int) $dept['id']; ?>"><?php echo e($dept['department_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-lg-3 d-flex justify-content-lg-end gap-2">
                <a href="/noticenest/admin/add_notice.php" class="btn btn-primary btn-sm rounded-3">
                    <i class="bi bi-plus-lg me-1"></i> Add Notice
                </a>
                <a href="/noticenest/admin/manage_notices.php" class="btn btn-outline-primary btn-sm rounded-3">
                    Manage All
                </a>
            </div>
        </div>
    </div>

    <div id="adminDashboardLoading" class="text-center py-4 d-none">
        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
        <span class="small text-muted ms-2">Updating notices...</span>
    </div>

    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="adminDashboardTable">
                <thead class="table-light">
                    <tr>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Department</th>
                        <th>Published</th>
                        <th>Expires</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody id="adminDashboardTableBody" data-csrf="<?php echo e($csrfToken); ?>">
                    <?php if (empty($notices)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                No notices published yet. <a href="/noticenest/admin/add_notice.php">Publish your first notice</a>.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($notices as $notice): ?>
                            <?php $isExpired = ($notice['expiry_date'] < $today); ?>
                            <tr id="notice-row-<?php echo (int) $notice['id']; ?>">
                                <td class="fw-semibold">
                                    <?php echo e($notice['title']); ?>
                                    <?php if (!empty($notice['attachment'])): ?>
                                        <i class="bi bi-paperclip text-primary ms-1" title="Has PDF attachment"></i>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge badge-cat-<?php echo (int) $notice['category_id']; ?> rounded-pill px-3"><?php echo e($notice['category_name']); ?></span></td>
                                <td><span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3"><?php echo e($notice['department_name']); ?></span></td>
                                <td class="text-muted small"><?php echo e($notice['publish_date']); ?></td>
                                <td class="text-muted small"><?php echo e($notice['expiry_date']); ?></td>
                                <td>
                                    <?php if ($isExpired): ?>
                                        <span class="badge bg-danger-subtle text-danger">Expired</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-sm btn-outline-secondary btn-quick-view me-1"
                                            data-id="<?php echo (int) $notice['id']; ?>"
                                            data-title="<?php echo e($notice['title']); ?>"
                                            data-category="<?php echo e($notice['category_name']); ?>"
                                            data-description="<?php echo e($notice['description']); ?>"
                                            data-publish="<?php echo e($notice['publish_date']); ?>"
                                            data-expiry="<?php echo e($notice['expiry_date']); ?>"
                                            data-author="<?php echo e($notice['author_name']); ?>"
                                            data-attachment="<?php echo e($notice['attachment'] ?? ''); ?>"
                                            data-expired="<?php echo $isExpired ? '1' : '0'; ?>"
                                            title="Quick View">
                                        <i class="bi bi-eye"></i>
                                    </button>
                                    <a href="/noticenest/admin/edit_notice.php?id=<?php echo (int) $notice['id']; ?>"
                                       class="btn btn-sm btn-outline-primary me-1" title="Edit">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger btn-delete-notice"
                                            data-id="<?php echo (int) $notice['id']; ?>"
                                            data-title="<?php echo e($notice['title']); ?>"
                                            data-csrf="<?php echo e($csrfToken); ?>"
                                            title="Delete">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Quick View Notice Modal -->
<div class="modal fade" id="quickViewNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill me-2" id="modalNoticeCategory"></span>
                    <span class="badge rounded-pill" id="modalNoticeStatus"></span>
                    <h5 class="modal-title fw-bold mt-2" id="modalNoticeTitle"></h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap gap-3 text-muted small mb-3 pb-3 border-bottom">
                    <span><i class="bi bi-person me-1 text-primary"></i>By: <strong id="modalNoticeAuthor"></strong></span>
                    <span><i class="bi bi-calendar-event me-1 text-primary"></i>Published: <strong id="modalNoticePublish"></strong></span>
                    <span><i class="bi bi-hourglass-split me-1 text-primary"></i>Expires: <strong id="modalNoticeExpiry"></strong></span>
                </div>
                <div id="modalNoticeDescription" class="notice-body text-dark"></div>
            </div>
            <div class="modal-footer border-top justify-content-between">
                <a href="#" id="modalNoticeDownloadBtn" class="btn btn-outline-primary d-none">
                    <i class="bi bi-file-earmark-pdf me-1"></i> Download PDF
                </a>
                <div class="ms-auto d-flex gap-2">
                    <a href="#" id="modalNoticeEditBtn" class="btn btn-primary">
                        <i class="bi bi-pencil me-1"></i> Edit Notice
                    </a>
                    <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
