<!-- Appointment Calendar -->
<div class="container-fluid py-4">
    <div class="card dashboard-card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="card-title mb-0"><i class="bi bi-calendar3 me-2"></i>ปฏิทินนัดหมาย</h5>
            <div>
                <a href="index.php?page=appointments" class="btn btn-outline-secondary"><i class="bi bi-list me-1"></i>รายการ</a>
                <a href="index.php?page=appointments&action=add" class="btn btn-hospital"><i class="bi bi-plus-lg me-1"></i>เพิ่มนัดหมาย</a>
            </div>
        </div>
        <div class="card-body">
            <div id="calendar"></div>
        </div>
    </div>
</div>

<!-- FullCalendar CDN -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    if (!calendarEl) return;

    const statusColors = {
        'scheduled': '#1565C0',
        'confirmed': '#0277BD',
        'arrived': '#F57F17',
        'in_progress': '#2E7D32',
        'completed': '#1B5E20',
        'cancelled': '#B71C1C',
        'no_show': '#757575'
    };

    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        locale: 'th',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        },
        buttonText: {
            today: 'วันนี้',
            month: 'เดือน',
            week: 'สัปดาห์',
            day: 'วัน'
        },
        events: function(info, successCallback) {
            fetch('api/appointments.php?start=' + info.startStr.split('T')[0] + '&end=' + info.endStr.split('T')[0])
                .then(r => r.json())
                .then(data => {
                    const events = data.map(apt => ({
                        id: apt.id,
                        title: apt.patient_name + ' - ' + apt.doctor_name,
                        start: apt.appointment_date + 'T' + apt.appointment_time,
                        color: statusColors[apt.status] || '#4CAF50',
                        extendedProps: apt
                    }));
                    successCallback(events);
                })
                .catch(() => successCallback([]));
        },
        eventClick: function(info) {
            const apt = info.event.extendedProps;
            alert('นัดหมาย: ' + apt.patient_name + '\nแพทย์: ' + apt.doctor_name + '\nแผนก: ' + apt.department_name + '\nสถานะ: ' + apt.status);
        },
        height: 'auto'
    });
    calendar.render();
});
</script>
