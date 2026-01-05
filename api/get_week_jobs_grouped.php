<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'unauthorized']);
    exit;
}

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

if (!$start || !$end) {
    echo json_encode(['success' => false, 'message' => 'invalid_range']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    $params = [
        ':start' => $start,
        ':end' => $end,
    ];

    $query = "SELECT u.user_id, u.full_name,
                     j.job_id, j.job_title, j.start_date, j.end_date, j.status, j.priority,
                     c.category_name, c.category_color,
                     (SELECT GROUP_CONCAT(DISTINCT u2.full_name SEPARATOR ', ')
                        FROM job_assignments ja2
                        JOIN users u2 ON ja2.user_id = u2.user_id
                       WHERE ja2.job_id = j.job_id) AS assigned_to
              FROM jobs j
              JOIN job_assignments ja ON j.job_id = ja.job_id
              JOIN users u ON ja.user_id = u.user_id
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              WHERE j.start_date <= :end AND (j.end_date IS NULL OR j.end_date >= :start)";

    if (!isAdmin()) {
        $query .= " AND u.user_id = :current_user_id";
        $params[':current_user_id'] = $_SESSION['user_id'];
    }

    $query .= " ORDER BY u.full_name, j.priority = 'urgent' DESC, j.status, j.end_date";

    $stmt = $db->prepare($query);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();

    $groups = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $uid = $row['user_id'];
        if (!isset($groups[$uid])) {
            $groups[$uid] = [
                'user_id' => $row['user_id'],
                'full_name' => $row['full_name'],
                'jobs' => []
            ];
        }
        $groups[$uid]['jobs'][] = [
            'job_id' => $row['job_id'],
            'job_title' => $row['job_title'],
            'start_date' => $row['start_date'],
            'end_date' => $row['end_date'],
            'status' => $row['status'],
            'status_text' => getStatusText($row['status']),
            'status_color' => getStatusColor($row['status']),
            'priority' => $row['priority'],
            'priority_text' => getPriorityText($row['priority']),
            'priority_color' => getPriorityColor($row['priority']),
            'category_name' => $row['category_name'],
            'category_color' => $row['category_color'],
            'assigned_to' => $row['assigned_to'] ?: '-'
        ];
    }

    // Re-index groups as array
    $result = array_values($groups);

    echo json_encode([
        'success' => true,
        'start' => $start,
        'end' => $end,
        'groups' => $result
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'db_error']);
}
