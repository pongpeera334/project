<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
    redirect('dashboard.php');
}

$page_title = 'จัดการประเภทงาน';
$current_page = 'categories';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Handle add/edit/delete
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
            redirect('admin/categories.php');
        }
        
        if (isset($_POST['add_category'])) {
            $category_name = trim($_POST['category_name'] ?? '');
            $category_description = trim($_POST['category_description'] ?? '');
            $category_color = $_POST['category_color'] ?? '#007bff';
            
            if (!empty($category_name)) {
                $query = "INSERT INTO job_categories (category_name, category_description, category_color) 
                          VALUES (:name, :description, :color)";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $category_name);
                $stmt->bindParam(':description', $category_description);
                $stmt->bindParam(':color', $category_color);
                $stmt->execute();
                
                setFlashMessage('success', 'เพิ่มประเภทงานสำเร็จ');
            }
        } elseif (isset($_POST['edit_category'])) {
            $category_id = $_POST['category_id'] ?? 0;
            $category_name = trim($_POST['category_name'] ?? '');
            $category_description = trim($_POST['category_description'] ?? '');
            $category_color = $_POST['category_color'] ?? '#007bff';
            
            if ($category_id && !empty($category_name)) {
                $query = "UPDATE job_categories SET category_name = :name, category_description = :description, category_color = :color WHERE category_id = :id";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':name', $category_name);
                $stmt->bindParam(':description', $category_description);
                $stmt->bindParam(':color', $category_color);
                $stmt->bindParam(':id', $category_id);
                $stmt->execute();
                
                setFlashMessage('success', 'แก้ไขประเภทงานสำเร็จ');
            }
        }
        
        redirect('admin/categories.php');
    }
    
    // Toggle status
    if (isset($_GET['toggle'])) {
        $category_id = $_GET['toggle'];
        $query = "UPDATE job_categories SET is_active = NOT is_active WHERE category_id = :id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':id', $category_id);
        $stmt->execute();
        
        setFlashMessage('success', 'อัปเดตสถานะสำเร็จ');
        redirect('admin/categories.php');
    }
    
    // Handle delete
    if (isset($_GET['delete'])) {
        if (!verifyCSRFToken($_GET['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
            redirect('admin/categories.php');
        }

        $category_id = $_GET['delete'];
        
        try {
            $db->beginTransaction();

            // First, delete jobs associated with this category
            $deleteJobsQuery = "DELETE FROM jobs WHERE category_id = :id";
            $deleteJobsStmt = $db->prepare($deleteJobsQuery);
            $deleteJobsStmt->bindParam(':id', $category_id);
            $deleteJobsStmt->execute();

            // Then, delete the category itself
            $deleteCategoryQuery = "DELETE FROM job_categories WHERE category_id = :id";
            $deleteCategoryStmt = $db->prepare($deleteCategoryQuery);
            $deleteCategoryStmt->bindParam(':id', $category_id);
            $deleteCategoryStmt->execute();

            $db->commit();
            setFlashMessage('success', 'ลบประเภทงานและงานที่เกี่ยวข้องทั้งหมดสำเร็จ');
        } catch (Exception $e) {
            $db->rollBack();
            setFlashMessage('danger', 'เกิดข้อผิดพลาดในการลบ: ' . $e->getMessage());
        }
        redirect('admin/categories.php');
    }

    // Get all categories
    $query = "SELECT c.*, COUNT(j.job_id) as job_count
              FROM job_categories c
              LEFT JOIN jobs j ON c.category_id = j.category_id
              GROUP BY c.category_id
              ORDER BY c.category_name";
    
    $stmt = $db->query($query);
    $categories = $stmt->fetchAll();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    $categories = [];
}

include '../includes/header.php';
?>

<div class="row mb-4">
    <div class="col-md-12">
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addCategoryModal">
            <i class="bi bi-plus-circle me-2"></i>เพิ่มประเภทงานใหม่
        </button>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-tags me-2"></i><strong>รายการประเภทงาน</strong></h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr class="text-center">
                                <th width="5%">#</th>
                                <th width="15%">ชื่อประเภท</th>
                                <th width="25%">คำอธิบาย</th>
                                <th width="25%">สี</th>
                                <th width="10%">จำนวนงาน</th>
                                <th width="10%">สถานะ</th>
                                <th width="10%">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $index => $category): ?>
                            <tr class="text-center">
                                <td><?php echo $index + 1; ?></td>
                                <td>
                                    <span class="badge" style="background-color: <?php echo $category['category_color']; ?>">
                                        <?php echo clean($category['category_name']); ?>
                                    </span>
                                </td>
                                <td><?php echo clean($category['category_description']) ?: '-'; ?></td>
                                <td>
                                    
                                        <input type="color" value="<?php echo $category['category_color']; ?>" onmouseover="this.style.transform='scale(1.05)'"
                                            onmouseout="this.style.transform='scale(1)'" class="color-picker-wrapper" style="border-radius: 100; border: 1px solid #ffffffff;">                                    
                                </td>
                                <td><?php echo $category['job_count']; ?></td>
                                <td>
                                    <span class="badge bg-<?php echo $category['is_active'] ? 'success' : 'secondary'; ?>">
                                        <?php echo $category['is_active'] ? 'ใช้งาน' : 'ระงับ'; ?>
                                    </span>
                                </td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-warning" onclick="editCategory(<?php echo htmlspecialchars(json_encode($category)); ?>)" data-bs-toggle="tooltip" data-bs-placement="top" title="แก้ไข">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="tooltip" data-bs-placement="top" title="ลบ" onclick="confirmDelete(<?php echo $category['category_id']; ?>)">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                    <a href="?toggle=<?php echo $category['category_id']; ?>" class="btn btn-sm btn-<?php echo $category['is_active'] ? 'secondary' : 'success'; ?>" data-bs-toggle="tooltip" data-bs-placement="top" title="<?php echo $category['is_active'] ? 'ระงับ' : 'เปิดใช้งาน'; ?>">
                                        <i class="bi bi-<?php echo $category['is_active'] ? 'x-circle' : 'check-circle'; ?>"></i>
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

<!-- Add Category Modal -->
<div class="modal fade" id="addCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">เพิ่มประเภทงานใหม่</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="category_name" class="form-label">ชื่อประเภท <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="category_name" name="category_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="category_description" class="form-label">คำอธิบาย</label>
                        <textarea class="form-control" id="category_description" name="category_description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="category_color" class="form-label">สี</label>
                        <input type="color" class="form-control" id="category_color" name="category_color" value="#007bff">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" name="add_category" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Category Modal -->
<div class="modal fade" id="editCategoryModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">แก้ไขประเภทงาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" id="edit_category_id" name="category_id">
                    <div class="mb-3">
                        <label for="edit_category_name" class="form-label">ชื่อประเภท <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="edit_category_name" name="category_name" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_category_description" class="form-label">คำอธิบาย</label>
                        <textarea class="form-control" id="edit_category_description" name="category_description" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label for="edit_category_color" class="form-label">สี</label>
                        <input type="color" class="form-control" id="edit_category_color" name="category_color">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" name="edit_category" class="btn btn-primary">บันทึก</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function editCategory(category) {
    document.getElementById('edit_category_id').value = category.category_id;
    document.getElementById('edit_category_name').value = category.category_name;
    document.getElementById('edit_category_description').value = category.category_description || '';
    document.getElementById('edit_category_color').value = category.category_color;
    
    const modal = new bootstrap.Modal(document.getElementById('editCategoryModal'));
    modal.show();
}
</script>

<?php include '../includes/footer.php'; ?>
