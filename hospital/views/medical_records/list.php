<!-- Medical Records List -->
<div class="container-fluid py-4">
    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-file-earmark-medical me-2"></i>เวชระเบียน</h5>
            <a href="index.php?page=medical_records&action=add" class="btn btn-hospital"><i class="bi bi-plus-lg me-1"></i>เพิ่มเวชระเบียน</a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ผู้ป่วย</th>
                            <th>แพทย์</th>
                            <th>วันที่ตรวจ</th>
                            <th>รหัสวินิจฉัย</th>
                            <th>การวินิจฉัย</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($records)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบเวชระเบียน</td></tr>
                        <?php else: ?>
                        <?php foreach ($records as $rec): ?>
                        <tr>
                            <td><?= $rec['id'] ?></td>
                            <td>
                                <strong><?= e($rec['patient_name']) ?></strong>
                                <br><small class="text-muted"><?= e($rec['hn']) ?></small>
                            </td>
                            <td><?= e($rec['doctor_name']) ?></td>
                            <td><?= toThaiDate($rec['visit_date'], 'short') ?></td>
                            <td><span class="badge bg-light text-dark"><?= e($rec['diagnosis_code'] ?? '-') ?></span></td>
                            <td><?= e(mb_substr($rec['diagnosis_text'] ?? '-', 0, 50)) ?></td>
                            <td class="text-center">
                                <a href="index.php?page=medical_records&action=view&id=<?= $rec['id'] ?>" class="btn btn-sm btn-outline-success"><i class="bi bi-eye"></i></a>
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
