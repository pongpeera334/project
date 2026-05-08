<!-- Medicine Inventory -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>บันทึกสำเร็จ
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0"><i class="bi bi-box-seam me-2"></i>คลังยาและเวชภัณฑ์</h5>
            <a href="index.php?page=pharmacy" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="pharmacy">
                <input type="hidden" name="action" value="inventory">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="ค้นหาชื่อยา, รหัส..." value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="category" class="form-select">
                        <option value="">-- หมวดหมู่ทั้งหมด --</option>
                        <?php foreach ($categories as $cat): ?>
                        <option value="<?= e($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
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
                            <th>รหัส</th>
                            <th>ชื่อยา</th>
                            <th>หมวดหมู่</th>
                            <th>หน่วย</th>
                            <th>ราคา</th>
                            <th>คงเหลือ</th>
                            <th>วันหมดอายุ</th>
                            <th>สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($medicines)): ?>
                        <tr><td colspan="8" class="text-center text-muted py-4">ไม่พบข้อมูลยา</td></tr>
                        <?php else: ?>
                        <?php foreach ($medicines as $med): ?>
                        <?php
                        $isLow = $med['stock_quantity'] <= $med['reorder_level'];
                        $isExpiring = $med['expiry_date'] && strtotime($med['expiry_date']) <= strtotime('+90 days');
                        $isExpired = $med['expiry_date'] && strtotime($med['expiry_date']) < time();
                        ?>
                        <tr class="<?= $isExpired ? 'table-danger' : ($isLow ? 'table-warning' : '') ?>">
                            <td><strong><?= e($med['code']) ?></strong></td>
                            <td>
                                <?= e($med['name']) ?>
                                <?php if ($med['name_generic']): ?>
                                <br><small class="text-muted"><?= e($med['name_generic']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td><?= e($med['category']) ?></td>
                            <td><?= e($med['unit']) ?></td>
                            <td><?= number_format($med['unit_price'], 2) ?></td>
                            <td>
                                <?= $med['stock_quantity'] ?>
                                <?php if ($isLow): ?>
                                <span class="badge bg-danger ms-1">ต่ำ</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($med['expiry_date']): ?>
                                <span class="<?= $isExpired ? 'text-danger fw-bold' : ($isExpiring ? 'text-warning' : '') ?>">
                                    <?= toThaiDate($med['expiry_date'], 'short') ?>
                                </span>
                                <?php if ($isExpired): ?><span class="badge bg-danger ms-1">หมดอายุ</span><?php endif; ?>
                                <?php else: ?>-<?php endif; ?>
                            </td>
                            <td><span class="badge <?= $med['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= $med['status'] === 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน' ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
