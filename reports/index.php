<?php
require_once '../config/config.php';

$page_title = 'รายงาน';
$current_page = 'reports';

if (!isLoggedIn()) {
    redirect('index.php');
}

// Get filter parameters
$report_type = $_GET['type'] ?? 'summary';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');
$user_filter = $_GET['user_id'] ?? '';
$category_filter = $_GET['category_id'] ?? '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get users for filter
    $usersQuery = "SELECT user_id, full_name FROM users WHERE is_active = 1 ORDER BY full_name";
    $usersStmt = $db->query($usersQuery);
    $users = $usersStmt->fetchAll();
    
    // Get categories for filter
    $categoriesQuery = "SELECT * FROM job_categories WHERE is_active = 1 ORDER BY category_name";
    $categoriesStmt = $db->query($categoriesQuery);
    $categories = $categoriesStmt->fetchAll();
    
    // Build query based on filters
    $whereConditions = ["j.created_at BETWEEN :start_date AND :end_date"];
    $params = [':start_date' => $start_date . ' 00:00:00', ':end_date' => $end_date . ' 23:59:59'];
    
    if (!isAdmin()) {
        $whereConditions[] = "j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :current_user)";
        $params[':current_user'] = $_SESSION['user_id'];
    }
    
    if ($user_filter) {
        $whereConditions[] = "j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
        $params[':user_id'] = $user_filter;
    }
    
    if ($category_filter) {
        $whereConditions[] = "j.category_id = :category_id";
        $params[':category_id'] = $category_filter;
    }
    
    $whereClause = implode(' AND ', $whereConditions);
    
    // Summary statistics
    $statsQuery = "SELECT 
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN status != 'completed' AND end_date < CURDATE() THEN 1 ELSE 0 END) as overdue
                   FROM jobs j
                   WHERE $whereClause";
    
    $statsStmt = $db->prepare($statsQuery);
    foreach ($params as $key => $value) {
        $statsStmt->bindValue($key, $value);
    }
    $statsStmt->execute();
    $stats = $statsStmt->fetch();
    
    // Jobs by category
    $categoryStatsQuery = "SELECT c.category_name, c.category_color, COUNT(j.job_id) as count
                           FROM job_categories c
                           LEFT JOIN jobs j ON c.category_id = j.category_id AND $whereClause
                           GROUP BY c.category_id
                           ORDER BY count DESC";
    
    $categoryStatsStmt = $db->prepare($categoryStatsQuery);
    foreach ($params as $key => $value) {
        $categoryStatsStmt->bindValue($key, $value);
    }
    $categoryStatsStmt->execute();
    $categoryStats = $categoryStatsStmt->fetchAll();
    
    // Jobs by user
    $userStatsQuery = "SELECT u.full_name, 
                       COUNT(DISTINCT j.job_id) as total,
                       SUM(CASE WHEN j.status = 'completed' THEN 1 ELSE 0 END) as completed,
                       SUM(CASE WHEN j.status = 'in_progress' THEN 1 ELSE 0 END) as in_progress,
                       SUM(CASE WHEN j.status = 'pending' THEN 1 ELSE 0 END) as pending
                       FROM users u
                       LEFT JOIN job_assignments ja ON u.user_id = ja.user_id
                       LEFT JOIN jobs j ON ja.job_id = j.job_id AND $whereClause
                       WHERE u.is_active = 1";
    
    if ($user_filter) {
        $userStatsQuery .= " AND u.user_id = :user_id";
    }
    
    $userStatsQuery .= " GROUP BY u.user_id ORDER BY total DESC";
    
    $userStatsStmt = $db->prepare($userStatsQuery);
    foreach ($params as $key => $value) {
        $userStatsStmt->bindValue($key, $value);
    }
    $userStatsStmt->execute();
    $userStats = $userStatsStmt->fetchAll();
    
    // Recent completed jobs
    $completedQuery = "SELECT j.*, u.full_name as creator_name,
                       GROUP_CONCAT(u2.full_name SEPARATOR ', ') as assigned_to
                       FROM jobs j
                       LEFT JOIN users u ON j.created_by = u.user_id
                       LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
                       LEFT JOIN users u2 ON ja.user_id = u2.user_id
                       WHERE j.status = 'completed' AND $whereClause
                       GROUP BY j.job_id
                       ORDER BY j.completed_at DESC
                       LIMIT 10";
    
    $completedStmt = $db->prepare($completedQuery);
    foreach ($params as $key => $value) {
        $completedStmt->bindValue($key, $value);
    }
    $completedStmt->execute();
    $completedJobs = $completedStmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
}

include '../includes/header.php';
?>
                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                                        
