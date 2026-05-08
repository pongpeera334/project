<!-- Patient List -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>
        <?php if ($_GET['msg'] === 'created'): ?>ลงทะเบียนผู้ป่วยสำเร็จ<?php elseif ($_GET['msg'] === 'updated'): ?>แก้ไขข้อมูลสำเร็จ<?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0"><i class="bi bi-people me-2"></i>รายชื่อผู้ป่วย <span class="badge bg-secondary"><?= $total ?></span></h5>
            <a href="index.php?page=patients&action=add" class="btn btn-hospital">
                <i class="bi bi-person-plus me-1"></i>เพิ่มผู้ป่วยใหม่
            </a>
        </div>
        <div class="card-body">
            <!-- Search & Filter -->
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="patients">
                <div class="col-md-5">
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-search"></i></span>
                        <input type="text" name="search" class="form-control" placeholder="ค้นหาชื่อ, HN, เบอร์โทร..." value="<?= e($search) ?>">
                    </div>
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">-- สถานะทั้งหมด --</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>ใช้งาน</option>
                        <option value="discharged" <?= $status === 'discharged' ? 'selected' : '' ?>>จำหน่ายแล้ว</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-funnel me-1"></i>กรอง</button>
                </div>
            </form>

            <!-- Patient Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>HN</th>
                            <th>ชื่อ-สกุล</th>
                            <th>เพศ</th>
                            <th>เบอร์โทร</th>
                            <th>กรุ๊ปเลือด</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($patients)): ?>
                        <tr><td colspan="7" class="text-center text-muted py-4">ไม่พบข้อมูลผู้ป่วย</td></tr>
                        <?php else: ?>
                        <?php foreach ($patients as $p): ?>
                        <tr>
                            <td><strong><?= e($p['hn']) ?></strong></td>
                            <td><?= e($p['prefix'] . $p['first_name'] . ' ' . $p['last_name']) ?></td>
                            <td><?= $p['gender'] === 'male' ? 'ชาย' : ($p['gender'] === 'female' ? 'หญิง' : '-') ?></td>
                            <td><?= e($p['phone']) ?></td>
                            <td><span class="badge bg-light text-dark"><?= e($p['blood_type'] ?? '-') ?></span></td>
                            <td>
                                <?php if ($p['status'] === 'active'): ?>
                                <span class="badge badge-completed">ใช้งาน</span>
                                <?php else: ?>
                                <span class="badge badge-cancelled"><?= e($p['status']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <a href="index.php?page=patients&action=view&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-success" title="ดูข้อมูล"><i class="bi bi-eye"></i></a>
                                <a href="index.php?page=patients&action=edit&id=<?= $p['id'] ?>" class="btn btn-sm btn-outline-primary" title="แก้ไข"><i class="bi bi-pencil"></i></a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($totalPages > 1): ?>
            <nav>
                <ul class="pagination justify-content-center">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <li class="page-item <?= $page == $i ? 'active' : '' ?>">
                        <a class="page-link" href="index.php?page=patients&p=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>"><?= $i ?></a>
                    </li>
                    <?php endfor; ?>
                </ul>
            </nav>
            <?php endif; ?>
        </div>
    </div>
</div>
