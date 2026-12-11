<?php
$pageTitle = 'Student List';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
$stmt = $pdo->query("SELECT id, name, email, created_at FROM users WHERE role = 'student' ORDER BY created_at DESC");
$students = $stmt->fetchAll();
?>

<div class="card border-0 shadow-sm rounded-4">
    <div class="card-header bg-white border-bottom py-3 px-4">
        <div class="row g-3 align-items-center">
            <div class="col-md-6 d-flex align-items-center gap-2">
                <div class="icon-box bg-primary-subtle text-primary rounded-3" style="width: 42px; height: 42px;">
                    <i class="bi bi-people-fill fs-5"></i>
                </div>
                <div>
                    <h5 class="fw-bold mb-0">Registered Students</h5>
                    <small class="text-muted">Total accounts: <strong><?php echo count($students); ?></strong></small>
                </div>
            </div>
            <div class="col-md-6">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search text-primary"></i></span>
                    <input type="text" id="studentTableSearch" class="form-control" placeholder="Filter students by name or email...">
                </div>
            </div>
        </div>
    </div>
    <div class="card-body p-0">
        <?php if (empty($students)): ?>
            <div class="p-5 text-center text-muted">
                <i class="bi bi-people fs-1 d-block mb-2 text-primary opacity-50"></i>
                No students have registered yet.
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" id="studentsListTable">
                    <thead>
                        <tr>
                            <th class="ps-4">#</th>
                            <th>Student</th>
                            <th>Email Address</th>
                            <th>Role</th>
                            <th class="pe-4">Registered On</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $index => $student): ?>
                            <?php
                            $parts = preg_split('/\s+/', trim($student['name']));
                            $initials = strtoupper(substr($parts[0] ?? 'S', 0, 1) . substr($parts[1] ?? '', 0, 1));
                            ?>
                            <tr>
                                <td class="ps-4 text-muted small"><?php echo $index + 1; ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        <span class="avatar-circle"><?php echo e($initials); ?></span>
                                        <span class="fw-semibold text-dark"><?php echo e($student['name']); ?></span>
                                    </div>
                                </td>
                                <td class="text-secondary"><?php echo e($student['email']); ?></td>
                                <td><span class="badge bg-primary-subtle text-primary rounded-pill px-3">Student</span></td>
                                <td class="pe-4 text-muted small">
                                    <i class="bi bi-calendar3 me-1"></i>
                                    <?php echo e(date('M d, Y', strtotime($student['created_at']))); ?>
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
