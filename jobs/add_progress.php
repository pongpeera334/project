<?php
require_once '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jobs/index.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('jobs/index.php');
}

$job_id = $_POST['job_id'] ?? 0;
$progress_note = trim($_POST['progress_note'] ?? '');
$progress_percentage = $_POST['progress_percentage'] ?? 0;

if (!$job_id || empty($progress_note)) {
    setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
    redirect('jobs/view.php?id=' . $job_id);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // ตรวจสอบว่าผู้ใช้มีสิทธิ์
    if (!isAdmin()) {
        $checkQuery = "SELECT COUNT(*) as count FROM job_assignments WHERE job_id = :job_id AND user_id = :user_id";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->bindParam(':job_id', $job_id);
        $checkStmt->bindParam(':user_id', $_SESSION['user_id']);
        $checkStmt->execute();
        
        if ($checkStmt->fetch()['count'] == 0) {
            setFlashMessage('danger', 'คุณไม่มีสิทธิ์เพิ่มความคืบหน้าในงานนี้');
            redirect('jobs/index.php');
        }
    }
    
    // Insert progress
    $query = "INSERT INTO job_progress (job_id, user_id, progress_note, progress_percentage) 
              VALUES (:job_id, :user_id, :progress_note, :progress_percentage)";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_id', $job_id);
    $stmt->bindParam(':user_id', $_SESSION['user_id']);
    $stmt->bindParam(':progress_note', $progress_note);
    $stmt->bindParam(':progress_percentage', $progress_percentage);
    $stmt->execute();
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, job_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, :job_id, 'add_progress', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindParam(':job_id', $job_id);
    $description = 'เพิ่มความคืบหน้า: ' . substr($progress_note, 0, 50);
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    setFlashMessage('success', 'เพิ่มความคืบหน้าสำเร็จ');
    redirect('jobs/view.php?id=' . $job_id);
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/view.php?id=' . $job_id);
}
