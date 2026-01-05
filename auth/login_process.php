<?php
require_once '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

// ตรวจสอบ CSRF Token
// Rate Limiting
if (isset($_SESSION['login_attempts']) && $_SESSION['login_attempts'] >= 5 && (time() - $_SESSION['last_login_attempt']) < 900) {
    setFlashMessage('danger', 'คุณพยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณาลองใหม่อีกครั้งในอีก 15 นาที');
    redirect('index.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request. Please try again.');
    redirect('index.php');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';
$remember = isset($_POST['remember']);

if (empty($username) || empty($password)) {
    setFlashMessage('danger', 'กรุณากรอกชื่อผู้ใช้งานและรหัสผ่าน');
    redirect('index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // ค้นหาผู้ใช้งาน
    $query = "SELECT user_id, username, password, full_name, email, role, is_active 
              FROM users 
              WHERE username = :username 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        
        // ตรวจสอบว่าบัญชีถูกระงับหรือไม่
        if ($user['is_active'] != 1) {
            setFlashMessage('danger', 'บัญชีของคุณถูกระงับ กรุณาติดต่อผู้ดูแลระบบ');
            redirect('index.php');
        }
        
        // ตรวจสอบรหัสผ่าน
        if (password_verify($password, $user['password'])) {
            // เข้าสู่ระบบสำเร็จ
            
            // ล้างค่าการพยายามล็อกอินเมื่อสำเร็จ
            unset($_SESSION['login_attempts']);
            unset($_SESSION['last_login_attempt']);

            // ป้องกัน Session Fixation
            session_regenerate_id(true);
            
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];
            
            // บันทึก Activity Log
            $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                         VALUES (:user_id, 'login', 'เข้าสู่ระบบ', :ip, :user_agent)";
            $logStmt = $db->prepare($logQuery);
            $logStmt->bindParam(':user_id', $user['user_id']);
            $ip = $_SERVER['REMOTE_ADDR'];
            $user_agent = $_SERVER['HTTP_USER_AGENT'];
            $logStmt->bindParam(':ip', $ip);
            $logStmt->bindParam(':user_agent', $user_agent);
            $logStmt->execute();
            
            // Remember Me
            if ($remember) {
                setcookie('remember_user', $username, time() + (86400 * 30), "/");
            }
            
            setFlashMessage('success', 'เข้าสู่ระบบสำเร็จ');
            redirect('dashboard.php');
        } else {
            // เพิ่มการนับเมื่อล็อกอินผิด
            if (!isset($_SESSION['login_attempts'])) {
                $_SESSION['login_attempts'] = 1;
            } else {
                $_SESSION['login_attempts']++;
            }
            $_SESSION['last_login_attempt'] = time();

            setFlashMessage('danger', 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง');
            redirect('index.php');
        }
    } else {
        // เพิ่มการนับเมื่อไม่พบผู้ใช้
        if (!isset($_SESSION['login_attempts'])) {
            $_SESSION['login_attempts'] = 1;
        } else {
            $_SESSION['login_attempts']++;
        }
        $_SESSION['last_login_attempt'] = time();

        setFlashMessage('danger', 'ชื่อผู้ใช้งานหรือรหัสผ่านไม่ถูกต้อง');
        redirect('index.php');
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('index.php');
}
