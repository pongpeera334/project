<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์ทำรายการนี้');
    redirect('dashboard.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/users.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('admin/users.php');
}

$user_id = $_POST['user_id'] ?? 0;
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = $_POST['role'] ?? 'staff';
$password = $_POST['password'] ?? '';

if (!$user_id || empty($full_name)) {
    setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
    redirect('admin/users.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Update user
    if (!empty($password)) {
        if (strlen($password) < 6) {
            setFlashMessage('danger', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
            redirect('admin/users.php');
        }
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $query = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, role = :role, password = :password WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':password', $hashed_password);
    } else {
        $query = "UPDATE users SET full_name = :full_name, email = :email, phone = :phone, role = :role WHERE user_id = :user_id";
        $stmt = $db->prepare($query);
    }
    
    $stmt->bindParam(':full_name', $full_name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':role', $role);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, 'edit_user', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $description = 'แก้ไขผู้ใช้งาน ID: ' . $user_id;
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    setFlashMessage('success', 'แก้ไขผู้ใช้งานสำเร็จ');
    redirect('admin/users.php');
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('admin/users.php');
}
