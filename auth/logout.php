<?php
require_once '../config/config.php';

if (isLoggedIn()) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        // บันทึก Activity Log
        $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                     VALUES (:user_id, 'logout', 'ออกจากระบบ', :ip, :user_agent)";
        $logStmt = $db->prepare($logQuery);
        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
        $ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $logStmt->bindParam(':ip', $ip);
        $logStmt->bindParam(':user_agent', $user_agent);
        $logStmt->execute();
    } catch (PDOException $e) {
        // ไม่ต้องทำอะไร ถ้า log ไม่สำเร็จ
    }
}

session_unset();

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}

session_destroy();

// ลบ Cookie
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, "/");
}

redirect('index.php');
