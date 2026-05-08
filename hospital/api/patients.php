<?php
/**
 * Patient API Endpoint
 * Handles AJAX requests for patient search and medicine search
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Medicine.php';

header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? '';

switch ($action) {
    case 'search':
        $term = $_GET['term'] ?? '';
        if (strlen($term) < 2) {
            echo json_encode([]);
            exit;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT id, hn, CONCAT(prefix, first_name, ' ', last_name) AS full_name, phone
            FROM patients
            WHERE (first_name LIKE :term OR last_name LIKE :term2 OR hn LIKE :term3 OR phone LIKE :term4)
              AND status = 'active'
            ORDER BY first_name
            LIMIT 15
        ");
        $like = '%' . $term . '%';
        $stmt->execute([':term' => $like, ':term2' => $like, ':term3' => $like, ':term4' => $like]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    case 'search_medicine':
        $term = $_GET['term'] ?? '';
        if (strlen($term) < 2) {
            echo json_encode([]);
            exit;
        }
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("
            SELECT id, code, name, name_generic, unit, unit_price, stock_quantity
            FROM medicines
            WHERE (name LIKE :term OR code LIKE :term2 OR name_generic LIKE :term3)
              AND status = 'active'
            ORDER BY name
            LIMIT 15
        ");
        $like = '%' . $term . '%';
        $stmt->execute([':term' => $like, ':term2' => $like, ':term3' => $like]);
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
