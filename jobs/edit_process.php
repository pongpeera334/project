<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์ทำรายการนี้');
    redirect('jobs/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jobs/index.php');
}

if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('jobs/index.php');
}

$job_id = $_POST['job_id'] ?? 0;
$job_title = trim($_POST['job_title'] ?? '');
$job_description = trim($_POST['job_description'] ?? '');
$category_id = $_POST['category_id'] ?? null;
$dept_id = $_POST['dept_id'] ?? null;
$priority = $_POST['priority'] ?? 'normal';
$status = $_POST['status'] ?? 'pending';
$start_date = $_POST['start_date'] ?? null;
$end_date = $_POST['end_date'] ?? null;
$assigned_users = $_POST['assigned_users'] ?? [];

if (!$job_id || empty($job_title)) {
    setFlashMessage('danger', 'กรุณากรอกข้อมูลให้ครบถ้วน');
    redirect('jobs/edit.php?id=' . $job_id);
}

if (empty($assigned_users)) {
    setFlashMessage('danger', 'กรุณาเลือกผู้รับผิดชอบอย่างน้อย 1 คน');
    redirect('jobs/edit.php?id=' . $job_id);
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $db->beginTransaction();
    
    // Update job
    $query = "UPDATE jobs SET 
              job_title = :job_title, 
              job_description = :job_description, 
              category_id = :category_id, 
              dept_id = :dept_id, 
              priority = :priority, 
              status = :status, 
              start_date = :start_date, 
              end_date = :end_date 
              WHERE job_id = :job_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_title', $job_title);
    $stmt->bindParam(':job_description', $job_description);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->bindParam(':priority', $priority);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->bindParam(':job_id', $job_id);
    $stmt->execute();
    
    // Delete old assignments
    $deleteQuery = "DELETE FROM job_assignments WHERE job_id = :job_id";
    $deleteStmt = $db->prepare($deleteQuery);
    $deleteStmt->bindParam(':job_id', $job_id);
    $deleteStmt->execute();
    
    // Insert new assignments
    $assignQuery = "INSERT INTO job_assignments (job_id, user_id, assigned_by) VALUES (:job_id, :user_id, :assigned_by)";
    $assignStmt = $db->prepare($assignQuery);
    
    foreach ($assigned_users as $user_id) {
        $assignStmt->bindParam(':job_id', $job_id);
        $assignStmt->bindParam(':user_id', $user_id);
        $assignStmt->bindParam(':assigned_by', $_SESSION['user_id']);
        $assignStmt->execute();
    }
    
    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, job_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, :job_id, 'edit_job', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindParam(':job_id', $job_id);
    $description = 'แก้ไขงาน: ' . $job_title;
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();
    
    $db->commit();
    
    setFlashMessage('success', 'แก้ไขงานสำเร็จ');
    redirect('jobs/view.php?id=' . $job_id);
    
} catch (PDOException $e) {
    $db->rollBack();
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/edit.php?id=' . $job_id);
}
