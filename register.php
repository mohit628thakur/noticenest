<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (isLoggedIn()) {
    header('Location: ' . (currentUserRole() === 'admin' ? '/noticenest/admin/dashboard.php' : '/noticenest/student/dashboard.php'));
    exit;
}

$pdo = getDBConnection();
$departments = $pdo->query('SELECT id, department_name FROM departments WHERE id > 1 ORDER BY id ASC')->fetchAll();

$error = '';
$name = '';
$email = '';
$departmentId = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name            = trim($_POST['name'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $departmentId    = filter_input(INPUT_POST, 'department_id', FILTER_VALIDATE_INT);
    $password        = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $csrfToken       = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($name === '' || $email === '' || !$departmentId || $password === '' || $confirmPassword === '') {
        $error = 'All fields are required.';
    } elseif (strlen($name) < 2 || strlen($name) > 100) {
        $error = 'Full name must be between 2 and 100 characters.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        $deptCheck = $pdo->prepare('SELECT id FROM departments WHERE id = ? AND id > 1 LIMIT 1');
        $deptCheck->execute([$departmentId]);

        $check = $pdo->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);

        if (!$deptCheck->fetch()) {
            $error = 'Please select a valid department.';
        } elseif ($check->fetch()) {
            $error = 'An account with this email already exists.';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            // Always register as 'student'
            $insert = $pdo->prepare('INSERT INTO users (name, email, password, role, department_id) VALUES (?, ?, ?, ?, ?)');
            $insert->execute([$name, $email, $hashedPassword, 'student', $departmentId]);

            $_SESSION['flash_success'] = 'Registration successful! You can now log in.';
            header('Location: /noticenest/login.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - NoticeNest</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/noticenest/assets/css/style.css?v=5" rel="stylesheet">
</head>
<body class="bg-light-custom d-flex flex-column min-vh-100">

    <nav class="navbar navbar-dark bg-primary shadow-sm">
        <div class="container">
            <a class="navbar-brand nn-brand-logo" href="/noticenest/index.php">
                <span class="nn-brand-icon">
                    <i class="bi bi-megaphone-fill"></i>
                </span>
                <span>
                    <span class="nn-brand-title">Notice<span class="nn-brand-accent">Nest</span></span>
                    <span class="nn-brand-sub">Campus Notice Board</span>
                </span>
            </a>
            <div class="d-flex align-items-center gap-2">
                <a href="/noticenest/index.php" class="btn btn-outline-light btn-sm rounded-pill px-3">
                    <i class="bi bi-arrow-left me-1"></i> Back
                </a>
                <a href="/noticenest/login.php" class="btn btn-light text-primary btn-sm fw-semibold rounded-pill px-3">
                    Login
                </a>
            </div>
        </div>
    </nav>

    <main class="flex-grow-1 d-flex align-items-center py-5">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-10 col-xl-9">
                    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                        <div class="row g-0">
                            <!-- Vibrant Student Benefits Panel -->
                            <div class="col-lg-5 nn-register-panel text-white p-4 p-md-5 d-flex flex-column justify-content-between">
                                <div>
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-2 fw-semibold mb-3">
                                        <i class="bi bi-mortarboard-fill me-1"></i> Student Portal
                                    </span>
                                    <h3 class="fw-bold mb-3">Join Your Campus Digital Notice Board</h3>
                                    <p class="text-white-50 small mb-4">
                                        Get instant access to all official circulars, timetables, events, and exam updates.
                                    </p>
                                    <ul class="list-unstyled d-flex flex-column gap-3 small mb-0">
                                        <li class="d-flex align-items-center gap-2">
                                            <span class="badge bg-white bg-opacity-25 rounded-circle p-2"><i class="bi bi-search"></i></span>
                                            <span>Instant search &amp; category filters</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <span class="badge bg-white bg-opacity-25 rounded-circle p-2"><i class="bi bi-file-earmark-pdf"></i></span>
                                            <span>One-click official PDF downloads</span>
                                        </li>
                                        <li class="d-flex align-items-center gap-2">
                                            <span class="badge bg-white bg-opacity-25 rounded-circle p-2"><i class="bi bi-stars"></i></span>
                                            <span>Real-time latest announcements</span>
                                        </li>
                                    </ul>
                                </div>
                                <div class="pt-4 mt-4 border-top border-white border-opacity-25 small text-white-50">
                                    <i class="bi bi-shield-check me-1 text-warning"></i> Secure student-only access
                                </div>
                            </div>

                            <!-- Registration Form Panel -->
                            <div class="col-lg-7">
                                <div class="card-body p-4 p-md-5">
                                    <div class="mb-4">
                                        <h3 class="fw-bold mb-1 text-dark">Create Student Account</h3>
                                        <p class="text-muted small mb-0">Fill in your details to get started with NoticeNest</p>
                                    </div>

                                    <?php if ($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($error); ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" action="/noticenest/register.php" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">

                                        <div class="mb-3">
                                            <label for="name" class="form-label fw-semibold">Full Name</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-person text-primary"></i></span>
                                                <input type="text" class="form-control" id="name" name="name"
                                                       value="<?php echo e($name); ?>" placeholder="Enter your name" required>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="email" class="form-label fw-semibold">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-envelope text-primary"></i></span>
                                                <input type="email" class="form-control" id="email" name="email"
                                                       value="<?php echo e($email); ?>" placeholder="student@college.edu" required>
                                            </div>
                                        </div>

                                        <div class="mb-3">
                                            <label for="department_id" class="form-label fw-semibold">Department</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-building text-primary"></i></span>
                                                <select class="form-select" id="department_id" name="department_id" required>
                                                    <option value="">-- Select Your Department --</option>
                                                    <?php foreach ($departments as $dept): ?>
                                                        <option value="<?php echo (int) $dept['id']; ?>" <?php echo ((int) $departmentId === (int) $dept['id']) ? 'selected' : ''; ?>>
                                                            <?php echo e($dept['department_name']); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="row g-3 mb-4">
                                            <div class="col-sm-6">
                                                <label for="password" class="form-label fw-semibold">Password</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-lock text-primary"></i></span>
                                                    <input type="password" class="form-control" id="password" name="password"
                                                           placeholder="Min 6 characters" minlength="6" required>
                                                </div>
                                            </div>
                                            <div class="col-sm-6">
                                                <label for="confirm_password" class="form-label fw-semibold">Confirm Password</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-light"><i class="bi bi-lock-fill text-primary"></i></span>
                                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password"
                                                           placeholder="Repeat password" minlength="6" required>
                                                </div>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                            <i class="bi bi-check2-circle me-2"></i> Register Now
                                        </button>
                                    </form>

                                    <div class="text-center mt-4">
                                        <span class="text-muted small">Already have an account?</span>
                                        <a href="/noticenest/login.php" class="small fw-semibold text-decoration-none">Login here</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/noticenest/assets/js/effects.js?v=5"></script>
</body>
</html>
