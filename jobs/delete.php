<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์ทำรายการนี้');
    redirect('jobs/index.php');
}

$job_id = $_GET['id'] ?? 0;

if (!$job_id) {
    setFlashMessage('danger', 'ไม่พบงานที่ต้องการ');
    redirect('jobs/index.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // Get job title for log
    $titleQuery = "SELECT job_title FROM jobs WHERE job_id = :job_id";
    $titleStmt = $db->prepare($titleQuery);
    $titleStmt->bindParam(':job_id', $job_id);
    $titleStmt->execute();
    $jobData = $titleStmt->fetch();
    
    if (!$jobData) {
        setFlashMessage('danger', 'ไม่พบงานที่ต้องการ');
        redirect('jobs/index.php');
    }
    
    // Delete job (cascade will delete related records)
    $query = "DELETE FROM jobs WHERE job_id = :job_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_id', $job_id);
    $stmt->execute();
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, 'delete_job', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $description = 'ลบงาน: ' . $jobData['job_title'];
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    setFlashMessage('success', 'ลบงานสำเร็จ');
    redirect('jobs/index.php');
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/index.php');
}
