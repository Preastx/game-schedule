<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_role('player', 'captain');
$isCaptain = $user['role'] === 'captain';

// Akcje kapitana. Każda funkcja sama sprawdza, czy gracz należy do jego drużyny.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$isCaptain) {
        http_response_code(403);
        exit('Tylko kapitan może zarządzać drużyną.');
    }

    $action = post_string('action');
    $userId = post_int('user_id');

    [$error, $success] = match ($action) {
        'accept'  => [accept_candidate($user, $userId, post_string('status')), 'Gracz został przyjęty do drużyny i dostał powiadomienie.'],
        'reject'  => [reject_candidate($user, $userId), 'Kandydat został odrzucony, a jego konto usunięte. Wysłano powiadomienie.'],
        'status'  => [change_squad_status($user, $userId, post_string('status')), 'Status gracza został zmieniony.'],
        'remove'  => [remove_player($user, $userId), 'Konto gracza zostało usunięte. Wysłano powiadomienie.'],
        'rename'  => [rename_team($user, post_string('team_name')), 'Nazwa drużyny została zmieniona.'],
        default   => ['Nieznana akcja.', ''],
    };

    $error === null ? flash('success', $success) : flash('danger', $error);
    redirect('team.php');
}

$members = team_members((int) $user['team_id']);
$groups = ['starter' => [], 'reserve' => [], 'candidate' => []];
foreach ($members as $member) {
    $groups[$member['squad_status']][] = $member;
}
$maxStarters = (int) config('league.max_starters');
$startersFull = count($groups['starter']) >= $maxStarters;

/** Wiersz tabeli z graczem i (dla kapitana) przyciskami akcji. */
$renderPlayer = function (array $member) use ($isCaptain, $user, $startersFull): void {
    $isSelf = (int) $member['id'] === (int) $user['id'];
    ?>
    <tr>
        <td>
            <?= e(full_name($member)) ?>
            <?php if ($member['role'] === 'captain'): ?><span class="badge text-bg-warning ms-1">Kapitan</span><?php endif; ?>
            <?php if ($isSelf): ?><span class="text-muted small">(Ty)</span><?php endif; ?>
        </td>
        <?php if ($isCaptain): ?>
            <td class="small text-muted d-none d-md-table-cell"><?= e($member['email']) ?></td>
            <td class="text-end text-nowrap">
                <?php if ($member['squad_status'] === 'reserve'): ?>
                    <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
                        <input type="hidden" name="status" value="starter">
                        <button class="btn btn-sm btn-outline-success" <?= $startersFull ? 'disabled title="Skład podstawowy jest pełny"' : '' ?>>Do podstawowego</button>
                    </form>
                <?php else: ?>
                    <form method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="status">
                        <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
                        <input type="hidden" name="status" value="reserve">
                        <button class="btn btn-sm btn-outline-secondary">Do rezerwowych</button>
                    </form>
                <?php endif; ?>
                <?php if (!$isSelf): ?>
                    <form method="post" class="d-inline"
                          data-confirm="Usunąć konto gracza <?= e(full_name($member)) ?>? Wszystkie jego dane zostaną trwale usunięte.">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="remove">
                        <input type="hidden" name="user_id" value="<?= (int) $member['id'] ?>">
                        <button class="btn btn-sm btn-outline-danger">Usuń</button>
                    </form>
                <?php endif; ?>
            </td>
        <?php endif; ?>
    </tr>
    <?php
};

view('header', ['title' => 'Moja drużyna']);
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <h1 class="h3 mb-0">Drużyna <?= e($user['team_name']) ?></h1>
    <?php if ($isCaptain): ?>
        <form method="post" class="d-flex gap-2 rename-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="rename">
            <input class="form-control form-control-sm" name="team_name" value="<?= e($user['team_name']) ?>"
                   aria-label="Nazwa drużyny" maxlength="100" required>
            <button class="btn btn-sm btn-primary text-nowrap">Zmień nazwę</button>
        </form>
    <?php endif; ?>
</div>

<?php if ($isCaptain): ?>
    <div class="card mb-4">
        <div class="card-header bg-white">
            <strong>Kandydaci</strong>
            <span class="badge badge-candidate ms-1"><?= count($groups['candidate']) ?></span>
        </div>
        <div class="card-body p-0">
            <?php if (!$groups['candidate']): ?>
                <p class="text-muted p-3 mb-0">Brak nowych zgłoszeń.</p>
            <?php else: ?>
                <div class="table-responsive"><table class="table mb-0">
                    <tbody>
                    <?php foreach ($groups['candidate'] as $candidate): ?>
                        <tr>
                            <td><?= e(full_name($candidate)) ?><div class="small text-muted d-md-none"><?= e($candidate['email']) ?></div></td>
                            <td class="small text-muted d-none d-md-table-cell"><?= e($candidate['email']) ?></td>
                            <td class="small text-muted d-none d-lg-table-cell">zgłoszenie: <?= e(format_datetime($candidate['created_at'])) ?></td>
                            <td class="text-end">
                                <form method="post" class="d-inline-flex gap-1 mb-1">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="accept">
                                    <input type="hidden" name="user_id" value="<?= (int) $candidate['id'] ?>">
                                    <select class="form-select form-select-sm" name="status" aria-label="Status gracza">
                                        <option value="starter" <?= $startersFull ? 'disabled' : '' ?>>skład podstawowy<?= $startersFull ? ' (pełny)' : '' ?></option>
                                        <option value="reserve" <?= $startersFull ? 'selected' : '' ?>>rezerwowy</option>
                                    </select>
                                    <button class="btn btn-sm btn-success">Potwierdź</button>
                                </form>
                                <form method="post" class="d-inline"
                                      data-confirm="Odrzucić kandydata <?= e(full_name($candidate)) ?>? Jego konto i wszystkie dane zostaną trwale usunięte.">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="reject">
                                    <input type="hidden" name="user_id" value="<?= (int) $candidate['id'] ?>">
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
<?php endif; ?>

<div class="row g-4">
    <?php foreach (['starter' => 'Skład podstawowy', 'reserve' => 'Rezerwowi'] as $status => $label): ?>
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header bg-white">
                    <strong><?= e($label) ?></strong>
                    <span class="badge badge-<?= $status ?> ms-1">
                        <?= count($groups[$status]) ?><?= $status === 'starter' ? ' / ' . $maxStarters : '' ?>
                    </span>
                </div>
                <div class="card-body p-0">
                    <?php if (!$groups[$status]): ?>
                        <p class="text-muted p-3 mb-0">Brak graczy.</p>
                    <?php else: ?>
                        <div class="table-responsive"><table class="table mb-0">
                            <tbody>
                            <?php foreach ($groups[$status] as $member) { $renderPlayer($member); } ?>
                            </tbody>
                        </table></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php view('footer'); ?>
