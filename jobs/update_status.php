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
$status = $_POST['status'] ?? '';

if (!$job_id || empty($status)) {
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
            setFlashMessage('danger', 'คุณไม่มีสิทธิ์แก้ไขงานนี้');
            redirect('jobs/index.php');
        }
    }
    
    // Get old status
    $oldStatusQuery = "SELECT status, job_title FROM jobs WHERE job_id = :job_id";
    $oldStatusStmt = $db->prepare($oldStatusQuery);
    $oldStatusStmt->bindParam(':job_id', $job_id);
    $oldStatusStmt->execute();
    $jobData = $oldStatusStmt->fetch();
    $old_status = $jobData['status'];
    
    // Update status
    $query = "UPDATE jobs SET status = :status";
    
    if ($status == 'completed') {
        $query .= ", completed_at = NOW()";
    }
    
    $query .= " WHERE job_id = :job_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':job_id', $job_id);
    $stmt->execute();
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, job_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, :job_id, 'update_status', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindParam(':job_id', $job_id);
    $description = 'เปลี่ยนสถานะจาก ' . getStatusText($old_status) . ' เป็น ' . getStatusText($status);
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    // Notify assigned users if completed
    if ($status == 'completed') {
        $assignedQuery = "SELECT user_id FROM job_assignments WHERE job_id = :job_id";
        $assignedStmt = $db->prepare($assignedQuery);
        $assignedStmt->bindParam(':job_id', $job_id);
        $assignedStmt->execute();
        
        $notifQuery = "INSERT INTO notifications (user_id, job_id, notification_type, notification_title, notification_message) 
                       VALUES (:user_id, :job_id, 'status_change', :title, :message)";
        $notifStmt = $db->prepare($notifQuery);
        
        while ($assignedUser = $assignedStmt->fetch()) {
            if ($assignedUser['user_id'] != $_SESSION['user_id']) {
                $notifStmt->bindParam(':user_id', $assignedUser['user_id']);
                $notifStmt->bindParam(':job_id', $job_id);
                $notifTitle = 'งานเสร็จสิ้นแล้ว';
                $notifMessage = 'งาน: ' . $jobData['job_title'] . ' ได้เสร็จสิ้นแล้ว';
                $notifStmt->bindParam(':title', $notifTitle);
                $notifStmt->bindParam(':message', $notifMessage);
                $notifStmt->execute();
            }
        }
    }
    
    setFlashMessage('success', 'อัปเดตสถานะสำเร็จ');
    redirect('jobs/view.php?id=' . $job_id);
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/view.php?id=' . $job_id);
}
