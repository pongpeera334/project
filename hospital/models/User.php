<?php
/**
 * User Model
 * จัดการข้อมูลผู้ใช้งาน
 */

require_once __DIR__ . '/../config/database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Find user by username for login
     */
    public function findByUsername($username) {
        $stmt = $this->db->prepare("SELECT u.*, d.name_th as department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.username = ? AND u.status = 'active'");
        $stmt->execute([$username]);
        return $stmt->fetch();
    }

    /**
     * Find user by ID
     */
    public function findById($id) {
        $stmt = $this->db->prepare("SELECT u.*, d.name_th as department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id WHERE u.id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    /**
     * Get all users
     */
    public function getAll($role = null) {
        $sql = "SELECT u.*, d.name_th as department_name FROM users u LEFT JOIN departments d ON u.department_id = d.id";
        $params = [];
        if ($role) {
            $sql .= " WHERE u.role = ?";
            $params[] = $role;
        }
        $sql .= " ORDER BY u.full_name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Get all doctors
     */
    public function getDoctors() {
        return $this->getAll('doctor');
    }

    /**
     * Update last login
     */
    public function updateLastLogin($id) {
        $stmt = $this->db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }

    /**
     * Get total users count
     */
    public function getTotalCount() {
        $stmt = $this->db->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
        return $stmt->fetch()['total'];
    }

    /**
     * Get doctors by department
     */
    public function getDoctorsByDepartment($departmentId) {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE role = 'doctor' AND department_id = ? AND status = 'active' ORDER BY full_name");
        $stmt->execute([$departmentId]);
        return $stmt->fetchAll();
    }
}
