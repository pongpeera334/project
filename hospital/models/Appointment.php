<?php
/**
 * Appointment Model
 * จัดการข้อมูลนัดหมาย
 */

require_once __DIR__ . '/../config/database.php';

class Appointment {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Get all appointments with filters
     */
    public function getAll($date = null, $status = null, $doctorId = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if ($date) {
            $where[] = "a.appointment_date = ?";
            $params[] = $date;
        }
        if ($status) {
            $where[] = "a.status = ?";
            $params[] = $status;
        }
        if ($doctorId) {
            $where[] = "a.doctor_id = ?";
            $params[] = $doctorId;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT a.*, 
                CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
                u.full_name as doctor_name, d.name_th as department_name
                FROM appointments a
                JOIN patients p ON a.patient_id = p.id
                JOIN users u ON a.doctor_id = u.id
                JOIN departments d ON a.department_id = d.id
                {$whereClause}
                ORDER BY a.appointment_date DESC, a.appointment_time ASC
                LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get today's appointments
     */
    public function getToday($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT a.*, 
            CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
            u.full_name as doctor_name, d.name_th as department_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN users u ON a.doctor_id = u.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.appointment_date = CURDATE()
            ORDER BY a.appointment_time ASC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }

    /**
     * Get today's appointment count
     */
    public function getTodayCount() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM appointments WHERE appointment_date = CURDATE()");
        return $stmt->fetch()['total'];
    }

    /**
     * Get today's status breakdown
     */
    public function getTodayStatusBreakdown() {
        $stmt = $this->db->query("SELECT status, COUNT(*) as count FROM appointments WHERE appointment_date = CURDATE() GROUP BY status");
        return $stmt->fetchAll();
    }

    /**
     * Get appointments for calendar (date range)
     */
    public function getForCalendar($start, $end) {
        $stmt = $this->db->prepare("
            SELECT a.id, a.appointment_date, a.appointment_time, a.type, a.status, a.chief_complaint,
            CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name,
            u.full_name as doctor_name, d.name_th as department_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN users u ON a.doctor_id = u.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.appointment_date BETWEEN ? AND ?
            ORDER BY a.appointment_date, a.appointment_time
        ");
        $stmt->execute([$start, $end]);
        return $stmt->fetchAll();
    }

    /**
     * Create new appointment
     */
    public function create($data) {
        $sql = "INSERT INTO appointments (patient_id, doctor_id, department_id, appointment_date, appointment_time, type, chief_complaint, status, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'scheduled', ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['patient_id'], $data['doctor_id'], $data['department_id'],
            $data['appointment_date'], $data['appointment_time'], $data['type'],
            $data['chief_complaint'], $data['notes'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    /**
     * Update appointment status
     */
    public function updateStatus($id, $status) {
        $stmt = $this->db->prepare("UPDATE appointments SET status = ? WHERE id = ?");
        return $stmt->execute([$status, $id]);
    }

    /**
     * Get patient visits for last 30 days (for chart)
     */
    public function getVisitsLast30Days() {
        $stmt = $this->db->query("
            SELECT DATE(appointment_date) as date, COUNT(*) as count
            FROM appointments
            WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND appointment_date <= CURDATE()
            GROUP BY DATE(appointment_date)
            ORDER BY date
        ");
        return $stmt->fetchAll();
    }

    /**
     * Get department distribution today
     */
    public function getDepartmentDistribution() {
        $stmt = $this->db->query("
            SELECT d.name_th as department, COUNT(*) as count
            FROM appointments a
            JOIN departments d ON a.department_id = d.id
            WHERE a.appointment_date = CURDATE()
            GROUP BY d.id, d.name_th
        ");
        return $stmt->fetchAll();
    }

    /**
     * Find by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT a.*, 
            CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn, p.phone as patient_phone,
            u.full_name as doctor_name, d.name_th as department_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            JOIN users u ON a.doctor_id = u.id
            JOIN departments d ON a.department_id = d.id
            WHERE a.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }
}
