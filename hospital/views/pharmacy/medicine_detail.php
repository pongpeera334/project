<!-- Medicine Detail -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-capsule me-2"></i>รายละเอียดยา</h4>
        <a href="index.php?page=pharmacy&action=inventory" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-6">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลยา</h6></div>
                <div class="card-body">
                    <ul class="list-unstyled patient-info-list">
                        <li><strong>รหัสยา:</strong> <?= e($medicine['code']) ?></li>
                        <li><strong>ชื่อยา:</strong> <?= e($medicine['name']) ?></li>
                        <li><strong>ชื่อสามัญ:</strong> <?= e($medicine['name_generic'] ?? '-') ?></li>
                        <li><strong>หมวดหมู่:</strong> <?= e($medicine['category']) ?></li>
                        <li><strong>หน่วย:</strong> <?= e($medicine['unit']) ?></li>
                        <li><strong>ราคาต่อหน่วย:</strong> <?= number_format($medicine['unit_price'], 2) ?> บาท</li>
                        <li><strong>คงเหลือ:</strong> <?= $medicine['stock_quantity'] ?></li>
                        <li><strong>จุดสั่งซื้อ:</strong> <?= $medicine['reorder_level'] ?></li>
                        <li><strong>วันหมดอายุ:</strong> <?= $medicine['expiry_date'] ? toThaiDate($medicine['expiry_date']) : '-' ?></li>
                        <li><strong>เงื่อนไขเก็บรักษา:</strong> <?= e($medicine['storage_condition'] ?? '-') ?></li>
                        <li><strong>สถานะ:</strong> <span class="badge <?= $medicine['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>"><?= $medicine['status'] === 'active' ? 'ใช้งาน' : 'ไม่ใช้งาน' ?></span></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
