<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'unauthorized']);
    exit;
}

$date = $_GET['date'] ?? '';
$userFilter = isset($_GET['user_id']) && $_GET['user_id'] !== '' ? (int)$_GET['user_id'] : null;

if (!$date || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    echo json_encode(['success' => false, 'message' => 'invalid_date']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();

    // Base query: jobs that overlap the given date
    $query = "SELECT j.job_id, j.job_title, j.start_date, j.end_date, j.status, j.priority,
                     c.category_name, c.category_color,
                     GROUP_CONCAT(DISTINCT u.full_name SEPARATOR ', ') AS assigned_to
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
              LEFT JOIN users u ON ja.user_id = u.user_id
              WHERE j.start_date <= :date AND (j.end_date IS NULL OR j.end_date >= :date)";

    $params = [':date' => $date];

    // Optional filter: by assigned user
    if (!is_null($userFilter)) {
        $query .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :filter_user_id)";
        $params[':filter_user_id'] = $userFilter;
    }

    // Permission: non-admins see only jobs assigned to themselves
    if (!isAdmin()) {
        $query .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :current_user_id)";
        $params[':current_user_id'] = $_SESSION['user_id'];
    }

    $query .= " GROUP BY j.job_id ORDER BY j.priority = 'urgent' DESC, j.status, j.end_date";

    $stmt = $db->prepare($query);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v);
    }
    $stmt->execute();
    $jobs = $stmt->fetchAll();

    // Build unique user list for that date (for admins)
    $users = [];
    if (isAdmin()) {
        $userQ = "SELECT DISTINCT u.user_id, u.full_name
                  FROM job_assignments ja
                  JOIN users u ON ja.user_id = u.user_id
                  JOIN jobs j ON j.job_id = ja.job_id
                  WHERE j.start_date <= :date AND (j.end_date IS NULL OR j.end_date >= :date)";
        $userParams = [':date' => $date];
        // If user filter applied, it's fine; we still return all users for the date to allow switching
        $userStmt = $db->prepare($userQ);
        foreach ($userParams as $k => $v) $userStmt->bindValue($k, $v);
        $userStmt->execute();
        $users = $userStmt->fetchAll();
    }

    // Map additional presentation fields
    $data = array_map(function($j) {
        return [
            'job_id' => $j['job_id'],
            'job_title' => $j['job_title'],
            'start_date' => $j['start_date'],
            'end_date' => $j['end_date'],
            'status' => $j['status'],
            'status_text' => getStatusText($j['status']),
            'status_color' => getStatusColor($j['status']),
            'priority' => $j['priority'],
            'priority_text' => getPriorityText($j['priority']),
            'priority_color' => getPriorityColor($j['priority']),
            'category_name' => $j['category_name'],
            'category_color' => $j['category_color'],
            'assigned_to' => $j['assigned_to'] ?: '-'
        ];
    }, $jobs);

    echo json_encode([
        'success' => true,
        'date' => $date,
        'jobs' => $data,
        'users' => $users
    ]);

} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'db_error']);
}
