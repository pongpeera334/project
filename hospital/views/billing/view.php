<!-- Billing View -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-receipt me-2"></i>ใบแจ้งหนี้ <?= e($billing['invoice_number']) ?></h4>
        <div>
            <?php if ($billing['payment_status'] !== 'paid'): ?>
            <a href="index.php?page=billing&action=pay&id=<?= $billing['id'] ?>" class="btn btn-hospital"><i class="bi bi-cash me-1"></i>ชำระเงิน</a>
            <?php endif; ?>
            <a href="index.php?page=billing&action=receipt&id=<?= $billing['id'] ?>" class="btn btn-outline-success" target="_blank"><i class="bi bi-printer me-1"></i>พิมพ์ใบเสร็จ</a>
            <a href="index.php?page=billing" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">รายละเอียดใบแจ้งหนี้</h6></div>
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <p><strong>เลขที่:</strong> <?= e($billing['invoice_number']) ?></p>
                            <p><strong>ผู้ป่วย:</strong> <?= e($billing['patient_name']) ?></p>
                            <p><strong>HN:</strong> <?= e($billing['hn']) ?></p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>วันที่ออก:</strong> <?= toThaiDate($billing['issue_date']) ?></p>
                            <p><strong>วันครบกำหนด:</strong> <?= $billing['due_date'] ? toThaiDate($billing['due_date']) : '-' ?></p>
                            <p><strong>สถานะ:</strong>
                                <?php
                                $statusClass = match($billing['payment_status']) {
                                    'paid' => 'badge-completed',
                                    'partial' => 'badge-arrived',
                                    'overdue' => 'badge-cancelled',
                                    default => 'badge-scheduled'
                                };
                                ?>
                                <span class="badge <?= $statusClass ?>"><?= PAYMENT_STATUSES[$billing['payment_status']] ?? $billing['payment_status'] ?></span>
                            </p>
                        </div>
                    </div>

                    <hr>
                    <div class="row">
                        <div class="col-md-6">
                            <h5>ยอดรวม: <span class="text-success"><?= formatBaht($billing['total_amount']) ?> บาท</span></h5>
                        </div>
                        <div class="col-md-6">
                            <h5>ชำระแล้ว: <span class="text-primary"><?= formatBaht($billing['paid_amount']) ?> บาท</span></h5>
                            <?php $remaining = $billing['total_amount'] - $billing['paid_amount']; ?>
                            <?php if ($remaining > 0): ?>
                            <p class="text-danger">คงเหลือ: <?= formatBaht($remaining) ?> บาท</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($billing['payment_method']): ?>
                    <p class="mt-2"><strong>วิธีชำระ:</strong> <?= e($billing['payment_method']) ?></p>
                    <?php endif; ?>
                    <?php if ($billing['notes']): ?>
                    <p><strong>หมายเหตุ:</strong> <?= e($billing['notes']) ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
