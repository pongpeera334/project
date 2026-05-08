<!-- Dashboard Main Content -->
<div class="container-fluid py-4">

    <!-- Stats Cards Row -->
    <div class="row g-3 mb-4">
        <!-- Patients Today -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light">
                    <i class="bi bi-people-fill"></i>
                </div>
                <div class="stat-card-info">
                    <span class="stat-label">ผู้ป่วยวันนี้</span>
                    <h3 class="stat-value" data-counter="<?= $todayPatients ?>">0</h3>
                    <span class="stat-change <?= $patientChange >= 0 ? 'text-success' : 'text-danger' ?>">
                        <i class="bi bi-<?= $patientChange >= 0 ? 'arrow-up' : 'arrow-down' ?>"></i>
                        <?= abs($patientChange) ?>% จากเมื่อวาน
                    </span>
                </div>
            </div>
        </div>

        <!-- Beds Available -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light">
                    <i class="bi bi-hospital-fill"></i>
                </div>
                <div class="stat-card-info">
                    <span class="stat-label">เตียงว่าง</span>
                    <h3 class="stat-value">
                        <span data-counter="<?= $bedStats['available'] ?? 0 ?>">0</span>
                        <small class="text-muted">/ <?= $bedStats['total'] ?? 0 ?></small>
                    </h3>
                    <?php
                    $bedTotal = $bedStats['total'] ?? 1;
                    $bedAvail = $bedStats['available'] ?? 0;
                    $bedPercent = round(($bedAvail / max($bedTotal, 1)) * 100);
                    ?>
                    <div class="progress mt-1" style="height: 6px;">
                        <div class="progress-bar bg-success" style="width: <?= $bedPercent ?>%"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Appointments Today -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light">
                    <i class="bi bi-calendar-check-fill"></i>
                </div>
                <div class="stat-card-info">
                    <span class="stat-label">นัดหมายวันนี้</span>
                    <h3 class="stat-value" data-counter="<?= $todayAppointments ?>">0</h3>
                    <div class="mini-status-bar">
                        <?php foreach ($appointmentStatusBreakdown as $s): ?>
                        <span class="badge badge-<?= $s['status'] ?> me-1"><?= APPOINTMENT_STATUSES[$s['status']] ?? $s['status'] ?> <?= $s['count'] ?></span>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Revenue Today -->
        <div class="col-xl-3 col-md-6">
            <div class="stat-card">
                <div class="stat-card-icon bg-green-light">
                    <i class="bi bi-cash-stack"></i>
                </div>
                <div class="stat-card-info">
                    <span class="stat-label">รายได้วันนี้</span>
                    <h3 class="stat-value"><?= formatBaht($todayRevenue) ?></h3>
                    <span class="text-muted"><i class="bi bi-currency-exchange"></i> บาท</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row g-3 mb-4">
        <!-- Patient Visits Chart -->
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-graph-up me-2"></i>จำนวนผู้ป่วย 30 วันล่าสุด</h5>
                </div>
                <div class="card-body">
                    <canvas id="visitsChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <!-- Department Distribution -->
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><i class="bi bi-pie-chart me-2"></i>แผนกวันนี้</h5>
                </div>
                <div class="card-body">
                    <canvas id="deptChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Tables Row -->
    <div class="row g-3 mb-4">
        <!-- Recent Appointments -->
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>นัดหมายวันนี้</h5>
                    <a href="index.php?page=appointments" class="btn btn-sm btn-outline-success">ดูทั้งหมด</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ผู้ป่วย</th>
                                    <th>แพทย์</th>
                                    <th>แผนก</th>
                                    <th>เวลา</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($recentAppointments)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">ไม่มีนัดหมายวันนี้</td></tr>
                                <?php else: ?>
                                <?php foreach ($recentAppointments as $apt): ?>
                                <tr>
                                    <td>
                                        <strong><?= e($apt['patient_name']) ?></strong>
                                        <br><small class="text-muted"><?= e($apt['hn']) ?></small>
                                    </td>
                                    <td><?= e($apt['doctor_name']) ?></td>
                                    <td><?= e($apt['department_name']) ?></td>
                                    <td><?= e(substr($apt['appointment_time'], 0, 5)) ?></td>
                                    <td><span class="badge badge-<?= $apt['status'] ?>"><?= APPOINTMENT_STATUSES[$apt['status']] ?? $apt['status'] ?></span></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Low Stock Medicines -->
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-exclamation-triangle me-2 text-warning"></i>ยาใกล้หมด</h5>
                    <a href="index.php?page=pharmacy&action=inventory" class="btn btn-sm btn-outline-success">ดูทั้งหมด</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ชื่อยา</th>
                                    <th>คงเหลือ</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($lowStockMedicines)): ?>
                                <tr><td colspan="3" class="text-center text-muted py-4">ไม่มียาใกล้หมด</td></tr>
                                <?php else: ?>
                                <?php foreach (array_slice($lowStockMedicines, 0, 8) as $med): ?>
                                <tr>
                                    <td><?= e($med['name']) ?></td>
                                    <td><?= $med['stock_quantity'] ?> <?= e($med['unit']) ?></td>
                                    <td>
                                        <?php if ($med['stock_quantity'] <= 0): ?>
                                        <span class="badge bg-danger">หมด</span>
                                        <?php else: ?>
                                        <span class="badge bg-warning text-dark">ต่ำ</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bed Occupancy Grid -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-grid-3x3-gap me-2"></i>สถานะเตียงผู้ป่วย</h5>
                    <div class="bed-legend">
                        <span class="legend-item"><span class="legend-dot bg-success"></span> ว่าง</span>
                        <span class="legend-item"><span class="legend-dot bg-danger"></span> มีผู้ป่วย</span>
                        <span class="legend-item"><span class="legend-dot bg-warning"></span> ซ่อมบำรุง</span>
                        <span class="legend-item"><span class="legend-dot bg-info"></span> จองแล้ว</span>
                    </div>
                </div>
                <div class="card-body">
                    <?php
                    $bedsByWardDash = [];
                    foreach ($bedsWithWards as $b) {
                        $bedsByWardDash[$b['ward_name']][] = $b;
                    }
                    ?>
                    <?php foreach ($bedsByWardDash as $wardName => $wardBeds): ?>
                    <div class="ward-section mb-3">
                        <h6 class="ward-title"><?= e($wardName) ?></h6>
                        <div class="bed-grid">
                            <?php foreach ($wardBeds as $bed): ?>
                            <div class="bed-cell bed-<?= $bed['status'] ?>" title="<?= e($bed['bed_number']) ?> - <?= BED_STATUSES[$bed['status']] ?? '' ?><?= $bed['patient_name'] ? ' (' . e($bed['patient_name']) . ')' : '' ?>">
                                <i class="bi bi-hospital"></i>
                                <span><?= e($bed['bed_number']) ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="quick-actions">
        <a href="index.php?page=patients&action=add" class="btn btn-hospital btn-quick-action" title="เพิ่มผู้ป่วย">
            <i class="bi bi-person-plus"></i>
        </a>
        <a href="index.php?page=appointments&action=add" class="btn btn-hospital btn-quick-action" title="นัดหมาย">
            <i class="bi bi-calendar-plus"></i>
        </a>
        <a href="index.php?page=pharmacy" class="btn btn-hospital btn-quick-action" title="จ่ายยา">
            <i class="bi bi-capsule"></i>
        </a>
    </div>
