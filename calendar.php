<?php
require_once 'config/config.php';

$page_title = 'ปฏิทินงาน';
$current_page = 'calendar';

include 'includes/header.php';
?>

<div class="row">
    <div class="col-md-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0"><i class="bi bi-calendar3 me-2"></i>ปฏิทินงาน</h5>
            </div>
            <div class="card-body">
                <div id="calendar"></div>
            </div>
        </div>
    </div>
</div>

<!-- Job Detail Modal -->
<div class="modal fade" id="jobModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="jobModalTitle">รายละเอียดงาน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="jobModalBody">
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="visually-hidden">Loading...</span>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                <a href="#" id="viewJobBtn" class="btn btn-primary">ดูรายละเอียดเพิ่มเติม</a>
            </div>
        </div>
    </div>
</div>

<!-- Day Jobs Modal -->
<div class="modal fade" id="dayJobsModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="dayJobsTitle">งานวันที่ -</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="dayJobsFilterWrap" class="mb-3 d-none">
                    <label for="dayJobsUserFilter" class="form-label">กรองตามผู้รับผิดชอบ</label>
                    <select id="dayJobsUserFilter" class="form-select"></select>
                </div>
                <div id="dayJobsBody">
                    <div class="text-center">
                        <div class="spinner-border" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
    </div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var calendarEl = document.getElementById('calendar');
    const CURRENT_USER_ID = <?php echo (int)$_SESSION['user_id']; ?>;
    const IS_ADMIN = <?php echo isAdmin() ? 'true' : 'false'; ?>;
    
    // Helpers for Day Jobs Modal
    function renderDayModal(data) {
        const titleEl = document.getElementById('dayJobsTitle');
        const bodyEl = document.getElementById('dayJobsBody');
        const filterWrap = document.getElementById('dayJobsFilterWrap');
        const filterSelect = document.getElementById('dayJobsUserFilter');
        
        titleEl.textContent = 'งานวันที่ ' + data.date;
        
        // Build list
        if (data.jobs && data.jobs.length) {
            const items = data.jobs.map(j => `
                <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start">
                        <div class="me-3">
                            <a href="<?php echo SITE_URL; ?>/jobs/view.php?id=${j.job_id}" class="fw-bold text-decoration-none">${j.job_title}</a>
                            <div class="mt-1">
                                <span class="badge bg-${j.status_color}">${j.status_text}</span>
                                <span class="badge bg-${j.priority_color}">${j.priority_text}</span>
                                ${j.category_name ? '<span class="badge" style="background-color: ' + (j.category_color || '#6c757d') + '">' + j.category_name + '</span>' : ''}
                            </div>
                            <div class="text-muted small mt-1">ผู้รับผิดชอบ: ${j.assigned_to}</div>
                        </div>
                        <div class="text-end small text-muted">
                            <div>เริ่ม: ${j.start_date || '-'}</div>
                            <div>กำหนด: ${j.end_date || '-'}</div>
                        </div>
                    </div>
                </div>
            `).join('');
            bodyEl.innerHTML = `<div class="list-group list-group-flush">${items}</div>`;
        } else {
            bodyEl.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-inbox fs-2 d-block mb-2"></i>ไม่มีงานในวันนี้</div>';
        }
        
        // Populate user filter (admins receive list)
        if (data.users && data.users.length) {
            filterWrap.classList.remove('d-none');
            filterSelect.innerHTML = '<option value="">ทุกคน</option>' + data.users.map(u => `<option value="${u.user_id}">${u.full_name}</option>`).join('');
            // Preserve selection if previously set
            const url = new URL(window.location.href);
            const currentUserId = url.searchParams.get('day_user_id') || '';
            if (currentUserId) filterSelect.value = currentUserId;
        } else {
            filterWrap.classList.add('d-none');
            filterSelect.innerHTML = '';
        }
        
        const modal = new bootstrap.Modal(document.getElementById('dayJobsModal'));
        modal.show();
    }
    
    function loadDayJobs(dateStr, userId) {
        const params = new URLSearchParams({ date: dateStr });
        if (userId) params.append('user_id', userId);
        fetch('api/get_jobs_by_date.php?' + params.toString())
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // Remember selection in URL (not reloading page, just for back/forward)
                    const url = new URL(window.location.href);
                    url.searchParams.set('day_date', data.date);
                    if (userId) url.searchParams.set('day_user_id', userId); else url.searchParams.delete('day_user_id');
                    window.history.replaceState({}, '', url);
                    renderDayModal(data);
                } else {
                    alert('ไม่สามารถโหลดข้อมูลงานของวันนั้นได้');
                }
            })
            .catch(() => alert('เกิดข้อผิดพลาดในการโหลดข้อมูลงาน'));
    }
    
    // Bind filter change
    document.addEventListener('change', function(e) {
        if (e.target && e.target.id === 'dayJobsUserFilter') {
            const date = document.getElementById('dayJobsTitle').textContent.replace('งานวันที่ ', '').trim();
            loadDayJobs(date, e.target.value);
        }
    });
    
    var calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'th',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek,weekSummary'
        },
        customButtons: {
            weekSummary: {
                text: 'สรุปสัปดาห์',
                click: function() {
                    const start = calendar.view.activeStart.toISOString().slice(0,10);
                    const end = calendar.view.activeEnd.toISOString().slice(0,10);
                    loadWeekJobsGrouped(start, end);
                }
            }
        },
        buttonText: {
            today: 'วันนี้',
            month: 'เดือน',
            week: 'สัปดาห์',
            list: 'รายการ'
        },
        dateClick: function(info) {
            // Always default to my assigned jobs
            loadDayJobs(info.dateStr, String(CURRENT_USER_ID));
        },
        events: function(info, successCallback, failureCallback) {
            fetch('api/get_calendar_events.php?start=' + info.startStr + '&end=' + info.endStr)
                .then(response => response.json())
                .then(data => {
                    successCallback(data);
                })
                .catch(error => {
                    console.error('Error loading events:', error);
                    failureCallback(error);
                });
        },
        eventClick: function(info) {
            info.jsEvent.preventDefault();
            
            const jobId = info.event.id;
            const modal = new bootstrap.Modal(document.getElementById('jobModal'));
            
            // Load job details
            fetch('api/get_job_details.php?id=' + jobId)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        const job = data.job;
                        document.getElementById('jobModalTitle').innerHTML = job.job_title;
                        document.getElementById('jobModalBody').innerHTML = `
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>สถานะ:</strong> <span class="badge bg-${job.status_color}">${job.status_text}</span></p>
                                    <p><strong>ความสำคัญ:</strong> <span class="badge bg-${job.priority_color}">${job.priority_text}</span></p>
                                    ${job.category_name ? '<p><strong>ประเภท:</strong> <span class="badge" style="background-color: ' + job.category_color + '">' + job.category_name + '</span></p>' : ''}
                                </div>
                                <div class="col-md-6">
                                    <p><strong>วันที่เริ่มต้น:</strong> ${job.start_date_thai}</p>
                                    <p><strong>กำหนดเสร็จ:</strong> ${job.end_date_thai}</p>
                                    <p><strong>ผู้รับผิดชอบ:</strong> ${job.assigned_to || '-'}</p>
                                </div>
                            </div>
                            ${job.job_description ? '<div class="mt-3"><strong>รายละเอียด:</strong><div class="p-3 bg-light rounded mt-2">' + job.job_description + '</div></div>' : ''}
                        `;
                        document.getElementById('viewJobBtn').href = '<?php echo SITE_URL; ?>/jobs/view.php?id=' + jobId;
                    } else {
                        document.getElementById('jobModalBody').innerHTML = '<div class="alert alert-danger">ไม่สามารถโหลดข้อมูลได้</div>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    document.getElementById('jobModalBody').innerHTML = '<div class="alert alert-danger">เกิดข้อผิดพลาด</div>';
                });
            
            modal.show();
        },
        eventDidMount: function(info) {
            // Add tooltip
            info.el.setAttribute('data-bs-toggle', 'tooltip');
            info.el.setAttribute('title', info.event.title);
            new bootstrap.Tooltip(info.el);
        }
    });
    
    calendar.render();
    
    // Load weekly grouped jobs by users
    function loadWeekJobsGrouped(startStr, endStr) {
        const params = new URLSearchParams({ start: startStr, end: endStr });
        fetch('api/get_week_jobs_grouped.php?' + params.toString())
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    renderWeekModal(data);
                } else {
                    alert('ไม่สามารถโหลดข้อมูลงานรายสัปดาห์ได้');
                }
            })
            .catch(() => alert('เกิดข้อผิดพลาดในการโหลดข้อมูลงานรายสัปดาห์'));
    }
    
    function renderWeekModal(data) {
        const title = document.getElementById('weekJobsTitle');
        const body = document.getElementById('weekJobsBody');
        title.textContent = `งานระหว่าง ${data.start} ถึง ${data.end}`;
        
        if (!data.groups || !data.groups.length) {
            body.innerHTML = '<div class="text-center text-muted py-4"><i class="bi bi-inbox fs-2 d-block mb-2"></i>ไม่มีงานในช่วงสัปดาห์นี้</div>';
        } else {
            body.innerHTML = data.groups.map(g => `
                <div class="mb-4">
                    <h6 class="mb-2"><i class="bi bi-person-circle me-2"></i>${g.full_name}</h6>
                    ${g.jobs && g.jobs.length ? `
                        <div class="list-group list-group-flush">
                            ${g.jobs.map(j => `
                                <div class="list-group-item">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="me-3">
                                            <a href="<?php echo SITE_URL; ?>/jobs/view.php?id=${j.job_id}" class="fw-bold text-decoration-none">${j.job_title}</a>
                                            <div class="mt-1">
                                                <span class="badge bg-${j.status_color}">${j.status_text}</span>
                                                <span class="badge bg-${j.priority_color}">${j.priority_text}</span>
                                                ${j.category_name ? '<span class="badge" style="background-color: ' + (j.category_color || '#6c757d') + '">' + j.category_name + '</span>' : ''}
                                            </div>
                                        </div>
                                        <div class="text-end small text-muted">
                                            <div>เริ่ม: ${j.start_date || '-'}</div>
                                            <div>กำหนด: ${j.end_date || '-'}</div>
                                        </div>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    ` : '<div class="text-muted small">ไม่มีงาน</div>'}
                </div>
            `).join('');
        }
        const modal = new bootstrap.Modal(document.getElementById('weekJobsModal'));
        modal.show();
    }
});
</script>

<?php include 'includes/footer.php'; ?>
