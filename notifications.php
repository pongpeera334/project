<?php
require_once 'config/config.php';

$page_title = 'การแจ้งเตือน';
$current_page = 'notifications';

if (!isLoggedIn()) {
    redirect('index.php');
}


try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Mark all as read if requested
    if (isset($_GET['mark_all_read'])) {
        $updateQuery = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
        $updateStmt->execute();
        
        setFlashMessage('success', 'ทำเครื่องหมายทั้งหมดว่าอ่านแล้ว');
        redirect('notifications.php');
    }
    
    // Mark single as read
    if (isset($_GET['mark_read'])) {
        $notif_id = $_GET['mark_read'];
        $updateQuery = "UPDATE notifications SET is_read = 1 WHERE notification_id = :notif_id AND user_id = :user_id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':notif_id', $notif_id);
        $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
        $updateStmt->execute();
        
        redirect('notifications.php');
    }
    
    // Get notifications
    $query = "SELECT n.*, j.job_title
              FROM notifications n
              LEFT JOIN jobs j ON n.job_id = j.job_id
              WHERE n.user_id = :user_id
              ORDER BY n.is_read ASC, n.created_at DESC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $notifications = $stmt->fetchAll();
    
    
    // Count unread
    $unreadCount = 0;
    foreach ($notifications as $notif) {
        if ($notif['is_read'] == 0) $unreadCount++;
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $notifications = [];
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-bell me-2"></i>การแจ้งเตือน
                    <?php if ($unreadCount > 0): ?>
                    <span class="badge bg-danger"><?php echo $unreadCount; ?> ใหม่</span>
                    <?php endif; ?>
                </h5>
                <?php if ($unreadCount > 0): ?>
                <a href="?mark_all_read=1" class="btn btn-sm btn-primary">
                    <i class="bi bi-check-all me-2"></i>ทำเครื่องหมายทั้งหมดว่าอ่านแล้ว
                </a>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (count($notifications) > 0): ?>
                <div class="list-group list-group-flush">
                    <?php foreach ($notifications as $notif): ?>
                    <div class="list-group-item <?php echo $notif['is_read'] == 0 ? 'bg-light' : ''; ?>">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="flex-grow-1">
                                <div class="d-flex align-items-center mb-2">
                                    <?php
                                    $icon = 'bi-bell';
                                    $iconColor = 'text-primary';
                                    switch ($notif['notification_type']) {
                                        case 'new_job':
                                            $icon = 'bi-plus-circle';
                                            $iconColor = 'text-success';
                                            break;
                                        case 'deadline_near':
                                            $icon = 'bi-clock';
                                            $iconColor = 'text-warning';
                                            break;
                                        case 'job_late':
                                            $icon = 'bi-exclamation-triangle';
                                            $iconColor = 'text-danger';
                                            break;
                                        case 'status_change':
                                            $icon = 'bi-arrow-repeat';
                                            $iconColor = 'text-info';
                                            break;
                                    }
                                    ?>
                                    <i class="bi <?php echo $icon; ?> <?php echo $iconColor; ?> fs-4 me-3"></i>
                                    <div>
                                        <h6 class="mb-1">
                                            <?php echo clean($notif['notification_title']); ?>
                                            <?php if ($notif['is_read'] == 0): ?>
                                            <span class="badge bg-primary">ใหม่</span>
                                            <?php endif; ?>
                                        </h6>
                                        <p class="mb-1"><?php echo clean($notif['notification_message']); ?></p>
                                        <?php if ($notif['job_title']): ?>
                                        <small class="text-muted">
                                            <i class="bi bi-file-text me-1"></i>
                                            <a href="<?php echo SITE_URL; ?>/jobs/view.php?id=<?php echo $notif['job_id']; ?>">
                                                <?php echo clean($notif['job_title']); ?>
                                            </a>
                                        </small>
                                        <?php endif; ?>
                                        <br>
                                        <small class="text-muted">
                                            <i class="bi bi-clock me-1"></i>
                                            <?php echo thaiDate($notif['created_at']); ?>
                                        </small>
                                    </div>
                                </div>
                            </div>
                            <div class="ms-3">
                                <?php if ($notif['is_read'] == 0): ?>
                                <a href="?mark_read=<?php echo $notif['notification_id']; ?>" class="btn btn-sm btn-outline-primary" title="ทำเครื่องหมายว่าอ่านแล้ว">
                                    <i class="bi bi-check"></i>
                                </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-bell-slash fs-1 d-block mb-3"></i>
                    <h5>ไม่มีการแจ้งเตือน</h5>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
