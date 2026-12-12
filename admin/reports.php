<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/reports_query.php';

requireAuth('admin');

$pdo = getDBConnection();
$categories = $pdo->query('SELECT id, category_name FROM categories ORDER BY id ASC')->fetchAll();
$departments = $pdo->query('SELECT id, department_name FROM departments ORDER BY id ASC')->fetchAll();

$defaultPrevMonth = date('Y-m', strtotime('first day of last month'));
$mode         = $_GET['mode'] ?? 'previous_months';
if (!in_array($mode, ['previous_months', 'single_month', 'all'], true)) {
    $mode = 'previous_months';
}
$month        = $_GET['month'] ?? $defaultPrevMonth;
$categoryId   = filter_input(INPUT_GET, 'category_id', FILTER_VALIDATE_INT) ?: null;
$departmentId = filter_input(INPUT_GET, 'department_id', FILTER_VALIDATE_INT) ?: null;

$report = fetchMonthlyReportData($mode, $month, $categoryId, $departmentId);
$rows   = $report['rows'];
$label  = $report['label'];

$totalCount   = count($rows);
$activeCount  = 0;
$expiredCount = 0;
$pdfCount     = 0;

foreach ($rows as $row) {
    if ((int) $row['is_expired'] === 1) {
        $expiredCount++;
    } else {
        $activeCount++;
    }
    if (!empty($row['attachment'])) {
        $pdfCount++;
    }
}

$exportBaseParams = http_build_query([
    'mode'          => $mode,
    'month'         => $month,
    'category_id'   => $categoryId ?? '',
    'department_id' => $departmentId ?? '',
]);

$pageTitle = 'Notice Reports';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Report Filter Card -->
<div class="card border-0 shadow-sm rounded-4 mb-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold mb-0"><i class="bi bi-file-earmark-bar-graph-fill text-primary me-2"></i>Generate &amp; Download Notice Reports</h5>
            <small class="text-muted">Export previous months' notices or filter by a specific month, category, and department.</small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="/noticenest/admin/export_report.php?<?php echo e($exportBaseParams); ?>&format=csv"
               class="btn btn-success btn-sm rounded-3 px-3">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i> Download CSV (Excel)
            </a>
            <a href="/noticenest/admin/export_report.php?<?php echo e($exportBaseParams); ?>&format=print"
               target="_blank"
               class="btn btn-primary btn-sm rounded-3 px-3">
                <i class="bi bi-printer me-1"></i> Print / Save as PDF
            </a>
        </div>
    </div>

    <div class="card-body p-4">
        <form method="GET" action="/noticenest/admin/reports.php" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label for="mode" class="form-label small fw-semibold">Report Period</label>
                <select name="mode" id="mode" class="form-select">
                    <option value="previous_months" <?php echo $mode === 'previous_months' ? 'selected' : ''; ?>>All Previous Months</option>
                    <option value="single_month" <?php echo $mode === 'single_month' ? 'selected' : ''; ?>>Specific Month</option>
                    <option value="all" <?php echo $mode === 'all' ? 'selected' : ''; ?>>All Notices</option>
                </select>
            </div>

            <div class="col-md-2" id="monthPickerWrap" style="<?php echo $mode === 'single_month' ? '' : 'opacity:0.55;'; ?>">
                <label for="month" class="form-label small fw-semibold">Select Month</label>
                <input type="month" name="month" id="month" class="form-control" value="<?php echo e($month); ?>"
                       <?php echo $mode === 'single_month' ? '' : 'disabled'; ?>>
            </div>

            <div class="col-md-3">
                <label for="category_id" class="form-label small fw-semibold">Category</label>
                <select name="category_id" id="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo (int) $cat['id']; ?>" <?php echo ($categoryId === (int) $cat['id']) ? 'selected' : ''; ?>>
                            <?php echo e($cat['category_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <label for="department_id" class="form-label small fw-semibold">Department</label>
                <select name="department_id" id="department_id" class="form-select">
                    <option value="">All Departments</option>
                    <?php foreach ($departments as $dept): ?>
                        <?php if ((int) $dept['id'] === 1) continue; ?>
                        <option value="<?php echo (int) $dept['id']; ?>" <?php echo ($departmentId === (int) $dept['id']) ? 'selected' : ''; ?>>
                            <?php echo e($dept['department_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-md-2">
                <button type="submit" class="btn btn-primary w-100 rounded-3">
                    <i class="bi bi-funnel me-1"></i> Generate
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 stat-accent-indigo h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Notices in Report</div>
                <div class="fs-3 fw-bold text-dark"><?php echo $totalCount; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 stat-accent-teal h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Active</div>
                <div class="fs-3 fw-bold text-success"><?php echo $activeCount; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 stat-accent-coral h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">Expired</div>
                <div class="fs-3 fw-bold text-danger"><?php echo $expiredCount; ?></div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 stat-accent-amber h-100">
            <div class="card-body">
                <div class="text-muted small fw-semibold">With PDF Attachment</div>
                <div class="fs-3 fw-bold text-primary"><?php echo $pdfCount; ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Report Preview Table -->
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">Preview: <?php echo e($label); ?></h6>
        <span class="badge bg-secondary-subtle text-secondary rounded-pill"><?php echo $totalCount; ?> notice(s)</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <div class="p-5 text-center text-muted">
                <i class="bi bi-calendar-x fs-1 text-primary opacity-50 d-block mb-2"></i>
                No notices found for <strong><?php echo e($label); ?></strong>. Try selecting <em>All Notices</em> or another month.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Department</th>
                            <th>Published By</th>
                            <th>Publish Date</th>
                            <th>Expiry Date</th>
                            <th class="pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $i => $row): ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?php echo $i + 1; ?></td>
                                <td class="fw-semibold">
                                    <?php echo e($row['title']); ?>
                                    <?php if (!empty($row['attachment'])): ?>
                                        <i class="bi bi-paperclip text-primary ms-1" title="Has PDF attachment"></i>
                                    <?php endif; ?>
                                </td>
                                <td><span class="badge bg-primary-subtle text-primary rounded-pill px-2"><?php echo e($row['category_name']); ?></span></td>
                                <td><span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2"><?php echo e($row['department_name']); ?></span></td>
                                <td class="small text-muted"><?php echo e($row['author_name']); ?></td>
                                <td class="small text-muted"><?php echo e($row['publish_date']); ?></td>
                                <td class="small text-muted"><?php echo e($row['expiry_date']); ?></td>
                                <td class="pe-4">
                                    <?php if ((int) $row['is_expired'] === 1): ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill">Expired</span>
                                    <?php else: ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill">Active</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const modeSel = document.getElementById('mode');
    const monthInput = document.getElementById('month');
    const monthWrap = document.getElementById('monthPickerWrap');
    function syncMonthState() {
        const isSingle = modeSel.value === 'single_month';
        monthInput.disabled = !isSingle;
        monthWrap.style.opacity = isSingle ? '1' : '0.55';
    }
    modeSel.addEventListener('change', syncMonthState);
    syncMonthState();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