</div>

<!-- Chart.js Data -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Visits Line Chart
    const visitsData = <?= json_encode($visitsLast30Days) ?>;
    const visitsLabels = visitsData.map(d => {
        const date = new Date(d.date);
        return date.getDate() + '/' + (date.getMonth() + 1);
    });
    const visitsCounts = visitsData.map(d => d.count);

    const visitsCtx = document.getElementById('visitsChart');
    if (visitsCtx) {
        const gradient = visitsCtx.getContext('2d').createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(76, 175, 80, 0.3)');
        gradient.addColorStop(1, 'rgba(76, 175, 80, 0.0)');

        new Chart(visitsCtx, {
            type: 'line',
            data: {
                labels: visitsLabels,
                datasets: [{
                    label: 'จำนวนผู้ป่วย',
                    data: visitsCounts,
                    borderColor: '#4CAF50',
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointBackgroundColor: '#2E7D32'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: 'rgba(0,0,0,0.05)' } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Department Doughnut Chart
    const deptData = <?= json_encode($departmentDistribution) ?>;
    const deptCtx = document.getElementById('deptChart');
    if (deptCtx && deptData.length > 0) {
        const colors = ['#2E7D32', '#4CAF50', '#81C784', '#A5D6A7', '#C8E6C9'];
        new Chart(deptCtx, {
            type: 'doughnut',
            data: {
                labels: deptData.map(d => d.department),
                datasets: [{
                    data: deptData.map(d => d.count),
                    backgroundColor: colors.slice(0, deptData.length),
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom', labels: { padding: 15, font: { family: 'Sarabun' } } }
                }
            }
        });
    } else if (deptCtx) {
        deptCtx.parentElement.innerHTML = '<div class="text-center text-muted py-5"><i class="bi bi-pie-chart fs-1 mb-2 d-block"></i>ไม่มีข้อมูลวันนี้</div>';
    }
});
</script>
