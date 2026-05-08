<!-- Appointment Add/Edit Form -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-calendar-plus me-2"></i><?= isset($appointment) ? 'แก้ไขนัดหมาย' : 'เพิ่มนัดหมาย' ?></h4>
        <a href="index.php?page=appointments" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="card dashboard-card">
        <div class="card-body">
            <form method="POST" action="index.php?page=appointments&action=save">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ผู้ป่วย <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="patientSearch" placeholder="ค้นหาชื่อหรือ HN..." autocomplete="off">
                            <input type="hidden" name="patient_id" id="patientId" value="<?= e($appointment['patient_id'] ?? '') ?>" required>
                        </div>
                        <div id="patientResults" class="autocomplete-results"></div>
                        <div id="selectedPatient" class="mt-1" style="display:none;">
                            <span class="badge bg-success" id="selectedPatientName"></span>
                            <button type="button" class="btn btn-sm btn-link text-danger" onclick="clearPatient()"><i class="bi bi-x"></i></button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">แผนก <span class="text-danger">*</span></label>
                        <select name="department_id" class="form-select" id="departmentSelect" required>
                            <option value="">เลือกแผนก</option>
                            <?php foreach ($departments as $dept): ?>
                            <option value="<?= $dept['id'] ?>" <?= ($appointment['department_id'] ?? '') == $dept['id'] ? 'selected' : '' ?>><?= e($dept['name_th']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">แพทย์ <span class="text-danger">*</span></label>
                        <select name="doctor_id" class="form-select" required>
                            <option value="">เลือกแพทย์</option>
                            <?php foreach ($doctors as $doc): ?>
                            <option value="<?= $doc['id'] ?>" <?= ($appointment['doctor_id'] ?? '') == $doc['id'] ? 'selected' : '' ?>><?= e($doc['full_name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">วันที่ <span class="text-danger">*</span></label>
                        <input type="date" class="form-control" name="appointment_date" value="<?= e($appointment['appointment_date'] ?? date('Y-m-d')) ?>" required>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label">เวลา <span class="text-danger">*</span></label>
                        <input type="time" class="form-control" name="appointment_time" value="<?= e(isset($appointment['appointment_time']) ? substr($appointment['appointment_time'], 0, 5) : '09:00') ?>" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">ประเภท <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="OPD" <?= ($appointment['type'] ?? '') === 'OPD' ? 'selected' : '' ?>>OPD (ผู้ป่วยนอก)</option>
                            <option value="IPD" <?= ($appointment['type'] ?? '') === 'IPD' ? 'selected' : '' ?>>IPD (ผู้ป่วยใน)</option>
                            <option value="Emergency" <?= ($appointment['type'] ?? '') === 'Emergency' ? 'selected' : '' ?>>ฉุกเฉิน</option>
                        </select>
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">อาการสำคัญ</label>
                        <input type="text" class="form-control" name="chief_complaint" value="<?= e($appointment['chief_complaint'] ?? '') ?>" placeholder="ระบุอาการ...">
                    </div>

                    <div class="col-12">
                        <label class="form-label">หมายเหตุ</label>
                        <textarea class="form-control" name="notes" rows="2"><?= e($appointment['notes'] ?? '') ?></textarea>
                    </div>
                </div>

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-hospital"><i class="bi bi-check-lg me-1"></i>บันทึก</button>
                    <a href="index.php?page=appointments" class="btn btn-outline-secondary">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Patient autocomplete search
let searchTimeout;
const patientSearch = document.getElementById('patientSearch');
const patientResults = document.getElementById('patientResults');

if (patientSearch) {
    patientSearch.addEventListener('input', function() {
        clearTimeout(searchTimeout);
        const term = this.value.trim();
        if (term.length < 2) { patientResults.innerHTML = ''; return; }

        searchTimeout = setTimeout(() => {
            fetch('api/patients.php?action=search&term=' + encodeURIComponent(term))
                .then(r => r.json())
                .then(data => {
                    patientResults.innerHTML = data.map(p =>
                        '<div class="autocomplete-item" onclick="selectPatient(' + p.id + ',\'' + p.full_name.replace(/'/g, "\\'") + ' (' + p.hn + ')\')">' +
                        '<strong>' + p.hn + '</strong> - ' + p.full_name +
                        '</div>'
                    ).join('');
                })
                .catch(() => {});
        }, 300);
    });
}

function selectPatient(id, name) {
    document.getElementById('patientId').value = id;
    document.getElementById('selectedPatientName').textContent = name;
    document.getElementById('selectedPatient').style.display = 'block';
    document.getElementById('patientSearch').style.display = 'none';
    document.getElementById('patientResults').innerHTML = '';
}

function clearPatient() {
    document.getElementById('patientId').value = '';
    document.getElementById('selectedPatient').style.display = 'none';
    document.getElementById('patientSearch').style.display = 'block';
    document.getElementById('patientSearch').value = '';
}
</script>
