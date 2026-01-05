<?php
require_once '../config/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('forgot_password.php');
}

// ตรวจสอบ CSRF Token
if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
    setFlashMessage('danger', 'Invalid request.');
    redirect('forgot_password.php');
}

$username_email = trim($_POST['username_email'] ?? '');

if (empty($username_email)) {
    setFlashMessage('danger', 'กรุณากรอกชื่อผู้ใช้งานหรืออีเมล');
    redirect('forgot_password.php');
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    // ค้นหาผู้ใช้งาน
    $query = "SELECT user_id, username, email, full_name 
              FROM users 
              WHERE (username = :username OR email = :email) AND is_active = 1 
              LIMIT 1";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $username_email);
    $stmt->bindParam(':email', $username_email);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch();
        
        // สร้าง Reset Token
        $reset_token = bin2hex(random_bytes(32));
        $reset_token_expire = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // บันทึก Token ลงฐานข้อมูล
        $updateQuery = "UPDATE users 
                        SET reset_token = :token, reset_token_expire = :expire 
                        WHERE user_id = :user_id";
        $updateStmt = $db->prepare($updateQuery);
        $updateStmt->bindParam(':token', $reset_token);
        $updateStmt->bindParam(':expire', $reset_token_expire);
        $updateStmt->bindParam(':user_id', $user['user_id']);
        $updateStmt->execute();
        
        /*
         * SECURITY PATCH: The original code redirected directly to the reset form, 
         * which is a critical account takeover vulnerability.
         * The code below is the correct flow.
         *
         * In a real system, you MUST send an email to the user with the reset link.
         * The link should look like this:
         * $reset_link = SITE_URL . '/auth/reset_password_form.php?token=' . $reset_token;
         *
         * Example email sending logic (requires a library like PHPMailer):
         * 
         * $mail = new PHPMailer(true);
         * try {
         *     $mail->isSMTP();
         *     // ... configure SMTP settings ...
         *     $mail->setFrom('no-reply@yourdomain.com', 'Compt System');
         *     $mail->addAddress($user['email'], $user['full_name']);
         *     $mail->isHTML(true);
         *     $mail->Subject = 'Password Reset Request';
         *     $mail->Body    = 'Please click the following link to reset your password: <a href="' . $reset_link . '">' . $reset_link . '</a>';
         *     $mail->send();
         * } catch (Exception $e) {
         *     // Handle mail sending error
         * }
         */

        // For security, always show a generic success message to prevent user enumeration.
        setFlashMessage('info', 'หากข้อมูลถูกต้อง คุณจะได้รับอีเมลสำหรับรีเซ็ตรหัสผ่าน');
        redirect('forgot_password.php');
    } else {
        // ไม่พบผู้ใช้งาน แต่ไม่บอกเพื่อความปลอดภัย
        setFlashMessage('info', 'หากข้อมูลถูกต้อง คุณจะได้รับอีเมลสำหรับรีเซ็ตรหัสผ่าน');
        redirect('forgot_password.php');
    }
    
} catch (PDOException $e) {
    setFlashMessage('danger', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
    redirect('forgot_password.php');
}
