<?php
require_once '../config/config.php';

$page_title = 'งานของฉัน';
$current_page = 'my_jobs';

if (!isLoggedIn()) {
    redirect('index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get my jobs
    $query = "SELECT j.*, c.category_name, c.category_color,
              GROUP_CONCAT(DISTINCT u.full_name SEPARATOR ', ') as assigned_to
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
              LEFT JOIN users u ON ja.user_id = u.user_id
              WHERE j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)
              GROUP BY j.job_id
              ORDER BY 
                CASE 
                  WHEN j.status = 'in_progress' THEN 1
                  WHEN j.status = 'pending' THEN 2
                  WHEN j.status = 'completed' THEN 3
                  ELSE 4
                END,
                j.priority = 'urgent' DESC,
                j.end_date ASC";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $jobs = $stmt->fetchAll();
    
    // Count by status
    $pending = 0;
    $in_progress = 0;
    $completed = 0;
    $overdue = 0;
    
    foreach ($jobs as $job) {
        if ($job['status'] == 'pending') $pending++;
        if ($job['status'] == 'in_progress') $in_progress++;
        if ($job['status'] == 'completed') $completed++;
        if (!in_array($job['status'], ['completed', 'cancelled']) && $job['end_date'] && daysRemaining($job['end_date']) < 0) $overdue++;
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $jobs = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card stat-card warning shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2">รอดำเนินการ</h6>
                <h2 class="mb-0"><?php echo $pending; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card primary shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2">กำลังดำเนินการ</h6>
                <h2 class="mb-0"><?php echo $in_progress; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card success shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2">เสร็จสิ้น</h6>
                <h2 class="mb-0"><?php echo $completed; ?></h2>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card stat-card danger shadow-sm">
            <div class="card-body">
                <h6 class="text-muted mb-2">เกินกำหนด</h6>
                <h2 class="mb-0"><?php echo $overdue; ?></h2>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-person-check me-2"></i>งานที่ได้รับมอบหมาย</h5>
            </div>
            <div class="card-body p-0">
                <?php if (count($jobs) > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 5%;">ลำดับ</th>
                                <th class="text-center">ชื่องาน</th>
                                <th class="text-center">ประเภท</th>
                                <th class="text-center">ผู้ร่วมงาน</th>
                                <th class="text-center">สถานะ</th>
                                <th class="text-center">ความสำคัญ</th>
                                <th class="text-center">กำหนดเสร็จ</th>
                                <th class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($jobs as $job): ?>
                            <tr>
                                <td class="text-center"><?php echo $i++; ?></td>
                                <td style="text-align: center;">
                                    <a href="view.php?id=<?php echo $job['job_id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo clean($job['job_title']); ?>
                                    </a>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($job['category_name']): ?>
                                    <span class="badge" style="background-color: <?php echo $job['category_color']; ?>">
                                        <?php echo clean($job['category_name']); ?>
                                    </span>
                                    <?php else: ?>
                                    <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <small><?php echo clean($job['assigned_to']) ?: '-'; ?></small>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge bg-<?php echo getStatusColor($job['status']); ?>">
                                        <?php echo getStatusText($job['status']); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <span class="badge bg-<?php echo getPriorityColor($job['priority']); ?>">
                                        <?php echo getPriorityText($job['priority']); ?>
                                    </span>
                                </td>
                                <td style="text-align: center;">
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
                                <td style="text-align: center;">
                                    <a href="view.php?id=<?php echo $job['job_id']; ?>" class="btn btn-sm btn-info" title="ดูรายละเอียด">
                                        <i class="bi bi-eye"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $job['job_id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="ลบ">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <script>
                                        function confirmDelete(id) {
                                            if (confirm('ต้องการลบข้อมูลหรือไม่?')) {
                                                const csrfToken = '<?php echo generateCSRFToken(); ?>';
                                                window.location.href = `delete.php?id=${id}&csrf_token=${csrfToken}`;
                                            }
                                        }
                                    </script>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                    <h5>ยังไม่มีงานที่ได้รับมอบหมาย</h5>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
