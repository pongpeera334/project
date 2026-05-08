<?php
/**
 * Billing Model
 * จัดการข้อมูลการเงิน
 */

require_once __DIR__ . '/../config/database.php';

class Billing {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($status = '', $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = '';
        if ($status) {
            $where = 'WHERE b.payment_status = ?';
            $params[] = $status;
        }
        $sql = "SELECT b.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn
                FROM billing b
                JOIN patients p ON b.patient_id = p.id
                {$where}
                ORDER BY b.issue_date DESC
                LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT b.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn, p.phone as patient_phone, p.address as patient_address
            FROM billing b
            JOIN patients p ON b.patient_id = p.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getTodayRevenue() {
        $stmt = $this->db->query("SELECT COALESCE(SUM(paid_amount), 0) as total FROM billing WHERE issue_date = CURDATE() AND payment_status IN ('paid', 'partial')");
        return $stmt->fetch()['total'];
    }

    public function getMonthlyRevenue($months = 6) {
        $stmt = $this->db->prepare("
            SELECT DATE_FORMAT(issue_date, '%Y-%m') as month, SUM(paid_amount) as total
            FROM billing
            WHERE issue_date >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)
            GROUP BY DATE_FORMAT(issue_date, '%Y-%m')
            ORDER BY month
        ");
        $stmt->execute([$months]);
        return $stmt->fetchAll();
    }

    public function create($data) {
        $sql = "INSERT INTO billing (patient_id, appointment_id, invoice_number, issue_date, due_date, total_amount, paid_amount, payment_status, payment_method, notes)
                VALUES (?, ?, ?, ?, ?, ?, 0, 'unpaid', NULL, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['patient_id'], $data['appointment_id'] ?? null, $data['invoice_number'],
            $data['issue_date'], $data['due_date'], $data['total_amount'], $data['notes'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    public function generateInvoiceNumber() {
        $prefix = 'INV-' . date('Ym') . '-';
        $stmt = $this->db->prepare("SELECT MAX(CAST(SUBSTRING(invoice_number, LENGTH(?) + 1) AS UNSIGNED)) as max_num FROM billing WHERE invoice_number LIKE ?");
        $stmt->execute([$prefix, $prefix . '%']);
        $result = $stmt->fetch();
        $nextNum = ($result['max_num'] ?? 0) + 1;
        return $prefix . str_pad($nextNum, 3, '0', STR_PAD_LEFT);
    }

    public function pay($id, $amount, $method) {
        $stmt = $this->db->prepare("UPDATE billing SET paid_amount = paid_amount + ?, payment_method = ?, payment_status = CASE WHEN (paid_amount + ?) >= total_amount THEN 'paid' ELSE 'partial' END WHERE id = ?");
        return $stmt->execute([$amount, $method, $amount, $id]);
    }

    public function getOverdue() {
        $stmt = $this->db->query("
            SELECT b.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn, p.phone
            FROM billing b
            JOIN patients p ON b.patient_id = p.id
            WHERE b.payment_status IN ('unpaid', 'partial') AND b.due_date < CURDATE()
            ORDER BY b.due_date ASC
        ");
        return $stmt->fetchAll();
    }
}
