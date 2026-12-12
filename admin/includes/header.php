<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

requireAuth('admin');

$pageTitle = $pageTitle ?? 'Admin Panel';
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> - NoticeNest Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="/noticenest/assets/css/style.css?v=5" rel="stylesheet">
</head>
<body class="bg-light-custom">
    <!-- Mobile Top Bar -->
    <nav class="navbar navbar-dark bg-primary d-lg-none sticky-top shadow-sm">
        <div class="container-fluid">
            <button class="btn btn-outline-light btn-sm" type="button" data-bs-toggle="offcanvas" data-bs-target="#adminSidebarOffcanvas">
                <i class="bi bi-list fs-5"></i>
            </button>
            <span class="navbar-brand fw-bold mb-0">
                <i class="bi bi-megaphone-fill me-1"></i> NoticeNest Admin
            </span>
            <a href="/noticenest/logout.php" class="btn btn-outline-light btn-sm" title="Logout">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </nav>

    <div class="d-flex min-vh-100">
        <!-- Desktop Sidebar -->
        <aside class="admin-sidebar d-none d-lg-flex flex-column bg-white border-end shadow-sm">
            <?php include __DIR__ . '/sidebar.php'; ?>
        </aside>

        <!-- Mobile Offcanvas Sidebar -->
        <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="adminSidebarOffcanvas">
            <div class="offcanvas-header bg-primary text-white">
                <h5 class="offcanvas-title fw-bold">
                    <i class="bi bi-megaphone-fill me-2"></i>NoticeNest
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-0 d-flex flex-column">
                <?php include __DIR__ . '/sidebar.php'; ?>
            </div>
        </div>

        <!-- Main Content Wrapper -->
        <div class="flex-grow-1 d-flex flex-column admin-main">
            <!-- Top Header Bar -->
            <header class="bg-white border-bottom px-4 py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-3">
                    <?php if ($currentPage !== 'dashboard.php'): ?>
                        <button type="button"
                                class="btn btn-outline-secondary btn-sm rounded-3"
                                onclick="if (window.history.length > 1) { window.history.back(); } else { window.location.href='/noticenest/admin/dashboard.php'; }">
                            <i class="bi bi-arrow-left me-1"></i> Back
                        </button>
                    <?php endif; ?>
                    <h4 class="fw-bold mb-0 text-dark"><?php echo e($pageTitle); ?></h4>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-muted small d-none sm-inline d-sm-inline">
                        <i class="bi bi-person-circle text-primary me-1"></i>
                        <?php echo e($_SESSION['user_name'] ?? 'Admin'); ?>
                    </span>
                    <span class="badge bg-primary-subtle text-primary rounded-pill">Administrator</span>
                </div>
            </header>

            <main class="p-4 flex-grow-1">
                <div id="ajaxAlertContainer"></div>
                <?php if (!empty($_SESSION['flash_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="bi bi-check-circle-fill me-2"></i><?php echo e($_SESSION['flash_success']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['flash_success']); ?>
                <?php endif; ?>

                <?php if (!empty($_SESSION['flash_error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i><?php echo e($_SESSION['flash_error']); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['flash_error']); ?>
                <?php endif; ?>
