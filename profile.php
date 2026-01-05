<?php
require_once 'config/config.php';

$page_title = 'โปรไฟล์';
$current_page = 'profile';

if (!isLoggedIn()) {
    redirect('index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get user data
    $query = "SELECT * FROM users WHERE user_id = :user_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->execute();
    $user = $stmt->fetch();
    
    // Handle form submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
        } else {
            $full_name = trim($_POST['full_name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $phone = trim($_POST['phone'] ?? '');
            
            if (empty($full_name)) {
                setFlashMessage('danger', 'กรุณากรอกชื่อ-นามสกุล');
            } else {
                $updateQuery = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone WHERE user_id = :user_id";
                $updateStmt = $db->prepare($updateQuery);
                $updateStmt->bindParam(':full_name', $full_name);
                $updateStmt->bindParam(':email', $email);
                $updateStmt->bindParam(':phone', $phone);
                $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
                $updateStmt->execute();
                
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;
                
                setFlashMessage('success', 'อัปเดตข้อมูลสำเร็จ');
                redirect('profile.php');
            }
        }
    }
    
    // Handle password change
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            setFlashMessage('danger', 'Invalid request.');
        } else {
            $current_password = $_POST['current_password'] ?? '';
            $new_password = $_POST['new_password'] ?? '';
            $confirm_password = $_POST['confirm_password'] ?? '';
            
            if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
                setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
            } elseif ($new_password !== $confirm_password) {
                setFlashMessage('danger', 'รหัสผ่านใหม่ไม่ตรงกัน');
            } elseif (strlen($new_password) < 6) {
                setFlashMessage('danger', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
            } else {
                // Verify current password
                if (password_verify($current_password, $user['password'])) {
                    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                    
                    $updateQuery = "UPDATE users SET password = :password WHERE user_id = :user_id";
                    $updateStmt = $db->prepare($updateQuery);
                    $updateStmt->bindParam(':password', $hashed_password);
                    $updateStmt->bindParam(':user_id', $_SESSION['user_id']);
                    $updateStmt->execute();
                    
                    // Log activity
                    $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                                 VALUES (:user_id, 'change_password', 'เปลี่ยนรหัสผ่าน', :ip, :user_agent)";
                    $logStmt = $db->prepare($logQuery);
                    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
                    $ip = $_SERVER['REMOTE_ADDR'];
                    $user_agent = $_SERVER['HTTP_USER_AGENT'];
                    $logStmt->bindParam(':ip', $ip);
                    $logStmt->bindParam(':user_agent', $user_agent);
                    $logStmt->execute();
                    
                    setFlashMessage('success', 'เปลี่ยนรหัสผ่านสำเร็จ');
                    redirect('profile.php');
                } else {
                    setFlashMessage('danger', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
                }
            }
        }
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
}

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-4">
        <div class="card shadow-sm mb-4">
            <div class="card-body text-center">
                <i class="bi bi-person-circle fs-1 text-primary" style="font-size: 100px;"></i>
                <h4 class="mt-3"><?php echo clean($user['full_name']); ?></h4>
                <p class="text-muted mb-2">
                    <i class="bi bi-at me-2"></i><?php echo clean($user['username']); ?>
                </p>
                <span class="badge bg-<?php echo $user['role'] == 'admin' ? 'danger' : 'primary'; ?> mb-3">
                    <?php echo $user['role'] == 'admin' ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่'; ?>
                </span>
                <hr>
                <div class="text-start">
                    <p class="mb-2">
                        <i class="bi bi-envelope me-2"></i>
                        <?php echo clean($user['email']) ?: '-'; ?>
                    </p>
                    <p class="mb-2">
                        <i class="bi bi-telephone me-2"></i>
                        <?php echo clean($user['phone']) ?: '-'; ?>
                    </p>
                    <p class="mb-0">
                        <i class="bi bi-calendar me-2"></i>
                        สมัครเมื่อ <?php echo thaiDate($user['created_at'], 'short'); ?>
                    </p>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card shadow-sm mb-4">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-person-lines-fill me-2"></i>แก้ไขข้อมูลส่วนตัว</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="full_name" class="form-label">ชื่อ-นามสกุล</label>
                        <input type="text" class="form-control" id="full_name" name="full_name" value="<?php echo clean($user['full_name']); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="email" class="form-label">อีเมล</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?php echo clean($user['email']); ?>">
                    </div>
                    <div class="mb-3">
                        <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
                        <input type="text" class="form-control" id="phone" name="phone" value="<?php echo clean($user['phone']); ?>">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" name="update_profile" class="btn btn-primary">
                        <i class="bi bi-save me-2"></i>บันทึกการเปลี่ยนแปลง
                    </button>
                </form>
            </div>
        </div>
        
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-shield-lock me-2"></i>เปลี่ยนรหัสผ่าน</h5>
            </div>
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="current_password" class="form-label">รหัสผ่านปัจจุบัน</label>
                        <input type="password" class="form-control" id="current_password" name="current_password" required>
                    </div>
                    <div class="mb-3">
                        <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                        <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                        <small class="text-muted">รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร</small>
                    </div>
                    <div class="mb-3">
                        <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                    </div>
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <button type="submit" name="change_password" class="btn btn-warning">
                        <i class="bi bi-key me-2"></i>เปลี่ยนรหัสผ่าน
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
