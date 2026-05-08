<!-- Bed Management -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>ดำเนินการสำเร็จ
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <!-- Bed Stats -->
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
                <div class="stat-card-icon" style="background: #E8F5E9; color: #2E7D32;"><i class="bi bi-check-circle"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">ว่าง</span>
                    <h3 class="stat-value text-success"><?= $bedStats['available'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background: #FFEBEE; color: #B71C1C;"><i class="bi bi-person-fill"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">มีผู้ป่วย</span>
                    <h3 class="stat-value text-danger"><?= $bedStats['occupied'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="stat-card">
                <div class="stat-card-icon" style="background: #FFF9C4; color: #F57F17;"><i class="bi bi-tools"></i></div>
                <div class="stat-card-info">
                    <span class="stat-label">ซ่อมบำรุง</span>
                    <h3 class="stat-value text-warning"><?= $bedStats['maintenance'] ?? 0 ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Bed Legend -->
    <div class="card dashboard-card mb-4">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-grid-3x3-gap me-2"></i>แผนผังเตียงผู้ป่วย</h5>
            <div class="bed-legend">
                <span class="legend-item"><span class="legend-dot bg-success"></span> ว่าง</span>
                <span class="legend-item"><span class="legend-dot bg-danger"></span> มีผู้ป่วย</span>
                <span class="legend-item"><span class="legend-dot bg-warning"></span> ซ่อมบำรุง</span>
                <span class="legend-item"><span class="legend-dot bg-info"></span> จองแล้ว</span>
            </div>
        </div>
        <div class="card-body">
            <?php foreach ($bedsByWard as $wardName => $wardBeds): ?>
            <div class="ward-section mb-4">
                <h6 class="ward-title"><?= e($wardName) ?></h6>
                <div class="bed-grid">
                    <?php foreach ($wardBeds as $bed): ?>
                    <div class="bed-cell bed-<?= $bed['status'] ?>" 
                         title="<?= e($bed['bed_number']) ?> (<?= e($bed['type']) ?>) - <?= BED_STATUSES[$bed['status']] ?? '' ?><?= !empty($bed['patient_name']) ? ' | ' . e($bed['patient_name']) : '' ?>"
                         <?php if ($bed['status'] === 'available'): ?>
                         onclick="window.location='index.php?page=beds&action=admit&bed_id=<?= $bed['id'] ?>'"
                         style="cursor:pointer;"
                         <?php elseif ($bed['status'] === 'occupied'): ?>
                         onclick="window.location='index.php?page=beds&action=discharge&bed_id=<?= $bed['id'] ?>'"
                         style="cursor:pointer;"
                         <?php endif; ?>
                    >
                        <i class="bi bi-hospital"></i>
                        <span><?= e($bed['bed_number']) ?></span>
                        <?php if ($bed['status'] === 'occupied' && !empty($bed['patient_name'])): ?>
                        <small class="bed-patient-name"><?= e(mb_substr($bed['patient_name'], 0, 10)) ?></small>
                        <?php endif; ?>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
