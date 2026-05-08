<?php
/**
 * Front Controller & Router
 * จุดเข้าหลักของระบบ - จัดการเส้นทาง URL
 */

// Start session
session_name('hospital_session');
session_start();

// Load configuration
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/constants.php';

// Auto-logout after 30 min inactivity
if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
    session_unset();
    session_destroy();
    header('Location: index.php?page=login&timeout=1');
    exit;
}
$_SESSION['last_activity'] = time();

// Get the requested page
$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? 'index';
$id = $_GET['id'] ?? null;

// Pages that don't require authentication
$publicPages = ['login'];

// Check authentication
if (!in_array($page, $publicPages) && !isset($_SESSION['user_id'])) {
    header('Location: index.php?page=login');
    exit;
}

// Route to appropriate controller
switch ($page) {
    case 'login':
        require_once __DIR__ . '/controllers/AuthController.php';
        $controller = new AuthController();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $controller->login();
        } elseif ($action === 'logout') {
            $controller->logout();
        } else {
            $controller->showLogin();
        }
        break;

    case 'dashboard':
        require_once __DIR__ . '/controllers/DashboardController.php';
        $controller = new DashboardController();
        $controller->index();
        break;

    case 'patients':
        require_once __DIR__ . '/controllers/PatientController.php';
        $controller = new PatientController();
        switch ($action) {
            case 'view':    $controller->view($id); break;
            case 'add':     $controller->add(); break;
            case 'edit':    $controller->edit($id); break;
            case 'save':    $controller->save(); break;
            case 'delete':  $controller->delete($id); break;
            default:        $controller->index(); break;
        }
        break;

    case 'appointments':
        require_once __DIR__ . '/controllers/AppointmentController.php';
        $controller = new AppointmentController();
        switch ($action) {
            case 'calendar': $controller->calendar(); break;
            case 'add':      $controller->add(); break;
            case 'save':     $controller->save(); break;
            case 'edit':     $controller->edit($id); break;
            case 'status':   $controller->updateStatus(); break;
            default:         $controller->index(); break;
        }
        break;

    case 'medical_records':
        require_once __DIR__ . '/controllers/MedicalRecordController.php';
        $controller = new MedicalRecordController();
        switch ($action) {
            case 'add':     $controller->add(); break;
            case 'save':    $controller->save(); break;
            case 'view':    $controller->view($id); break;
            case 'patient': $controller->patientHistory($id); break;
            default:        $controller->index(); break;
        }
        break;

    case 'pharmacy':
        require_once __DIR__ . '/controllers/PharmacyController.php';
        $controller = new PharmacyController();
        switch ($action) {
            case 'dispense':  $controller->dispense($id); break;
            case 'inventory': $controller->inventory(); break;
            case 'medicine':  $controller->medicineDetail($id); break;
            case 'save_medicine': $controller->saveMedicine(); break;
            default:          $controller->index(); break;
        }
        break;

    case 'beds':
        require_once __DIR__ . '/controllers/BedController.php';
        $controller = new BedController();
        switch ($action) {
            case 'admit':     $controller->admit(); break;
            case 'discharge': $controller->discharge($id); break;
            case 'transfer':  $controller->transfer($id); break;
            default:          $controller->index(); break;
        }
        break;

    case 'billing':
        require_once __DIR__ . '/controllers/BillingController.php';
        $controller = new BillingController();
        switch ($action) {
            case 'view':    $controller->view($id); break;
            case 'create':  $controller->create(); break;
            case 'pay':     $controller->pay($id); break;
            case 'receipt': $controller->receipt($id); break;
            default:        $controller->index(); break;
        }
        break;

    case 'reports':
        require_once __DIR__ . '/controllers/ReportController.php';
        $controller = new ReportController();
        switch ($action) {
            case 'patients':  $controller->patients(); break;
            case 'revenue':   $controller->revenue(); break;
            case 'beds':      $controller->beds(); break;
            default:          $controller->index(); break;
        }
        break;

    default:
        // 404 page
        http_response_code(404);
        echo '<h1>404 - ไม่พบหน้าที่ต้องการ</h1>';
        break;
}
