<!-- Discharge Patient from Bed -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-box-arrow-right me-2"></i>จำหน่ายผู้ป่วยออกจากเตียง</h4>
        <a href="index.php?page=beds" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลเตียงและผู้ป่วย</h6></div>
                <div class="card-body">
                    <p><strong>หมายเลขเตียง:</strong> <?= e($bed['bed_number']) ?></p>
                    <p><strong>ตึก:</strong> <?= e($bed['ward_name']) ?></p>
                    <p><strong>ประเภท:</strong> <?= e($bed['type']) ?></p>
                    <p><strong>ผู้ป่วย:</strong> <?= e($bed['patient_name'] ?? 'ไม่มีข้อมูล') ?></p>
                    <p><strong>วันที่เข้า:</strong> <?= $bed['admitted_date'] ? toThaiDate($bed['admitted_date']) : '-' ?></p>

                    <hr>
                    <form method="POST" action="index.php?page=beds&action=discharge">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="bed_id" value="<?= $bed['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">หมายเหตุการจำหน่าย</label>
                            <textarea class="form-control" name="notes" rows="3" placeholder="ระบุเหตุผลหรือหมายเหตุ..."></textarea>
                        </div>

                        <button type="submit" class="btn btn-danger" onclick="return confirm('ยืนยันการจำหน่ายผู้ป่วยออกจากเตียง?')">
                            <i class="bi bi-box-arrow-right me-1"></i>ยืนยันจำหน่าย
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
