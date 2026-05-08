<!-- Pharmacy Queue -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>
        <?php if ($_GET['msg'] === 'dispensed'): ?>จ่ายยาสำเร็จ<?php else: ?>ดำเนินการสำเร็จ<?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="card dashboard-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0"><i class="bi bi-clock me-2"></i>ใบสั่งยารอจ่าย</h5>
                    <span class="badge bg-warning text-dark"><?= count($pendingPrescriptions) ?> รายการ</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>ผู้ป่วย</th>
                                    <th>แพทย์</th>
                                    <th>วันที่สั่ง</th>
                                    <th>ค่ายา</th>
                                    <th class="text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($pendingPrescriptions)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-4">ไม่มีใบสั่งยารอจ่าย</td></tr>
                                <?php else: ?>
                                <?php foreach ($pendingPrescriptions as $presc): ?>
                                <tr>
                                    <td><?= $presc['id'] ?></td>
                                    <td>
                                        <strong><?= e($presc['patient_name']) ?></strong>
                                        <br><small class="text-muted"><?= e($presc['hn']) ?></small>
                                    </td>
                                    <td><?= e($presc['doctor_name']) ?></td>
                                    <td><?= toThaiDate($presc['prescribed_date'], 'short') ?></td>
                                    <td><?= formatBaht($presc['total_cost']) ?></td>
                                    <td class="text-center">
                                        <a href="index.php?page=pharmacy&action=dispense&id=<?= $presc['id'] ?>" class="btn btn-sm btn-hospital">
                                            <i class="bi bi-check2-circle me-1"></i>จ่ายยา
                                        </a>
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

        <div class="col-md-6">
            <div class="card dashboard-card h-100">
                <div class="card-header"><h5 class="card-title mb-0"><i class="bi bi-lightning me-2"></i>ทางลัด</h5></div>
                <div class="card-body">
                    <div class="d-grid gap-2">
                        <a href="index.php?page=pharmacy&action=inventory" class="btn btn-outline-success btn-lg">
                            <i class="bi bi-box-seam me-2"></i>คลังยาและเวชภัณฑ์
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
