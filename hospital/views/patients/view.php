<!-- Patient Profile View -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-person-badge me-2"></i>ข้อมูลผู้ป่วย</h4>
        <div>
            <a href="index.php?page=patients&action=edit&id=<?= $patient['id'] ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>แก้ไข</a>
            <a href="index.php?page=patients" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
        </div>
    </div>

    <?php if (!empty($patient['allergy'])): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle-fill me-2"></i><strong>แพ้ยา:</strong> <?= e($patient['allergy']) ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <!-- Personal Info -->
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header"><h5 class="card-title mb-0">ข้อมูลส่วนตัว</h5></div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <div class="patient-avatar"><i class="bi bi-person-circle"></i></div>
                        <h5 class="mt-2"><?= e($patient['prefix'] . $patient['first_name'] . ' ' . $patient['last_name']) ?></h5>
                        <span class="badge badge-completed"><?= e($patient['hn']) ?></span>
                    </div>
                    <ul class="list-unstyled patient-info-list">
                        <li><strong>เลขบัตรประชาชน:</strong> <?= e($patient['id_card'] ?? '-') ?></li>
                        <li><strong>วันเกิด:</strong> <?= $patient['dob'] ? toThaiDate($patient['dob']) : '-' ?></li>
                        <li><strong>เพศ:</strong> <?= $patient['gender'] === 'male' ? 'ชาย' : ($patient['gender'] === 'female' ? 'หญิง' : '-') ?></li>
                        <li><strong>กรุ๊ปเลือด:</strong> <?= e($patient['blood_type'] ?? '-') ?></li>
                        <li><strong>เบอร์โทร:</strong> <?= e($patient['phone']) ?></li>
                        <li><strong>ที่อยู่:</strong> <?= e($patient['address'] ?? '-') ?></li>
                    </ul>
                    <hr>
                    <h6>ผู้ติดต่อฉุกเฉิน</h6>
                    <ul class="list-unstyled patient-info-list">
                        <li><strong>ชื่อ:</strong> <?= e($patient['emergency_contact'] ?? '-') ?></li>
                        <li><strong>เบอร์โทร:</strong> <?= e($patient['emergency_phone'] ?? '-') ?></li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Visit History -->
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>ประวัติการเข้ารับบริการ</h5>
                    <a href="index.php?page=medical_records&action=add&patient_id=<?= $patient['id'] ?>" class="btn btn-sm btn-hospital">
                        <i class="bi bi-plus me-1"></i>เพิ่มเวชระเบียน
                    </a>
                </div>
                <div class="card-body">
                    <?php if (empty($visitHistory)): ?>
                    <div class="text-center text-muted py-4"><i class="bi bi-inbox fs-1 d-block mb-2"></i>ยังไม่มีประวัติการเข้ารับบริการ</div>
                    <?php else: ?>
                    <div class="timeline">
                        <?php foreach ($visitHistory as $visit): ?>
                        <div class="timeline-item">
                            <div class="timeline-marker"></div>
                            <div class="timeline-content">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h6 class="mb-1"><?= toThaiDate($visit['appointment_date']) ?> <?= e(substr($visit['appointment_time'], 0, 5)) ?></h6>
                                        <p class="mb-1"><strong>แพทย์:</strong> <?= e($visit['doctor_name']) ?> | <strong>แผนก:</strong> <?= e($visit['department_name']) ?></p>
                                        <?php if ($visit['chief_complaint']): ?>
                                        <p class="text-muted mb-0"><small><?= e($visit['chief_complaint']) ?></small></p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="badge badge-<?= $visit['status'] ?>"><?= APPOINTMENT_STATUSES[$visit['status']] ?? $visit['status'] ?></span>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
