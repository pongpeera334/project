<?php
require_once '../config/config.php';

$page_title = 'รายละเอียดงาน';
$current_page = 'jobs';

if (!isLoggedIn()) {
    redirect('index.php');
}

$job_id = $_GET['id'] ?? 0;

if (!$job_id) {
    setFlashMessage('danger', 'ไม่พบงานที่ต้องการ');
    redirect('jobs/index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get job details
    $query = "SELECT j.*, c.category_name, c.category_color, d.dept_name,
              u.full_name as creator_name, u.user_id as creator_id
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              LEFT JOIN departments d ON j.dept_id = d.dept_id
              LEFT JOIN users u ON j.created_by = u.user_id
              WHERE j.job_id = :job_id";
    
    if (!isAdmin()) {
        $query .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_id', $job_id);
    if (!isAdmin()) {
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        setFlashMessage('danger', 'ไม่พบงานที่ต้องการหรือคุณไม่มีสิทธิ์เข้าถึง');
        redirect('jobs/index.php');
    }
    
    $job = $stmt->fetch();
    
    // Get assigned users
    $assignedQuery = "SELECT u.user_id, u.full_name, u.email, ja.assigned_at
                      FROM job_assignments ja
                      JOIN users u ON ja.user_id = u.user_id
                      WHERE ja.job_id = :job_id
                      ORDER BY u.full_name";
    $assignedStmt = $db->prepare($assignedQuery);
    $assignedStmt->bindParam(':job_id', $job_id);
    $assignedStmt->execute();
    $assignedUsers = $assignedStmt->fetchAll();
    
    // Get progress updates
    $progressQuery = "SELECT jp.*, u.full_name
                      FROM job_progress jp
                      JOIN users u ON jp.user_id = u.user_id
                      WHERE jp.job_id = :job_id
                      ORDER BY jp.created_at DESC";
    $progressStmt = $db->prepare($progressQuery);
    $progressStmt->bindParam(':job_id', $job_id);
    $progressStmt->execute();
    $progressUpdates = $progressStmt->fetchAll();
    
    // Get attachments
    $attachQuery = "SELECT a.*, u.full_name as uploader_name
                    FROM attachments a
                    JOIN users u ON a.uploaded_by = u.user_id
                    WHERE a.job_id = :job_id
                    ORDER BY a.uploaded_at DESC";
    $attachStmt = $db->prepare($attachQuery);
    $attachStmt->bindParam(':job_id', $job_id);
    $attachStmt->execute();
    $attachments = $attachStmt->fetchAll();
    
    // Check if current user is assigned to this job
    $isAssigned = false;
    foreach ($assignedUsers as $assignedUser) {
        if ($assignedUser['user_id'] == $_SESSION['user_id']) {
            $isAssigned = true;
            break;
        }
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/index.php');
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-8">
        <!-- Job Details Card -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0">
                    <i class="bi bi-file-text me-2"></i>รายละเอียดงาน
                </h5>
                <div>
                    <?php if (isAdmin()): ?>
                    <a href="edit.php?id=<?php echo $job_id; ?>" class="btn btn-sm btn-warning" data-bs-toggle="tooltip" data-bs-placement="top" title="แก้ไข">
                        <i class="bi bi-pencil"></i> แก้ไข
                    </a>
                    <a href="delete.php?id=<?php echo $job_id; ?>" class="btn btn-sm btn-danger delete-confirm">
                        <i class="bi bi-trash"></i> ลบ
                    </a>
                    <?php endif; ?>
                    <a href="index.php" class="btn btn-sm btn-secondary" data-bs-toggle="tooltip" data-bs-placement="top" title="กลับไปหน้ารายการ">
                        <i class="bi bi-arrow-left"></i> กลับ
                    </a>
                </div>
            </div>
            <div class="card-body">
                <h3 class="mb-3"><?php echo clean($job['job_title']); ?></h3>
                
                <div class="row mb-3">
                    <div class="col-md-6">
                        <p class="mb-2">
                            <strong>สถานะ:</strong>
                            <span class="badge bg-<?php echo getStatusColor($job['status']); ?> ms-2">
                                <?php echo getStatusText($job['status']); ?>
                            </span>
                        </p>
                        <p class="mb-2">
                            <strong>ความสำคัญ:</strong>
                            <span class="badge bg-<?php echo getPriorityColor($job['priority']); ?> ms-2">
                                <?php echo getPriorityText($job['priority']); ?>
                            </span>
                        </p>
                        <?php if ($job['category_name']): ?>
                        <p class="mb-2">
                            <strong>ประเภท:</strong>
                            <span class="badge ms-2" style="background-color: <?php echo $job['category_color']; ?>">
                                <?php echo clean($job['category_name']); ?>
                            </span>
                        </p>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-6">
                        <p class="mb-2"><strong>วันที่เริ่มต้น:</strong> <?php echo thaiDate($job['start_date'], 'short'); ?></p>
                        <p class="mb-2">
                            <strong>กำหนดเสร็จ:</strong> 
                            <?php 
                            if ($job['end_date']) {
                                $days = daysRemaining($job['end_date']);
                                $isClosed = in_array($job['status'], ['completed', 'cancelled']);
                                $dateClass = (!$isClosed && $days < 0) ? 'text-danger fw-bold' : ((!$isClosed && $days <= 3) ? 'text-warning' : '');
                                echo '<span class="' . $dateClass . '">' . thaiDate($job['end_date'], 'short') . '</span>';
                                if (!$isClosed) {
                                    if ($days < 0) {
                                        echo ' <span class="badge bg-danger">เกิน ' . abs($days) . ' วัน</span>';
                                    } elseif ($days <= 3 && $days >= 0) {
                                        echo ' <span class="badge bg-warning text-dark">เหลือ ' . $days . ' วัน</span>';
                                    }
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </p>
                        <p class="mb-2"><strong>สร้างโดย:</strong> <?php echo clean($job['creator_name']); ?></p>
                        <p class="mb-2"><strong>สร้างเมื่อ:</strong> <?php echo thaiDate($job['created_at']); ?></p>
                    </div>
                </div>
                
                <?php if ($job['job_description']): ?>
                <div class="mb-3">
                    <strong>รายละเอียด:</strong>
                    <div class="mt-2 p-3 bg-light rounded">
                        <?php echo nl2br(clean($job['job_description'])); ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Progress Updates -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-graph-up me-2"></i>ความคืบหน้า</h5>
            </div>
            <div class="card-body">
                <?php if ($isAssigned || isAdmin()): ?>
                <form action="add_progress.php" method="POST" class="mb-4">
                    <div class="mb-3">
                        <label for="progress_note" class="form-label">เพิ่มความคืบหน้า</label>
                        <textarea class="form-control" id="progress_note" name="progress_note" rows="3" required></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="progress_percentage" class="form-label">ความคืบหน้า (%)</label>
                        <input type="range" class="form-range" id="progress_percentage" name="progress_percentage" min="0" max="100" value="0" oninput="this.nextElementSibling.value = this.value">
                        <output class="badge bg-primary">0</output>%
                    </div>
                    <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-plus-circle me-2"></i>เพิ่มความคืบหน้า
                    </button>
                </form>
                <?php endif; ?>
                
                <div class="timeline">
                    <?php if (count($progressUpdates) > 0): ?>
                        <?php foreach ($progressUpdates as $progress): ?>
                        <div class="timeline-item">
                            <small class="text-muted"><?php echo thaiDate($progress['created_at']); ?></small>
                            <p class="mb-1">
                                <strong><?php echo clean($progress['full_name']); ?></strong>
                                <span class="badge bg-info ms-2"><?php echo $progress['progress_percentage']; ?>%</span>
                            </p>
                            <p class="mb-0"><?php echo nl2br(clean($progress['progress_note'])); ?></p>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center">ยังไม่มีความคืบหน้า</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Attachments -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-paperclip me-2"></i>ไฟล์แนบ</h5>
            </div>
            <div class="card-body">
                <?php if ($isAssigned || isAdmin()): ?>
                <form action="upload_attachment.php" method="POST" enctype="multipart/form-data" class="mb-4">
                    <div class="mb-3">
                        <label for="attachment" class="form-label">อัปโหลดไฟล์</label>
                        <input type="file" class="form-control" id="attachment" name="attachment" required>
                        <small class="text-muted">ขนาดไฟล์สูงสุด 5MB</small>
                    </div>
                    <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-upload me-2"></i>อัปโหลด
                    </button>
                </form>
                <?php endif; ?>
                
                <?php if (count($attachments) > 0): ?>
                <div class="list-group">
                    <?php foreach ($attachments as $attachment): ?>
                    <div class="list-group-item">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <i class="bi bi-file-earmark me-2"></i>
                                <strong><?php echo clean($attachment['file_name']); ?></strong>
                                <br>
                                <small class="text-muted">
                                    อัปโหลดโดย <?php echo clean($attachment['uploader_name']); ?> 
                                    เมื่อ <?php echo thaiDate($attachment['uploaded_at']); ?>
                                </small>
                            </div>
                            <div>
                                <a href="<?php echo SITE_URL; ?>/<?php echo $attachment['file_path']; ?>" class="btn btn-sm btn-primary" download>
                                    <i class="bi bi-download"></i> ดาวน์โหลด
                                </a>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php else: ?>
                <p class="text-muted text-center">ไม่มีไฟล์แนบ</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <!-- Assigned Users -->
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-people me-2"></i>ผู้รับผิดชอบ</h5>
            </div>
            <div class="card-body">
                <div class="list-group list-group-flush">
                    <?php foreach ($assignedUsers as $user): ?>
                    <div class="list-group-item px-0">
                        <div class="d-flex align-items-center">
                            <div class="flex-shrink-0">
                                <i class="bi bi-person-circle fs-3 text-primary"></i>
                            </div>
                            <div class="flex-grow-1 ms-3">
                                <strong><?php echo clean($user['full_name']); ?></strong>
                                <br>
                                <small class="text-muted"><?php echo clean($user['email']); ?></small>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <?php if ($isAssigned || isAdmin()): ?>
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-lightning me-2"></i>การจัดการ</h5>
            </div>
            <div class="card-body">
                <form action="update_status.php" method="POST">
                    <div class="mb-3">
                        <label for="new_status" class="form-label">เปลี่ยนสถานะ</label>
                        <select class="form-select" id="new_status" name="status">
                            <option value="pending" <?php echo $job['status'] == 'pending' ? 'selected' : ''; ?>>รอดำเนินการ</option>
                            <option value="in_progress" <?php echo $job['status'] == 'in_progress' ? 'selected' : ''; ?>>กำลังดำเนินการ</option>
                            <option value="completed" <?php echo $job['status'] == 'completed' ? 'selected' : ''; ?>>เสร็จสิ้น</option>
                            <?php if (isAdmin()): ?>
                            <option value="cancelled" <?php echo $job['status'] == 'cancelled' ? 'selected' : ''; ?>>ยกเลิก</option>
                            <?php endif; ?>
                        </select>
                    </div>
                    <input type="hidden" name="job_id" value="<?php echo $job_id; ?>">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-arrow-repeat me-2"></i>อัปเดตสถานะ
                    </button>
                </form>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
