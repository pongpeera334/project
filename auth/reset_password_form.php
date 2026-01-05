<?php
require_once '../config/config.php';

if (isLoggedIn()) {
    redirect('dashboard.php');
}

$token = $_GET['token'] ?? '';

if (empty($token)) {
    setFlashMessage('danger', 'Token ไม่ถูกต้อง');
    redirect('forgot_password.php');
}

// ตรวจสอบ Token
try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT user_id, username, full_name 
              FROM users 
              WHERE reset_token = :token 
              AND reset_token_expire > NOW() 
              AND is_active = 1 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':token', $token);
    $stmt->execute();
    
    if ($stmt->rowCount() == 0) {
        setFlashMessage('danger', 'Token หมดอายุหรือไม่ถูกต้อง');
        redirect('forgot_password.php');
    }
    
    $user = $stmt->fetch();
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด');
    redirect('forgot_password.php');
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งรหัสผ่านใหม่ - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body class="bg-light">
    <div class="container">
        <div class="row justify-content-center align-items-center min-vh-100">
            <div class="col-md-5 col-lg-4">
                <div class="card shadow-lg border-0 rounded-lg">
                    <div class="card-header bg-primary text-white text-center py-4">
                        <h3 class="mb-0">
                            <i class="bi bi-shield-lock me-2"></i>
                            ตั้งรหัสผ่านใหม่
                        </h3>
                    </div>
                    <div class="card-body p-4">
                        <?php
                        $flash = getFlashMessage();
                        if ($flash):
                        ?>
                        <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                            <?php echo $flash['message']; ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <?php endif; ?>

                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            กำลังตั้งรหัสผ่านใหม่สำหรับ: <strong><?php echo clean($user['full_name']); ?></strong>
                        </div>

                        <form action="update_password.php" method="POST" id="resetForm">
                            <div class="mb-3">
                                <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                                    <input type="password" class="form-control" id="new_password" name="new_password" required minlength="6">
                                </div>
                                <small class="text-muted">รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร</small>
                            </div>
                            <div class="mb-3">
                                <label for="confirm_password" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                                <div class="input-group">
                                    <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                    <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="6">
                                </div>
                            </div>
                            <input type="hidden" name="token" value="<?php echo clean($token); ?>">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-check-circle me-2"></i>บันทึกรหัสผ่านใหม่
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('resetForm').addEventListener('submit', function(e) {
            const newPassword = document.getElementById('new_password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            
            if (newPassword !== confirmPassword) {
                e.preventDefault();
                alert('รหัสผ่านไม่ตรงกัน กรุณาลองใหม่');
                return false;
            }
        });
    </script>
</body>
</html>
