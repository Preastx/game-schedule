<?php
require __DIR__ . '/../src/bootstrap.php';

require_role('admin');

$matchId = (int) ($_GET['id'] ?? 0);
$match = find_match($matchId);
if ($match === null) {
    flash('warning', 'Nie znaleziono meczu.');
    redirect('calendar.php');
}
if (match_is_past($match)) {
    flash('warning', 'Nie można edytować meczu, który już się odbył.');
    redirect('match.php?id=' . $matchId);
}

$teams = approved_teams();
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $error = update_match($matchId, post_int('home_team_id'), post_int('away_team_id'), post_string('starts_at'));
    if ($error === null) {
        flash('success', 'Mecz został zmieniony. Zaproszenia utworzono od nowa, a gracze dostali powiadomienie.');
        redirect('match.php?id=' . $matchId);
    }
}

$homeId = old('home_team_id', (string) $match['home_team_id']);
$awayId = old('away_team_id', (string) $match['away_team_id']);
$startsAt = old('starts_at', date('Y-m-d\TH:i', strtotime($match['starts_at'])));

view('header', ['title' => 'Edycja meczu']);
?>
<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Edycja meczu</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <?php foreach (['home_team_id' => ['Gospodarz', $homeId], 'away_team_id' => ['Gość', $awayId]] as $field => [$label, $selected]): ?>
                <div class="mb-3">
                    <label class="form-label" for="<?= $field ?>"><?= $label ?></label>
                    <select class="form-select" id="<?= $field ?>" name="<?= $field ?>" required>
                        <?php foreach ($teams as $team): ?>
                            <option value="<?= (int) $team['id'] ?>" <?= $selected === (string) $team['id'] ? 'selected' : '' ?>>
                                <?= e($team['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endforeach; ?>
            <div class="mb-3">
                <label class="form-label" for="starts_at">Data i godzina</label>
                <input class="form-control" type="datetime-local" id="starts_at" name="starts_at"
                       value="<?= e($startsAt) ?>" min="<?= date('Y-m-d\TH:i') ?>" required>
            </div>
            <div class="alert alert-warning small">
                Po zapisaniu zaproszenia zostaną utworzone od nowa, a dotychczasowe odpowiedzi graczy wyzerowane.
                Zaproszeni gracze dostaną powiadomienie e-mail.
            </div>
            <div class="d-flex gap-2">
                <a class="btn btn-outline-secondary w-50" href="match.php?id=<?= $matchId ?>">Anuluj</a>
                <button class="btn btn-primary w-50" type="submit">Zapisz zmiany</button>
            </div>
        </form>
    </div>
</div>
<?php view('footer'); ?>
