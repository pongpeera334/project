<!-- Medical Record Form -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-file-earmark-medical me-2"></i>เพิ่มเวชระเบียน</h4>
        <a href="index.php?page=medical_records" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <form method="POST" action="index.php?page=medical_records&action=save">
        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

        <div class="row g-3">
            <!-- Patient & Doctor Info -->
            <div class="col-lg-4">
                <div class="card dashboard-card">
                    <div class="card-header"><h6 class="mb-0">ข้อมูลผู้ป่วย</h6></div>
                    <div class="card-body">
                        <?php if ($patient): ?>
                        <input type="hidden" name="patient_id" value="<?= $patient['id'] ?>">
                        <p><strong><?= e($patient['prefix'] . $patient['first_name'] . ' ' . $patient['last_name']) ?></strong></p>
                        <p class="text-muted">HN: <?= e($patient['hn']) ?></p>
                        <?php if ($patient['allergy']): ?>
                        <div class="alert alert-danger py-1 px-2 small"><i class="bi bi-exclamation-triangle me-1"></i>แพ้: <?= e($patient['allergy']) ?></div>
                        <?php endif; ?>
                        <?php else: ?>
                        <div class="mb-3">
                            <input type="text" class="form-control" id="patientSearchMR" placeholder="ค้นหาผู้ป่วย..." autocomplete="off">
                            <input type="hidden" name="patient_id" id="patientIdMR" required>
                            <div id="patientResultsMR" class="autocomplete-results"></div>
                            <div id="selectedPatientMR" class="mt-1" style="display:none;">
                                <span class="badge bg-success" id="selectedPatientNameMR"></span>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="mb-3">
                            <label class="form-label">แพทย์ผู้ตรวจ</label>
                            <select name="doctor_id" class="form-select" required>
                                <?php foreach ($doctors as $doc): ?>
                                <option value="<?= $doc['id'] ?>" <?= ($_SESSION['user_id'] ?? '') == $doc['id'] ? 'selected' : '' ?>><?= e($doc['full_name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">วันที่ตรวจ</label>
                            <input type="date" class="form-control" name="visit_date" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- EMR Form -->
            <div class="col-lg-8">
                <div class="card dashboard-card mb-3">
                    <div class="card-header"><h6 class="mb-0">การตรวจและวินิจฉัย</h6></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label">รหัส ICD-10</label>
                                <input type="text" class="form-control" name="diagnosis_code" placeholder="เช่น J06.9" id="icdCode">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label">การวินิจฉัย</label>
                                <input type="text" class="form-control" name="diagnosis_text" placeholder="ระบุการวินิจฉัย...">
                            </div>
                            <div class="col-12">
                                <label class="form-label">อาการสำคัญ</label>
                                <textarea class="form-control" name="symptoms" rows="3" placeholder="ระบุอาการ..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">การตรวจร่างกาย</label>
                                <textarea class="form-control" name="physical_exam" rows="3" placeholder="ผลการตรวจร่างกาย..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">แผนการรักษา</label>
                                <textarea class="form-control" name="treatment_plan" rows="3" placeholder="แผนการรักษา..."></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label">หมายเหตุ</label>
                                <textarea class="form-control" name="notes" rows="2"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Prescription Builder -->
                <div class="card dashboard-card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h6 class="mb-0"><i class="bi bi-capsule me-2"></i>สั่งยา</h6>
                        <button type="button" class="btn btn-sm btn-outline-success" id="addMedicineRow"><i class="bi bi-plus me-1"></i>เพิ่มรายการยา</button>
                    </div>
                    <div class="card-body">
                        <div id="medicineRows">
                            <!-- Dynamic medicine rows added here -->
                        </div>
                        <div id="noMedicine" class="text-center text-muted py-3">
                            <i class="bi bi-capsule fs-4 d-block mb-1"></i>
                            <small>คลิก "เพิ่มรายการยา" เพื่อสั่งยา</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3 d-flex gap-2">
            <button type="submit" class="btn btn-hospital"><i class="bi bi-check-lg me-1"></i>บันทึก</button>
            <a href="index.php?page=medical_records" class="btn btn-outline-secondary">ยกเลิก</a>
        </div>
    </form>
</div>

<script>
let medRowIndex = 0;
document.getElementById('addMedicineRow')?.addEventListener('click', function() {
    document.getElementById('noMedicine').style.display = 'none';
    const row = document.createElement('div');
    row.className = 'row g-2 mb-2 medicine-row align-items-end';
    row.innerHTML = `
        <div class="col-md-3">
            <label class="form-label small">ชื่อยา</label>
            <input type="text" class="form-control form-control-sm med-search" data-idx="${medRowIndex}" placeholder="ค้นหายา..." autocomplete="off">
            <input type="hidden" name="medicines[${medRowIndex}][medicine_id]" class="med-id">
            <div class="autocomplete-results med-results"></div>
        </div>
        <div class="col-md-2">
            <label class="form-label small">จำนวน</label>
            <input type="number" class="form-control form-control-sm" name="medicines[${medRowIndex}][quantity]" value="1" min="1">
        </div>
        <div class="col-md-2">
            <label class="form-label small">วิธีใช้</label>
            <input type="text" class="form-control form-control-sm" name="medicines[${medRowIndex}][dosage]" placeholder="เช่น 1x3">
        </div>
        <div class="col-md-2">
            <label class="form-label small">ความถี่</label>
            <select class="form-select form-select-sm" name="medicines[${medRowIndex}][frequency]">
                <option value="วันละ 1 ครั้ง">วันละ 1 ครั้ง</option>
                <option value="วันละ 2 ครั้ง">วันละ 2 ครั้ง</option>
                <option value="วันละ 3 ครั้ง" selected>วันละ 3 ครั้ง</option>
                <option value="วันละ 4 ครั้ง">วันละ 4 ครั้ง</option>
                <option value="เมื่อมีอาการ">เมื่อมีอาการ</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small">จำนวนวัน</label>
            <input type="number" class="form-control form-control-sm" name="medicines[${medRowIndex}][duration_days]" value="7" min="1">
        </div>
        <div class="col-md-1">
            <button type="button" class="btn btn-sm btn-outline-danger w-100" onclick="this.closest('.medicine-row').remove()"><i class="bi bi-trash"></i></button>
        </div>
    `;
    document.getElementById('medicineRows').appendChild(row);

    // Medicine search for this row
    const searchInput = row.querySelector('.med-search');
    const resultsDiv = row.querySelector('.med-results');
    const hiddenId = row.querySelector('.med-id');

    searchInput.addEventListener('input', function() {
        const term = this.value.trim();
        if (term.length < 2) { resultsDiv.innerHTML = ''; return; }
        fetch('api/patients.php?action=search_medicine&term=' + encodeURIComponent(term))
            .then(r => r.json())
            .then(data => {
                resultsDiv.innerHTML = data.map(m =>
                    '<div class="autocomplete-item" data-id="' + m.id + '" data-name="' + m.name + '">' +
                    '<strong>' + m.code + '</strong> - ' + m.name + ' (คงเหลือ: ' + m.stock_quantity + ')' +
                    '</div>'
                ).join('');
                resultsDiv.querySelectorAll('.autocomplete-item').forEach(item => {
                    item.addEventListener('click', function() {
                        hiddenId.value = this.dataset.id;
                        searchInput.value = this.dataset.name;
                        resultsDiv.innerHTML = '';
                    });
                });
            });
    });

    medRowIndex++;
});

// Patient search for medical records
const mrSearch = document.getElementById('patientSearchMR');
if (mrSearch) {
    let mrTimeout;
    mrSearch.addEventListener('input', function() {
        clearTimeout(mrTimeout);
        const term = this.value.trim();
        const results = document.getElementById('patientResultsMR');
        if (term.length < 2) { results.innerHTML = ''; return; }
        mrTimeout = setTimeout(() => {
            fetch('api/patients.php?action=search&term=' + encodeURIComponent(term))
                .then(r => r.json())
                .then(data => {
                    results.innerHTML = data.map(p =>
                        '<div class="autocomplete-item" onclick="document.getElementById(\'patientIdMR\').value=\'' + p.id + '\';document.getElementById(\'selectedPatientNameMR\').textContent=\'' + p.full_name.replace(/'/g, "\\'") + '\';document.getElementById(\'selectedPatientMR\').style.display=\'block\';document.getElementById(\'patientSearchMR\').style.display=\'none\';document.getElementById(\'patientResultsMR\').innerHTML=\'\';">' +
                        '<strong>' + p.hn + '</strong> - ' + p.full_name + '</div>'
                    ).join('');
                });
        }, 300);
    });
}
</script>
