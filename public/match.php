<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();

$match = find_match((int) ($_GET['id'] ?? 0));
if ($match === null) {
    http_response_code(404);
    view('header', ['title' => 'Nie znaleziono meczu']);
    echo '<div class="alert alert-warning">Nie znaleziono meczu. <a href="calendar.php">Wróć do terminarza</a>.</div>';
    view('footer');
    exit;
}

$invitations = match_invitations((int) $match['id']);
$byTeam = [(int) $match['home_team_id'] => [], (int) $match['away_team_id'] => []];
$myInvitation = null;
foreach ($invitations as $invitation) {
    $byTeam[(int) $invitation['team_id']][] = $invitation;
    if ((int) $invitation['user_id'] === (int) $user['id']) {
        $myInvitation = $invitation;
    }
}

$teams = [
    (int) $match['home_team_id'] => $match['home_name'],
    (int) $match['away_team_id'] => $match['away_name'],
];
$isPast = match_is_past($match);

view('header', ['title' => $match['home_name'] . ' – ' . $match['away_name']]);
?>
<p><a href="calendar.php">&larr; Terminarz</a></p>

<div class="card mb-4">
    <div class="card-body text-center py-4">
        <h1 class="h2 mb-2"><?= e($match['home_name']) ?> <span class="text-muted">vs</span> <?= e($match['away_name']) ?></h1>
        <p class="fs-5 mb-1"><?= e(format_datetime($match['starts_at'])) ?></p>
        <?php if ($isPast): ?>
            <span class="badge text-bg-secondary">Mecz się odbył</span>
        <?php else: ?>
            <span class="badge text-bg-primary">Zaplanowany</span>
        <?php endif; ?>
    </div>
</div>

<?php if ($myInvitation): ?>
    <div class="alert alert-info">
        Jesteś zaproszony na ten mecz jako <strong><?= e(squad_label($myInvitation['invited_as'])) ?></strong>.
        Twoja odpowiedź: <strong><?= e(invitation_label($myInvitation['status'])) ?></strong>.
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($teams as $teamId => $teamName): ?>
        <?php $confirmed = count(array_filter($byTeam[$teamId], fn ($i) => $i['status'] === 'confirmed')); ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between">
                    <strong><?= e($teamName) ?></strong>
                    <span class="small text-muted">potwierdzonych: <?= $confirmed ?> / <?= (int) config('league.max_starters') ?></span>
                </div>
                <div class="card-body p-0">
                    <?php if (!$byTeam[$teamId]): ?>
                        <p class="text-muted p-3 mb-0">Brak zaproszonych graczy.</p>
                    <?php else: ?>
                        <table class="table mb-0">
                            <tbody>
                            <?php foreach ($byTeam[$teamId] as $invitation): ?>
                                <tr>
                                    <td>
                                        <?= e($invitation['first_name'] . ' ' . $invitation['last_name']) ?>
                                        <?php if ($invitation['role'] === 'captain'): ?><span class="badge text-bg-warning ms-1">Kapitan</span><?php endif; ?>
                                    </td>
                                    <td><span class="badge badge-<?= e($invitation['invited_as']) ?>"><?= e(squad_label($invitation['invited_as'])) ?></span></td>
                                    <td class="small text-end"><?= e(invitation_label($invitation['status'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php view('footer'); ?>
