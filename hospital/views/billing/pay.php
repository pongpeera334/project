<!-- Payment Form -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-cash me-2"></i>ชำระเงิน - <?= e($billing['invoice_number']) ?></h4>
        <a href="index.php?page=billing" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลใบแจ้งหนี้</h6></div>
                <div class="card-body">
                    <p><strong>เลขที่:</strong> <?= e($billing['invoice_number']) ?></p>
                    <p><strong>ผู้ป่วย:</strong> <?= e($billing['patient_name']) ?></p>
                    <p><strong>HN:</strong> <?= e($billing['hn']) ?></p>
                    <hr>
                    <p><strong>ยอดรวม:</strong> <span class="fs-5 fw-bold text-success"><?= formatBaht($billing['total_amount']) ?> บาท</span></p>
                    <p><strong>ชำระแล้ว:</strong> <?= formatBaht($billing['paid_amount']) ?> บาท</p>
                    <?php $remaining = $billing['total_amount'] - $billing['paid_amount']; ?>
                    <p><strong>คงเหลือ:</strong> <span class="text-danger fw-bold"><?= formatBaht($remaining) ?> บาท</span></p>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ชำระเงิน</h6></div>
                <div class="card-body">
                    <form method="POST" action="index.php?page=billing&action=pay&id=<?= $billing['id'] ?>">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">จำนวนเงินที่ชำระ (บาท) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control form-control-lg" name="amount" step="0.01" min="0.01" max="<?= $remaining ?>" value="<?= $remaining ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">วิธีชำระเงิน <span class="text-danger">*</span></label>
                                <select name="payment_method" class="form-select form-select-lg" required>
                                    <option value="เงินสด">เงินสด</option>
                                    <option value="บัตรเครดิต">บัตรเครดิต</option>
                                    <option value="บัตรเดบิต">บัตรเดบิต</option>
                                    <option value="โอนเงิน">โอนเงิน</option>
                                    <option value="PromptPay">PromptPay</option>
                                    <option value="สิทธิ์ประกัน">สิทธิ์ประกัน</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">หมายเหตุ</label>
                                <textarea class="form-control" name="notes" rows="2"></textarea>
                            </div>
                        </div>

                        <hr>
                        <button type="submit" class="btn btn-hospital btn-lg" onclick="return confirm('ยืนยันการชำระเงิน?')">
                            <i class="bi bi-check-circle me-1"></i>ยืนยันชำระเงิน
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
