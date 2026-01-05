<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$job_id = $_GET['id'] ?? 0;

if (!$job_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid job ID']);
    exit;
}

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT j.*, c.category_name, c.category_color,
              GROUP_CONCAT(u.full_name SEPARATOR ', ') as assigned_to
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              LEFT JOIN job_assignments ja ON j.job_id = ja.job_id
              LEFT JOIN users u ON ja.user_id = u.user_id
              WHERE j.job_id = :job_id";
    
    if (!isAdmin()) {
        $query .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $query .= " GROUP BY j.job_id";
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':job_id', $job_id);
    if (!isAdmin()) {
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $job = $stmt->fetch();
        
        echo json_encode([
            'success' => true,
            'job' => [
                'job_id' => $job['job_id'],
                'job_title' => $job['job_title'],
                'job_description' => nl2br(htmlspecialchars($job['job_description'])),
                'status' => $job['status'],
                'status_text' => getStatusText($job['status']),
                'status_color' => getStatusColor($job['status']),
                'priority' => $job['priority'],
                'priority_text' => getPriorityText($job['priority']),
                'priority_color' => getPriorityColor($job['priority']),
                'category_name' => $job['category_name'],
                'category_color' => $job['category_color'],
                'start_date_thai' => thaiDate($job['start_date'], 'short'),
                'end_date_thai' => thaiDate($job['end_date'], 'short'),
                'assigned_to' => $job['assigned_to']
            ]
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Job not found']);
    }
    
} catch (PDOException $e) {
    // SECURITY: Avoid exposing detailed error messages.
    // Log the actual error for debugging: error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An internal error occurred.']);
}
