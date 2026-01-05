<?php
/**
 * System Configuration
 * ไฟล์การตั้งค่าระบบ
 */

// เริ่ม Session
// Secure Session Configuration
ini_set('session.cookie_httponly', 1);
ini_set('session.use_strict_mode', 1);
ini_set('session.cookie_samesite', 'Lax');

// Set secure cookie if on HTTPS
if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
    ini_set('session.cookie_secure', 1);
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Enforce HTTPS
$is_localhost = in_array($_SERVER['REMOTE_ADDR'], ['127.0.0.1', '::1']);
if (!$is_localhost && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] !== 'on')) {
    $redirect_url = 'https://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'];
    header('Location: ' . $redirect_url);
    exit();
}

// กำหนด Timezone
date_default_timezone_set('Asia/Bangkok');

// กำหนดค่าคงที่
define('SITE_URL', 'http://localhost/compt');
define('SITE_NAME', 'ระบบสารสนเทศศูนย์คอมพิวเตอร์');
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5242880); // 5MB

// รวมไฟล์ Database
require_once __DIR__ . '/database.php';

/**
 * ฟังก์ชันตรวจสอบการเข้าสู่ระบบ
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * ฟังก์ชันตรวจสอบสิทธิ์ Admin
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * ฟังก์ชัน Redirect
 */
function redirect($url) {
    header("Location: " . SITE_URL . "/" . $url);
    exit();
}

/**
 * ฟังก์ชันแสดงข้อความแจ้งเตือน
 */
function setFlashMessage($type, $message) {
    $_SESSION['flash_type'] = $type;
    $_SESSION['flash_message'] = $message;
}

/**
 * ฟังก์ชันดึงข้อความแจ้งเตือน
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $type = $_SESSION['flash_type'] ?? 'info';
        $message = $_SESSION['flash_message'];
        unset($_SESSION['flash_type']);
        unset($_SESSION['flash_message']);
        return ['type' => $type, 'message' => $message];
    }
    return null;
}

/**
 * ฟังก์ชันป้องกัน XSS
 */
function clean($data) {
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

/**
 * ฟังก์ชันแปลงวันที่เป็นภาษาไทย
 */
function thaiDate($date, $format = 'full') {
    if (empty($date) || $date == '0000-00-00' || $date == '0000-00-00 00:00:00') {
        return '-';
    }
    
    $timestamp = strtotime($date);
    $thaiMonths = [
        1 => 'ม.ค.', 2 => 'ก.พ.', 3 => 'มี.ค.', 4 => 'เม.ย.',
        5 => 'พ.ค.', 6 => 'มิ.ย.', 7 => 'ก.ค.', 8 => 'ส.ค.',
        9 => 'ก.ย.', 10 => 'ต.ค.', 11 => 'พ.ย.', 12 => 'ธ.ค.'
    ];
    
    $day = date('j', $timestamp);
    $month = $thaiMonths[date('n', $timestamp)];
    $year = date('Y', $timestamp) + 543;
    
    if ($format == 'full') {
        $time = date('H:i', $timestamp);
        return "$day $month $year เวลา $time น.";
    } else {
        return "$day $month $year";
    }
}

/**
 * ฟังก์ชันคำนวณจำนวนวันที่เหลือ
 */
function daysRemaining($endDate) {
    $today = new DateTime();
    $end = new DateTime($endDate);
    $diff = $today->diff($end);
    
    if ($end < $today) {
        return -$diff->days; // เลขติดลบ = เกินกำหนด
    }
    return $diff->days;
}

/**
 * ฟังก์ชันแปลงสถานะเป็นภาษาไทย
 */
function getStatusText($status) {
    $statuses = [
        'pending' => 'รอดำเนินการ',
        'in_progress' => 'กำลังดำเนินการ',
        'completed' => 'เสร็จสิ้น',
        'cancelled' => 'ยกเลิก'
    ];
    return $statuses[$status] ?? $status;
}

/**
 * ฟังก์ชันแปลงความสำคัญเป็นภาษาไทย
 */
function getPriorityText($priority) {
    $priorities = [
        'urgent' => 'ด่วน',
        'normal' => 'ปกติ',
        'low' => 'รอคิว'
    ];
    return $priorities[$priority] ?? $priority;
}

/**
 * ฟังก์ชันแปลงสถานะเป็นสี Bootstrap
 */
function getStatusColor($status) {
    $colors = [
        'pending' => 'warning',
        'in_progress' => 'info',
        'completed' => 'success',
        'cancelled' => 'secondary'
    ];
    return $colors[$status] ?? 'secondary';
}

/**
 * ฟังก์ชันแปลงความสำคัญเป็นสี Bootstrap
 */
function getPriorityColor($priority) {
    $colors = [
        'urgent' => 'danger',
        'normal' => 'primary',
        'low' => 'secondary'
    ];
    return $colors[$priority] ?? 'secondary';
}

/**
 * ฟังก์ชันสร้าง Token สำหรับ CSRF Protection
 */
function generateCSRFToken() {
    if (!isset($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * ฟังก์ชันตรวจสอบ CSRF Token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
