<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/notices_query.php';

requireAuth('student');

$pdo = getDBConnection();

// Handle student department update before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_department'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $newDeptId = filter_input(INPUT_POST, 'my_department_id', FILTER_VALIDATE_INT);

    if (verifyCsrfToken($csrfToken) && $newDeptId && $newDeptId > 1) {
        $checkDept = $pdo->prepare('SELECT id FROM departments WHERE id = ? AND id > 1 LIMIT 1');
        $checkDept->execute([$newDeptId]);
        if ($checkDept->fetch()) {
            $upd = $pdo->prepare('UPDATE users SET department_id = ? WHERE id = ?');
            $upd->execute([$newDeptId, $_SESSION['user_id']]);
            $_SESSION['user_department_id'] = $newDeptId;
            $_SESSION['flash_success'] = 'Your department preference has been updated!';
        }
    }
    header('Location: /noticenest/student/dashboard.php');
    exit;
}

// Ensure session has current department_id from DB
$userStmt = $pdo->prepare(
    'SELECT u.department_id, d.department_name
     FROM users u
     LEFT JOIN departments d ON u.department_id = d.id
     WHERE u.id = ? LIMIT 1'
);
$userStmt->execute([$_SESSION['user_id']]);
$userDeptInfo = $userStmt->fetch();
$myDepartmentId = !empty($userDeptInfo['department_id']) ? (int) $userDeptInfo['department_id'] : null;
$myDepartmentName = $userDeptInfo['department_name'] ?? 'Not Selected';
$_SESSION['user_department_id'] = $myDepartmentId;

$pageTitle = 'Student Dashboard';
require_once __DIR__ . '/includes/header.php';

$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY id ASC')->fetchAll();
$departments = $pdo->query('SELECT id, department_name FROM departments ORDER BY id ASC')->fetchAll();

