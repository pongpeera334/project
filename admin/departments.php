<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect('dashboard.php');
}

$page_title = 'จัดการแผนก';
$current_page = 'departments';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle add/edit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
            redirect('admin/departments.php');
        }
        
        if (isset($_POST['add_department'])) {
            $dept_name = trim($_POST['dept_name'] ?? '');
            $dept_description = trim($_POST['dept_description'] ?? '');
            
            if (!empty($dept_name)) {
                $query = "INSERT INTO departments (dept_name, dept_description) VALUES (:name, :description)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $dept_name);
                $stmt->bindParam(':description', $dept_description);
                $stmt->execute();
                
                setFlashMessage('success', 'เพิ่มแผนกสำเร็จ');
            }
        } elseif (isset($_POST['edit_department'])) {
            $dept_id = $_POST['dept_id'] ?? 0;
            $dept_name = trim($_POST['dept_name'] ?? '');
            $dept_description = trim($_POST['dept_description'] ?? '');
            
            if ($dept_id && !empty($dept_name)) {
                $query = "UPDATE departments SET dept_name = :name, dept_description = :description WHERE dept_id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $dept_name);
                $stmt->bindParam(':description', $dept_description);
                $stmt->bindParam(':id', $dept_id);
                $stmt->execute();
                
                setFlashMessage('success', 'แก้ไขแผนกสำเร็จ');
            }
        }
        
        redirect('admin/departments.php');
    }
    
    // Toggle status
    if (isset($_GET['toggle'])) {
        $dept_id = $_GET['toggle'];
        $query = "UPDATE departments SET is_active = NOT is_active WHERE dept_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $dept_id);
        $stmt->execute();
        
        setFlashMessage('success', 'อัปเดตสถานะสำเร็จ');
        redirect('admin/departments.php');
    }
    
    // Handle delete
    if (isset($_GET['delete'])) {
        if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
            redirect('admin/departments.php');
        }

        $dept_id = $_GET['delete'];
        
        try {
            $db->beginTransaction();

            // First, delete jobs associated with this department
            $deleteJobsQuery = "DELETE FROM jobs WHERE dept_id = :id";
            $deleteJobsStmt = $db->prepare($deleteJobsQuery);
            $deleteJobsStmt->bindParam(':id', $dept_id);
            $deleteJobsStmt->execute();

            // Then, delete the department itself
            $deleteDeptQuery = "DELETE FROM departments WHERE dept_id = :id";
            $deleteDeptStmt = $db->prepare($deleteDeptQuery);
            $deleteDeptStmt->bindParam(':id', $dept_id);
            $deleteDeptStmt->execute();

            $db->commit();
            setFlashMessage('success', 'ลบแผนกและงานที่เกี่ยวข้องทั้งหมดสำเร็จ');
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('danger', 'เกิดข้อผิดพลาดในการลบ: ' . $e->getMessage());
        }
        redirect('admin/departments.php');
    }

    // Get all departments
    $query = "SELECT d.*, COUNT(j.job_id) as job_count
              FROM departments d
              LEFT JOIN jobs j ON d.dept_id = j.dept_id
              GROUP BY d.dept_id
              ORDER BY d.dept_name";
    
    $stmt = $db->query($query);
    $departments = $stmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $departments = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addDepartmentModal">
            <i class="bi bi-plus-circle me-2"></i>เพิ่มแผนกใหม่
        </button>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-building me-2"></i>รายการแผนก</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th width="5%" class="text-center">#</th>
                                <th width="35%" class="text-center">ชื่อแผนก</th>
                                <th width="30%" class="text-center">คำอธิบาย</th>
                                <th width="10%" class="text-center">จำนวนงาน</th>
                                <th width="10%" class="text-center">สถานะ</th>
                                <th width="25%" class="text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($departments as $index => $dept): ?>
                            <tr>
                                <td class="text-center"><?php echo $index + 1; ?></td>
                                <td class="text-center"><strong><?php echo clean($dept['dept_name']); ?></strong></td>
                                <td class="text-center"><?php echo clean($dept['dept_description']) ?: '-'; ?></td>
                                <td class="text-center"><?php echo $dept['job_count']; ?></td>
                                <td class="text-center">
                                    <span class="badge bg-<?php echo $dept['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $dept['is_active'] ? 'ใช้งาน' : 'ระงับ'; ?>
                                    </span>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-sm btn-warning" onclick="editDepartment(<?php echo htmlspecialchars(json_encode($dept)); ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="แก้ไข">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" data-bs-placement="top" title="ลบ" onclick="confirmDelete(<?php echo $dept['dept_id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <a href="?toggle=<?php echo $dept['dept_id']; ?>" class="btn btn-sm btn-<?php echo $dept['is_active'] ? 'secondary' : 'success'; ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $dept['is_active'] ? 'ระงับ' : 'เปิดใช้งาน'; ?>">
                                        <i class="bi bi-<?php echo $dept['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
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

<!-- Add Department Modal -->
<div class="modal fade" id="addDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">เพิ่มแผนกใหม่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="dept_name" class="form-label">ชื่อแผนก <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="dept_name" name="dept_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="dept_description" class="form-label">คำอธิบาย</label>
                        <textarea class="form-control" id="dept_description" name="dept_description" rows="3"></textarea>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" name="add_department" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Department Modal -->
<div class="modal fade" id="editDepartmentModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">แก้ไขแผนก</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_dept_id" name="dept_id">
                    <div class="mb-3">
                        <label for="edit_dept_name" class="form-label">ชื่อแผนก <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_dept_name" name="dept_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_dept_description" class="form-label">คำอธิบาย</label>
                        <textarea class="form-control" id="edit_dept_description" name="dept_description" rows="3"></textarea>
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" name="edit_department" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editDepartment(dept) {
    document.getElementById('edit_dept_id').value = dept.dept_id;
    document.getElementById('edit_dept_name').value = dept.dept_name;
    document.getElementById('edit_dept_description').value = dept.dept_description || '';
    
    const modal = new bootstrap.Modal(document.getElementById('editDepartmentModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>
