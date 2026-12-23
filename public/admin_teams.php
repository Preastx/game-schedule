<?php
require __DIR__ . '/../src/bootstrap.php';

require_role('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $teamId = post_int('team_id');

    [$error, $success] = match (post_string('action')) {
        'approve' => [approve_team($teamId), 'Drużyna została zatwierdzona. Kapitan dostał powiadomienie.'],
        'reject'  => [reject_team($teamId), 'Drużyna została odrzucona, a konto kapitana usunięte. Wysłano powiadomienie.'],
        default   => ['Nieznana akcja.', ''],
    };

    $error === null ? flash('success', $success) : flash('danger', $error);
    redirect('admin_teams.php');
}

$pending = pending_teams();
$approved = approved_teams_with_stats();

view('header', ['title' => 'Drużyny']);
?>
<h1 class="h3 mb-3">Drużyny</h1>

<div class="card mb-4">
    <div class="card-header bg-white">
        <strong>Czekają na zatwierdzenie</strong>
        <span class="badge badge-candidate ms-1"><?= count($pending) ?></span>
    </div>
    <div class="card-body p-0">
        <?php if (!$pending): ?>
            <p class="text-muted p-3 mb-0">Brak nowych drużyn.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Drużyna</th><th>Kapitan</th><th>Zgłoszona</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($pending as $team): ?>
                    <tr>
                        <td><strong><?= e($team['name']) ?></strong></td>
                        <td><?= e($team['first_name'] . ' ' . $team['last_name']) ?><br><span class="small text-muted"><?= e($team['email']) ?></span></td>
                        <td class="small"><?= e(format_datetime($team['created_at'])) ?></td>
                        <td class="text-end text-nowrap">
                            <form method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="approve">
                                <input type="hidden" name="team_id" value="<?= (int) $team['id'] ?>">
                                <button class="btn btn-sm btn-success">Zatwierdź</button>
                            </form>
                            <form method="post" class="d-inline"
                                  data-confirm="Odrzucić drużynę <?= e($team['name']) ?>? Drużyna i konto kapitana zostaną trwale usunięte.">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reject">
                                <input type="hidden" name="team_id" value="<?= (int) $team['id'] ?>">
                                <button class="btn btn-sm btn-outline-danger">Odrzuć</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>

<div class="card">
    <div class="card-header bg-white"><strong>Drużyny w lidze</strong></div>
    <div class="card-body p-0">
        <?php if (!$approved): ?>
            <p class="text-muted p-3 mb-0">Brak drużyn.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table mb-0">
                <thead><tr><th>Drużyna</th><th>Kapitan</th><th class="text-center">Podstawowi</th><th class="text-center">Rezerwowi</th><th class="text-center">Kandydaci</th></tr></thead>
                <tbody>
                <?php foreach ($approved as $team): ?>
                    <tr>
                        <td><?= e($team['name']) ?></td>
                        <td><?= e($team['captain_name'] ?? '—') ?></td>
                        <td class="text-center"><?= (int) $team['starters'] ?></td>
                        <td class="text-center"><?= (int) $team['reserves'] ?></td>
                        <td class="text-center"><?= (int) $team['candidates'] ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
    </div>
</div>
<?php view('footer'); ?>
