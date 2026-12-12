<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

// Redirect logged-in users directly to their dashboard
if (isLoggedIn()) {
    if (currentUserRole() === 'admin') {
        header('Location: /noticenest/admin/dashboard.php');
    } else {
        header('Location: /noticenest/student/dashboard.php');
    }
    exit;
}

// Fetch active notice count and categories for landing page stats
$pdo = getDBConnection();
$activeCount = (int) $pdo->query('SELECT COUNT(*) FROM notices WHERE expiry_date >= CURRENT_DATE')->fetchColumn();
$categoryCount = (int) $pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>NoticeNest - Online Notice Board Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/noticenest/assets/css/style.css?v=5" rel="stylesheet">
</head>
<body class="bg-light-custom d-flex flex-column min-vh-100">

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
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
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-2 mt-2 mt-lg-0">
                    <li class="nav-item">
                        <a class="nav-link text-white" href="/noticenest/login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i> Login
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="btn btn-light text-primary fw-semibold px-3 rounded-pill" href="/noticenest/register.php">
                            <i class="bi bi-person-plus me-1"></i> Student Register
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <main class="flex-grow-1">
        <section class="py-5 bg-white border-bottom">
            <div class="container py-lg-4">
                <div class="row align-items-center g-5">
                    <div class="col-lg-7">
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-3 fw-semibold">
                            <i class="bi bi-mortarboard-fill me-1"></i> Digital Campus Notice Board
                        </span>
                        <h1 class="display-5 fw-bold text-dark mb-3">
                            Stay Updated with <span class="text-primary">NoticeNest</span>
                        </h1>
                        <p class="lead text-secondary mb-4">
                            A centralized online notice board for students and college administrators.
                            Browse exam schedules, event updates, holidays, admissions, and results anytime, anywhere.
                        </p>
                        <div class="d-flex flex-wrap gap-3">
                            <a href="/noticenest/login.php" class="btn btn-primary btn-lg px-4 rounded-3 shadow-sm">
                                <i class="bi bi-box-arrow-in-right me-2"></i> Login to Portal
                            </a>
                            <a href="/noticenest/register.php" class="btn btn-outline-primary btn-lg px-4 rounded-3">
                                <i class="bi bi-person-plus me-2"></i> Student Sign Up
                            </a>
                        </div>
                    </div>
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm rounded-4 bg-primary nn-hero-banner text-white p-4">
                            <div class="card-body">
                                <h5 class="fw-bold mb-4">
                                    <i class="bi bi-clipboard2-check me-2"></i> Live Campus Snapshot
                                </h5>
                                <div class="row g-3">
                                    <div class="col-6">
                                        <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                            <div class="fs-2 fw-bold"><?php echo $activeCount; ?></div>
                                            <div class="small text-white-50">Active Notices</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-3 rounded-3 bg-white bg-opacity-10">
                                            <div class="fs-2 fw-bold"><?php echo $categoryCount; ?></div>
                                            <div class="small text-white-50">Notice Categories</div>
                                        </div>
                                    </div>
                                </div>
                                <hr class="border-white border-opacity-25 my-4">
                                <p class="small mb-0 text-white-50">
                                    <i class="bi bi-shield-check me-1 text-white"></i>
                                    Sign in as a Student to view &amp; download PDFs, or as an Administrator to publish notices.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Features Section -->
        <section class="py-5">
            <div class="container">
                <div class="text-center mb-5">
                    <h2 class="fw-bold text-dark">Why Use NoticeNest?</h2>
                    <p class="text-muted">Simple, fast, and paperless campus communication.</p>
                </div>
                <div class="row g-4">
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 p-3 hover-card nn-note-card">
                            <div class="card-body">
                                <div class="icon-box bg-primary-subtle text-primary rounded-3 mb-3">
                                    <i class="bi bi-search fs-4"></i>
                                </div>
                                <h5 class="fw-bold">Instant Search &amp; Filter</h5>
                                <p class="text-muted mb-0">
                                    Find notices by title or filter by category such as Examination, Events, Holidays, or Results without page reloads.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 p-3 hover-card stat-accent-teal nn-note-card">
                            <div class="card-body">
                                <div class="icon-box bg-success-subtle text-success rounded-3 mb-3">
                                    <i class="bi bi-file-earmark-pdf fs-4"></i>
                                </div>
                                <h5 class="fw-bold">PDF Attachments</h5>
                                <p class="text-muted mb-0">
                                    Download official circulars, timetables, and forms directly in PDF format from any device.
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card h-100 border-0 shadow-sm rounded-4 p-3 hover-card stat-accent-amber nn-note-card">
                            <div class="card-body">
                                <div class="icon-box bg-warning-subtle text-warning rounded-3 mb-3">
                                    <i class="bi bi-calendar-check fs-4"></i>
                                </div>
                                <h5 class="fw-bold">Expiry Tracking</h5>
                                <p class="text-muted mb-0">
                                    Notices include publish and expiry dates so students always see up-to-date announcements.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="bg-white border-top py-3 mt-auto">
        <div class="container text-center text-muted small">
            &copy; <?php echo date('Y'); ?> NoticeNest &mdash; Online Notice Board Management System
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="/noticenest/assets/js/effects.js?v=5"></script>
</body>
</html>
