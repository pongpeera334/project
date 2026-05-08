<!-- Reports Dashboard -->
<div class="container-fluid py-4">
    <h4 class="mb-4"><i class="bi bi-bar-chart-line me-2"></i>รายงาน</h4>

    <div class="row g-3 mb-4">
        <!-- Patient Report Card -->
        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center py-5">
                    <i class="bi bi-people fs-1 text-success mb-3 d-block"></i>
                    <h5>รายงานผู้ป่วย</h5>
                    <p class="text-muted">สถิติผู้ป่วยรายวัน/เดือน/ปี<br>จำแนกตามเพศและอายุ</p>
                    <a href="index.php?page=reports&action=patients" class="btn btn-hospital">
                        <i class="bi bi-arrow-right me-1"></i>ดูรายงาน
                    </a>
                </div>
            </div>
        </div>

        <!-- Revenue Report Card -->
        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center py-5">
                    <i class="bi bi-cash-stack fs-1 text-success mb-3 d-block"></i>
                    <h5>รายงานรายได้</h5>
                    <p class="text-muted">รายได้รายเดือน<br>วิธีชำระเงิน</p>
                    <a href="index.php?page=reports&action=revenue" class="btn btn-hospital">
                        <i class="bi bi-arrow-right me-1"></i>ดูรายงาน
                    </a>
                </div>
            </div>
        </div>

        <!-- Bed Report Card -->
        <div class="col-md-4">
            <div class="card dashboard-card h-100">
                <div class="card-body text-center py-5">
                    <i class="bi bi-hospital fs-1 text-success mb-3 d-block"></i>
                    <h5>รายงานเตียง</h5>
                    <p class="text-muted">อัตราการครองเตียง<br>สถานะเตียงตามตึก</p>
                    <a href="index.php?page=reports&action=beds" class="btn btn-hospital">
                        <i class="bi bi-arrow-right me-1"></i>ดูรายงาน
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-graph-up me-2"></i>รายได้ 12 เดือนล่าสุด</h6></div>
                <div class="card-body">
                    <canvas id="revenueOverviewChart" height="250"></canvas>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-pie-chart me-2"></i>อัตราครองเตียง</h6></div>
                <div class="card-body">
                    <canvas id="bedOverviewChart" height="250"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Overview
    const revData = <?= json_encode($monthlyRevenue) ?>;
    const revCtx = document.getElementById('revenueOverviewChart');
    if (revCtx && revData.length > 0) {
        new Chart(revCtx, {
            type: 'bar',
            data: {
                labels: revData.map(d => d.month),
                datasets: [{
                    label: 'รายได้ (บาท)',
                    data: revData.map(d => d.revenue),
                    backgroundColor: 'rgba(76, 175, 80, 0.6)',
                    borderColor: '#2E7D32',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    // Bed Overview
    const bedStats = <?= json_encode($bedStats) ?>;
    const bedCtx = document.getElementById('bedOverviewChart');
    if (bedCtx) {
        new Chart(bedCtx, {
            type: 'doughnut',
            data: {
                labels: ['ว่าง', 'มีผู้ป่วย', 'ซ่อมบำรุง', 'จองแล้ว'],
                datasets: [{
                    data: [bedStats.available || 0, bedStats.occupied || 0, bedStats.maintenance || 0, bedStats.reserved || 0],
                    backgroundColor: ['#4CAF50', '#F44336', '#FF9800', '#2196F3']
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }
});
</script>
