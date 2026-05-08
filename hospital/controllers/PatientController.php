<?php
/**
 * Patient Controller
 * จัดการข้อมูลผู้ป่วย
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Appointment.php';

class PatientController {
    private $patientModel;

    public function __construct() {
        $this->patientModel = new Patient();
    }

    public function index() {
        $search = $_GET['search'] ?? '';
        $status = $_GET['status'] ?? '';
        $page = max(1, intval($_GET['p'] ?? 1));

        $result = $this->patientModel->getAll($search, $status, $page);
        $patients = $result['data'];
        $totalPages = $result['pages'];
        $total = $result['total'];

        $pageTitle = 'จัดการผู้ป่วย';
        $currentPage = 'patients';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/patients/list.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function view($id) {
        $patient = $this->patientModel->findById($id);
        if (!$patient) {
            header('Location: index.php?page=patients');
            exit;
        }

        $visitHistory = $this->patientModel->getVisitHistory($id);

        $pageTitle = 'ข้อมูลผู้ป่วย - ' . $patient['first_name'] . ' ' . $patient['last_name'];
        $currentPage = 'patients';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/patients/view.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function add() {
        $patient = null;
        $hn = $this->patientModel->generateHN();
        $pageTitle = 'เพิ่มผู้ป่วยใหม่';
        $currentPage = 'patients';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/patients/form.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function edit($id) {
        $patient = $this->patientModel->findById($id);
        if (!$patient) {
            header('Location: index.php?page=patients');
            exit;
        }

        $hn = $patient['hn'];
        $pageTitle = 'แก้ไขข้อมูลผู้ป่วย';
        $currentPage = 'patients';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/patients/form.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=patients');
            exit;
        }

        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            header('Location: index.php?page=patients');
            exit;
        }

        $data = [
            'hn'                => $_POST['hn'] ?? '',
            'prefix'            => $_POST['prefix'] ?? '',
            'first_name'        => trim($_POST['first_name'] ?? ''),
            'last_name'         => trim($_POST['last_name'] ?? ''),
            'id_card'           => $_POST['id_card'] ?? null,
            'dob'               => $_POST['dob'] ?? null,
            'gender'            => $_POST['gender'] ?? null,
            'blood_type'        => $_POST['blood_type'] ?? 'unknown',
            'phone'             => $_POST['phone'] ?? '',
            'address'           => $_POST['address'] ?? '',
            'emergency_contact' => $_POST['emergency_contact'] ?? '',
            'emergency_phone'   => $_POST['emergency_phone'] ?? '',
            'allergy'           => $_POST['allergy'] ?? null,
        ];

        $id = $_POST['patient_id'] ?? null;
        $db = Database::getInstance()->getConnection();

        if ($id) {
            $this->patientModel->update($id, $data);
            logActivity($db, $_SESSION['user_id'], 'update', 'patients', "แก้ไขข้อมูลผู้ป่วย HN: {$data['hn']}");
            header('Location: index.php?page=patients&action=view&id=' . $id . '&msg=updated');
        } else {
            $newId = $this->patientModel->create($data);
            logActivity($db, $_SESSION['user_id'], 'create', 'patients', "เพิ่มผู้ป่วยใหม่ HN: {$data['hn']}");
            header('Location: index.php?page=patients&action=view&id=' . $newId . '&msg=created');
        }
        exit;
    }

    public function delete($id) {
        // Soft delete - not implemented for safety
        header('Location: index.php?page=patients');
        exit;
    }
}
