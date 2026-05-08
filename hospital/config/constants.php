<?php
/**
 * Application Constants & Settings
 * ค่าคงที่และการตั้งค่าระบบ
 */

// Application settings
define('APP_NAME', 'ระบบบริหารโรงพยาบาล');
define('APP_NAME_EN', 'Hospital Administration Dashboard');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/hospital');

// Session settings
define('SESSION_TIMEOUT', 1800); // 30 minutes in seconds
define('SESSION_NAME', 'hospital_session');

// CSRF Token name
define('CSRF_TOKEN_NAME', 'csrf_token');

// Date/Time format
define('DATE_FORMAT_TH', 'd/m/Y');
define('TIME_FORMAT', 'H:i');
define('DATETIME_FORMAT', 'd/m/Y H:i');

// Pagination
define('ITEMS_PER_PAGE', 20);

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/../uploads/');
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['jpg', 'jpeg', 'png', 'gif', 'pdf', 'doc', 'docx']);

// Role definitions
define('ROLES', [
    'admin'      => 'ผู้ดูแลระบบ',
    'doctor'     => 'แพทย์',
    'nurse'      => 'พยาบาล',
    'staff'      => 'เจ้าหน้าที่',
    'pharmacist' => 'เภสัชกร'
]);

// Role permissions map
define('ROLE_PERMISSIONS', [
    'admin' => [
        'dashboard', 'patients', 'appointments', 'medical_records',
        'pharmacy', 'beds', 'billing', 'reports', 'settings', 'users'
    ],
    'doctor' => [
        'dashboard', 'patients', 'appointments', 'medical_records', 'pharmacy'
    ],
    'nurse' => [
        'dashboard', 'patients', 'appointments', 'beds'
    ],
    'pharmacist' => [
        'dashboard', 'pharmacy'
    ],
    'staff' => [
        'dashboard', 'appointments', 'billing'
    ]
]);

// Appointment statuses with Thai labels
define('APPOINTMENT_STATUSES', [
    'scheduled'   => 'นัดหมาย',
    'confirmed'   => 'ยืนยันแล้ว',
    'arrived'     => 'มาถึงแล้ว',
    'in_progress' => 'กำลังตรวจ',
    'completed'   => 'เสร็จสิ้น',
    'cancelled'   => 'ยกเลิก',
    'no_show'     => 'ไม่มา'
]);

// Payment statuses
define('PAYMENT_STATUSES', [
    'unpaid'  => 'ยังไม่ชำระ',
    'partial' => 'ชำระบางส่วน',
    'paid'    => 'ชำระแล้ว',
    'overdue' => 'เกินกำหนด'
]);

// Bed statuses
define('BED_STATUSES', [
    'available'   => 'ว่าง',
    'occupied'    => 'มีผู้ป่วย',
    'maintenance' => 'ซ่อมบำรุง',
    'reserved'    => 'จองแล้ว'
]);

// Thai months
define('THAI_MONTHS', [
    1  => 'มกราคม',
    2  => 'กุมภาพันธ์',
    3  => 'มีนาคม',
    4  => 'เมษายน',
    5  => 'พฤษภาคม',
    6  => 'มิถุนายน',
    7  => 'กรกฎาคม',
    8  => 'สิงหาคม',
    9  => 'กันยายน',
    10 => 'ตุลาคม',
    11 => 'พฤศจิกายน',
    12 => 'ธันวาคม'
]);

// Thai short months
define('THAI_MONTHS_SHORT', [
    1  => 'ม.ค.',
    2  => 'ก.พ.',
    3  => 'มี.ค.',
    4  => 'เม.ย.',
    5  => 'พ.ค.',
    6  => 'มิ.ย.',
    7  => 'ก.ค.',
    8  => 'ส.ค.',
    9  => 'ก.ย.',
    10 => 'ต.ค.',
    11 => 'พ.ย.',
    12 => 'ธ.ค.'
]);

/**
 * Convert date to Thai format
 */
function toThaiDate($date, $format = 'long') {
    if (empty($date)) return '-';
    $timestamp = strtotime($date);
    $day = date('j', $timestamp);
    $month = (int)date('n', $timestamp);
    $year = date('Y', $timestamp) + 543; // Buddhist Era

    if ($format === 'short') {
        return "$day " . THAI_MONTHS_SHORT[$month] . " $year";
    }
    return "$day " . THAI_MONTHS[$month] . " $year";
}

/**
 * Format Thai Baht currency
 */
function formatBaht($amount) {
    if ($amount == intval($amount)) {
        return number_format($amount, 0) . ' บาท';
    }
    return number_format($amount, 2) . ' บาท';
}

/**
 * Generate CSRF token
 */
function generateCSRFToken() {
    if (empty($_SESSION[CSRF_TOKEN_NAME])) {
        $_SESSION[CSRF_TOKEN_NAME] = bin2hex(random_bytes(32));
    }
    return $_SESSION[CSRF_TOKEN_NAME];
}

/**
 * Verify CSRF token
 */
function verifyCSRFToken($token) {
    return isset($_SESSION[CSRF_TOKEN_NAME]) && hash_equals($_SESSION[CSRF_TOKEN_NAME], $token);
}

/**
 * Check if user has permission for a module
 */
function hasPermission($role, $module) {
    $permissions = ROLE_PERMISSIONS;
    return isset($permissions[$role]) && in_array($module, $permissions[$role]);
}

/**
 * Sanitize output to prevent XSS
 */
function e($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

/**
 * Log user activity
 */
function logActivity($db, $userId, $action, $module, $description = '') {
    $stmt = $db->prepare("INSERT INTO activity_logs (user_id, action, module, description, ip_address) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, $action, $module, $description, $_SERVER['REMOTE_ADDR'] ?? '']);
}
