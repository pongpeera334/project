<!-- Medical Record View -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-file-earmark-medical me-2"></i>รายละเอียดเวชระเบียน #<?= $record['id'] ?></h4>
        <a href="index.php?page=medical_records" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลผู้ป่วย</h6></div>
                <div class="card-body">
                    <p><strong><?= e($record['patient_name']) ?></strong></p>
                    <p class="text-muted">HN: <?= e($record['hn']) ?></p>
                    <p><strong>แพทย์:</strong> <?= e($record['doctor_name']) ?></p>
                    <p><strong>วันที่ตรวจ:</strong> <?= toThaiDate($record['visit_date']) ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card dashboard-card mb-3">
                <div class="card-header"><h6 class="mb-0">การวินิจฉัย</h6></div>
                <div class="card-body">
                    <?php if ($record['diagnosis_code']): ?>
                    <p><strong>รหัส ICD-10:</strong> <span class="badge bg-info"><?= e($record['diagnosis_code']) ?></span></p>
                    <?php endif; ?>
                    <p><strong>การวินิจฉัย:</strong> <?= e($record['diagnosis_text'] ?? '-') ?></p>
                    <hr>
                    <p><strong>อาการสำคัญ:</strong><br><?= nl2br(e($record['symptoms'] ?? '-')) ?></p>
                    <p><strong>การตรวจร่างกาย:</strong><br><?= nl2br(e($record['physical_exam'] ?? '-')) ?></p>
                    <p><strong>แผนการรักษา:</strong><br><?= nl2br(e($record['treatment_plan'] ?? '-')) ?></p>
                    <?php if ($record['notes']): ?>
                    <p><strong>หมายเหตุ:</strong><br><?= nl2br(e($record['notes'])) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($prescriptionItems)): ?>
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0"><i class="bi bi-capsule me-2"></i>รายการสั่งยา</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ชื่อยา</th>
                                    <th>จำนวน</th>
                                    <th>วิธีใช้</th>
                                    <th>ความถี่</th>
                                    <th>จำนวนวัน</th>
                                    <th>ราคา/หน่วย</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($prescriptionItems as $item): ?>
                                <tr>
                                    <td><?= e($item['medicine_name']) ?></td>
                                    <td><?= $item['quantity'] ?> <?= e($item['unit']) ?></td>
                                    <td><?= e($item['dosage']) ?></td>
                                    <td><?= e($item['frequency']) ?></td>
                                    <td><?= $item['duration_days'] ?> วัน</td>
                                    <td><?= number_format($item['unit_price'], 2) ?> บาท</td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>
