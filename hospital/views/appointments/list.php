<!-- Appointment List -->
<div class="container-fluid py-4">
    <?php if (isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i>ดำเนินการสำเร็จ
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h5 class="card-title mb-0"><i class="bi bi-calendar-check me-2"></i>รายการนัดหมาย</h5>
            <div>
                <a href="index.php?page=appointments&action=calendar" class="btn btn-outline-success"><i class="bi bi-calendar3 me-1"></i>ปฏิทิน</a>
                <a href="index.php?page=appointments&action=add" class="btn btn-hospital"><i class="bi bi-plus-lg me-1"></i>เพิ่มนัดหมาย</a>
            </div>
        </div>
        <div class="card-body">
            <!-- Filters -->
            <form method="GET" class="row g-2 mb-3">
                <input type="hidden" name="page" value="appointments">
                <div class="col-md-3">
                    <input type="date" name="date" class="form-control" value="<?= e($date) ?>">
                </div>
                <div class="col-md-3">
                    <select name="status" class="form-select">
                        <option value="">-- สถานะทั้งหมด --</option>
                        <?php foreach (APPOINTMENT_STATUSES as $key => $label): ?>
                        <option value="<?= $key ?>" <?= ($status ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="doctor_id" class="form-select">
                        <option value="">-- แพทย์ทั้งหมด --</option>
                        <?php foreach ($doctors as $doc): ?>
                        <option value="<?= $doc['id'] ?>" <?= ($doctorId ?? '') == $doc['id'] ? 'selected' : '' ?>><?= e($doc['full_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-outline-success w-100"><i class="bi bi-funnel me-1"></i>กรอง</button>
                </div>
            </form>

            <!-- Appointments Table -->
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>ผู้ป่วย</th>
                            <th>แพทย์</th>
                            <th>แผนก</th>
                            <th>วันที่</th>
                            <th>เวลา</th>
                            <th>ประเภท</th>
                            <th>สถานะ</th>
                            <th class="text-center">จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($appointments)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">ไม่พบนัดหมาย</td></tr>
                        <?php else: ?>
                        <?php foreach ($appointments as $apt): ?>
                        <tr>
                            <td><?= $apt['id'] ?></td>
                            <td>
                                <strong><?= e($apt['patient_name']) ?></strong>
                                <br><small class="text-muted"><?= e($apt['hn']) ?></small>
                            </td>
                            <td><?= e($apt['doctor_name']) ?></td>
                            <td><?= e($apt['department_name']) ?></td>
                            <td><?= toThaiDate($apt['appointment_date'], 'short') ?></td>
                            <td><?= e(substr($apt['appointment_time'], 0, 5)) ?></td>
                            <td><span class="badge bg-info"><?= e($apt['type']) ?></span></td>
                            <td><span class="badge badge-<?= $apt['status'] ?>"><?= APPOINTMENT_STATUSES[$apt['status']] ?? $apt['status'] ?></span></td>
                            <td class="text-center">
                                <!-- Status Update Dropdown -->
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-success dropdown-toggle" data-bs-toggle="dropdown">
                                        <i class="bi bi-arrow-repeat"></i>
                                    </button>
                                    <ul class="dropdown-menu">
                                        <?php foreach (APPOINTMENT_STATUSES as $sKey => $sLabel): ?>
                                        <?php if ($sKey !== $apt['status']): ?>
                                        <li>
                                            <form method="POST" action="index.php?page=appointments&action=status" class="d-inline">
                                                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                                                <input type="hidden" name="appointment_id" value="<?= $apt['id'] ?>">
                                                <input type="hidden" name="status" value="<?= $sKey ?>">
                                                <button type="submit" class="dropdown-item"><?= $sLabel ?></button>
                                            </form>
                                        </li>
                                        <?php endif; ?>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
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
