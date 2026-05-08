<?php
/**
 * Bed Model
 * จัดการข้อมูลเตียงผู้ป่วย
 */

require_once __DIR__ . '/../config/database.php';

class Bed {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAllWithWards() {
        $stmt = $this->db->query("
            SELECT b.*, w.name_th as ward_name, w.floor,
            CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn
            FROM beds b
            JOIN wards w ON b.ward_id = w.id
            LEFT JOIN patients p ON b.patient_id = p.id
            ORDER BY w.id, b.bed_number
        ");
        return $stmt->fetchAll();
    }

    public function getByWard($wardId) {
        $stmt = $this->db->prepare("
            SELECT b.*, CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn
            FROM beds b
            LEFT JOIN patients p ON b.patient_id = p.id
            WHERE b.ward_id = ?
            ORDER BY b.bed_number
        ");
        $stmt->execute([$wardId]);
        return $stmt->fetchAll();
    }

    public function getStats() {
        $stmt = $this->db->query("
            SELECT 
                COUNT(*) as total,
                SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) as available,
                SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) as occupied,
                SUM(CASE WHEN status = 'maintenance' THEN 1 ELSE 0 END) as maintenance,
                SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved
            FROM beds
        ");
        return $stmt->fetch();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("
            SELECT b.*, w.name_th as ward_name,
            CONCAT(p.prefix, p.first_name, ' ', p.last_name) as patient_name, p.hn
            FROM beds b
            JOIN wards w ON b.ward_id = w.id
            LEFT JOIN patients p ON b.patient_id = p.id
            WHERE b.id = ?
        ");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function admit($bedId, $patientId) {
        $stmt = $this->db->prepare("UPDATE beds SET status = 'occupied', patient_id = ?, admitted_date = NOW() WHERE id = ? AND status = 'available'");
        return $stmt->execute([$patientId, $bedId]);
    }

    public function discharge($bedId) {
        $stmt = $this->db->prepare("UPDATE beds SET status = 'available', patient_id = NULL, admitted_date = NULL WHERE id = ?");
        return $stmt->execute([$bedId]);
    }

    public function transfer($fromBedId, $toBedId) {
        $this->db->beginTransaction();
        try {
            $fromBed = $this->findById($fromBedId);
            if (!$fromBed || $fromBed['status'] !== 'occupied') {
                throw new \Exception('เตียงต้นทางไม่มีผู้ป่วย');
            }
            $this->admit($toBedId, $fromBed['patient_id']);
            $this->discharge($fromBedId);
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    public function getAvailable() {
        $stmt = $this->db->query("
            SELECT b.*, w.name_th as ward_name
            FROM beds b
            JOIN wards w ON b.ward_id = w.id
            WHERE b.status = 'available'
            ORDER BY w.id, b.bed_number
        ");
        return $stmt->fetchAll();
    }

    public function getWards() {
        $stmt = $this->db->query("SELECT * FROM wards ORDER BY id");
        return $stmt->fetchAll();
    }
}
