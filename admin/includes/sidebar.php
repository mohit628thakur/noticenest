<div class="p-3 border-bottom d-none d-lg-block">
    <a href="/noticenest/admin/dashboard.php" class="nn-brand-logo p-1">
        <span class="nn-brand-icon">
            <i class="bi bi-megaphone-fill"></i>
        </span>
        <div>
            <div class="nn-brand-title">Notice<span class="nn-brand-accent">Nest</span></div>
            <span class="nn-brand-sub">Admin Control Panel</span>
        </div>
    </a>
</div>

<div class="p-3 flex-grow-1">
    <div class="sidebar-section-label">Navigation</div>
    <nav class="nav flex-column gap-1">
        <a class="nav-link sidebar-link <?php echo $currentPage === 'dashboard.php' ? 'active' : ''; ?>" href="/noticenest/admin/dashboard.php">
            <i class="bi bi-grid-1x2-fill me-2"></i> Dashboard
        </a>
        <a class="nav-link sidebar-link <?php echo $currentPage === 'manage_notices.php' || $currentPage === 'edit_notice.php' ? 'active' : ''; ?>" href="/noticenest/admin/manage_notices.php">
            <i class="bi bi-card-list me-2"></i> Manage Notices
        </a>
        <a class="nav-link sidebar-link <?php echo $currentPage === 'add_notice.php' ? 'active' : ''; ?>" href="/noticenest/admin/add_notice.php">
            <i class="bi bi-plus-circle-fill me-2"></i> Add New Notice
        </a>
        <a class="nav-link sidebar-link <?php echo $currentPage === 'students.php' ? 'active' : ''; ?>" href="/noticenest/admin/students.php">
            <i class="bi bi-people-fill me-2"></i> Student List
        </a>
        <a class="nav-link sidebar-link <?php echo $currentPage === 'departments.php' ? 'active' : ''; ?>" href="/noticenest/admin/departments.php">
            <i class="bi bi-building-add me-2"></i> Departments
        </a>
        <a class="nav-link sidebar-link <?php echo $currentPage === 'reports.php' ? 'active' : ''; ?>" href="/noticenest/admin/reports.php">
            <i class="bi bi-file-earmark-bar-graph-fill me-2"></i> Reports
        </a>
    </nav>
</div>

<div class="p-3 border-top bg-light bg-opacity-50">
    <div class="d-flex align-items-center gap-2 mb-3 px-2">
        <div class="avatar-circle">
            <?php echo e(strtoupper(substr($_SESSION['user_name'] ?? 'A', 0, 1))); ?>
        </div>
        <div class="overflow-hidden">
            <div class="fw-semibold text-dark small text-truncate"><?php echo e($_SESSION['user_name'] ?? 'Admin'); ?></div>
            <div class="text-muted" style="font-size: 0.72rem;">Administrator</div>
        </div>
    </div>
    <a class="nav-link sidebar-link text-danger bg-danger-subtle bg-opacity-50 justify-content-center" href="/noticenest/logout.php">
        <i class="bi bi-box-arrow-right me-2"></i> Logout
    </a>
</div>
