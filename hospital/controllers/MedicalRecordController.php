<?php
/**
 * MedicalRecord Controller
 * จัดการเวชระเบียน
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/MedicalRecord.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Medicine.php';

class MedicalRecordController {
    private $recordModel;

    public function __construct() {
        $this->recordModel = new MedicalRecord();
    }

    public function index() {
        $records = $this->recordModel->getAll();
        $pageTitle = 'เวชระเบียน';
        $currentPage = 'medical_records';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/medical_records/list.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function add() {
        $userModel = new User();
        $doctors = $userModel->getDoctors();
        $medicineModel = new Medicine();

        $patientId = $_GET['patient_id'] ?? null;
        $patient = null;
        if ($patientId) {
            $patientModel = new Patient();
            $patient = $patientModel->findById($patientId);
        }

        $pageTitle = 'เพิ่มเวชระเบียน';
        $currentPage = 'medical_records';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/medical_records/form.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function save() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=medical_records');
            exit;
        }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            header('Location: index.php?page=medical_records');
            exit;
        }

        $data = [
            'patient_id'     => $_POST['patient_id'],
            'doctor_id'      => $_POST['doctor_id'] ?? $_SESSION['user_id'],
            'appointment_id' => $_POST['appointment_id'] ?? null,
            'visit_date'     => $_POST['visit_date'] ?? date('Y-m-d'),
            'diagnosis_code' => $_POST['diagnosis_code'] ?? null,
            'diagnosis_text' => $_POST['diagnosis_text'] ?? null,
            'symptoms'       => $_POST['symptoms'] ?? null,
            'physical_exam'  => $_POST['physical_exam'] ?? null,
            'treatment_plan' => $_POST['treatment_plan'] ?? null,
            'notes'          => $_POST['notes'] ?? null,
        ];

        $recordId = $this->recordModel->create($data);

        // Create prescription if medicines were added
        if (!empty($_POST['medicines']) && is_array($_POST['medicines'])) {
            $db = Database::getInstance()->getConnection();
            $prescStmt = $db->prepare("INSERT INTO prescriptions (record_id, patient_id, doctor_id, prescribed_date, status, total_cost) VALUES (?, ?, ?, CURDATE(), 'pending', 0)");
            $prescStmt->execute([$recordId, $data['patient_id'], $data['doctor_id']]);
            $prescId = $db->lastInsertId();

            $totalCost = 0;
            $itemStmt = $db->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, quantity, dosage, frequency, duration_days, unit_price) VALUES (?, ?, ?, ?, ?, ?, ?)");

            foreach ($_POST['medicines'] as $med) {
                if (empty($med['medicine_id'])) continue;
                $medicineModel = new Medicine();
                $medicine = $medicineModel->findById($med['medicine_id']);
                $unitPrice = $medicine['unit_price'] ?? 0;
                $qty = intval($med['quantity'] ?? 1);
                $itemStmt->execute([
                    $prescId, $med['medicine_id'], $qty,
                    $med['dosage'] ?? '', $med['frequency'] ?? '',
                    $med['duration_days'] ?? 0, $unitPrice
                ]);
                $totalCost += $unitPrice * $qty;
            }

            $db->prepare("UPDATE prescriptions SET total_cost = ? WHERE id = ?")->execute([$totalCost, $prescId]);
        }

        $db = Database::getInstance()->getConnection();
        logActivity($db, $_SESSION['user_id'], 'create', 'medical_records', "เพิ่มเวชระเบียนสำหรับผู้ป่วย #{$data['patient_id']}");

        header('Location: index.php?page=medical_records&action=view&id=' . $recordId . '&msg=created');
        exit;
    }

    public function view($id) {
        $record = $this->recordModel->findById($id);
        if (!$record) {
            header('Location: index.php?page=medical_records');
            exit;
        }

        // Get prescription items if exists
        $db = Database::getInstance()->getConnection();
        $prescStmt = $db->prepare("
            SELECT pr.*, pi.*, m.name as medicine_name, m.unit
            FROM prescriptions pr
            JOIN prescription_items pi ON pi.prescription_id = pr.id
            JOIN medicines m ON pi.medicine_id = m.id
            WHERE pr.record_id = ?
        ");
        $prescStmt->execute([$id]);
        $prescriptionItems = $prescStmt->fetchAll();

        $pageTitle = 'รายละเอียดเวชระเบียน';
        $currentPage = 'medical_records';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/medical_records/view.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function patientHistory($patientId) {
        $patientModel = new Patient();
        $patient = $patientModel->findById($patientId);
        if (!$patient) {
            header('Location: index.php?page=patients');
            exit;
        }

        $records = $this->recordModel->getPatientHistory($patientId);
        $pageTitle = 'ประวัติการรักษา - ' . $patient['first_name'] . ' ' . $patient['last_name'];
        $currentPage = 'medical_records';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/medical_records/history.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }
}
