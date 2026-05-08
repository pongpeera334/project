<?php
/**
 * Bed Controller
 * จัดการเตียงผู้ป่วย
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Bed.php';
require_once __DIR__ . '/../models/Patient.php';

class BedController {
    private $bedModel;

    public function __construct() {
        $this->bedModel = new Bed();
    }

    public function index() {
        $beds = $this->bedModel->getAllWithWards();
        $wards = $this->bedModel->getWards();
        $stats = $this->bedModel->getStats();

        // Group beds by ward
        $bedsByWard = [];
        foreach ($beds as $bed) {
            $bedsByWard[$bed['ward_name']][] = $bed;
        }

        $pageTitle = 'จัดการเตียง';
        $currentPage = 'beds';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/beds/index.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function admit() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=beds');
                exit;
            }

            $bedId = $_POST['bed_id'];
            $patientId = $_POST['patient_id'];

            $this->bedModel->admit($bedId, $patientId);

            $db = Database::getInstance()->getConnection();
            logActivity($db, $_SESSION['user_id'], 'admit', 'beds', "รับผู้ป่วย #{$patientId} เข้าเตียง #{$bedId}");

            // Update ward occupancy
            $bed = $this->bedModel->findById($bedId);
            $db->prepare("UPDATE wards SET current_occupancy = current_occupancy + 1 WHERE id = ?")->execute([$bed['ward_id']]);

            header('Location: index.php?page=beds&msg=admitted');
            exit;
        }

        $availableBeds = $this->bedModel->getAvailable();
        $patientModel = new Patient();

        $pageTitle = 'รับผู้ป่วยเข้าเตียง';
        $currentPage = 'beds';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/beds/admit.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function discharge($id) {
        $bed = $this->bedModel->findById($id);
        if (!$bed || $bed['status'] !== 'occupied') {
            header('Location: index.php?page=beds');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=beds');
                exit;
            }

            $wardId = $bed['ward_id'];
            $this->bedModel->discharge($id);

            $db = Database::getInstance()->getConnection();
            $db->prepare("UPDATE wards SET current_occupancy = GREATEST(current_occupancy - 1, 0) WHERE id = ?")->execute([$wardId]);
            logActivity($db, $_SESSION['user_id'], 'discharge', 'beds', "จำหน่ายผู้ป่วยออกจากเตียง #{$id}");

            header('Location: index.php?page=beds&msg=discharged');
            exit;
        }

        $pageTitle = 'จำหน่ายผู้ป่วย';
        $currentPage = 'beds';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/beds/discharge.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function transfer($id) {
        $bed = $this->bedModel->findById($id);
        if (!$bed || $bed['status'] !== 'occupied') {
            header('Location: index.php?page=beds');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=beds');
                exit;
            }

            $toBedId = $_POST['to_bed_id'];
            try {
                $this->bedModel->transfer($id, $toBedId);
                $db = Database::getInstance()->getConnection();
                logActivity($db, $_SESSION['user_id'], 'transfer', 'beds', "ย้ายผู้ป่วยจากเตียง #{$id} ไปเตียง #{$toBedId}");
                header('Location: index.php?page=beds&msg=transferred');
            } catch (\Exception $e) {
                header('Location: index.php?page=beds&error=' . urlencode($e->getMessage()));
            }
            exit;
        }

        $availableBeds = $this->bedModel->getAvailable();
        $pageTitle = 'ย้ายเตียง';
        $currentPage = 'beds';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/beds/transfer.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }
}
