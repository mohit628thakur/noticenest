<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Redirect if already logged in
if (isLoggedIn()) {
    header('Location: ' . (currentUserRole() === 'admin' ? '/noticenest/admin/dashboard.php' : '/noticenest/student/dashboard.php'));
    exit;
}

$error = $_SESSION['flash_error'] ?? '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_error'], $_SESSION['flash_success']);

$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        $error = 'Invalid security token. Please try again.';
    } elseif ($email === '' || $password === '') {
        $error = 'Please enter both email and password.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {
        $pdo = getDBConnection();
        $stmt = $pdo->prepare('SELECT id, name, email, password, role, department_id FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']            = (int) $user['id'];
            $_SESSION['user_name']          = $user['name'];
            $_SESSION['user_email']         = $user['email'];
            $_SESSION['user_role']          = $user['role'];
            $_SESSION['user_department_id'] = $user['department_id'] ? (int) $user['department_id'] : null;

            if ($user['role'] === 'admin') {
                header('Location: /noticenest/admin/dashboard.php');
            } else {
                header('Location: /noticenest/student/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - NoticeNest</title>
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
                <a href="/noticenest/register.php" class="btn btn-light text-primary btn-sm fw-semibold rounded-pill px-3">
                    Student Register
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
                            <!-- Institute Campus Image Panel -->
                            <div class="col-lg-6 position-relative" style="min-height: 260px;">
                                <img src="/noticenest/assets/images/institute.jpg?v=2"
                                     alt="Acropolis Institute Campus"
                                     class="w-100 h-100 object-fit-cover"
                                     style="min-height: 260px; object-position: center;">
                                <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white"
                                     style="background: linear-gradient(to top, rgba(15, 23, 42, 0.88) 0%, rgba(15, 23, 42, 0) 100%);">
                                    <span class="badge bg-primary rounded-pill mb-2">NoticeNest Portal</span>
                                    <h5 class="fw-bold mb-1">Campus Digital Notice Board</h5>
                                    <p class="small text-white-50 mb-0">
                                        Official announcements, exam schedules, and circulars in one place.
                                    </p>
                                </div>
                            </div>

                            <!-- Login Form Panel -->
                            <div class="col-lg-6">
                                <div class="card-body p-4 p-md-5">
                                    <div class="text-center mb-4">
                                        <div class="icon-box bg-primary-subtle text-primary rounded-circle mx-auto mb-3">
                                            <i class="bi bi-person-lock fs-3"></i>
                                        </div>
                                        <h3 class="fw-bold mb-1">Welcome Back</h3>
                                        <p class="text-muted small">Sign in to your Admin or Student account</p>
                                    </div>

                                    <?php if ($error): ?>
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($error); ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($success): ?>
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            <i class="bi bi-check-circle-fill me-2"></i><?php echo e($success); ?>
                                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                                        </div>
                                    <?php endif; ?>

                                    <form method="POST" action="/noticenest/login.php" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?php echo e(getCsrfToken()); ?>">

                                        <div class="mb-3">
                                            <label for="email" class="form-label fw-semibold">Email Address</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                                <input type="email" class="form-control" id="email" name="email"
                                                       value="<?php echo e($email); ?>" placeholder="you@college.edu" required>
                                            </div>
                                        </div>

                                        <div class="mb-4">
                                            <label for="password" class="form-label fw-semibold">Password</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                                <input type="password" class="form-control" id="password" name="password"
                                                       placeholder="Enter your password" required>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold rounded-3">
                                            <i class="bi bi-box-arrow-in-right me-2"></i> Login
                                        </button>
                                    </form>

                                    <div class="text-center mt-4">
                                        <span class="text-muted small">New student?</span>
                                        <a href="/noticenest/register.php" class="small fw-semibold text-decoration-none">Create an account</a>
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
