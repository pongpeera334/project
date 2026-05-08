<?php
/**
 * Pharmacy Controller
 * จัดการเภสัชกรรม
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Medicine.php';

class PharmacyController {
    private $medicineModel;

    public function __construct() {
        $this->medicineModel = new Medicine();
    }

    public function index() {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT pr.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
            u.full_name as doctor_name
            FROM prescriptions pr
            JOIN patients p ON pr.patient_id = p.id
            JOIN users u ON pr.doctor_id = u.id
            WHERE pr.status = 'pending'
            ORDER BY pr.prescribed_date DESC
        ");
        $pendingPrescriptions = $stmt->fetchAll();

        $pageTitle = 'เภสัชกรรม';
        $currentPage = 'pharmacy';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/pharmacy/list.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function dispense($id) {
        $db = Database::getInstance()->getConnection();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=pharmacy');
                exit;
            }

            $db->beginTransaction();
            try {
                $items = $db->prepare("SELECT pi.*, m.stock_quantity FROM prescription_items pi JOIN medicines m ON pi.medicine_id = m.id WHERE pi.prescription_id = ?");
                $items->execute([$id]);
                $prescItems = $items->fetchAll();

                foreach ($prescItems as $item) {
                    if ($item['stock_quantity'] < $item['quantity']) {
                        throw new \Exception("ยา {$item['medicine_id']} มีไม่เพียงพอ");
                    }
                    $this->medicineModel->updateStock($item['medicine_id'], $item['quantity'], 'out');

                    $txStmt = $db->prepare("INSERT INTO inventory_transactions (medicine_id, type, quantity, reference_id, reference_type, performed_by, transaction_date) VALUES (?, 'out', ?, ?, 'prescription', ?, NOW())");
                    $txStmt->execute([$item['medicine_id'], $item['quantity'], $id, $_SESSION['user_id']]);
                }

                $db->prepare("UPDATE prescriptions SET status = 'dispensed' WHERE id = ?")->execute([$id]);
                $db->commit();

                logActivity($db, $_SESSION['user_id'], 'dispense', 'pharmacy', "จ่ายยาใบสั่งยา #{$id}");
                header('Location: index.php?page=pharmacy&msg=dispensed');
                exit;
            } catch (\Exception $e) {
                $db->rollBack();
                $error = $e->getMessage();
            }
        }

        $stmt = $db->prepare("
            SELECT pr.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
            u.full_name as doctor_name
            FROM prescriptions pr
            JOIN patients p ON pr.patient_id = p.id
            JOIN users u ON pr.doctor_id = u.id
            WHERE pr.id = ?
        ");
        $stmt->execute([$id]);
        $prescription = $stmt->fetch();

        if (!$prescription) {
            header('Location: index.php?page=pharmacy');
            exit;
        }

        $itemsStmt = $db->prepare("
            SELECT pi.*, m.name as medicine_name, m.unit, m.stock_quantity
            FROM prescription_items pi
            JOIN medicines m ON pi.medicine_id = m.id
            WHERE pi.prescription_id = ?
        ");
        $itemsStmt->execute([$id]);
        $items = $itemsStmt->fetchAll();

        $pageTitle = 'จ่ายยา';
        $currentPage = 'pharmacy';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/pharmacy/dispense.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function inventory() {
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';
        $page = max(1, intval($_GET['p'] ?? 1));

        $medicines = $this->medicineModel->getAll($search, $category, $page);
        $categories = $this->medicineModel->getCategories();
        $lowStock = $this->medicineModel->getLowStock();
        $expiring = $this->medicineModel->getExpiringMedicines();

        $pageTitle = 'คลังยา';
        $currentPage = 'pharmacy';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/pharmacy/inventory.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function medicineDetail($id) {
        $medicine = $this->medicineModel->findById($id);
        if (!$medicine) {
            header('Location: index.php?page=pharmacy&action=inventory');
            exit;
        }

        $db = Database::getInstance()->getConnection();
        $txStmt = $db->prepare("
            SELECT it.*, u.full_name as performed_by_name
            FROM inventory_transactions it
            LEFT JOIN users u ON it.performed_by = u.id
            WHERE it.medicine_id = ?
            ORDER BY it.transaction_date DESC LIMIT 20
        ");
        $txStmt->execute([$id]);
        $transactions = $txStmt->fetchAll();

        $pageTitle = 'รายละเอียดยา - ' . $medicine['name'];
        $currentPage = 'pharmacy';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/pharmacy/medicine_detail.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function saveMedicine() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?page=pharmacy&action=inventory');
            exit;
        }
        if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
            header('Location: index.php?page=pharmacy&action=inventory');
            exit;
        }

        $data = [
            'code'              => $_POST['code'],
            'name'              => $_POST['name'],
            'name_generic'      => $_POST['name_generic'] ?? '',
            'category'          => $_POST['category'],
            'unit'              => $_POST['unit'],
            'unit_price'        => $_POST['unit_price'],
            'stock_quantity'    => $_POST['stock_quantity'],
            'reorder_level'     => $_POST['reorder_level'],
            'expiry_date'       => $_POST['expiry_date'] ?? null,
            'storage_condition' => $_POST['storage_condition'] ?? 'room_temperature',
        ];

        $id = $_POST['medicine_id'] ?? null;
        if ($id) {
            $this->medicineModel->update($id, $data);
        } else {
            $this->medicineModel->create($data);
        }

        header('Location: index.php?page=pharmacy&action=inventory&msg=saved');
        exit;
    }
}
