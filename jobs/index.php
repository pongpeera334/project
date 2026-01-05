<?php
require_once '../config/config.php';

$page_title = 'งานทั้งหมด';
$current_page = 'jobs';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Filters
$status_filter = $_GET['status'] ?? '';
$priority_filter = $_GET['priority'] ?? '';
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Build query
    $whereConditions = [];
    $params = [];
    
    if (!isAdmin()) {
        $whereConditions[] = "j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
        $params[':user_id'] = $_SESSION['user_id'];
    }
    
    if ($status_filter) {
        $whereConditions[] = "j.status = :status";
        $params[':status'] = $status_filter;
    }
    
    if ($priority_filter) {
        $whereConditions[] = "j.priority = :priority";
        $params[':priority'] = $priority_filter;
    }
    
    if ($category_filter) {
        $whereConditions[] = "j.category_id = :category";
        $params[':category'] = $category_filter;
    }
    
    if ($search) {
        $whereConditions[] = "(j.job_title LIKE :search OR j.job_description LIKE :search)";
        $params[':search'] = '%' . $search . '%';
    }
    
    $whereClause = count($whereConditions) > 0 ? 'WHERE ' . implode(' AND ', $whereConditions) : '';
    
    // Count total
    $countQuery = "SELECT COUNT(*) as total FROM jobs j $whereClause";
    $countStmt = $db->prepare($countQuery);
    foreach ($params as $key => $value) {
        $countStmt->bindValue($key, $value);
    }
    $countStmt->execute();
    $total_jobs = $countStmt->fetch()['total'];
    $total_pages = ceil($total_jobs / $per_page);
    
    // Get jobs
    $query = "SELECT j.*, c.category_name, c.category_color, d.dept_name,
              u.full_name as creator_name,
              GROUP_CONCAT(DISTINCT u2.full_name SEPARATOR ', ') as assigned_to
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              LEFT JOIN departments d ON j.dept_id = d.dept_id
              LEFT JOIN users u ON j.created_by = u.user_id
              LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
              LEFT JOIN users u2 ON ja.user_id = u2.user_id
              $whereClause
              GROUP BY j.job_id
              ORDER BY j.created_at DESC
              LIMIT :limit OFFSET :offset";
    
    $stmt = $db->prepare($query);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->bindValue(':limit', $per_page, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();
    $jobs = $stmt->fetchAll();
    
    // Get categories for filter
    $categoriesQuery = "SELECT * FROM job_categories WHERE is_active = 1 ORDER BY category_name";
    $categoriesStmt = $db->query($categoriesQuery);
    $categories = $categoriesStmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $jobs = [];
    $categories = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-2">
                        <input type="text" class="form-control" name="search" placeholder="ค้นหางาน..." value="<?php echo clean($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="status">
                            <option value="">ทุกสถานะ</option>
                            <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>รอดำเนินการ</option>
                            <option value="in_progress" <?php echo $status_filter == 'in_progress' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                            <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                            <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>ยกเลิก</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="priority">
                            <option value="">ทุกความสำคัญ</option>
                            <option value="urgent" <?php echo $priority_filter == 'urgent' ? 'selected' : ''; ?>>ด่วน</option>
                            <option value="normal" <?php echo $priority_filter == 'normal' ? 'selected' : ''; ?>>ปกติ</option>
                            <option value="low" <?php echo $priority_filter == 'low' ? 'selected' : ''; ?>>รอคิว</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <select class="form-select" name="category">
                            <option value="">ทุกประเภท</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo $cat['category_name']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4 float-end">
                        <button type="submit" class="btn btn-primary me-1">
                            <i class="bi bi-search"></i> ค้นหา
                        </button>
                        <a href="index.php" class="btn btn-secondary me-1">
                            <i class="bi bi-x-circle"></i> ล้าง
                        </a>
                        <?php if (isAdmin()): ?>
                        <button type="button" class="btn btn-success me-1" onclick="window.location.href='create.php'">
                            <i class="bi bi-plus-circle"></i> สร้างงานใหม่
                        </button>
                        <?php endif; ?>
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
                <h5 class="mb-0 text-center">
                    <i class="bi bi-list-task me-2"></i>รายการงาน
                    <span class="badge bg-primary"><?php echo $total_jobs; ?></span>
                </h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="text-center">
                        <tr>
                            <th width="10%">ลำดับ</th>
                            <th width="15%">ชื่องาน</th>
                            <th width="15%">ประเภท</th>
                            <th width="15%">ผู้รับผิดชอบ</th>
                            <th width="10%">สถานะ</th>
                            <th width="10%">ความสำคัญ</th>
                            <th width="10%">กำหนดเสร็จ</th>
                            <th width="15%">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($jobs) > 0): ?>
                            <?php foreach ($jobs as $index => $job): ?>
                            <tr>
                                <td class="text-center"><?php echo $offset + $index + 1; ?></td>
                                <td style="text-align: center;">
                                    <a href="view.php?id=<?php echo $job['job_id']; ?>" class="text-dark text-decoration-none">
                                        <?php echo clean($job['job_title']); ?>
                                    </a>
                                </td>
                                <td class="text-center">
                                    <?php if ($job['category_name']): ?>
                                    <span class="badge" style="background-color: <?php echo $job['category_color']; ?>">
                                        <?php echo clean($job['category_name']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <small><?php echo clean($job['assigned_to']) ?: '-'; ?></small>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo getStatusColor($job['status']); ?>">
                                        <?php echo getStatusText($job['status']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo getPriorityColor($job['priority']); ?>">
                                        <?php echo getPriorityText($job['priority']); ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <?php 
                                    if ($job['end_date']) {
                                        $days = daysRemaining($job['end_date']);
                                        $isClosed = in_array($job['status'], ['completed', 'cancelled']);
                                        $dateClass = (!$isClosed && $days < 0) ? 'text-danger fw-bold' : ((!$isClosed && $days <= 3) ? 'text-warning' : '');
                                        echo '<small class="' . $dateClass . '">' . thaiDate($job['end_date'], 'short');
                                        if (!$isClosed) {
                                            if ($days < 0) {
                                                echo '<br><span class="badge bg-danger">เกิน ' . abs($days) . ' วัน</span>';
                                            } elseif ($days <= 3) {
                                                echo '<br><span class="badge bg-warning text-dark">เหลือ ' . $days . ' วัน</span>';
                                            }
                                        }
                                        echo '</small>';
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td class="text-center">
                                    <a href="view.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-info" title="ดูรายละเอียด">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <?php if (isAdmin()): ?>
                                    <a href="edit.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" data-bs-placement="top" title="แก้ไข">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="delete.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-danger delete-confirm" title="ลบ">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                                    ไม่พบข้อมูลงาน
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
