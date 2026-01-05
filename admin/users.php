<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect('dashboard.php');
}

$page_title = 'จัดการผู้ใช้งาน';
$current_page = 'users';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle user activation/deactivation
    if (isset($_GET['toggle_status'])) {
        $user_id = $_GET['toggle_status'];
        $toggleQuery = "UPDATE users SET is_active = NOT is_active WHERE user_id = :user_id";
        $toggleStmt = $db->prepare($toggleQuery);
        $toggleStmt->bindParam(':user_id', $user_id);
        $toggleStmt->execute();
        
        setFlashMessage('success', 'อัปเดตสถานะผู้ใช้งานสำเร็จ');
        redirect('admin/users.php');
    }
    
    // Handle delete
    if (isset($_GET['delete'])) {
        if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
            redirect('admin/users.php');
        }

        $user_id_to_delete = $_GET['delete'];

        // Prevent user from deleting themselves
        if ($user_id_to_delete == ($_SESSION['user_id'] ?? null)) {
            setFlashMessage('warning', 'คุณไม่สามารถลบตัวเองได้');
            redirect('admin/users.php');
        }

        try {
            $db->beginTransaction();

            // First, delete job assignments for this user
            $deleteAssignmentsQuery = "DELETE FROM job_assignments WHERE user_id = :user_id";
            $deleteAssignmentsStmt = $db->prepare($deleteAssignmentsQuery);
            $deleteAssignmentsStmt->bindParam(':user_id', $user_id_to_delete);
            $deleteAssignmentsStmt->execute();

            // Then, delete the user
            $deleteUserQuery = "DELETE FROM users WHERE user_id = :user_id";
            $deleteUserStmt = $db->prepare($deleteUserQuery);
            $deleteUserStmt->bindParam(':user_id', $user_id_to_delete);
            $deleteUserStmt->execute();

            $db->commit();
            setFlashMessage('success', 'ลบผู้ใช้งานและข้อมูลที่เกี่ยวข้องสำเร็จ');
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('danger', 'เกิดข้อผิดพลาดในการลบ: ' . $e->getMessage());
        }
        redirect('admin/users.php');
    }

    // Get all users
    $query = "SELECT u.*, 
              COUNT(DISTINCT ja.job_id) as total_jobs,
              SUM(CASE WHEN j.status = 'completed' THEN 1 ELSE 0 END) as completed_jobs
              FROM users u
              LEFT JOIN job_assignments ja ON u.user_id = ja.user_id
              LEFT JOIN jobs j ON ja.job_id = j.job_id
              GROUP BY u.user_id
              ORDER BY u.created_at DESC";
    
    $stmt = $db->query($query);
    $users = $stmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $users = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addUserModal">
            <i class="bi bi-plus-circle me-2"></i>เพิ่มผู้ใช้งานใหม่
        </button>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-people me-2"></i>รายการผู้ใช้งาน</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">#</th>
                                <th width="20%" class="text-center">ชื่อ-นามสกุล</th>
                                <th width="10%" class="text-center">ชื่อผู้ใช้</th>
                                <th width="15%" class="text-center">อีเมล</th>
                                <th width="10%" class="text-center">บทบาท</th>
                                <th width="10%" class="text-center">งานทั้งหมด</th>
                                <th width="10%" class="text-center">งานเสร็จ</th>
                                <th width="10%" class="text-center">สถานะ</th>
                                <th width="10%" class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $user): ?>
                            <tr>
                                <td class="text-center"><?php echo $index + 1; ?></td>
                                <td class="text-center"><?php echo clean($user['full_name']); ?></td>
                                <td class="text-center"><?php echo clean($user['username']); ?></td>
                                <td class="text-center"><?php echo clean($user['email']) ?: '-'; ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'primary'; ?>">
                                        <?php echo $user['role'] == 'admin' ? 'Admin' : 'Staff'; ?>
                                    </span>
                                </td>
                                <td class="text-center"><?php echo $user['total_jobs']; ?></td>
                                <td class="text-center"><?php echo $user['completed_jobs']; ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo $user['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $user['is_active'] ? 'ใช้งาน' : 'ระงับ'; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-warning" onclick="editUser(<?php echo htmlspecialchars(json_encode($user)); ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="แก้ไข">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" onclick="confirmDelete(<?php echo $user['user_id']; ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="ลบ">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <a href="?toggle_status=<?php echo $user['user_id']; ?>" class="btn btn-sm btn-<?php echo $user['is_active'] ? 'secondary' : 'success'; ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $user['is_active'] ? 'ระงับ' : 'เปิดใช้งาน'; ?>">
                                        <i class="bi bi-<?php echo $user['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
                                    </a>
                                    <script>
                                        function confirmDelete(id) {
                                            if (confirm('ต้องการลบข้อมูลหรือไม่?')) {
                                                const csrfToken = '<?php echo generateCSRFToken(); ?>';
                                                window.location.href = `?delete=${id}&csrf_token=${csrfToken}`;
                                            }
                                        }
                                    </script>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add User Modal -->
<div class="modal fade" id="addUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">เพิ่มผู้ใช้งานใหม่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="add_user.php" method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="username" class="form-label">ชื่อผู้ใช้งาน <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="username" name="username" required>
                    </div>
                    <div class="mb-3">
                        <label for="password" class="form-label">รหัสผ่าน <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password" name="password" required minlength="6">
                    </div>
                    <div class="mb-3">
                        <label for="full_name" class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="full_name" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">อีเมล</label>
                        <input type="email" class="form-control" id="email" name="email">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                        <input type="text" class="form-control" id="phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="role" class="form-label">บทบาท <span class="text-danger">*</span></label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="staff">เจ้าหน้าที่</option>
                            <option value="admin">ผู้ดูแลระบบ</option>
                        </select>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit User Modal -->
<div class="modal fade" id="editUserModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">แก้ไขผู้ใช้งาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="edit_user.php" method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_user_id" name="user_id">
                    <div class="mb-3">
                        <label for="edit_full_name" class="form-label">ชื่อ-นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_full_name" name="full_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_email" class="form-label">อีเมล</label>
                        <input type="email" class="form-control" id="edit_email" name="email">
                    </div>
                    <div class="mb-3">
                        <label for="edit_phone" class="form-label">เบอร์โทรศัพท์</label>
                        <input type="text" class="form-control" id="edit_phone" name="phone">
                    </div>
                    <div class="mb-3">
                        <label for="edit_role" class="form-label">บทบาท <span class="text-danger">*</span></label>
                        <select class="form-select" id="edit_role" name="role" required>
                            <option value="staff">เจ้าหน้าที่</option>
                            <option value="admin">ผู้ดูแลระบบ</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="edit_password" class="form-label">รหัสผ่านใหม่ (เว้นว่างถ้าไม่ต้องการเปลี่ยน)</label>
                        <input type="password" class="form-control" id="edit_password" name="password" minlength="6">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editUser(user) {
    document.getElementById('edit_user_id').value = user.user_id;
    document.getElementById('edit_full_name').value = user.full_name;
    document.getElementById('edit_email').value = user.email || '';
    document.getElementById('edit_phone').value = user.phone || '';
    document.getElementById('edit_role').value = user.role;
    
    const modal = new bootstrap.Modal(document.getElementById('editUserModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>
