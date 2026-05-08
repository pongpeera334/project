<?php
/**
 * Billing Controller
 * จัดการการเงิน
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Billing.php';
require_once __DIR__ . '/../models/Patient.php';

class BillingController {
    private $billingModel;

    public function __construct() {
        $this->billingModel = new Billing();
    }

    public function index() {
        $status = $_GET['status'] ?? '';
        $page = max(1, intval($_GET['p'] ?? 1));

        $invoices = $this->billingModel->getAll($status, $page);
        $overdue = $this->billingModel->getOverdue();

        $pageTitle = 'การเงิน';
        $currentPage = 'billing';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/billing/list.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function view($id) {
        $invoice = $this->billingModel->findById($id);
        if (!$invoice) {
            header('Location: index.php?page=billing');
            exit;
        }

        $pageTitle = 'รายละเอียดใบแจ้งหนี้';
        $currentPage = 'billing';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/billing/view.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function create() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=billing');
                exit;
            }

            $data = [
                'patient_id'      => $_POST['patient_id'],
                'appointment_id'  => $_POST['appointment_id'] ?? null,
                'invoice_number'  => $this->billingModel->generateInvoiceNumber(),
                'issue_date'      => date('Y-m-d'),
                'due_date'        => date('Y-m-d', strtotime('+30 days')),
                'total_amount'    => $_POST['total_amount'],
                'notes'           => $_POST['notes'] ?? null,
            ];

            $invoiceId = $this->billingModel->create($data);
            $db = Database::getInstance()->getConnection();
            logActivity($db, $_SESSION['user_id'], 'create', 'billing', "สร้างใบแจ้งหนี้ #{$data['invoice_number']}");

            header('Location: index.php?page=billing&action=view&id=' . $invoiceId . '&msg=created');
            exit;
        }

        $patientModel = new Patient();
        $pageTitle = 'สร้างใบแจ้งหนี้';
        $currentPage = 'billing';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/billing/create.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function pay($id) {
        $invoice = $this->billingModel->findById($id);
        if (!$invoice) {
            header('Location: index.php?page=billing');
            exit;
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!verifyCSRFToken($_POST['csrf_token'] ?? '')) {
                header('Location: index.php?page=billing');
                exit;
            }

            $amount = floatval($_POST['amount']);
            $method = $_POST['payment_method'];

            $this->billingModel->pay($id, $amount, $method);
            $db = Database::getInstance()->getConnection();
            logActivity($db, $_SESSION['user_id'], 'payment', 'billing', "ชำระเงินใบแจ้งหนี้ #{$invoice['invoice_number']} จำนวน " . number_format($amount, 2) . " บาท");

            header('Location: index.php?page=billing&action=view&id=' . $id . '&msg=paid');
            exit;
        }

        $pageTitle = 'ชำระเงิน';
        $currentPage = 'billing';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/billing/pay.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function receipt($id) {
        $invoice = $this->billingModel->findById($id);
        if (!$invoice) {
            header('Location: index.php?page=billing');
            exit;
        }

        $pageTitle = 'ใบเสร็จรับเงิน';
        require_once __DIR__ . '/../views/billing/receipt.php';
    }
}
