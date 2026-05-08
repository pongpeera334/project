<?php
/**
 * Patient Model
 * จัดการข้อมูลผู้ป่วย
 */

require_once __DIR__ . '/../config/database.php';

class Patient {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all patients with optional search/filter
     */
    public function getAll($search = '', $status = '', $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if ($search) {
            $where[] = "(p.first_name LIKE ? OR p.last_name LIKE ? OR p.hn LIKE ? OR p.phone LIKE ?)";
            $searchTerm = "%{$search}%";
            $params = array_merge($params, [$searchTerm, $searchTerm, $searchTerm, $searchTerm]);
        }
        if ($status) {
            $where[] = "p.status = ?";
            $params[] = $status;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $this->db->prepare("SELECT COUNT(*) as total FROM patients p {$whereClause}");
        $countStmt->execute($params);
        $total = $countStmt->fetch()['total'];

        $sql = "SELECT p.* FROM patients p {$whereClause} ORDER BY p.created_at DESC LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['data' => $stmt->fetchAll(), 'total' => $total, 'pages' => ceil($total / $limit)];
    }

    /**
     * Find patient by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM patients WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Find patient by HN
     */
    public function findByHN($hn) {
        $stmt = $this->db->prepare("SELECT * FROM patients WHERE hn = ?");
        $stmt->execute([$hn]);
        return $stmt->fetch();
    }

    /**
     * Generate next HN
     */
    public function generateHN() {
        $stmt = $this->db->query("SELECT MAX(CAST(SUBSTRING(hn, 4) AS UNSIGNED)) as max_hn FROM patients");
        $result = $stmt->fetch();
        $nextNum = ($result['max_hn'] ?? 0) + 1;
        return 'HN-' . str_pad($nextNum, 6, '0', STR_PAD_LEFT);
    }

    /**
     * Create new patient
     */
    public function create($data) {
        $sql = "INSERT INTO patients (hn, prefix, first_name, last_name, id_card, dob, gender, blood_type, phone, address, emergency_contact, emergency_phone, allergy, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['hn'], $data['prefix'], $data['first_name'], $data['last_name'],
            $data['id_card'], $data['dob'], $data['gender'], $data['blood_type'],
            $data['phone'], $data['address'], $data['emergency_contact'],
            $data['emergency_phone'], $data['allergy']
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update patient
     */
    public function update($id, $data) {
        $sql = "UPDATE patients SET prefix = ?, first_name = ?, last_name = ?, id_card = ?, dob = ?, gender = ?, blood_type = ?, phone = ?, address = ?, emergency_contact = ?, emergency_phone = ?, allergy = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['prefix'], $data['first_name'], $data['last_name'],
            $data['id_card'], $data['dob'], $data['gender'], $data['blood_type'],
            $data['phone'], $data['address'], $data['emergency_contact'],
            $data['emergency_phone'], $data['allergy'], $id
        ]);
    }

    /**
     * Get today's patient count (OPD)
     */
    public function getTodayCount() {
        $stmt = $this->db->query("SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE appointment_date = CURDATE()");
        return $stmt->fetch()['total'];
    }

    /**
     * Get yesterday's patient count for comparison
     */
    public function getYesterdayCount() {
        $stmt = $this->db->query("SELECT COUNT(DISTINCT patient_id) as total FROM appointments WHERE appointment_date = DATE_SUB(CURDATE(), INTERVAL 1 DAY)");
        return $stmt->fetch()['total'];
    }

    /**
     * Get total active patients
     */
    public function getTotalActive() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM patients WHERE status = 'active'");
        return $stmt->fetch()['total'];
    }

    /**
     * Search patients for autocomplete
     */
    public function search($term) {
        $stmt = $this->db->prepare("SELECT id, hn, CONCAT(prefix, first_name, ' ', last_name) as full_name, phone FROM patients WHERE (first_name LIKE ? OR last_name LIKE ? OR hn LIKE ?) AND status = 'active' LIMIT 10");
        $searchTerm = "%{$term}%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        return $stmt->fetchAll();
    }

    /**
     * Get patient visit history
     */
    public function getVisitHistory($patientId) {
        $stmt = $this->db->prepare("
            SELECT a.*, u.full_name as doctor_name, d.name_th as department_name
            FROM appointments a
            JOIN users u ON a.doctor_id = u.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.patient_id = ?
            ORDER BY a.appointment_date DESC, a.appointment_time DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }
}
