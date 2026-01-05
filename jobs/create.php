<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect('jobs/index.php');
}

$page_title = 'สร้างงานใหม่';
$current_page = 'create_job';

try {
    $database = new Database();
    $db = $database->getConnection();

    // Get categories
    $categoriesQuery = "SELECT * FROM job_categories WHERE is_active = 1 ORDER BY category_name";
    $categoriesStmt = $db->query($categoriesQuery);
    $categories = $categoriesStmt->fetchAll();

    // Get departments
    $deptsQuery = "SELECT * FROM departments WHERE is_active = 1 ORDER BY dept_name";
    $deptsStmt = $db->query($deptsQuery);
    $departments = $deptsStmt->fetchAll();

    // Get users
    $usersQuery = "SELECT user_id, full_name, role FROM users WHERE is_active = 1 ORDER BY full_name";
    $usersStmt = $db->query($usersQuery);
    $users = $usersStmt->fetchAll();
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
}

include '../includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-primary text-white">
                <h5 class="mb-0"><i class="bi bi-plus-circle me-2"></i>สร้างงานใหม่</h5>
            </div>
            <div class="card-body">
                <form action="create_process.php" method="POST" enctype="multipart/form-data">
                    <div class="row">
                        <div class="col-md-8">
                            <div class="mb-3">
                                <label for="job_title" class="form-label">ชื่องาน <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="job_title" name="job_title" required>
                            </div>

                            <div class="mb-3">
                                <label for="job_description" class="form-label">รายละเอียดงาน</label>
                                <textarea class="form-control" id="job_description" name="job_description" rows="5"></textarea>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="category_id" class="form-label">ประเภทงาน</label>
                                    <select class="form-select" id="category_id" name="category_id">
                                        <option value="">-- เลือกประเภทงาน --</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?php echo $cat['category_id']; ?>">
                                                <?php echo clean($cat['category_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="dept_id" class="form-label">แผนก</label>
                                    <select class="form-select" id="dept_id" name="dept_id">
                                        <option value="">-- เลือกแผนก --</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept['dept_id']; ?>">
                                                <?php echo clean($dept['dept_name']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label for="start_date" class="form-label">วันที่เริ่มต้น</label>
                                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo date('Y-m-d'); ?>">
                                </div>

                                <div class="col-md-6 mb-3">
                                    <label for="end_date" class="form-label">วันที่กำหนดเสร็จ</label>
                                    <input type="date" class="form-control" id="end_date" name="end_date">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="mb-3">
                                <label for="priority" class="form-label">ความสำคัญ <span class="text-danger">*</span></label>
                                <select class="form-select" id="priority" name="priority" required>
                                    <option value="normal" selected>ปกติ</option>
                                    <option value="urgent">ด่วน</option>
                                    <option value="low">รอคิว</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="status" class="form-label">สถานะ</label>
                                <select class="form-select" id="status" name="status">
                                    <option value="pending" selected>รอดำเนินการ</option>
                                    <option value="in_progress">กำลังดำเนินการ</option>
                                    <option value="completed">เสร็จสิ้น</option>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label class="form-label">มอบหมายให้ <span class="text-danger">*</span></label>
                                <div style="max-height: 200px; overflow-y: auto; border: 1px solid #dee2e6; border-radius: 0.25rem; padding: 0.5rem;">
                                    <?php foreach ($users as $user): ?>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="assigned_users[]" value="<?php echo $user['user_id']; ?>" id="user_<?php echo $user['user_id']; ?>">
                                            <label class="form-check-label" for="user_<?php echo $user['user_id']; ?>">
                                                <?php echo clean($user['full_name']); ?>
                                                <small class="text-muted">(<?php echo $user['role'] == 'admin' ? 'Admin' : 'Staff'; ?>)</small>
                                            </label>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                <small class="text-muted">เลือกอย่างน้อย 1 คน</small>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                    <div class="d-flex justify-content-between mt-4">
                        <a href="index.php" class="btn btn-secondary">
                            <i class="bi bi-x-circle me-2"></i>ยกเลิก
                        </a>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>บันทึกงาน
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>