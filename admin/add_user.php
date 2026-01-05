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

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$full_name = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$role = $_POST['role'] ?? 'staff';

if (empty($username) || empty($password) || empty($full_name)) {
    setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
    redirect('admin/users.php');
}

if (strlen($password) < 6) {
    setFlashMessage('danger', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
    redirect('admin/users.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Check if username exists
    $checkQuery = "SELECT COUNT(*) as count FROM users WHERE username = :username";
    $checkStmt = $db->prepare($checkQuery);
    $checkStmt->bindParam(':username', $username);
    $checkStmt->execute();
    
    if ($checkStmt->fetch()['count'] > 0) {
        setFlashMessage('danger', 'ชื่อผู้ใช้งานนี้มีอยู่ในระบบแล้ว');
        redirect('admin/users.php');
    }
    
    // Insert user
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    $query = "INSERT INTO users (username, password, full_name, email, phone, role) 
              VALUES (:username, :password, :full_name, :email, :phone, :role)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->bindParam(':password', $hashed_password);
    $stmt->bindParam(':full_name', $full_name);
    $stmt->bindParam(':email', $email);
    $stmt->bindParam(':phone', $phone);
    $stmt->bindParam(':role', $role);
    $stmt->execute();
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, 'create_user', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $description = 'สร้างผู้ใช้งาน: ' . $username;
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    setFlashMessage('success', 'เพิ่มผู้ใช้งานสำเร็จ');
    redirect('admin/users.php');
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('admin/users.php');
}
