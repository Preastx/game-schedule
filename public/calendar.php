<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();

view('header', ['title' => 'Terminarz']);
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Terminarz ligi</h1>
    <?php if ($user['role'] === 'captain'): ?>
        <a class="btn btn-primary" href="match_add.php">Dodaj mecz</a>
    <?php endif; ?>
</div>

<div class="small text-muted mb-2">
    <?php if ($user['team_id']): ?>
        <span class="badge" style="background:#0d6efd">&nbsp;</span> mecze Twojej drużyny
    <?php endif; ?>
    <span class="badge ms-2" style="background:#6c757d">&nbsp;</span> pozostałe mecze
    <span class="badge ms-2" style="background:#adb5bd">&nbsp;</span> mecze, które już się odbyły
</div>

<div id="calendar"></div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/pl.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        locale: 'pl',
        initialView: 'dayGridMonth',
        firstDay: 1,
        height: 'auto',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,listMonth'
        },
        eventTimeFormat: { hour: '2-digit', minute: '2-digit', hour12: false },
        displayEventEnd: false,
        eventDisplay: 'block',
        buttonText: { listMonth: 'Lista' },
        // Mecze pobierane z serwera dla widocznego zakresu dat.
        events: 'matches_json.php'
    });
    calendar.render();
});
</script>
<?php view('footer'); ?>
