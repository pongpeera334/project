<?php
/**
 * Appointment Controller
 * จัดการนัดหมาย
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/User.php';

class AppointmentController {
    private $appointmentModel;

    public function __construct() {
        $this->appointmentModel = new Appointment();
    }

    public function index() {
        $date = $_GET['date'] ?? date('Y-m-d');
        $status = $_GET['status'] ?? '';
        $doctorId = $_GET['doctor_id'] ?? null;
        $page = max(1, intval($_GET['p'] ?? 1));

        $appointments = $this->appointmentModel->getAll($date, $status, $doctorId, $page);

        $userModel = new User();
        $doctors = $userModel->getDoctors();

        $pageTitle = 'จัดการนัดหมาย';
        $currentPage = 'appointments';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/appointments/list.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function calendar() {
        $pageTitle = 'ปฏิทินนัดหมาย';
        $currentPage = 'appointments';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/appointments/calendar.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function add() {
        $userModel = new User();
        $doctors = $userModel->getDoctors();

        $db = Database::getInstance()->getConnection();
        $deptStmt = $db->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name_th");
        $departments = $deptStmt->fetchAll();

        $pageTitle = 'เพิ่มนัดหมาย';
        $currentPage = 'appointments';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/appointments/form.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=appointments');
            exit;
        }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            header('Location: index.php?page=appointments');
            exit;
        }

        $data = [
            'patient_id'       => $_POST['patient_id'],
            'doctor_id'        => $_POST['doctor_id'],
            'department_id'    => $_POST['department_id'],
            'appointment_date' => $_POST['appointment_date'],
            'appointment_time' => $_POST['appointment_time'],
            'type'             => $_POST['type'],
            'chief_complaint'  => $_POST['chief_complaint'] ?? '',
            'notes'            => $_POST['notes'] ?? null,
        ];

        $this->appointmentModel->create($data);
        $db = Database::getInstance()->getConnection();
        logActivity($db, $_SESSION['user_id'], 'create', 'appointments', 'เพิ่มนัดหมายใหม่');

        header('Location: index.php?page=appointments&msg=created');
        exit;
    }

    public function edit($id) {
        $appointment = $this->appointmentModel->findById($id);
        if (!$appointment) {
            header('Location: index.php?page=appointments');
            exit;
        }

        $userModel = new User();
        $doctors = $userModel->getDoctors();

        $db = Database::getInstance()->getConnection();
        $deptStmt = $db->query("SELECT * FROM departments WHERE status = 'active' ORDER BY name_th");
        $departments = $deptStmt->fetchAll();

        $pageTitle = 'แก้ไขนัดหมาย';
        $currentPage = 'appointments';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/appointments/form.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function updateStatus() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=appointments');
            exit;
        }

        $id = $_POST['appointment_id'] ?? null;
        $status = $_POST['status'] ?? '';

        if ($id && $status) {
            $this->appointmentModel->updateStatus($id, $status);
            $db = Database::getInstance()->getConnection();
            logActivity($db, $_SESSION['user_id'], 'update', 'appointments', "อัปเดตสถานะนัดหมาย #{$id} เป็น {$status}");
        }

        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'index.php?page=appointments'));
        exit;
    }
}
