<!-- Bed Occupancy Report -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-hospital me-2"></i>รายงานเตียง</h4>
        <a href="index.php?page=reports" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <!-- Overall Stats -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light"><i class="bi bi-hospital-fill"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">เตียงทั้งหมด</span>
                    <h3 class="stat-value"><?= $bedStats['total'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background:#E8F5E9;color:#2E7D32;"><i class="bi bi-check-circle"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">ว่าง</span>
                    <h3 class="stat-value text-success"><?= $bedStats['available'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background:#FFEBEE;color:#B71C1C;"><i class="bi bi-person-fill"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">มีผู้ป่วย</span>
                    <h3 class="stat-value text-danger"><?= $bedStats['occupied'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background:#E3F2FD;color:#1565C0;"><i class="bi bi-percent"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">อัตราครองเตียง</span>
                    <?php $occRate = ($bedStats['total'] ?? 0) > 0 ? round((($bedStats['occupied'] ?? 0) / $bedStats['total']) * 100, 1) : 0; ?>
                    <h3 class="stat-value"><?= $occRate ?>%</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Occupancy Chart -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">สถานะเตียงทั้งหมด</h6></div>
                <div class="card-body">
                    <canvas id="bedStatusChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Ward Breakdown -->
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">สถานะตามตึก</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ตึก</th>
                                    <th>ชั้น</th>
                                    <th>ความจุ</th>
                                    <th>ครอง</th>
                                    <th>อัตรา</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($wards as $ward): ?>
                                <?php $wRate = $ward['capacity'] > 0 ? round(($ward['current_occupancy'] / $ward['capacity']) * 100) : 0; ?>
                                <tr>
                                    <td><strong><?= e($ward['name_th']) ?></strong></td>
                                    <td>ชั้น <?= $ward['floor'] ?></td>
                                    <td><?= $ward['capacity'] ?></td>
                                    <td><?= $ward['current_occupancy'] ?></td>
                                    <td>
                                        <div class="progress" style="height:8px;width:80px;">
                                            <div class="progress-bar <?= $wRate > 80 ? 'bg-danger' : ($wRate > 50 ? 'bg-warning' : 'bg-success') ?>" style="width:<?= $wRate ?>%"></div>
                                        </div>
                                        <small><?= $wRate ?>%</small>
                                    </td>
                                    <td>
                                        <?php if ($wRate > 80): ?>
                                        <span class="badge bg-danger">เกือบเต็ม</span>
                                        <?php elseif ($wRate > 50): ?>
                                        <span class="badge bg-warning text-dark">ปานกลาง</span>
                                        <?php else: ?>
                                        <span class="badge bg-success">ปกติ</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const bedStats = <?= json_encode($bedStats) ?>;
    const ctx = document.getElementById('bedStatusChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['ว่าง', 'มีผู้ป่วย', 'ซ่อมบำรุง', 'จองแล้ว'],
                datasets: [{
                    data: [bedStats.available || 0, bedStats.occupied || 0, bedStats.maintenance || 0, bedStats.reserved || 0],
                    backgroundColor: ['#4CAF50', '#F44336', '#FF9800', '#2196F3'],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { padding: 15 } } }
            }
        });
    }
});
</script>
