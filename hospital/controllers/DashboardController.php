<?php
/**
 * Dashboard Controller
 * แสดงหน้า Dashboard หลัก
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/Patient.php';
require_once __DIR__ . '/../models/Appointment.php';
require_once __DIR__ . '/../models/Bed.php';
require_once __DIR__ . '/../models/Billing.php';
require_once __DIR__ . '/../models/Medicine.php';

class DashboardController {

    public function index() {
        $patientModel = new Patient();
        $appointmentModel = new Appointment();
        $bedModel = new Bed();
        $billingModel = new Billing();
        $medicineModel = new Medicine();

        // Stats cards data
        $todayPatients = $patientModel->getTodayCount();
        $yesterdayPatients = $patientModel->getYesterdayCount();
        $patientChange = $yesterdayPatients > 0
            ? round((($todayPatients - $yesterdayPatients) / $yesterdayPatients) * 100, 1)
            : 0;

        $bedStats = $bedModel->getStats();
        $todayAppointments = $appointmentModel->getTodayCount();
        $appointmentStatusBreakdown = $appointmentModel->getTodayStatusBreakdown();
        $todayRevenue = $billingModel->getTodayRevenue();

        // Chart data
        $visitsLast30Days = $appointmentModel->getVisitsLast30Days();
        $departmentDistribution = $appointmentModel->getDepartmentDistribution();

        // Tables
        $recentAppointments = $appointmentModel->getToday(10);
        $lowStockMedicines = $medicineModel->getLowStock();

        // Bed occupancy grid
        $bedsWithWards = $bedModel->getAllWithWards();
        $wards = $bedModel->getWards();

        // Page title
        $pageTitle = 'แดชบอร์ด';
        $currentPage = 'dashboard';

        require_once __DIR__ . '/../views/layouts/header.php';
        require_once __DIR__ . '/../views/layouts/sidebar.php';
        require_once __DIR__ . '/../views/dashboard/index.php';
        require_once __DIR__ . '/../views/layouts/footer.php';
    }
}