// Fetch active notices for initial render
$activeNotices = fetchFilteredNotices('', null, false);
$latestNotices = array_slice($activeNotices, 0, 3);
?>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i><?php echo e($_SESSION['flash_success']); ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<!-- Welcome Banner -->
<div class="card border-0 shadow-sm rounded-4 bg-primary nn-hero-banner text-white mb-4 overflow-hidden">
    <div class="card-body p-4 p-md-5 d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-semibold">
                    <i class="bi bi-building me-1"></i>Department: <?php echo e($myDepartmentName); ?>
                </span>
            </div>
            <h2 class="fw-bold mb-1">Welcome, <?php echo e($_SESSION['user_name'] ?? 'Student'); ?>!</h2>
            <p class="mb-0 text-white-50">
                View general campus notices or filter notices specific to your department.
            </p>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-3">
            <!-- Student Department Selector -->
            <form method="POST" action="/noticenest/student/dashboard.php" class="bg-white bg-opacity-10 rounded-4 p-3">
                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                <input type="hidden" name="update_department" value="1">
                <label for="my_department_id" class="form-label small text-white fw-semibold mb-1">
                    <i class="bi bi-sliders me-1"></i>My Department
                </label>
                <div class="input-group input-group-sm">
                    <select name="my_department_id" id="my_department_id" class="form-select">
                        <option value="">-- Select --</option>
                        <?php foreach ($departments as $dept): ?>
                            <?php if ((int) $dept['id'] === 1) continue; ?>
                            <option value="<?php echo (int) $dept['id']; ?>" <?php echo ($myDepartmentId === (int) $dept['id']) ? 'selected' : ''; ?>>
                                <?php echo e($dept['department_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-warning fw-semibold text-dark">Save</button>
                </div>
            </form>

            <div class="bg-white bg-opacity-10 rounded-4 px-4 py-3 text-center">
                <div class="fs-3 fw-bold lh-1"><?php echo count($activeNotices); ?></div>
                <small class="text-white-50">Active Notices</small>
            </div>
        </div>
    </div>
</div>

<!-- Latest Announcements Section -->
<?php if (!empty($latestNotices)): ?>
    <section class="mb-4">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-stars text-primary me-2"></i>Latest Announcements
            </h5>
        </div>
        <div class="row g-3">
            <?php foreach ($latestNotices as $latest): ?>
                <div class="col-md-4">
                    <div class="card border-0 shadow-sm rounded-4 h-100 border-start border-primary border-4 hover-card nn-note-card">
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2 flex-wrap">
                                <div class="d-flex gap-1 flex-wrap">
                                    <span class="badge badge-cat-<?php echo (int) $latest['category_id']; ?> rounded-pill px-3">
                                        <?php echo e($latest['category_name']); ?>
                                    </span>
                                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2">
                                        <?php echo e($latest['department_name']); ?>
                                    </span>
                                </div>
                                <small class="text-muted">
                                    <i class="bi bi-calendar3 me-1"></i><?php echo e($latest['publish_date']); ?>
                                </small>
                            </div>
                            <h6 class="fw-bold text-dark mb-2"><?php echo e($latest['title']); ?></h6>
                            <p class="text-muted small flex-grow-1 mb-3">
                                <?php
                                $desc = $latest['description'];
                                echo e(mb_strlen($desc) > 95 ? mb_substr($desc, 0, 95) . '...' : $desc);
                                ?>
                            </p>
                            <div class="d-flex gap-2 mt-auto">
                                <a href="/noticenest/student/notice_details.php?id=<?php echo (int) $latest['id']; ?>" class="btn btn-sm btn-outline-primary flex-grow-1">
                                    View Details
                                </a>
                                <?php if (!empty($latest['attachment'])): ?>
                                    <a href="/noticenest/download.php?id=<?php echo (int) $latest['id']; ?>" class="btn btn-sm btn-primary" title="Download PDF">
                                        <i class="bi bi-download"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<!-- Search & Filter Bar -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-body p-3 p-md-4">
        <!-- Quick Scope Pills -->
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="small fw-bold text-muted text-uppercase me-1">Notice Feed:</span>
                <button type="button" class="btn btn-sm btn-primary rounded-pill student-scope-pill active" data-scope="all">
                    <i class="bi bi-grid me-1"></i>All Notices
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-pill student-scope-pill"
                        data-scope="my_dept"
                        <?php echo !$myDepartmentId ? 'disabled title="Select your department above first"' : ''; ?>>
                    <i class="bi bi-building-check me-1"></i>My Dept + General
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-primary rounded-pill student-scope-pill"
                        data-scope="my_dept_only"
                        <?php echo !$myDepartmentId ? 'disabled title="Select your department above first"' : ''; ?>>
                    <i class="bi bi-mortarboard me-1"></i>My Dept Only
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill student-scope-pill" data-scope="general">
                    <i class="bi bi-globe me-1"></i>General Notices
                </button>
            </div>
            <?php if (!$myDepartmentId): ?>
                <small class="text-warning-emphasis fw-semibold">
                    <i class="bi bi-info-circle me-1"></i>Select your department above to enable "My Dept" filters.
                </small>
            <?php endif; ?>
        </div>

        <div class="row g-3 align-items-center">
            <div class="col-md-4">
                <label for="noticeSearchInput" class="form-label small fw-semibold text-muted mb-1">Search by Title</label>
                <div class="input-group">
                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-search text-primary"></i></span>
                    <input type="text" id="noticeSearchInput" class="form-control border-start-0"
                           placeholder="Type notice title to search...">
                </div>
            </div>

            <div class="col-md-3">
                <label for="categoryFilterSelect" class="form-label small fw-semibold text-muted mb-1">Filter by Category</label>
                <select id="categoryFilterSelect" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>">
                            <?php echo e($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-3">
                <label for="departmentFilterSelect" class="form-label small fw-semibold text-muted mb-1">Filter by Department</label>
                <select id="departmentFilterSelect" class="form-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <?php if ((int) $dept['id'] === 1) continue; ?>
                        <option value="<?php echo (int) $dept['id']; ?>">
                            <?php echo e($dept['department_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2 d-flex flex-column justify-content-end">
                <div class="form-check mt-md-4">
                    <input class="form-check-input" type="checkbox" id="includeExpiredCheck">
                    <label class="form-check-label small fw-semibold text-secondary" for="includeExpiredCheck">
                        Include Expired
                    </label>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- AJAX Alert & Loading Indicator -->
<div id="studentAjaxAlert"></div>

<div id="noticesLoading" class="text-center py-4 d-none">
    <div class="spinner-border text-primary" role="status">
        <span class="visually-hidden">Loading notices...</span>
    </div>
    <p class="small text-muted mt-2 mb-0">Loading notices...</p>
</div>

<!-- All Notices Grid -->
<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="fw-bold mb-0 text-dark">All Notices</h5>
    <span class="badge bg-secondary-subtle text-secondary rounded-pill" id="noticesCountBadge">
        <?php echo count($activeNotices); ?> notice(s)
    </span>
</div>

<div class="row g-4" id="noticesContainer">
    <?php if (empty($activeNotices)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4 p-5 text-center text-muted">
                <i class="bi bi-inbox fs-1 text-primary opacity-50 mb-2"></i>
                <p class="mb-0">No active notices available at the moment.</p>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($activeNotices as $notice): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm rounded-4 h-100 hover-card nn-note-card">
                    <div class="card-body d-flex flex-column p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 gap-1 flex-wrap">
                            <div class="d-flex gap-1 flex-wrap">
                                <span class="badge badge-cat-<?php echo (int) $notice['category_id']; ?> rounded-pill px-3">
                                    <?php echo e($notice['category_name']); ?>
                                </span>
                                <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2">
                                    <?php echo e($notice['department_name']); ?>
                                </span>
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill">Active</span>
                        </div>

                        <h5 class="fw-bold text-dark mb-2"><?php echo e($notice['title']); ?></h5>
                        <p class="text-muted small flex-grow-1 mb-3">
                            <?php
                            $desc = $notice['description'];
                            echo e(mb_strlen($desc) > 120 ? mb_substr($desc, 0, 120) . '...' : $desc);
                            ?>
                        </p>

                        <div class="border-top pt-3 mb-3 small text-muted d-flex justify-content-between">
                            <span><i class="bi bi-calendar-event me-1"></i>Published: <?php echo e($notice['publish_date']); ?></span>
                            <span><i class="bi bi-hourglass-split me-1"></i>Expires: <?php echo e($notice['expiry_date']); ?></span>
                        </div>

                        <div class="d-flex gap-2 mt-auto">
                            <a href="/noticenest/student/notice_details.php?id=<?php echo (int) $notice['id']; ?>" class="btn btn-primary btn-sm flex-grow-1 rounded-3">
                                <i class="bi bi-eye me-1"></i> View Details
                            </a>
                            <?php if (!empty($notice['attachment'])): ?>
                                <button type="button"
                                        class="btn btn-outline-info btn-sm rounded-3 btn-preview-pdf"
                                        data-id="<?php echo (int) $notice['id']; ?>"
                                        data-title="<?php echo e($notice['title']); ?>"
                                        title="Live Preview PDF">
                                    <i class="bi bi-file-earmark-text"></i> View
                                </button>
                                <a href="/noticenest/download.php?id=<?php echo (int) $notice['id']; ?>" class="btn btn-outline-primary btn-sm rounded-3" title="Download PDF">
                                    <i class="bi bi-download"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Live PDF Preview Modal -->
<div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4 overflow-hidden">
            <div class="modal-header bg-light border-bottom py-2 px-4">
                <h6 class="modal-title fw-bold mb-0">
                    <i class="bi bi-file-earmark-pdf text-danger me-2"></i>
                    <span id="pdfPreviewTitle">PDF Preview</span>
                </h6>
                <div class="d-flex align-items-center gap-2 ms-auto me-2">
                    <a href="#" id="pdfPreviewNewTab" target="_blank" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i> Open in New Tab
                    </a>
                    <a href="#" id="pdfPreviewDownload" class="btn btn-primary btn-sm">
                        <i class="bi bi-download me-1"></i> Download
                    </a>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 75vh; background: #f1f5f9;">
                <iframe id="pdfPreviewFrame" src="" title="PDF Live Preview" class="w-100 h-100 border-0"></iframe>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
