<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$matchId = (int) ($_GET['id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post_string('action');

    if ($action === 'respond') {
        $answer = post_string('answer');
        $error = respond_to_invitation($user, $matchId, $answer);
        $error === null
            ? flash('success', $answer === 'confirmed' ? 'Potwierdziłeś obecność na meczu.' : 'Odrzuciłeś zaproszenie na mecz.')
            : flash('danger', $error);
        redirect('match.php?id=' . $matchId);
    }

    if ($action === 'delete' && $user['role'] === 'admin') {
        $error = delete_match($matchId);
        if ($error === null) {
            flash('success', 'Mecz został usunięty. Zaproszeni gracze dostali powiadomienie.');
            redirect('calendar.php');
        }
        flash('danger', $error);
        redirect('match.php?id=' . $matchId);
    }

    http_response_code(403);
    exit('Nie masz uprawnień do tej akcji.');
}

$match = find_match($matchId);
if ($match === null) {
    http_response_code(404);
    view('header', ['title' => 'Nie znaleziono meczu']);
    echo '<div class="alert alert-warning">Nie znaleziono meczu. <a href="calendar.php">Wróć do terminarza</a>.</div>';
    view('footer');
    exit;
}

$teams = [
    (int) $match['home_team_id'] => $match['home_name'],
    (int) $match['away_team_id'] => $match['away_name'],
];
$byTeam = array_fill_keys(array_keys($teams), []);
$confirmed = array_fill_keys(array_keys($teams), 0);
$myInvitation = null;

foreach (match_invitations($matchId) as $invitation) {
    $teamId = (int) $invitation['team_id'];
    if (!isset($byTeam[$teamId])) {
        continue;
    }
    $byTeam[$teamId][] = $invitation;
    if ($invitation['status'] === 'confirmed') {
        $confirmed[$teamId]++;
    }
    if ((int) $invitation['user_id'] === (int) $user['id']) {
        $myInvitation = $invitation;
    }
}

$options = $myInvitation
    ? invitation_options($match, $myInvitation, $confirmed[(int) $user['team_id']] ?? 0)
    : null;
$isPast = match_is_past($match);
$max = (int) config('league.max_starters');
$statusClass = ['confirmed' => 'text-success', 'declined' => 'text-danger', 'pending' => 'text-muted'];

view('header', ['title' => $match['home_name'] . ' – ' . $match['away_name']]);
?>
<div class="d-flex justify-content-between align-items-center mb-3 gap-2 flex-wrap">
    <a href="calendar.php">&larr; Terminarz</a>
    <?php if ($user['role'] === 'admin' && !$isPast): ?>
        <div class="d-flex gap-2">
            <a class="btn btn-sm btn-outline-primary" href="match_edit.php?id=<?= $matchId ?>">Edytuj mecz</a>
            <form method="post" data-confirm="Usunąć mecz <?= e($match['home_name'] . ' – ' . $match['away_name']) ?>? Zaproszeni gracze dostaną powiadomienie o odwołaniu.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <button class="btn btn-sm btn-outline-danger">Usuń mecz</button>
            </form>
        </div>
    <?php endif; ?>
</div>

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
    <div class="card mb-4 border-start border-4 border-primary">
        <div class="card-body">
            <h2 class="h5">Twoje zaproszenie</h2>
            <p class="mb-2">
                Zaproszony jako <strong><?= e(squad_label($myInvitation['invited_as'])) ?></strong>.
                Twoja odpowiedź:
                <strong class="<?= $statusClass[$myInvitation['status']] ?>"><?= e(invitation_label($myInvitation['status'])) ?></strong>.
            </p>
            <?php if ($options['info']): ?>
                <p class="small text-muted mb-3"><?= e($options['info']) ?></p>
            <?php endif; ?>
            <?php if ($options['confirm'] || $options['decline']): ?>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($options['confirm']): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="respond">
                            <input type="hidden" name="answer" value="confirmed">
                            <button class="btn btn-success">Potwierdzam obecność</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($options['decline']): ?>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="respond">
                            <input type="hidden" name="answer" value="declined">
                            <button class="btn btn-outline-danger">Nie będę</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row g-4">
    <?php foreach ($teams as $teamId => $teamName): ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white d-flex justify-content-between">
                    <strong><?= e($teamName) ?></strong>
                    <span class="small <?= $confirmed[$teamId] >= $max ? 'text-success fw-semibold' : 'text-muted' ?>">
                        potwierdzonych: <?= $confirmed[$teamId] ?> / <?= $max ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (!$byTeam[$teamId]): ?>
                        <p class="text-muted p-3 mb-0">Brak zaproszonych graczy.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <tbody>
                                <?php foreach ($byTeam[$teamId] as $invitation): ?>
                                    <tr>
                                        <td>
                                            <?= e($invitation['first_name'] . ' ' . $invitation['last_name']) ?>
                                            <?php if ($invitation['role'] === 'captain'): ?><span class="badge text-bg-warning ms-1">Kapitan</span><?php endif; ?>
                                        </td>
                                        <td><span class="badge badge-<?= e($invitation['invited_as']) ?>"><?= e(squad_label($invitation['invited_as'])) ?></span></td>
                                        <td class="small text-end <?= $statusClass[$invitation['status']] ?>"><?= e(invitation_label($invitation['status'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php view('footer'); ?>
