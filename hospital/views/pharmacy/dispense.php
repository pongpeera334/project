<!-- Dispense Prescription -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-capsule me-2"></i>จ่ายยา - ใบสั่งยา #<?= $prescription['id'] ?></h4>
        <a href="index.php?page=pharmacy" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลใบสั่งยา</h6></div>
                <div class="card-body">
                    <p><strong>ผู้ป่วย:</strong> <?= e($prescription['patient_name']) ?></p>
                    <p><strong>HN:</strong> <?= e($prescription['hn']) ?></p>
                    <p><strong>แพทย์:</strong> <?= e($prescription['doctor_name']) ?></p>
                    <p><strong>วันที่สั่ง:</strong> <?= toThaiDate($prescription['prescribed_date']) ?></p>
                    <p><strong>ค่ายารวม:</strong> <span class="text-success fw-bold"><?= formatBaht($prescription['total_cost']) ?></span></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">รายการยา</h6></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>ชื่อยา</th>
                                    <th>จำนวน</th>
                                    <th>วิธีใช้</th>
                                    <th>ความถี่</th>
                                    <th>คงเหลือ</th>
                                    <th>สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $canDispense = true; ?>
                                <?php foreach ($items as $item): ?>
                                <?php $insufficient = $item['stock_quantity'] < $item['quantity']; if ($insufficient) $canDispense = false; ?>
                                <tr class="<?= $insufficient ? 'table-danger' : '' ?>">
                                    <td><?= e($item['medicine_name']) ?></td>
                                    <td><?= $item['quantity'] ?> <?= e($item['unit']) ?></td>
                                    <td><?= e($item['dosage']) ?></td>
                                    <td><?= e($item['frequency']) ?></td>
                                    <td><?= $item['stock_quantity'] ?> <?= e($item['unit']) ?></td>
                                    <td>
                                        <?php if ($insufficient): ?>
                                        <span class="badge bg-danger">ไม่เพียงพอ</span>
                                        <?php else: ?>
                                        <span class="badge bg-success">พร้อมจ่าย</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($prescription['status'] === 'pending'): ?>
                <div class="card-footer">
                    <form method="POST" action="index.php?page=pharmacy&action=dispense&id=<?= $prescription['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <button type="submit" class="btn btn-hospital" <?= !$canDispense ? 'disabled' : '' ?> onclick="return confirm('ยืนยันการจ่ายยา?')">
                            <i class="bi bi-check2-circle me-1"></i>ยืนยันจ่ายยา
                        </button>
                        <?php if (!$canDispense): ?>
                        <span class="text-danger ms-2"><i class="bi bi-exclamation-triangle me-1"></i>ยาบางรายการมีไม่เพียงพอ</span>
                        <?php endif; ?>
                    </form>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
