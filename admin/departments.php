<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';

requireAuth('admin');

$pdo = getDBConnection();
$error = '';
$newDeptName = '';

// Handle Add / Delete Department before HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $action = $_POST['action'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($action === 'add') {
        $newDeptName = trim($_POST['department_name'] ?? '');

        if ($newDeptName === '') {
            $error = 'Please enter a department name.';
        } elseif (mb_strlen($newDeptName) < 2 || mb_strlen($newDeptName) > 100) {
            $error = 'Department name must be between 2 and 100 characters.';
        } else {
            $check = $pdo->prepare('SELECT id FROM departments WHERE LOWER(department_name) = LOWER(?) LIMIT 1');
            $check->execute([$newDeptName]);

            if ($check->fetch()) {
                $error = 'This department already exists.';
            } else {
                $insert = $pdo->prepare('INSERT INTO departments (department_name) VALUES (?)');
                $insert->execute([$newDeptName]);
                $_SESSION['flash_success'] = 'Department "' . $newDeptName . '" added successfully!';
                header('Location: /noticenest/admin/departments.php');
                exit;
            }
        }
    } elseif ($action === 'delete') {
        $deptId = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);

        if (!$deptId || $deptId === 1) {
            $error = 'The default "All Departments" entry cannot be deleted.';
        } else {
            $noticeCountStmt = $pdo->prepare('SELECT COUNT(*) FROM notices WHERE department_id = ?');
            $noticeCountStmt->execute([$deptId]);
            $noticeCount = (int) $noticeCountStmt->fetchColumn();

            if ($noticeCount > 0) {
                $error = 'Cannot delete this department because ' . $noticeCount . ' notice(s) are assigned to it.';
            } else {
                $del = $pdo->prepare('DELETE FROM departments WHERE id = ?');
                $del->execute([$deptId]);
                $_SESSION['flash_success'] = 'Department deleted successfully.';
                header('Location: /noticenest/admin/departments.php');
                exit;
            }
        }
    }
}

// Fetch departments with notice & student counts
$departments = $pdo->query(
    'SELECT d.id, d.department_name,
            (SELECT COUNT(*) FROM notices n WHERE n.department_id = d.id) AS notice_count,
            (SELECT COUNT(*) FROM users u WHERE u.department_id = d.id AND u.role = \'student\') AS student_count
     FROM departments d
     ORDER BY d.id ASC'
)->fetchAll();

$pageTitle = 'Manage Departments';
require_once __DIR__ . '/includes/header.php';
?>

<div class="row g-4">
    <!-- Add Department Form -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-building-add text-primary me-2"></i>Add New Department</h5>
            </div>
            <div class="card-body p-4">
                <?php if ($error): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($error); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" action="/noticenest/admin/departments.php" novalidate>
                    <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                    <input type="hidden" name="action" value="add">

                    <div class="mb-3">
                        <label for="department_name" class="form-label fw-semibold">Department Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="department_name" name="department_name"
                               value="<?php echo e($newDeptName); ?>"
                               placeholder="e.g., Data Science (DS)" maxlength="100" required>
                        <div class="form-text">New departments immediately appear in Add Notice, Edit Notice, Student Registration, and filter dropdowns.</div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 rounded-3 fw-semibold">
                        <i class="bi bi-plus-circle me-1"></i> Add Department
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Existing Departments Table -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm rounded-4 h-100">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold mb-0"><i class="bi bi-buildings text-primary me-2"></i>Existing Departments</h5>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill"><?php echo count($departments); ?> total</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Department Name</th>
                                <th class="text-center">Notices</th>
                                <th class="text-center">Students</th>
                                <th class="text-end pe-4">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $index => $dept): ?>
                                <tr>
                                    <td class="ps-4 text-muted small"><?php echo $index + 1; ?></td>
                                    <td class="fw-semibold text-dark">
                                        <?php echo e($dept['department_name']); ?>
                                        <?php if ((int) $dept['id'] === 1): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis rounded-pill ms-1 small">Default</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2"><?php echo (int) $dept['notice_count']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2"><?php echo (int) $dept['student_count']; ?></span>
                                    </td>
                                    <td class="text-end pe-4">
                                        <?php if ((int) $dept['id'] === 1): ?>
                                            <span class="text-muted small">Protected</span>
                                        <?php elseif ((int) $dept['notice_count'] > 0): ?>
                                            <span class="text-muted small" title="Remove linked notices before deleting">In use</span>
                                        <?php else: ?>
                                            <form method="POST" action="/noticenest/admin/departments.php" class="d-inline"
                                                  onsubmit="return confirm('Delete department &quot;<?php echo e($dept['department_name']); ?>&quot;?');">
                                                <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="department_id" value="<?php echo (int) $dept['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Department">
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
