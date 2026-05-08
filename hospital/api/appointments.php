<?php
/**
 * Appointments API Endpoint
 * Returns appointment data for FullCalendar and AJAX requests
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

header('Content-Type: application/json; charset=utf-8');

session_start();
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'calendar';
$db = Database::getInstance()->getConnection();

switch ($action) {
    case 'calendar':
        $start = $_GET['start'] ?? date('Y-m-01');
        $end = $_GET['end'] ?? date('Y-m-t');

        $stmt = $db->prepare("
            SELECT a.id, a.appointment_date, a.appointment_time, a.status, a.type, a.chief_complaint,
                   CONCAT(p.prefix, p.first_name, ' ', p.last_name) AS patient_name,
                   u.full_name AS doctor_name,
                   d.name_th AS department_name
            FROM appointments a
            JOIN patients p ON a.patient_id = p.id
            LEFT JOIN users u ON a.doctor_id = u.id
            LEFT JOIN departments d ON a.department_id = d.id
            WHERE a.appointment_date BETWEEN :start AND :end
            ORDER BY a.appointment_date, a.appointment_time
        ");
        $stmt->execute([':start' => $start, ':end' => $end]);
        $appointments = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $statusColors = [
            'scheduled' => '#1565C0',
            'confirmed' => '#00695C',
            'arrived' => '#F57F17',
            'in_progress' => '#2E7D32',
            'completed' => '#1B5E20',
            'cancelled' => '#B71C1C',
            'no_show' => '#6A1B9A'
        ];

        $events = [];
        foreach ($appointments as $apt) {
            $events[] = [
                'id' => $apt['id'],
                'title' => $apt['patient_name'] . ' - ' . $apt['doctor_name'],
                'start' => $apt['appointment_date'] . 'T' . $apt['appointment_time'],
                'color' => $statusColors[$apt['status']] ?? '#666',
                'extendedProps' => [
                    'patient' => $apt['patient_name'],
                    'doctor' => $apt['doctor_name'],
                    'department' => $apt['department_name'],
                    'type' => $apt['type'],
                    'status' => $apt['status'],
                    'complaint' => $apt['chief_complaint']
                ]
            ];
        }
        echo json_encode($events);
        break;

    case 'update_status':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            exit;
        }
        $input = json_decode(file_get_contents('php://input'), true);
        $id = $input['id'] ?? 0;
        $status = $input['status'] ?? '';
        $validStatuses = ['scheduled', 'confirmed', 'arrived', 'in_progress', 'completed', 'cancelled', 'no_show'];

        if (!$id || !in_array($status, $validStatuses)) {
            echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
            exit;
        }

        $stmt = $db->prepare("UPDATE appointments SET status = :status WHERE id = :id");
        $stmt->execute([':status' => $status, ':id' => $id]);
        echo json_encode(['success' => true]);
        break;

    default:
        echo json_encode(['error' => 'Invalid action']);
        break;
}
