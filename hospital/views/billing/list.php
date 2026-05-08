<!-- Billing List -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>ดำเนินการสำเร็จ
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0"><i class="bi bi-receipt me-2"></i>รายการใบแจ้งหนี้</h5>
            <a href="index.php?page=billing&action=create" class="btn btn-hospital"><i class="bi bi-plus-lg me-1"></i>สร้างใบแจ้งหนี้</a>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="billing">
                <div class="col-md-4">
                    <select name="status" class="form-select">
                        <option value="">-- สถานะทั้งหมด --</option>
                        <?php foreach (PAYMENT_STATUSES as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($paymentStatus ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-funnel me-1"></i>กรอง</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>เลขที่ใบแจ้งหนี้</th>
                            <th>ผู้ป่วย</th>
                            <th>วันที่ออก</th>
                            <th>ยอดรวม</th>
                            <th>ชำระแล้ว</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($billings)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบใบแจ้งหนี้</td></tr>
                        <?php else: ?>
                        <?php foreach ($billings as $bill): ?>
                        <tr>
                            <td><strong><?= e($bill['invoice_number']) ?></strong></td>
                            <td>
                                <?= e($bill['patient_name']) ?>
                                <br><small class="text-muted"><?= e($bill['hn']) ?></small>
                            </td>
                            <td><?= toThaiDate($bill['issue_date'], 'short') ?></td>
                            <td class="fw-bold"><?= formatBaht($bill['total_amount']) ?></td>
                            <td><?= formatBaht($bill['paid_amount']) ?></td>
                            <td>
                                <?php
                                $statusClass = match($bill['payment_status']) {
                                    'paid' => 'badge-completed',
                                    'partial' => 'badge-arrived',
                                    'overdue' => 'badge-cancelled',
                                    default => 'badge-scheduled'
                                };
                                ?>
                                <span class="badge <?= $statusClass ?>"><?= PAYMENT_STATUSES[$bill['payment_status']] ?? $bill['payment_status'] ?></span>
                            </td>
                            <td class="text-center">
                                <a href="index.php?page=billing&action=view&id=<?= $bill['id'] ?>" class="btn btn-sm btn-outline-success" title="ดู"><i class="bi bi-eye"></i></a>
                                <?php if ($bill['payment_status'] !== 'paid'): ?>
                                <a href="index.php?page=billing&action=pay&id=<?= $bill['id'] ?>" class="btn btn-sm btn-outline-primary" title="ชำระ"><i class="bi bi-cash"></i></a>
                                <?php endif; ?>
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
