<?php
require_once '../config/config.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode([]);
    exit;
}

$start = $_GET['start'] ?? '';
$end = $_GET['end'] ?? '';

try {
    $database = new Database();
    $db = $database->getConnection();
    
    $query = "SELECT j.job_id, j.job_title, j.start_date, j.end_date, j.status, j.priority,
              c.category_color
              FROM jobs j
              LEFT JOIN job_categories c ON j.category_id = c.category_id
              WHERE (j.start_date BETWEEN :start AND :end OR j.end_date BETWEEN :start AND :end)";
    
    if (!isAdmin()) {
        $query .= " AND j.job_id IN (SELECT job_id FROM job_assignments WHERE user_id = :user_id)";
    }
    
    $stmt = $db->prepare($query);
    $stmt->bindParam(':start', $start);
    $stmt->bindParam(':end', $end);
    if (!isAdmin()) {
        $stmt->bindParam(':user_id', $_SESSION['user_id']);
    }
    $stmt->execute();
    
    $events = [];
    while ($row = $stmt->fetch()) {
        // กำหนดสีตามสถานะ
        $color = '#6c757d'; // default
        switch ($row['status']) {
            case 'pending':
                $color = '#ffc107';
                break;
            case 'in_progress':
                $color = '#0dcaf0';
                break;
            case 'completed':
                $color = '#198754';
                break;
            case 'cancelled':
                $color = '#6c757d';
                break;
        }
        
        // ถ้ามีสีจากประเภทงาน ให้ใช้สีนั้น
        if ($row['category_color']) {
            $color = $row['category_color'];
        }
        
        // ถ้าเป็นงานด่วน ให้เป็นสีแดง
        if ($row['priority'] == 'urgent') {
            $color = '#dc3545';
        }
        
        $events[] = [
            'id' => $row['job_id'],
            'title' => $row['job_title'],
            'start' => $row['start_date'],
            'end' => $row['end_date'] ? date('Y-m-d', strtotime($row['end_date'] . ' +1 day')) : null,
            'color' => $color,
            'allDay' => true
        ];
    }
    
    echo json_encode($events);
    
} catch (PDOException $e) {
    echo json_encode([]);
}
