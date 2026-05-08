<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'แดชบอร์ด') ?> - <?= APP_NAME ?></title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5.3 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">

    <!-- Custom CSS -->
    <link href="public/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Top Navbar -->
<nav class="top-navbar">
    <div class="top-navbar-left">
        <button class="btn btn-link sidebar-toggle d-md-none" id="sidebarToggle">
            <i class="bi bi-list fs-4"></i>
        </button>
        <span class="page-title d-none d-md-inline"><?= e($pageTitle ?? '') ?></span>
    </div>
    <div class="top-navbar-right">
        <!-- Thai Date Display -->
        <span class="thai-date me-3 d-none d-md-inline">
            <i class="bi bi-calendar3 me-1"></i>
            <?= toThaiDate(date('Y-m-d')) ?>
        </span>

        <!-- Notifications -->
        <div class="dropdown me-3">
            <button class="btn btn-link position-relative" data-bs-toggle="dropdown">
                <i class="bi bi-bell fs-5"></i>
                <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.6rem;">3</span>
            </button>
            <div class="dropdown-menu dropdown-menu-end notification-dropdown">
                <h6 class="dropdown-header">การแจ้งเตือน</h6>
                <a class="dropdown-item" href="#">
                    <i class="bi bi-exclamation-triangle text-warning me-2"></i>
                    <span>ยาใกล้หมด 5 รายการ</span>
                </a>
                <a class="dropdown-item" href="#">
                    <i class="bi bi-calendar-check text-info me-2"></i>
                    <span>นัดหมายวันนี้ 12 รายการ</span>
                </a>
                <a class="dropdown-item" href="#">
                    <i class="bi bi-cash text-danger me-2"></i>
                    <span>ค้างชำระ 3 รายการ</span>
                </a>
            </div>
        </div>

        <!-- User Menu -->
        <div class="dropdown">
            <button class="btn btn-link user-menu-btn" data-bs-toggle="dropdown">
                <div class="user-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <span class="d-none d-md-inline ms-2"><?= e($_SESSION['full_name'] ?? 'ผู้ใช้') ?></span>
                <i class="bi bi-chevron-down ms-1 small"></i>
            </button>
            <div class="dropdown-menu dropdown-menu-end">
                <div class="dropdown-header">
                    <strong><?= e($_SESSION['full_name'] ?? '') ?></strong><br>
                    <small class="text-muted"><?= e(ROLES[$_SESSION['role'] ?? ''] ?? '') ?></small>
                </div>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item" href="#"><i class="bi bi-person me-2"></i>โปรไฟล์</a>
                <a class="dropdown-item" href="#"><i class="bi bi-gear me-2"></i>ตั้งค่า</a>
                <div class="dropdown-divider"></div>
                <a class="dropdown-item text-danger" href="index.php?page=login&action=logout">
                    <i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ
                </a>
            </div>
        </div>
    </div>
</nav>
