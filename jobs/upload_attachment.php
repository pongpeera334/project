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

if (!$job_id) {
    setFlashMessage('danger', 'ไม่พบงานที่ต้องการ');
    redirect('jobs/index.php');
}

// ตรวจสอบไฟล์
if (!isset($_FILES['attachment']) || $_FILES['attachment']['error'] !== UPLOAD_ERR_OK) {
    setFlashMessage('danger', 'กรุณาเลือกไฟล์ที่ต้องการอัปโหลด');
    redirect('jobs/view.php?id=' . $job_id);
}

$file = $_FILES['attachment'];
$file_name = $file['name'];
$file_size = $file['size'];
$file_tmp = $file['tmp_name'];
$file_type = $file['type'];

// ตรวจสอบขนาดไฟล์ (5MB)
if ($file_size > MAX_FILE_SIZE) {
    setFlashMessage('danger', 'ไฟล์มีขนาดใหญ่เกินกำหนด (สูงสุด 5MB)');
    redirect('jobs/view.php?id=' . $job_id);
}

// SECURITY: ตรวจสอบประเภทไฟล์ที่อนุญาต (Whitelist)
$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'zip', 'rar'];
$file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

if (!in_array($file_extension, $allowed_extensions)) {
    setFlashMessage('danger', 'ไม่อนุญาตให้อัปโหลดไฟล์ประเภทนี้');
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
            setFlashMessage('danger', 'คุณไม่มีสิทธิ์อัปโหลดไฟล์ในงานนี้');
            redirect('jobs/index.php');
        }
    }
    
    // สร้างโฟลเดอร์ uploads ถ้ายังไม่มี
    $upload_dir = UPLOAD_DIR . 'jobs/';
    if (!file_exists($upload_dir)) {
        mkdir($upload_dir, 0777, true);
    }
    
    // สร้างชื่อไฟล์ใหม่
    $file_extension = pathinfo($file_name, PATHINFO_EXTENSION);
    $new_file_name = 'job_' . $job_id . '_' . time() . '_' . uniqid() . '.' . $file_extension;
    $file_path = 'uploads/jobs/' . $new_file_name;
    $full_path = $upload_dir . $new_file_name;
    
    // อัปโหลดไฟล์
    if (move_uploaded_file($file_tmp, $full_path)) {
        // บันทึกข้อมูลลงฐานข้อมูล
        $query = "INSERT INTO attachments (job_id, file_name, file_path, file_type, file_size, uploaded_by) 
                  VALUES (:job_id, :file_name, :file_path, :file_type, :file_size, :uploaded_by)";
        
        $stmt = $db->prepare($query);
        $stmt->bindParam(':job_id', $job_id);
        $stmt->bindParam(':file_name', $file_name);
        $stmt->bindParam(':file_path', $file_path);
        $stmt->bindParam(':file_type', $file_type);
        $stmt->bindParam(':file_size', $file_size);
        $stmt->bindParam(':uploaded_by', $_SESSION['user_id']);
        $stmt->execute();
        
        // Log activity
        $logQuery = "INSERT INTO activity_logs (user_id, job_id, action_type, action_description, ip_address, user_agent) 
                     VALUES (:user_id, :job_id, 'upload_file', :description, :ip, :user_agent)";
        $logStmt = $db->prepare($logQuery);
        $logStmt->bindParam(':user_id', $_SESSION['user_id']);
        $logStmt->bindParam(':job_id', $job_id);
        $description = 'อัปโหลดไฟล์: ' . $file_name;
        $logStmt->bindParam(':description', $description);
        $ip = $_SERVER['REMOTE_ADDR'];
        $user_agent = $_SERVER['HTTP_USER_AGENT'];
        $logStmt->bindParam(':ip', $ip);
        $logStmt->bindParam(':user_agent', $user_agent);
        $logStmt->execute();
        
        setFlashMessage('success', 'อัปโหลดไฟล์สำเร็จ');
    } else {
        setFlashMessage('danger', 'ไม่สามารถอัปโหลดไฟล์ได้');
    }
    
    redirect('jobs/view.php?id=' . $job_id);
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/view.php?id=' . $job_id);
}
