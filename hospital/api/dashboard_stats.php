<?php
/**
 * Dashboard Statistics API Endpoint
 * Returns real-time dashboard stats for AJAX refresh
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

$db = Database::getInstance()->getConnection();
$today = date('Y-m-d');

// Patients today
$stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = :today AND type = 'OPD'");
$stmt->execute([':today' => $today]);
$patientsToday = $stmt->fetchColumn();

// Yesterday count for comparison
$yesterday = date('Y-m-d', strtotime('-1 day'));
$stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = :yesterday AND type = 'OPD'");
$stmt->execute([':yesterday' => $yesterday]);
$patientsYesterday = $stmt->fetchColumn();

$patientChange = $patientsYesterday > 0
    ? round((($patientsToday - $patientsYesterday) / $patientsYesterday) * 100, 1)
    : 0;

// Beds
$stmt = $db->query("SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available,
    SUM(CASE WHEN status = 'occupied' THEN 1 ELSE 0 END) AS occupied
    FROM beds");
$bedStats = $stmt->fetch(PDO::FETCH_ASSOC);

// Appointments today
$stmt = $db->prepare("SELECT COUNT(*) FROM appointments WHERE appointment_date = :today");
$stmt->execute([':today' => $today]);
$appointmentsToday = $stmt->fetchColumn();

// Revenue today
$stmt = $db->prepare("SELECT COALESCE(SUM(paid_amount), 0) FROM billing WHERE DATE(issue_date) = :today AND payment_status IN ('paid', 'partial')");
$stmt->execute([':today' => $today]);
$revenueToday = $stmt->fetchColumn();

echo json_encode([
    'patients_today' => (int)$patientsToday,
    'patient_change' => $patientChange,
    'beds_available' => (int)($bedStats['available'] ?? 0),
    'beds_total' => (int)($bedStats['total'] ?? 0),
    'beds_occupied' => (int)($bedStats['occupied'] ?? 0),
    'appointments_today' => (int)$appointmentsToday,
    'revenue_today' => (float)$revenueToday
]);
