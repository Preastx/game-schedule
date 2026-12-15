<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_role('captain');

$opponents = array_values(array_filter(
    approved_teams(),
    fn ($team) => (int) $team['id'] !== (int) $user['team_id']
));
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_int('opponent_id') === 0) {
        $errors['opponent_id'] = 'Wybierz przeciwnika.';
    }
    if (post_string('starts_at') === '') {
        $errors['starts_at'] = 'Podaj datę i godzinę meczu.';
    }

    if (!$errors) {
        $result = create_match($user, post_int('opponent_id'), post_string('starts_at'));
        if (is_int($result)) {
            flash('success', 'Mecz został dodany, a gracze obu drużyn zaproszeni.');
            redirect('match.php?id=' . $result);
        }
        $errors['form'] = $result;
    }
}

view('header', ['title' => 'Dodaj mecz']);
?>
<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Dodaj mecz</h1>

        <?php if (isset($errors['form'])): ?>
            <div class="alert alert-danger"><?= e($errors['form']) ?></div>
        <?php endif; ?>

        <?php if (!$opponents): ?>
            <div class="alert alert-warning mb-0">W lidze nie ma jeszcze innych zatwierdzonych drużyn.</div>
        <?php else: ?>
            <form method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label">Twoja drużyna</label>
                    <input class="form-control" value="<?= e($user['team_name']) ?>" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="opponent_id">Przeciwnik</label>
                    <select class="form-select<?= invalid_class($errors, 'opponent_id') ?>" id="opponent_id" name="opponent_id" required>
                        <option value="">— wybierz —</option>
                        <?php foreach ($opponents as $team): ?>
                            <option value="<?= (int) $team['id'] ?>" <?= old('opponent_id') === (string) $team['id'] ? 'selected' : '' ?>>
                                <?= e($team['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <?= field_error($errors, 'opponent_id') ?>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="starts_at">Data i godzina</label>
                    <input class="form-control<?= invalid_class($errors, 'starts_at') ?>" type="datetime-local" id="starts_at" name="starts_at"
                           value="<?= e(old('starts_at')) ?>" min="<?= date('Y-m-d\TH:i') ?>" required>
                    <?= field_error($errors, 'starts_at') ?>
                </div>
                <p class="small text-muted">Po dodaniu meczu zaproszenia dostaną wszyscy gracze podstawowi i rezerwowi obu drużyn.</p>
                <button class="btn btn-primary w-100" type="submit">Dodaj mecz</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php view('footer'); ?>
