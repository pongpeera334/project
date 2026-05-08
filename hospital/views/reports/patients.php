<!-- Patient Statistics Report -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-people me-2"></i>รายงานผู้ป่วย</h4>
        <div>
            <a href="index.php?page=reports&action=patients&period=daily" class="btn btn-sm <?= $period === 'daily' ? 'btn-hospital' : 'btn-outline-success' ?>">รายวัน</a>
            <a href="index.php?page=reports&action=patients&period=monthly" class="btn btn-sm <?= $period === 'monthly' ? 'btn-hospital' : 'btn-outline-success' ?>">รายเดือน</a>
            <a href="index.php?page=reports&action=patients&period=yearly" class="btn btn-sm <?= $period === 'yearly' ? 'btn-hospital' : 'btn-outline-success' ?>">รายปี</a>
            <a href="index.php?page=reports" class="btn btn-sm btn-outline-secondary ms-2"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
        </div>
    </div>

    <div class="row g-3">
        <!-- Patient Trend Chart -->
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">จำนวนผู้ป่วย (<?= $period === 'daily' ? 'รายวัน' : ($period === 'yearly' ? 'รายปี' : 'รายเดือน') ?>)</h6></div>
                <div class="card-body">
                    <canvas id="patientTrendChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Gender Distribution -->
        <div class="col-lg-4">
            <div class="card dashboard-card mb-3">
                <div class="card-header"><h6 class="mb-0">จำแนกตามเพศ</h6></div>
                <div class="card-body">
                    <canvas id="genderChart" height="200"></canvas>
                </div>
            </div>

            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">จำแนกตามอายุ</h6></div>
                <div class="card-body">
                    <canvas id="ageChart" height="200"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const trendData = <?= json_encode($patientStats) ?>;
    const trendCtx = document.getElementById('patientTrendChart');
    if (trendCtx) {
        const gradient = trendCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(76, 175, 80, 0.3)');
        gradient.addColorStop(1, 'rgba(76, 175, 80, 0.0)');
        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: trendData.map(d => d.period),
                datasets: [{
                    label: 'จำนวนผู้ป่วย',
                    data: trendData.map(d => d.count),
                    borderColor: '#4CAF50',
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }

    const genderData = <?= json_encode($genderStats) ?>;
    const genderCtx = document.getElementById('genderChart');
    if (genderCtx && genderData.length > 0) {
        new Chart(genderCtx, {
            type: 'doughnut',
            data: {
                labels: genderData.map(d => d.gender === 'male' ? 'ชาย' : (d.gender === 'female' ? 'หญิง' : 'อื่นๆ')),
                datasets: [{ data: genderData.map(d => d.count), backgroundColor: ['#2196F3', '#E91E63', '#9E9E9E'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
        });
    }

    const ageData = <?= json_encode($ageStats) ?>;
    const ageCtx = document.getElementById('ageChart');
    if (ageCtx && ageData.length > 0) {
        new Chart(ageCtx, {
            type: 'bar',
            data: {
                labels: ageData.map(d => d.age_group),
                datasets: [{ label: 'จำนวน', data: ageData.map(d => d.count), backgroundColor: ['#81C784', '#4CAF50', '#2E7D32', '#1B5E20'] }]
            },
            options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
        });
    }
});
</script>
