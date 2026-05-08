<?php
/**
 * Auth Controller
 * จัดการการเข้าสู่ระบบและออกจากระบบ
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/User.php';

class AuthController {
    private $userModel;

    public function __construct() {
        $this->userModel = new User();
    }

    /**
     * Show login page
     */
    public function showLogin() {
        $error = '';
        $timeout = $_GET['timeout'] ?? 0;
        if ($timeout) {
            $error = 'เซสชันหมดอายุ กรุณาเข้าสู่ระบบใหม่';
        }
        require_once __DIR__ . '/../views/auth/login.php';
    }

    /**
     * Process login
     */
    public function login() {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';

        // Verify CSRF
        if (!verifyCSRFToken($csrfToken)) {
            $error = 'คำขอไม่ถูกต้อง กรุณาลองใหม่';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        if (empty($username) || empty($password)) {
            $error = 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน';
            require_once __DIR__ . '/../views/auth/login.php';
            return;
        }

        $user = $this->userModel->findByUsername($username);

        if ($user && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['department_id'] = $user['department_id'];
            $_SESSION['department_name'] = $user['department_name'];
            $_SESSION['avatar'] = $user['avatar'];
            $_SESSION['last_activity'] = time();

            // Update last login
            $this->userModel->updateLastLogin($user['id']);

            // Log activity
            $db = Database::getInstance()->getConnection();
            logActivity($db, $user['id'], 'login', 'auth', 'เข้าสู่ระบบสำเร็จ');

            // Regenerate session ID for security
            session_regenerate_id(true);

            header('Location: index.php?page=dashboard');
            exit;
        } else {
            $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
            require_once __DIR__ . '/../views/auth/login.php';
        }
    }

    /**
     * Logout
     */
    public function logout() {
        if (isset($_SESSION['user_id'])) {
            $db = Database::getInstance()->getConnection();
            logActivity($db, $_SESSION['user_id'], 'logout', 'auth', 'ออกจากระบบ');
        }

        session_unset();
        session_destroy();
        header('Location: index.php?page=login');
        exit;
    }
}
