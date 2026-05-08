<!-- Transfer Patient Between Beds -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-arrow-left-right me-2"></i>ย้ายเตียงผู้ป่วย</h4>
        <a href="index.php?page=beds" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card dashboard-card">
                <div class="card-header bg-danger bg-opacity-10"><h6 class="mb-0 text-danger">เตียงปัจจุบัน</h6></div>
                <div class="card-body">
                    <p><strong>หมายเลขเตียง:</strong> <?= e($bed['bed_number']) ?></p>
                    <p><strong>ตึก:</strong> <?= e($bed['ward_name']) ?></p>
                    <p><strong>ผู้ป่วย:</strong> <?= e($bed['patient_name'] ?? '-') ?></p>
                    <p><strong>วันที่เข้า:</strong> <?= $bed['admitted_date'] ? toThaiDate($bed['admitted_date']) : '-' ?></p>
                </div>
            </div>
        </div>

        <div class="col-lg-2 d-flex align-items-center justify-content-center">
            <i class="bi bi-arrow-right fs-1 text-success"></i>
        </div>

        <div class="col-lg-5">
            <div class="card dashboard-card">
                <div class="card-header bg-success bg-opacity-10"><h6 class="mb-0 text-success">เตียงใหม่</h6></div>
                <div class="card-body">
                    <form method="POST" action="index.php?page=beds&action=transfer">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="from_bed_id" value="<?= $bed['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">เลือกเตียงปลายทาง</label>
                            <select name="to_bed_id" class="form-select" required>
                                <option value="">-- เลือกเตียง --</option>
                                <?php foreach ($availableBeds as $ab): ?>
                                <option value="<?= $ab['id'] ?>"><?= e($ab['ward_name']) ?> - <?= e($ab['bed_number']) ?> (<?= e($ab['type']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">เหตุผลการย้าย</label>
                            <textarea class="form-control" name="notes" rows="2" placeholder="ระบุเหตุผล..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-hospital w-100" onclick="return confirm('ยืนยันการย้ายเตียง?')">
                            <i class="bi bi-arrow-left-right me-1"></i>ยืนยันย้ายเตียง
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
