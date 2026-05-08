<?php
/**
 * MedicalRecord Model
 * จัดการเวชระเบียน
 */

require_once __DIR__ . '/../config/database.php';

class MedicalRecord {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($patientId = null, $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = '';
        if ($patientId) {
            $where = 'WHERE mr.patient_id = ?';
            $params[] = $patientId;
        }
        $sql = "SELECT mr.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
                u.full_name as doctor_name
                FROM medical_records mr
                JOIN patients p ON mr.patient_id = p.id
                JOIN users u ON mr.doctor_id = u.id
                {$where}
                ORDER BY mr.visit_date DESC
                LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT mr.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn,
            u.full_name as doctor_name
            FROM medical_records mr
            JOIN patients p ON mr.patient_id = p.id
            JOIN users u ON mr.doctor_id = u.id
            WHERE mr.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function create($data) {
        $sql = "INSERT INTO medical_records (patient_id, doctor_id, appointment_id, visit_date, diagnosis_code, diagnosis_text, symptoms, physical_exam, treatment_plan, notes)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['patient_id'], $data['doctor_id'], $data['appointment_id'] ?? null,
            $data['visit_date'], $data['diagnosis_code'] ?? null, $data['diagnosis_text'] ?? null,
            $data['symptoms'] ?? null, $data['physical_exam'] ?? null,
            $data['treatment_plan'] ?? null, $data['notes'] ?? null
        ]);
        return $this->db->lastInsertId();
    }

    public function getPatientHistory($patientId) {
        $stmt = $this->db->prepare("
            SELECT mr.*, u.full_name as doctor_name
            FROM medical_records mr
            JOIN users u ON mr.doctor_id = u.id
            WHERE mr.patient_id = ?
            ORDER BY mr.visit_date DESC
        ");
        $stmt->execute([$patientId]);
        return $stmt->fetchAll();
    }
}
