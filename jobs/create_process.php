<?php
require_once '../config/config.php';

if (!isAdmin()) {
    setFlashMessage('danger', 'คุณไม่มีสิทธิ์ทำรายการนี้');
    redirect('jobs/index.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('jobs/create.php');
}

// ตรวจสอบ CSRF Token
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('jobs/create.php');
}

$job_title = trim($_POST['job_title'] ?? '');
$job_description = trim($_POST['job_description'] ?? '');
$category_id = $_POST['category_id'] ?? null;
$dept_id = $_POST['dept_id'] ?? null;
$priority = $_POST['priority'] ?? 'normal';
$status = $_POST['status'] ?? 'pending';
$start_date = $_POST['start_date'] ?? null;
$end_date = $_POST['end_date'] ?? null;
$assigned_users = $_POST['assigned_users'] ?? [];

// Validation
if (empty($job_title)) {
    setFlashMessage('danger', 'กรุณากรอกชื่องาน');
    redirect('jobs/create.php');
}

if (empty($assigned_users)) {
    setFlashMessage('danger', 'กรุณาเลือกผู้รับผิดชอบอย่างน้อย 1 คน');
    redirect('jobs/create.php');
}

try {

    $database = new Database();
    $db = $database->getConnection();

    // เริ่ม Transaction
    $db->beginTransaction();

    // Insert job
    $query = "INSERT INTO jobs (job_title, job_description, category_id, dept_id, priority, status, start_date, end_date, created_by) 
              VALUES (:job_title, :job_description, :category_id, :dept_id, :priority, :status, :start_date, :end_date, :created_by)";

    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_title', $job_title);
    $stmt->bindParam(':job_description', $job_description);
    $stmt->bindParam(':category_id', $category_id);
    $stmt->bindParam(':dept_id', $dept_id);
    $stmt->bindParam(':priority', $priority);
    $stmt->bindParam(':status', $status);
    $stmt->bindParam(':start_date', $start_date);
    $stmt->bindParam(':end_date', $end_date);
    $stmt->bindParam(':created_by', $_SESSION['user_id']);
    $stmt->execute();

    $job_id = $db->lastInsertId();

    // Insert job assignments
    $assignQuery = "INSERT INTO job_assignments (job_id, user_id, assigned_by) VALUES (:job_id, :user_id, :assigned_by)";
    $assignStmt = $db->prepare($assignQuery);

    foreach ($assigned_users as $user_id) {
        $assignStmt->bindParam(':job_id', $job_id);
        $assignStmt->bindParam(':user_id', $user_id);
        $assignStmt->bindParam(':assigned_by', $_SESSION['user_id']);
        $assignStmt->execute();

        // Create notification for assigned user
        $notifQuery = "INSERT INTO notifications (user_id, job_id, notification_type, notification_title, notification_message) 
                       VALUES (:user_id, :job_id, 'new_job', :title, :message)";
        $notifStmt = $db->prepare($notifQuery);
        $notifStmt->bindParam(':user_id', $user_id);
        $notifStmt->bindParam(':job_id', $job_id);
        $notifTitle = 'มีงานใหม่มอบหมายให้คุณ';
        $notifMessage = 'งาน: ' . $job_title;
        $notifStmt->bindParam(':title', $notifTitle);
        $notifStmt->bindParam(':message', $notifMessage);
        $notifStmt->execute();
    }

    // Log activity
    $logQuery = "INSERT INTO activity_logs (user_id, job_id, action_type, action_description, ip_address, user_agent) 
                 VALUES (:user_id, :job_id, 'create_job', :description, :ip, :user_agent)";
    $logStmt = $db->prepare($logQuery);
    $logStmt->bindParam(':user_id', $_SESSION['user_id']);
    $logStmt->bindParam(':job_id', $job_id);
    $description = 'สร้างงาน: ' . $job_title;
    $logStmt->bindParam(':description', $description);
    $ip = $_SERVER['REMOTE_ADDR'];
    $user_agent = $_SERVER['HTTP_USER_AGENT'];
    $logStmt->bindParam(':ip', $ip);
    $logStmt->bindParam(':user_agent', $user_agent);
    $logStmt->execute();

    // Commit transaction
    $db->commit();

    //--------------------------------------- talagram notify -----------------------------------------------

    // 1) ตั้งค่า Bot
$TELEGRAM_BOT_TOKEN = '8437468745:AAEXp3bkUO5OdFCSdctJ-fydJjbq3evTH7I';
$CHAT_ID_BROADCAST  = '7891453649';

// 2) ฟังก์ชันส่งข้อความ Telegram
function telegram_send($botToken, $chatId, $text, $parseMode = 'HTML')
{
    if (!$botToken || !$chatId || !$text) return false;

    $url = 'https://api.telegram.org/bot' . $botToken . '/sendMessage';
    $payload = [
        'chat_id' => $chatId,
        'text' => $text,
        'parse_mode' => $parseMode,
        'disable_web_page_preview' => false, // ✅ ให้แสดง preview link
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json; charset=utf-8'],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE),
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    return $resp;
}

// 3) สร้างลิงก์งานแบบอัตโนมัติ (เปลี่ยนเองตาม domain/server จริง)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$link = "{$protocol}://{$host}/compt/jobs/view.php?id={$job_id}";
$link = "<a href=\"{$link}\">{$link}</a>"; // 🔗 ลิงก์คลิกได้จริง

// 4) สร้างข้อความแจ้งเตือน
$creatorName = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'ผู้ใช้ระบบ');

$msg = "🔔 <b>สร้างงานใหม่</b>\n"
    . "🗂️ หัวข้อ: <b>" . htmlspecialchars($job_title) . "</b>\n"
    . "👤 ผู้สร้าง: {$creatorName}\n"
    . "🏷️ ความสำคัญ: {$priority} • สถานะ: {$status}\n"
    . "🗓️ เริ่ม: {$start_date} • สิ้นสุด: {$end_date}\n"
    . "🔗 ลิงค์ดูงาน:{$link}"; // ✅ ลิงก์คลิกได้จริง

// 5) ส่งข้อความ Telegram
telegram_send($TELEGRAM_BOT_TOKEN, $CHAT_ID_BROADCAST, $msg);


    //--------------------------------------- end talagram notify -------------------------------------------

    setFlashMessage('success', 'สร้างงานสำเร็จ');
    redirect('jobs/view.php?id=' . $job_id);
} catch (PDOException $e) {
    $db->rollBack();
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('jobs/create.php');
}
