<?php
if (!isLoggedIn()) {
    redirect('index.php');
}
?>
<!DOCTYPE html>
<html lang="th" data-theme="light">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title ?? 'Dashboard'; ?> - <?php echo SITE_NAME; ?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <!-- FullCalendar -->
    <link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

    <!-- Custom CSS -->
    <link rel="stylesheet" href="<?php echo SITE_URL; ?>/assets/css/style.css">

    <!-- Google Fonts - Sarabun -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>

<body>
    <!-- Sidebar -->
    <div class="sidebar" id="sidebar">
        <button class="btn btn-link text-white d-none" id="sidebar-close"><i class="bi bi-x-lg"></i></button>
        <div class="sidebar-header text-center">
            <br>
            <h5 style="color: #fff;"><strong>
                    <i class="bi bi-pc-display-horizontal me-2"></i>
                    ศูนย์คอมพิวเตอร์</strong>
            </h5>
            <small class="text-white-50">
                <p style="text-align: center;">Intranet System</p>
            </small>
        </div>

        <ul class="sidebar-menu mt-3">
            <li>
                <a href="<?php echo SITE_URL; ?>/dashboard.php" class="<?php echo ($current_page ?? '') == 'dashboard' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="Dashboard">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/jobs/index.php" class="<?php echo ($current_page ?? '') == 'jobs' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="งานทั้งหมด">
                    <i class="bi bi-list-task"></i>
                    <span>งานทั้งหมด</span>
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/jobs/my_jobs.php" class="<?php echo ($current_page ?? '') == 'my_jobs' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="งานของฉัน">
                    <i class="bi bi-person-check"></i>
                    <span>งานของฉัน</span>
                </a>
            </li>
            <?php if (isAdmin()): ?>
                <li>
                    <a href="<?php echo SITE_URL; ?>/jobs/create.php" class="<?php echo ($current_page ?? '') == 'create_job' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="สร้างงานใหม่">
                        <i class="bi bi-plus-circle"></i>
                        <span>สร้างงานใหม่</span>
                    </a>
                </li>
            <?php endif; ?>
            <li>
                <a href="<?php echo SITE_URL; ?>/reports/index.php" class="<?php echo ($current_page ?? '') == 'reports' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="รายงาน">
                    <i class="bi bi-graph-up"></i>
                    <span>รายงาน</span>
                </a>
            </li>
            <?php if (isAdmin()): ?>
                <li class="mt-3">
                    <div class="px-3 py-2 text-white-50 small">
                        <strong>การจัดการ</strong>
                    </div>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/users.php" class="<?php echo ($current_page ?? '') == 'users' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="จัดการผู้ใช้งาน">
                        <i class="bi bi-people"></i>
                        <span>จัดการผู้ใช้งาน</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/categories.php" class="<?php echo ($current_page ?? '') == 'categories' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="ประเภทงาน">
                        <i class="bi bi-tags"></i>
                        <span>ประเภทงาน</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/departments.php" class="<?php echo ($current_page ?? '') == 'departments' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="แผนก">
                        <i class="bi bi-building"></i>
                        <span>แผนก</span>
                    </a>
                </li>
                <li>
                    <a href="<?php echo SITE_URL; ?>/admin/activity_logs.php" class="<?php echo ($current_page ?? '') == 'activity_logs' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="ประวัติการใช้งาน">
                        <i class="bi bi-clock-history"></i>
                        <span>ประวัติการใช้งาน</span>
                    </a>
                </li>
            <?php endif; ?>
            <li class="mt-3">
                <div class="px-3 py-2 text-white-50 small">
                    <strong>บัญชีผู้ใช้</strong>
                </div>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/profile.php" class="<?php echo ($current_page ?? '') == 'profile' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="โปรไฟล์">
                    <i class="bi bi-person-circle"></i>
                    <span>โปรไฟล์</span>
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/notifications.php" class="<?php echo ($current_page ?? '') == 'notifications' ? 'active' : ''; ?>" data-bs-toggle="tooltip" data-bs-placement="right" title="การแจ้งเตือน">
                    <i class="bi bi-bell"></i>
                    <span>การแจ้งเตือน</span>
                    <?php
                    // นับจำนวนการแจ้งเตือนที่ยังไม่อ่าน
                    try {
                        $database = new Database();
                        $db = $database->getConnection();
                        $notifQuery = "SELECT COUNT(*) as unread FROM notifications WHERE user_id = :user_id AND is_read = 0";
                        $notifStmt = $db->prepare($notifQuery);
                        $notifStmt->bindParam(':user_id', $_SESSION['user_id']);
                        $notifStmt->execute();
                        $unread = $notifStmt->fetch()['unread'];
                        if ($unread > 0) {
                            echo '<span class="badge bg-danger ms-2">' . $unread . '</span>';
                        }
                    } catch (PDOException $e) {
                        // ไม่ต้องทำอะไร
                    }
                    ?>
                </a>
            </li>
            <li>
                <a href="<?php echo SITE_URL; ?>/auth/logout_confirm.php" data-bs-toggle="tooltip" data-bs-placement="right" title="ออกจากระบบ">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>ออกจากระบบ</span>
                </a>
            </li>
        </ul>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="main-content">
        <!-- Top Navbar -->
        <nav class="top-navbar">
            <div class="d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center">
                    <button class="btn btn-outline-warning btn-link d-none d-md-block p-1" id="sidebarToggleDesktop">
                        <i class="bi bi-list fs-4 text-dark"></i>
                    </button>
                    <button class="btn btn-link d-md-none p-1" id="sidebarToggleMobile" onclick="toggleSidebar()">
                        <i class="bi bi-list fs-4"></i>
                    </button>
                    <script>
                        function toggleSidebar() {
                            document.getElementById('sidebar').classList.toggle('d-none');
                            document.getElementById('sidebarToggleMobile').classList.toggle('d-none');
                        }
                    </script>
                    <h5 class="mb-0 ms-2 fw-bold"><?php echo $page_title ?? 'Dashboard'; ?></h5>
                </div>
                <div class="d-flex align-items-center">
                    <div class="dropdown me-3">
                        <button class="rounded-circle btn position-relative hover-color1" type="button" id="notificationDropdown" data-bs-toggle="dropdown">
                            <i class="bi bi-bell fs-5"></i>
                            <?php if (isset($unread) && $unread > 0): ?>
                                <span class="notification-badge"><?php echo $unread; ?>
                                </span>
                            <?php endif; ?>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <h6 class="dropdown-header">การแจ้งเตือน</h6>
                            </li>
                            <?php
                            try {
                                $database = new Database();
                                $db = $database->getConnection();
                                $notifListQuery = "SELECT * FROM notifications WHERE user_id = :user_id ORDER BY created_at DESC LIMIT 5";
                                $notifListStmt = $db->prepare($notifListQuery);
                                $notifListStmt->bindParam(':user_id', $_SESSION['user_id']);
                                $notifListStmt->execute();

                                if ($notifListStmt->rowCount() > 0) {
                                    while ($notif = $notifListStmt->fetch()) {
                                        $readClass = $notif['is_read'] ? '' : 'bg-light';
                                        echo '<li><a class="dropdown-item ' . $readClass . '" href="' . SITE_URL . '/notifications.php">';
                                        echo '<strong>' . clean($notif['notification_title']) . '</strong><br>';
                                        echo '<small class="text-muted">' . thaiDate($notif['created_at']) . '</small>';
                                        echo '</a></li>';
                                    }
                                } else {
                                    echo '<li><span class="dropdown-item text-muted">ไม่มีการแจ้งเตือน</span></li>';
                                }
                            } catch (PDOException $e) {
                                echo '<li><span class="dropdown-item text-muted">ไม่สามารถโหลดการแจ้งเตือนได้</span></li>';
                            }
                            ?>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-center " href="<?php echo SITE_URL; ?>/notifications.php">ดูทั้งหมด</a></li>
                        </ul>
                    </div>
                    <div class="dropdown">
                        <button class="btn text-dark dropdown hover-color" type="button" id="userDropdown" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle fs-5"></i>
                            <span class="ms-2"><?php echo clean($_SESSION['full_name']); ?></span>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/profile.php">
                                    <i class="bi bi-person me-2"></i>โปรไฟล์
                                </a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="<?php echo SITE_URL; ?>/auth/logout_confirm.php">
                                    <i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ
                                </a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Page Content -->
        <div class="container-fluid p-4">
            <?php
            $flash = getFlashMessage();
            if ($flash):
            ?>
                <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                    <?php echo $flash['message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>