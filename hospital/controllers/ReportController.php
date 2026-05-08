<?php
/**
 * Report Controller
 * จัดการรายงาน
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Bed.php';
require_once __DIR__ . '/../models/Billing.php';

class ReportController {

    public function index() {
        $db = Database::getInstance()->getConnection();

        $totalPatients = $db->query("SELECT COUNT(*) as c FROM patients WHERE status = 'active'")->fetch()['c'];
        $totalAppointments = $db->query("SELECT COUNT(*) as c FROM appointments WHERE MONTH(appointment_date) = MONTH(CURDATE()) AND YEAR(appointment_date) = YEAR(CURDATE())")->fetch()['c'];

        $billingModel = new Billing();
        $monthlyRevenue = $billingModel->getMonthlyRevenue(12);

        $bedModel = new Bed();
        $bedStats = $bedModel->getStats();

        $pageTitle = 'รายงาน';
        $currentPage = 'reports';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/reports/index.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function patients() {
        $db = Database::getInstance()->getConnection();
        $period = $_GET['period'] ?? 'monthly';

        if ($period === 'daily') {
            $stmt = $db->query("SELECT DATE(appointment_date) as period, COUNT(DISTINCT patient_id) as count FROM appointments WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) GROUP BY DATE(appointment_date) ORDER BY period");
        } elseif ($period === 'yearly') {
            $stmt = $db->query("SELECT YEAR(appointment_date) as period, COUNT(DISTINCT patient_id) as count FROM appointments GROUP BY YEAR(appointment_date) ORDER BY period");
        } else {
            $stmt = $db->query("SELECT DATE_FORMAT(appointment_date, '%Y-%m') as period, COUNT(DISTINCT patient_id) as count FROM appointments WHERE appointment_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY DATE_FORMAT(appointment_date, '%Y-%m') ORDER BY period");
        }
        $patientStats = $stmt->fetchAll();

        $genderStmt = $db->query("SELECT gender, COUNT(*) as count FROM patients WHERE status = 'active' GROUP BY gender");
        $genderStats = $genderStmt->fetchAll();

        $ageStmt = $db->query("
            SELECT 
                CASE 
                    WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) < 18 THEN 'เด็ก (0-17)'
                    WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) BETWEEN 18 AND 35 THEN 'วัยรุ่น (18-35)'
                    WHEN TIMESTAMPDIFF(YEAR, dob, CURDATE()) BETWEEN 36 AND 60 THEN 'วัยกลางคน (36-60)'
                    ELSE 'ผู้สูงอายุ (60+)'
                END as age_group, COUNT(*) as count
            FROM patients WHERE status = 'active' AND dob IS NOT NULL
            GROUP BY age_group ORDER BY age_group
        ");
        $ageStats = $ageStmt->fetchAll();

        $pageTitle = 'รายงานผู้ป่วย';
        $currentPage = 'reports';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/reports/patients.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function revenue() {
        $billingModel = new Billing();
        $monthlyRevenue = $billingModel->getMonthlyRevenue(12);

        $db = Database::getInstance()->getConnection();
        $paymentMethodStmt = $db->query("SELECT payment_method, SUM(paid_amount) as total FROM billing WHERE payment_status IN ('paid', 'partial') AND payment_method IS NOT NULL GROUP BY payment_method");
        $paymentMethods = $paymentMethodStmt->fetchAll();

        $todayRevenue = $billingModel->getTodayRevenue();
        $monthRevStmt = $db->query("SELECT COALESCE(SUM(paid_amount), 0) as total FROM billing WHERE MONTH(issue_date) = MONTH(CURDATE()) AND YEAR(issue_date) = YEAR(CURDATE()) AND payment_status IN ('paid', 'partial')");
        $monthRevenue = $monthRevStmt->fetch()['total'];

        $pageTitle = 'รายงานรายได้';
        $currentPage = 'reports';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/reports/revenue.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function beds() {
        $bedModel = new Bed();
        $bedStats = $bedModel->getStats();
        $wards = $bedModel->getWards();
        $beds = $bedModel->getAllWithWards();

        $bedsByWard = [];
        foreach ($beds as $bed) {
            $bedsByWard[$bed['ward_name']][] = $bed;
        }

        $pageTitle = 'รายงานเตียง';
        $currentPage = 'reports';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/reports/beds.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }
}
