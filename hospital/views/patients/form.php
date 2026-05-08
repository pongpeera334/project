<!-- Patient Add/Edit Form -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-person-plus me-2"></i><?= $patient ? 'แก้ไขข้อมูลผู้ป่วย' : 'เพิ่มผู้ป่วยใหม่' ?></h4>
        <a href="index.php?page=patients" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="card dashboard-card">
        <div class="card-body">
            <form method="POST" action="index.php?page=patients&action=save" id="patientForm">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                <?php if ($patient): ?>
                <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                <?php endif; ?>

                <div class="row g-3">
                    <!-- HN -->
                    <div class="col-md-4">
                        <label class="form-label">หมายเลข HN</label>
                        <input type="text" class="form-control" name="hn" value="<?= e($hn) ?>" readonly>
                    </div>

                    <!-- Prefix -->
                    <div class="col-md-2">
                        <label class="form-label">คำนำหน้า <span class="text-danger">*</span></label>
                        <select name="prefix" class="form-select" required>
                            <option value="">เลือก</option>
                            <option value="นาย" <?= ($patient['prefix'] ?? '') === 'นาย' ? 'selected' : '' ?>>นาย</option>
                            <option value="นาง" <?= ($patient['prefix'] ?? '') === 'นาง' ? 'selected' : '' ?>>นาง</option>
                            <option value="นางสาว" <?= ($patient['prefix'] ?? '') === 'นางสาว' ? 'selected' : '' ?>>นางสาว</option>
                            <option value="เด็กชาย" <?= ($patient['prefix'] ?? '') === 'เด็กชาย' ? 'selected' : '' ?>>เด็กชาย</option>
                            <option value="เด็กหญิง" <?= ($patient['prefix'] ?? '') === 'เด็กหญิง' ? 'selected' : '' ?>>เด็กหญิง</option>
                        </select>
                    </div>

                    <!-- First Name -->
                    <div class="col-md-3">
                        <label class="form-label">ชื่อ <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="first_name" value="<?= e($patient['first_name'] ?? '') ?>" required>
                    </div>

                    <!-- Last Name -->
                    <div class="col-md-3">
                        <label class="form-label">นามสกุล <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" name="last_name" value="<?= e($patient['last_name'] ?? '') ?>" required>
                    </div>

                    <!-- ID Card -->
                    <div class="col-md-4">
                        <label class="form-label">เลขบัตรประชาชน</label>
                        <input type="text" class="form-control" name="id_card" value="<?= e($patient['id_card'] ?? '') ?>" maxlength="13" pattern="[0-9]{13}" title="กรุณากรอก 13 หลัก" id="idCard">
                        <div class="invalid-feedback" id="idCardError">เลขบัตรประชาชนไม่ถูกต้อง</div>
                    </div>

                    <!-- Date of Birth -->
                    <div class="col-md-3">
                        <label class="form-label">วันเกิด</label>
                        <input type="date" class="form-control" name="dob" value="<?= e($patient['dob'] ?? '') ?>">
                    </div>

                    <!-- Gender -->
                    <div class="col-md-2">
                        <label class="form-label">เพศ</label>
                        <select name="gender" class="form-select">
                            <option value="">เลือก</option>
                            <option value="male" <?= ($patient['gender'] ?? '') === 'male' ? 'selected' : '' ?>>ชาย</option>
                            <option value="female" <?= ($patient['gender'] ?? '') === 'female' ? 'selected' : '' ?>>หญิง</option>
                        </select>
                    </div>

                    <!-- Blood Type -->
                    <div class="col-md-3">
                        <label class="form-label">กรุ๊ปเลือด</label>
                        <select name="blood_type" class="form-select">
                            <option value="unknown">ไม่ทราบ</option>
                            <?php foreach (['A', 'B', 'AB', 'O'] as $bt): ?>
                            <option value="<?= $bt ?>" <?= ($patient['blood_type'] ?? '') === $bt ? 'selected' : '' ?>><?= $bt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Phone -->
                    <div class="col-md-4">
                        <label class="form-label">เบอร์โทรศัพท์ <span class="text-danger">*</span></label>
                        <input type="tel" class="form-control" name="phone" value="<?= e($patient['phone'] ?? '') ?>" required>
                    </div>

                    <!-- Address -->
                    <div class="col-md-8">
                        <label class="form-label">ที่อยู่</label>
                        <textarea class="form-control" name="address" rows="2"><?= e($patient['address'] ?? '') ?></textarea>
                    </div>

                    <!-- Emergency Contact -->
                    <div class="col-md-6">
                        <label class="form-label">ผู้ติดต่อฉุกเฉิน</label>
                        <input type="text" class="form-control" name="emergency_contact" value="<?= e($patient['emergency_contact'] ?? '') ?>">
                    </div>

                    <!-- Emergency Phone -->
                    <div class="col-md-6">
                        <label class="form-label">เบอร์โทรฉุกเฉิน</label>
                        <input type="tel" class="form-control" name="emergency_phone" value="<?= e($patient['emergency_phone'] ?? '') ?>">
                    </div>

                    <!-- Allergy -->
                    <div class="col-12">
                        <label class="form-label">ประวัติแพ้ยา / สารอื่นๆ</label>
                        <textarea class="form-control" name="allergy" rows="2" placeholder="ระบุชื่อยาหรือสารที่แพ้..."><?= e($patient['allergy'] ?? '') ?></textarea>
                    </div>
                </div>

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-hospital"><i class="bi bi-check-lg me-1"></i>บันทึก</button>
                    <a href="index.php?page=patients" class="btn btn-outline-secondary">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Thai ID card checksum validation
document.getElementById('idCard')?.addEventListener('blur', function() {
    const id = this.value;
    if (id.length !== 13) return;

    let sum = 0;
    for (let i = 0; i < 12; i++) {
        sum += parseInt(id[i]) * (13 - i);
    }
    const check = (11 - (sum % 11)) % 10;
    if (check !== parseInt(id[12])) {
        this.classList.add('is-invalid');
    } else {
        this.classList.remove('is-invalid');
        this.classList.add('is-valid');
    }
});
</script>
