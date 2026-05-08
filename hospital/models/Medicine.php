<?php
/**
 * Medicine Model
 * จัดการข้อมูลยาและเวชภัณฑ์
 */

require_once __DIR__ . '/../config/database.php';

class Medicine {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function getAll($search = '', $category = '', $page = 1, $limit = 20) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $where = [];

        if ($search) {
            $where[] = "(m.name LIKE ? OR m.code LIKE ? OR m.name_generic LIKE ?)";
            $s = "%{$search}%";
            $params = array_merge($params, [$s, $s, $s]);
        }
        if ($category) {
            $where[] = "m.category = ?";
            $params[] = $category;
        }

        $whereClause = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        $sql = "SELECT m.* FROM medicines m {$whereClause} ORDER BY m.name LIMIT {$limit} OFFSET {$offset}";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findById($id) {
        $stmt = $this->db->prepare("SELECT * FROM medicines WHERE id = ?");
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    public function getLowStock() {
        $stmt = $this->db->query("SELECT * FROM medicines WHERE stock_quantity <= reorder_level AND status = 'active' ORDER BY (stock_quantity / reorder_level) ASC");
        return $stmt->fetchAll();
    }

    public function getExpiringMedicines($days = 90) {
        $stmt = $this->db->prepare("SELECT * FROM medicines WHERE expiry_date <= DATE_ADD(CURDATE(), INTERVAL ? DAY) AND expiry_date >= CURDATE() AND status = 'active' ORDER BY expiry_date ASC");
        $stmt->execute([$days]);
        return $stmt->fetchAll();
    }

    public function updateStock($id, $quantity, $type = 'out') {
        if ($type === 'out') {
            $stmt = $this->db->prepare("UPDATE medicines SET stock_quantity = stock_quantity - ? WHERE id = ? AND stock_quantity >= ?");
            return $stmt->execute([$quantity, $id, $quantity]);
        } else {
            $stmt = $this->db->prepare("UPDATE medicines SET stock_quantity = stock_quantity + ? WHERE id = ?");
            return $stmt->execute([$quantity, $id]);
        }
    }

    public function create($data) {
        $sql = "INSERT INTO medicines (code, name, name_generic, category, unit, unit_price, stock_quantity, reorder_level, expiry_date, storage_condition, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            $data['code'], $data['name'], $data['name_generic'], $data['category'],
            $data['unit'], $data['unit_price'], $data['stock_quantity'], $data['reorder_level'],
            $data['expiry_date'], $data['storage_condition']
        ]);
        return $this->db->lastInsertId();
    }

    public function update($id, $data) {
        $sql = "UPDATE medicines SET name = ?, name_generic = ?, category = ?, unit = ?, unit_price = ?, stock_quantity = ?, reorder_level = ?, expiry_date = ?, storage_condition = ? WHERE id = ?";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            $data['name'], $data['name_generic'], $data['category'], $data['unit'],
            $data['unit_price'], $data['stock_quantity'], $data['reorder_level'],
            $data['expiry_date'], $data['storage_condition'], $id
        ]);
    }

    public function getCategories() {
        $stmt = $this->db->query("SELECT DISTINCT category FROM medicines WHERE status = 'active' ORDER BY category");
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function search($term) {
        $stmt = $this->db->prepare("SELECT id, code, name, unit, unit_price, stock_quantity FROM medicines WHERE (name LIKE ? OR code LIKE ?) AND status = 'active' LIMIT 10");
        $s = "%{$term}%";
        $stmt->execute([$s, $s]);
        return $stmt->fetchAll();
    }
}
