<!-- Revenue Report -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-cash-stack me-2"></i>รายงานรายได้</h4>
        <a href="index.php?page=reports" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light"><i class="bi bi-cash"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">รายได้วันนี้</span>
                    <h3 class="stat-value"><?= formatBaht($todayRevenue) ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light"><i class="bi bi-calendar-month"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">รายได้เดือนนี้</span>
                    <h3 class="stat-value"><?= formatBaht($monthRevenue) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Monthly Revenue Chart -->
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">รายได้รายเดือน (12 เดือนล่าสุด)</h6></div>
                <div class="card-body">
                    <canvas id="monthlyRevenueChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Payment Methods -->
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">วิธีชำระเงิน</h6></div>
                <div class="card-body">
                    <canvas id="paymentMethodChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const revData = <?= json_encode($monthlyRevenue) ?>;
    const revCtx = document.getElementById('monthlyRevenueChart');
    if (revCtx && revData.length > 0) {
        const gradient = revCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(76, 175, 80, 0.4)');
        gradient.addColorStop(1, 'rgba(76, 175, 80, 0.0)');
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: revData.map(d => d.month),
                datasets: [{
                    label: 'รายได้ (บาท)',
                    data: revData.map(d => d.revenue),
                    backgroundColor: gradient,
                    borderColor: '#2E7D32',
                    borderWidth: 1
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }

    const pmData = <?= json_encode($paymentMethods) ?>;
    const pmCtx = document.getElementById('paymentMethodChart');
    if (pmCtx && pmData.length > 0) {
        const colors = ['#2E7D32', '#4CAF50', '#81C784', '#A5D6A7', '#C8E6C9', '#66BB6A'];
        new Chart(pmCtx, {
            type: 'doughnut',
            data: {
                labels: pmData.map(d => d.payment_method || 'อื่นๆ'),
                datasets: [{ data: pmData.map(d => d.total), backgroundColor: colors }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }
});
</script>
