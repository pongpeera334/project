<!-- Sidebar Navigation -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="hospital-logo">
            <i class="bi bi-hospital"></i>
        </div>
        <div class="hospital-name">
            <h5>โรงพยาบาล</h5>
            <small>ระบบบริหาร</small>
        </div>
    </div>

    <nav class="sidebar-nav">
        <ul>
            <li class="<?= ($currentPage ?? '') === 'dashboard' ? 'active' : '' ?>">
                <a href="index.php?page=dashboard">
                    <i class="bi bi-grid-1x2"></i>
                    <span>แดชบอร์ด</span>
                </a>
            </li>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'patients')): ?>
            <li class="<?= ($currentPage ?? '') === 'patients' ? 'active' : '' ?>">
                <a href="index.php?page=patients">
                    <i class="bi bi-people"></i>
                    <span>ผู้ป่วย</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'appointments')): ?>
            <li class="<?= ($currentPage ?? '') === 'appointments' ? 'active' : '' ?>">
                <a href="index.php?page=appointments">
                    <i class="bi bi-calendar-check"></i>
                    <span>นัดหมาย</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'medical_records')): ?>
            <li class="<?= ($currentPage ?? '') === 'medical_records' ? 'active' : '' ?>">
                <a href="index.php?page=medical_records">
                    <i class="bi bi-file-earmark-medical"></i>
                    <span>เวชระเบียน</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'pharmacy')): ?>
            <li class="<?= ($currentPage ?? '') === 'pharmacy' ? 'active' : '' ?>">
                <a href="index.php?page=pharmacy">
                    <i class="bi bi-capsule"></i>
                    <span>เภสัชกรรม</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'beds')): ?>
            <li class="<?= ($currentPage ?? '') === 'beds' ? 'active' : '' ?>">
                <a href="index.php?page=beds">
                    <i class="bi bi-hospital"></i>
                    <span>เตียงผู้ป่วย</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'billing')): ?>
            <li class="<?= ($currentPage ?? '') === 'billing' ? 'active' : '' ?>">
                <a href="index.php?page=billing">
                    <i class="bi bi-receipt"></i>
                    <span>การเงิน</span>
                </a>
            </li>
            <?php endif; ?>
            <?php if (hasPermission($_SESSION['role'] ?? '', 'reports')): ?>
            <li class="<?= ($currentPage ?? '') === 'reports' ? 'active' : '' ?>">
                <a href="index.php?page=reports">
                    <i class="bi bi-bar-chart-line"></i>
                    <span>รายงาน</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-user-info">
            <i class="bi bi-person-circle"></i>
            <span><?= e($_SESSION['full_name'] ?? '') ?></span>
        </div>
    </div>
</div>

<!-- Sidebar Overlay for Mobile -->
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<!-- Main Content Wrapper -->
<div class="main-content" id="mainContent">
