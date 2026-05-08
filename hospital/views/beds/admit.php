<!-- Admit Patient to Bed -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-person-plus me-2"></i>รับผู้ป่วยเข้าเตียง</h4>
        <a href="index.php?page=beds" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">ข้อมูลเตียง</h6></div>
                <div class="card-body">
                    <p><strong>หมายเลขเตียง:</strong> <?= e($bed['bed_number']) ?></p>
                    <p><strong>ตึก:</strong> <?= e($bed['ward_name']) ?></p>
                    <p><strong>ประเภท:</strong> <?= e($bed['type']) ?></p>
                    <p><strong>สถานะ:</strong> <span class="badge bg-success">ว่าง</span></p>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card dashboard-card">
                <div class="card-header"><h6 class="mb-0">เลือกผู้ป่วย</h6></div>
                <div class="card-body">
                    <form method="POST" action="index.php?page=beds&action=admit">
                        <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">
                        <input type="hidden" name="bed_id" value="<?= $bed['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label">ค้นหาผู้ป่วย</label>
                            <input type="text" class="form-control" id="patientSearchBed" placeholder="ค้นหาชื่อหรือ HN..." autocomplete="off">
                            <input type="hidden" name="patient_id" id="patientIdBed" required>
                            <div id="patientResultsBed" class="autocomplete-results"></div>
                            <div id="selectedPatientBed" class="mt-2" style="display:none;">
                                <span class="badge bg-success fs-6" id="selectedPatientNameBed"></span>
                                <button type="button" class="btn btn-sm btn-link text-danger" onclick="document.getElementById('patientIdBed').value='';document.getElementById('selectedPatientBed').style.display='none';document.getElementById('patientSearchBed').style.display='block';document.getElementById('patientSearchBed').value='';"><i class="bi bi-x"></i></button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">หมายเหตุ</label>
                            <textarea class="form-control" name="notes" rows="2"></textarea>
                        </div>

                        <button type="submit" class="btn btn-hospital"><i class="bi bi-check-lg me-1"></i>รับเข้าเตียง</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
let bedSearchTimeout;
const bedSearch = document.getElementById('patientSearchBed');
if (bedSearch) {
    bedSearch.addEventListener('input', function() {
        clearTimeout(bedSearchTimeout);
        const term = this.value.trim();
        const results = document.getElementById('patientResultsBed');
        if (term.length < 2) { results.innerHTML = ''; return; }
        bedSearchTimeout = setTimeout(() => {
            fetch('api/patients.php?action=search&term=' + encodeURIComponent(term))
                .then(r => r.json())
                .then(data => {
                    results.innerHTML = data.map(p =>
                        '<div class="autocomplete-item" onclick="document.getElementById(\'patientIdBed\').value=\'' + p.id + '\';document.getElementById(\'selectedPatientNameBed\').textContent=\'' + p.full_name.replace(/'/g, "\\'") + ' (' + p.hn + ')\';document.getElementById(\'selectedPatientBed\').style.display=\'block\';document.getElementById(\'patientSearchBed\').style.display=\'none\';document.getElementById(\'patientResultsBed\').innerHTML=\'\';">' +
                        '<strong>' + p.hn + '</strong> - ' + p.full_name + '</div>'
                    ).join('');
                });
        }, 300);
    });
}
</script>
