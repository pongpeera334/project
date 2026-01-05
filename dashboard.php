<?php
require_once 'config/config.php';

$page_title = 'Dashboard';
$current_page = 'dashboard';

if (!isLoggedIn()) {
    redirect('index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // สถิติงานทั้งหมด
    $statsQuery = "SELECT 
                    COUNT(*) as total_jobs,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_jobs,
                    SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) as in_progress_jobs,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_jobs,
                    SUM(CASE WHEN status != 'completed' AND end_date < CURDATE() THEN 1 ELSE 0 END) as overdue_jobs
                   FROM jobs";
    
    if (!isAdmin()) {
        // ถ้าเป็น Staff ให้แสดงเฉพาะงานของตัวเอง
        $statsQuery .= " WHERE job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $statsStmt = $db->prepare($statsQuery);
    if (!isAdmin()) {
        $statsStmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $statsStmt->execute();
    $stats = $statsStmt->fetch();
    
    // งานล่าสุด
    $recentJobsQuery = "SELECT j.*, c.category_name, c.category_color,
                        GROUP_CONCAT(u.full_name SEPARATOR ', ') as assigned_to
                        FROM jobs j
                        LEFT JOIN job_categories c ON j.category_id = c.category_id
                        LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
                        LEFT JOIN users u ON ja.user_id = u.user_id";
    
    if (!isAdmin()) {
        $recentJobsQuery .= " WHERE j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $recentJobsQuery .= " GROUP BY j.job_id ORDER BY j.created_at DESC LIMIT 5";
    
    $recentJobsStmt = $db->prepare($recentJobsQuery);
    if (!isAdmin()) {
        $recentJobsStmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $recentJobsStmt->execute();
    $recentJobs = $recentJobsStmt->fetchAll();
    
    // สถิติตามประเภทงาน
    $categoryStatsQuery = "SELECT c.category_name, c.category_color, COUNT(j.job_id) as job_count
                           FROM job_categories c
                           LEFT JOIN jobs j ON c.category_id = j.category_id";
    
    if (!isAdmin()) {
        $categoryStatsQuery .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $categoryStatsQuery .= " GROUP BY c.category_id ORDER BY job_count DESC";
    
    $categoryStatsStmt = $db->prepare($categoryStatsQuery);
    if (!isAdmin()) {
        $categoryStatsStmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $categoryStatsStmt->execute();
    $categoryStats = $categoryStatsStmt->fetchAll();
    
    // กิจกรรมล่าสุด
    $activityQuery = "SELECT al.*, u.full_name, u.username
                      FROM activity_logs al
                      JOIN users u ON al.user_id = u.user_id";
    
    if (!isAdmin()) {
        $activityQuery .= " WHERE al.user_id = :user_id";
    }
    
    $activityQuery .= " ORDER BY al.created_at DESC LIMIT 10";
    
    $activityStmt = $db->prepare($activityQuery);
    if (!isAdmin()) {
        $activityStmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $activityStmt->execute();
    $activities = $activityStmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
}

include 'includes/header.php';
?>

<div class="row">
    <!-- Statistics Cards -->
    <div class="col-md-3 mb-4">
        <div class="card stat-card primary shadow-sm">
            <div class="card-body">
                <div class="">
                    <div>
                        <h6 class="text-muted mb-2">งานทั้งหมด</h6>
                        <h2 class="mb-0"><?php echo $stats['total_jobs']; ?></h2>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card warning shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">รอดำเนินการ</h6>
                        <h2 class="mb-0"><?php echo $stats['pending_jobs']; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-hourglass-split text-warning"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card success shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">เสร็จสิ้น</h6>
                        <h2 class="mb-0"><?php echo $stats['completed_jobs']; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-check-circle text-success"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-3 mb-4">
        <div class="card stat-card danger shadow-sm">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="text-muted mb-2">เกินกำหนด</h6>
                        <h2 class="mb-0"><?php echo $stats['overdue_jobs']; ?></h2>
                    </div>
                    <div class="stat-icon">
                        <i class="bi bi-exclamation-triangle text-danger"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Charts -->
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-pie-chart me-2"></i>สถานะงาน</h5>
            </div>
            <div class="card-body">
                <canvas id="statusChart" height="250"></canvas>
            </div>
        </div>
    </div>
    
    <div class="col-md-6 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-bar-chart me-2"></i>งานตามประเภท</h5>
            </div>
            <div class="card-body">
                <canvas id="categoryChart" height="250"></canvas>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Recent Jobs -->
    <div class="col-md-8 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-clock-history me-2"></i>งานล่าสุด</h5>
                <a href="<?php echo SITE_URL; ?>/jobs/index.php" class="btn btn-sm btn-outline-primary">ดูทั้งหมด</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ชื่องาน</th>
                                <th>ประเภท</th>
                                <th>ผู้รับผิดชอบ</th>
                                <th>สถานะ</th>
                                <th>ความสำคัญ</th>
                                <th>กำหนดเสร็จ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($recentJobs) > 0): ?>
                                <?php foreach ($recentJobs as $job): ?>
                                <tr>
                                    <td>
                                        <a href="<?php echo SITE_URL; ?>/jobs/view.php?id=<?php echo $job['job_id']; ?>" class="text-dark text-decoration-none">
                                            <?php echo clean($job['job_title']); ?>
                                        </a>
                                    </td>
                                    <td>
                                        <?php if ($job['category_name']): ?>
                                        <span class="badge" style="background-color: <?php echo $job['category_color']; ?>">
                                            <?php echo clean($job['category_name']); ?>
                                        </span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo clean($job['assigned_to']) ?: '-'; ?></td>
                                    <td>
                                        <span class="badge bg-<?php echo getStatusColor($job['status']); ?>">
                                            <?php echo getStatusText($job['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-<?php echo getPriorityColor($job['priority']); ?>">
                                            <?php echo getPriorityText($job['priority']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php 
                                        if ($job['end_date']) {
                                            $days = daysRemaining($job['end_date']);
                                            $dateClass = $days < 0 ? 'text-danger' : ($days <= 3 ? 'text-warning' : '');
                                            echo '<span class="' . $dateClass . '">' . thaiDate($job['end_date'], 'short') . '</span>';
                                        } else {
                                            echo '-';
                                        }
                                        ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">ไม่มีข้อมูลงาน</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Activity -->
    <div class="col-md-4 mb-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-activity me-2"></i>กิจกรรมล่าสุด</h5>
            </div>
            <div class="card-body" style="max-height: 400px; overflow-y: auto;">
                <div class="timeline">
                    <?php if (count($activities) > 0): ?>
                        <?php foreach ($activities as $activity): ?>
                        <div class="timeline-item">
                            <small class="text-muted"><?php echo thaiDate($activity['created_at']); ?></small>
                            <p class="mb-1">
                                <strong><?php echo clean($activity['full_name']); ?></strong>
                                <?php echo clean($activity['action_description']); ?>
                            </p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">ไม่มีกิจกรรม</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Status Chart
const statusCtx = document.getElementById('statusChart').getContext('2d');
const statusChart = new Chart(statusCtx, {
    type: 'doughnut',
    data: {
        labels: ['รอดำเนินการ', 'กำลังดำเนินการ', 'เสร็จสิ้น'],
        datasets: [{
            data: [
                <?php echo $stats['pending_jobs']; ?>,
                <?php echo $stats['in_progress_jobs']; ?>,
                <?php echo $stats['completed_jobs']; ?>
            ],
            backgroundColor: [
                '#ffc107',
                '#0dcaf0',
                '#198754'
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

// Category Chart
const categoryCtx = document.getElementById('categoryChart').getContext('2d');
const categoryChart = new Chart(categoryCtx, {
    type: 'bar',
    data: {
        labels: [
            <?php foreach ($categoryStats as $cat): ?>
            '<?php echo clean($cat['category_name']); ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: 'จำนวนงาน',
            data: [
                <?php foreach ($categoryStats as $cat): ?>
                <?php echo $cat['job_count']; ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: [
                <?php foreach ($categoryStats as $cat): ?>
                '<?php echo $cat['category_color']; ?>',
                <?php endforeach; ?>
            ],
            borderWidth: 1
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    stepSize: 1
                }
            }
        },
        plugins: {
            legend: {
                display: false
            }
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>
