<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect('dashboard.php');
}

$page_title = 'ประวัติการใช้งาน';
$current_page = 'activity_logs';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Filters
$user_filter = $_GET['user_id'] ?? '';
$action_filter = $_GET['action_type'] ?? '';
$date_filter = $_GET['date'] ?? '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Build query
    $whereConditions = [];
    $params = [];
    
    if ($user_filter) {
        $whereConditions[] = "al.user_id = :user_id";
        $params[':user_id'] = $user_filter;
    }
    
    if ($action_filter) {
        $whereConditions[] = "al.action_type = :action_type";
        $params[':action_type'] = $action_filter;
    }
    
    if ($date_filter) {
        $whereConditions[] = "DATE(al.created_at) = :date";
        $params[':date'] = $date_filter;
    }
    
    $whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Count total
    $countQuery = "SELECT COUNT(*) as total FROM activity_logs al $whereClause";
    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total_logs = $countStmt->fetch()['total'];
    $total_pages = ceil($total_logs / $per_page);
    
    // Get logs
    $query = "SELECT al.*, u.full_name, u.username
              FROM activity_logs al
              JOIN users u ON al.user_id = u.user_id
              $whereClause
              ORDER BY al.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();
    
    // Get users for filter
    $usersQuery = "SELECT user_id, full_name FROM users ORDER BY full_name";
    $usersStmt = $db->query($usersQuery);
    $users = $usersStmt->fetchAll();
    
    // Get action types
    $actionsQuery = "SELECT DISTINCT action_type FROM activity_logs ORDER BY action_type";
    $actionsStmt = $db->query($actionsQuery);
    $actions = $actionsStmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $logs = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">ผู้ใช้งาน</label>
                        <select class="form-select" name="user_id">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['user_id']; ?>" <?php echo $user_filter == $user['user_id'] ? 'selected' : ''; ?>>
                                <?php echo clean($user['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">ประเภทกิจกรรม</label>
                        <select class="form-select" name="action_type">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($actions as $action): ?>
                            <option value="<?php echo $action['action_type']; ?>" <?php echo $action_filter == $action['action_type'] ? 'selected' : ''; ?>>
                                <?php echo clean($action['action_type']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">วันที่</label>
                        <input type="date" class="form-control" name="date" value="<?php echo $date_filter; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">&nbsp;</label>
                        <div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-search me-2"></i>ค้นหา
                            </button>
                            <a href="activity_logs.php" class="btn btn-secondary">
                                <i class="bi bi-x-circle me-2"></i>ล้าง
                            </a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0">
                    <i class="bi bi-clock-history me-2"></i>ประวัติการใช้งาน
                    <span class="badge bg-primary"><?php echo $total_logs; ?></span>
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr class="text-center">
                                <th width="5%">#</th>
                                <th width="15%">วันที่-เวลา</th>
                                <th width="15%">ผู้ใช้งาน</th>
                                <th width="15%">ประเภทกิจกรรม</th>
                                <th width="35%">รายละเอียด</th>
                                <th width="15%">IP Address</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($logs) > 0): ?>
                                <?php foreach ($logs as $index => $log): ?>
                                <tr class="text-center">
                                    <td><?php echo $offset + $index + 1; ?></td>
                                    <td><small><?php echo thaiDate($log['created_at']); ?></small></td>
                                    <td>
                                        <strong><?php echo clean($log['full_name']); ?></strong>
                                        <br><small class="text-muted"><?php echo clean($log['username']); ?></small>
                                    </td>
                                    <td>
                                        <span class="badge bg-info">
                                            <?php echo clean($log['action_type']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo clean($log['action_description']); ?></td>
                                    <td><small><?php echo clean($log['ip_address']); ?></small></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">ไม่พบข้อมูล</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php if ($total_pages > 1): ?>
            <div class="card-footer bg-white">
                <nav>
                    <ul class="pagination justify-content-center mb-0">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page - 1; ?>&user_id=<?php echo $user_filter; ?>&action_type=<?php echo $action_filter; ?>&date=<?php echo $date_filter; ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                            <a class="page-link" href="?page=<?php echo $i; ?>&user_id=<?php echo $user_filter; ?>&action_type=<?php echo $action_filter; ?>&date=<?php echo $date_filter; ?>">
                                <?php echo $i; ?>
                            </a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?php echo $page + 1; ?>&user_id=<?php echo $user_filter; ?>&action_type=<?php echo $action_filter; ?>&date=<?php echo $date_filter; ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
