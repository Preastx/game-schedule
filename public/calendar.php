<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$invitations = $user['team_id'] ? upcoming_invitations((int) $user['id']) : [];
$statusClass = ['confirmed' => 'text-success', 'declined' => 'text-danger', 'pending' => 'text-warning'];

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

<div class="row g-4">
    <div class="<?= $user['team_id'] ? 'col-lg-9' : 'col-12' ?>">
        <div id="calendar"></div>
    </div>
    <?php if ($user['team_id']): ?>
        <div class="col-lg-3">
            <div class="card">
                <div class="card-header bg-white"><strong>Moje zaproszenia</strong></div>
                <?php if (!$invitations): ?>
                    <p class="text-muted p-3 mb-0 small">Brak zaproszeń na nadchodzące mecze.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($invitations as $inv): ?>
                            <a class="list-group-item list-group-item-action" href="match.php?id=<?= (int) $inv['match_id'] ?>">
                                <div class="fw-semibold small"><?= e($inv['home_name'] . ' – ' . $inv['away_name']) ?></div>
                                <div class="small text-muted"><?= e(format_datetime($inv['starts_at'])) ?></div>
                                <div class="small <?= $statusClass[$inv['status']] ?>"><?= e(invitation_label($inv['status'])) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.15/locales/pl.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        locale: 'pl',
        // Na telefonie lista meczów jest czytelniejsza niż siatka miesiąca.
        initialView: window.innerWidth < 768 ? 'listMonth' : 'dayGridMonth',
        noEventsContent: 'Brak meczów w tym miesiącu',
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
