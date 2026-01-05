<?php
require_once '../config/config.php';

// Log the logout activity if user is logged in
if (isLoggedIn()) {
    try {
        $database = new Database();
        $db = $database->getConnection();
        
        $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                     VALUES (:user_id, 'logout', 'ออกจากระบบ', :ip, :user_agent)";
        $logStmt = $db->prepare($logQuery);
        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? '';
        $logStmt->bindParam(':ip', $ip);
        $logStmt->bindParam(':user_agent', $user_agent);
        $logStmt->execute();
        
        // Get user info for flash message
        $userName = $_SESSION['full_name'];
        
    } catch (PDOException $e) {
        // If logging fails, continue with logout
        error_log("Logout activity log failed: " . $e->getMessage());
    }
}

// Destroy all session data
session_unset();

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
}
session_destroy();

// Redirect to login page with success message
setFlashMessage('success', 'ออกจากระบบสำเร็จ ขอบคุณที่ใช้งานระบบค่ะ');
redirect('index.php');
?>
