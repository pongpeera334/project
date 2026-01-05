<?php
require_once '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgot_password.php');
}

// ตรวจสอบ CSRF Token
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('forgot_password.php');
}

$token = $_POST['token'] ?? '';
$new_password = $_POST['new_password'] ?? '';
$confirm_password = $_POST['confirm_password'] ?? '';

if (empty($token) || empty($new_password) || empty($confirm_password)) {
    setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
    redirect('reset_password_form.php?token=' . $token);
}

if ($new_password !== $confirm_password) {
    setFlashMessage('danger', 'รหัสผ่านไม่ตรงกัน');
    redirect('reset_password_form.php?token=' . $token);
}

if (strlen($new_password) < 6) {
    setFlashMessage('danger', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    redirect('reset_password_form.php?token=' . $token);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // ตรวจสอบ Token อีกครั้ง
    $query = "SELECT user_id, username 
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
    
    // อัปเดตรหัสผ่าน
    $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
    
    $updateQuery = "UPDATE users 
                    SET password = :password, 
                        reset_token = NULL, 
                        reset_token_expire = NULL 
                    WHERE user_id = :user_id";
    
    $updateStmt = $db->prepare($updateQuery);
    $updateStmt->bindParam(':password', $hashed_password);
    $updateStmt->bindParam(':user_id', $user['user_id']);
    $updateStmt->execute();
    
    // บันทึก Activity Log
    $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, 'password_reset', 'รีเซ็ตรหัสผ่าน', :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $user['user_id']);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    setFlashMessage('success', 'เปลี่ยนรหัสผ่านสำเร็จ กรุณาเข้าสู่ระบบด้วยรหัสผ่านใหม่');
    redirect('index.php');
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('reset_password_form.php?token=' . $token);
}