<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">วันที่เริ่มต้น</label>
                        <input type="date" class="form-control" name="start_date" value="<?php echo clean($start_date); ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">วันที่สิ้นสุด</label>
                        <input type="date" class="form-control" name="end_date" value="<?php echo clean($end_date); ?>">
                    </div>
                    <?php if (isAdmin()): ?>
                    <div class="col-md-2">
                        <label class="form-label">เจ้าหน้าที่</label>
                        <select class="form-select" name="user_id">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($users as $user): ?>
                            <option value="<?php echo $user['user_id']; ?>" <?php echo $user_filter == $user['user_id'] ? 'selected' : ''; ?>>
                                <?php echo clean($user['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <?php endif; ?>
                    <div class="col-md-2">
                        <label class="form-label">ประเภทงาน</label>
                        <select class="form-select" name="category_id">
                            <option value="">ทั้งหมด</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['category_id']; ?>" <?php echo $category_filter == $cat['category_id'] ? 'selected' : ''; ?>>
                                <?php echo clean($cat['category_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">&nbsp;</label>
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-2"></i>ค้นหา
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>สรุปภาพรวม</h5>
                <button onclick="window.print()" class="btn btn-sm btn-outline-primary no-print">
                    <i class="bi bi-printer me-2"></i>พิมพ์รายงาน
                </button>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-list-task fs-1 text-primary"></i>
                            <h3 class="mt-2"><?php echo $stats['total_jobs']; ?></h3>
                            <p class="text-muted mb-0">งานทั้งหมด</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-hourglass-split fs-1 text-warning"></i>
                            <h3 class="mt-2"><?php echo $stats['pending']; ?></h3>
                            <p class="text-muted mb-0">รอดำเนินการ</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-arrow-repeat fs-1 text-info"></i>
                            <h3 class="mt-2"><?php echo $stats['in_progress']; ?></h3>
                            <p class="text-muted mb-0">กำลังดำเนินการ</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-check-circle fs-1 text-success"></i>
                            <h3 class="mt-2"><?php echo $stats['completed']; ?></h3>
                            <p class="text-muted mb-0">เสร็จสิ้น</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-x-circle fs-1 text-secondary"></i>
                            <h3 class="mt-2"><?php echo $stats['cancelled']; ?></h3>
                            <p class="text-muted mb-0">ยกเลิก</p>
                        </div>
                    </div>
                    <div class="col-md-2">
                        <div class="p-3">
                            <i class="bi bi-exclamation-triangle fs-1 text-danger"></i>
                            <h3 class="mt-2"><?php echo $stats['overdue']; ?></h3>
                            <p class="text-muted mb-0">เกินกำหนด</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>งานตามประเภท</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="300"></canvas>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-people me-2"></i>ผลงานตามเจ้าหน้าที่</h5>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>เจ้าหน้าที่</th>
                                <th class="text-center">ทั้งหมด</th>
                                <th class="text-center">เสร็จสิ้น</th>
                                <th class="text-center">กำลังทำ</th>
                                <th class="text-center">รอดำเนินการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($userStats as $user): ?>
                            <?php if ($user['total'] > 0): ?>
                            <tr>
                                <td><?php echo clean($user['full_name']); ?></td>
                                <td class="text-center"><strong><?php echo $user['total']; ?></strong></td>
                                <td class="text-center"><span class="badge bg-success"><?php echo $user['completed']; ?></span></td>
                                <td class="text-center"><span class="badge bg-info"><?php echo $user['in_progress']; ?></span></td>
                                <td class="text-center"><span class="badge bg-warning"><?php echo $user['pending']; ?></span></td>
                            </tr>
                            <?php endif; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-check-circle me-2"></i>งานที่เสร็จสิ้นล่าสุด</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ชื่องาน</th>
                                <th>ผู้รับผิดชอบ</th>
                                <th>วันที่เสร็จสิ้น</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($completedJobs) > 0): ?>
                                <?php foreach ($completedJobs as $job): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo SITE_URL; ?>/jobs/view.php?id=<?php echo $job['job_id']; ?>">
                                            <?php echo clean($job['job_title']); ?>
                                        </a>
                                    </td>
                                    <td><?php echo clean($job['assigned_to']); ?></td>
                                    <td><?php echo thaiDate($job['completed_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">ไม่มีข้อมูล</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Category Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
const categoryChart = new Chart(categoryCtx, {
    type: 'doughnut',
    data: {
        labels: [
            <?php foreach ($categoryStats as $cat): ?>
            '<?php echo clean($cat['category_name']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            data: [
                <?php foreach ($categoryStats as $cat): ?>
                <?php echo $cat['count']; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                <?php foreach ($categoryStats as $cat): ?>
                '<?php echo $cat['category_color']; ?>',
                <?php endforeach; ?>
            ],
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});
</script>

<?php include '../includes/footer.php'; ?>
