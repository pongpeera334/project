<!-- Create Billing Invoice -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h4><i class="bi bi-receipt me-2"></i>สร้างใบแจ้งหนี้</h4>
        <a href="index.php?page=billing" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>กลับ</a>
    </div>

    <div class="card dashboard-card">
        <div class="card-body">
            <form method="POST" action="index.php?page=billing&action=create">
                <input type="hidden" name="csrf_token" value="<?= generateCSRFToken() ?>">

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">ผู้ป่วย <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="patientSearchBill" placeholder="ค้นหาชื่อหรือ HN..." autocomplete="off">
                        <input type="hidden" name="patient_id" id="patientIdBill" required>
                        <div id="patientResultsBill" class="autocomplete-results"></div>
                        <div id="selectedPatientBill" class="mt-1" style="display:none;">
                            <span class="badge bg-success fs-6" id="selectedPatientNameBill"></span>
                            <button type="button" class="btn btn-sm btn-link text-danger" onclick="document.getElementById('patientIdBill').value='';document.getElementById('selectedPatientBill').style.display='none';document.getElementById('patientSearchBill').style.display='block';document.getElementById('patientSearchBill').value='';"><i class="bi bi-x"></i></button>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label">ยอดรวม (บาท) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" name="total_amount" step="0.01" min="0" required>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">วันครบกำหนดชำระ</label>
                        <input type="date" class="form-control" name="due_date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                    </div>

                    <div class="col-md-8">
                        <label class="form-label">หมายเหตุ</label>
                        <textarea class="form-control" name="notes" rows="2" placeholder="ระบุรายละเอียด..."></textarea>
                    </div>
                </div>

                <hr>
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-hospital"><i class="bi bi-check-lg me-1"></i>สร้างใบแจ้งหนี้</button>
                    <a href="index.php?page=billing" class="btn btn-outline-secondary">ยกเลิก</a>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let billSearchTimeout;
const billSearch = document.getElementById('patientSearchBill');
if (billSearch) {
    billSearch.addEventListener('input', function() {
        clearTimeout(billSearchTimeout);
        const term = this.value.trim();
        const results = document.getElementById('patientResultsBill');
        if (term.length < 2) { results.innerHTML = ''; return; }
        billSearchTimeout = setTimeout(() => {
            fetch('api/patients.php?action=search&term=' + encodeURIComponent(term))
                .then(r => r.json())
                .then(data => {
                    results.innerHTML = data.map(p =>
                        '<div class="autocomplete-item" onclick="document.getElementById(\'patientIdBill\').value=\'' + p.id + '\';document.getElementById(\'selectedPatientNameBill\').textContent=\'' + p.full_name.replace(/'/g, "\\'") + ' (' + p.hn + ')\';document.getElementById(\'selectedPatientBill\').style.display=\'block\';document.getElementById(\'patientSearchBill\').style.display=\'none\';document.getElementById(\'patientResultsBill\').innerHTML=\'\';">' +
                        '<strong>' + p.hn + '</strong> - ' + p.full_name + '</div>'
                    ).join('');
                });
        }, 300);
    });
}
</script>
