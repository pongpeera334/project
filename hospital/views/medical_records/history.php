<!-- Patient Medical History Timeline -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-clock-history me-2"></i>ประวัติการรักษา - <?= e($patient['prefix'] . $patient['first_name'] . ' ' . $patient['last_name']) ?></h4>
        <div>
            <a href="index.php?page=medical_records&action=add&patient_id=<?= $patient['id'] ?>" class="btn btn-hospital"><i class="bi bi-plus me-1"></i>เพิ่มเวชระเบียน</a>
            <a href="index.php?page=patients&action=view&id=<?= $patient['id'] ?>" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
        </div>
    </div>

    <div class="card dashboard-card">
        <div class="card-body">
            <?php if (empty($records)): ?>
            <div class="text-center text-muted py-5"><i class="bi bi-inbox fs-1 d-block mb-2"></i>ยังไม่มีประวัติการรักษา</div>
            <?php else: ?>
            <div class="timeline">
                <?php foreach ($records as $rec): ?>
                <div class="timeline-item">
                    <div class="timeline-marker"></div>
                    <div class="timeline-content">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="mb-0"><?= toThaiDate($rec['visit_date']) ?></h6>
                            <a href="index.php?page=medical_records&action=view&id=<?= $rec['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-eye"></i></a>
                        </div>
                        <p class="mb-1"><strong>แพทย์:</strong> <?= e($rec['doctor_name']) ?></p>
                        <?php if ($rec['diagnosis_code']): ?>
                        <p class="mb-1"><strong>รหัส:</strong> <span class="badge bg-info"><?= e($rec['diagnosis_code']) ?></span> <?= e($rec['diagnosis_text'] ?? '') ?></p>
                        <?php endif; ?>
                        <?php if ($rec['symptoms']): ?>
                        <p class="text-muted small mb-0"><?= e(mb_substr($rec['symptoms'], 0, 100)) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
