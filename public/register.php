<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user() !== null) {
    redirect(home_path(current_user()));
}

$teams = approved_teams();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'first_name' => post_string('first_name'),
        'last_name'  => post_string('last_name'),
        'email'      => mb_strtolower(post_string('email')),
    ];
    $password = (string) ($_POST['password'] ?? '');
    $mode = post_string('mode');

    $errors = validate_account($data, $password, (string) ($_POST['password_repeat'] ?? ''));
    $data['password'] = $password;

    if (!in_array($mode, ['join', 'create'], true)) {
        $errors['mode'] = 'Wybierz, czy dołączasz do drużyny, czy zakładasz nową.';
    } elseif ($mode === 'join' && post_int('team_id') === 0) {
        $errors['team_id'] = 'Wybierz drużynę.';
    } elseif ($mode === 'create') {
        $teamError = validate_team_name(post_string('team_name'));
        if ($teamError !== null) {
            $errors['team_name'] = $teamError;
        }
    }

    if (!$errors) {
        $error = $mode === 'join'
            ? register_player($data, post_int('team_id'))
            : register_captain($data, post_string('team_name'));

        if ($error === null) {
            flash('success', $mode === 'join'
                ? 'Konto zostało założone. Kapitan drużyny dostał powiadomienie. Zalogujesz się, gdy przyjmie Cię do drużyny.'
                : 'Konto i drużyna zostały założone. Zalogujesz się, gdy administrator ligi zatwierdzi drużynę.');
            redirect('login.php');
        }
        $errors[$mode === 'join' ? 'team_id' : 'team_name'] = $error;
    }
}

$mode = old('mode', 'join');
view('header', ['title' => 'Rejestracja']);
?>
<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Rejestracja</h1>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-2">
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="first_name">Imię</label>
                    <input class="form-control<?= invalid_class($errors, 'first_name') ?>" id="first_name" name="first_name"
                           value="<?= e(old('first_name')) ?>" required maxlength="50">
                    <?= field_error($errors, 'first_name') ?>
                </div>
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="last_name">Nazwisko</label>
                    <input class="form-control<?= invalid_class($errors, 'last_name') ?>" id="last_name" name="last_name"
                           value="<?= e(old('last_name')) ?>" required maxlength="50">
                    <?= field_error($errors, 'last_name') ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control<?= invalid_class($errors, 'email') ?>" type="email" id="email" name="email"
                       value="<?= e(old('email')) ?>" required maxlength="150">
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Hasło</label>
                <input class="form-control<?= invalid_class($errors, 'password') ?>" type="password" id="password" name="password" required>
                <div class="form-text">Co najmniej 8 znaków, w tym litera i cyfra.</div>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_repeat">Powtórz hasło</label>
                <input class="form-control<?= invalid_class($errors, 'password_repeat') ?>" type="password" id="password_repeat" name="password_repeat" required>
                <?= field_error($errors, 'password_repeat') ?>
            </div>

            <fieldset class="mb-3">
                <legend class="form-label fs-6">Drużyna</legend>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="mode" id="mode_join" value="join" <?= $mode === 'join' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="mode_join">Dołączam do istniejącej drużyny</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="radio" name="mode" id="mode_create" value="create" <?= $mode === 'create' ? 'checked' : '' ?>>
                    <label class="form-check-label" for="mode_create">Zakładam nową drużynę i zostaję jej kapitanem</label>
                </div>
                <?= field_error($errors, 'mode') ?>
            </fieldset>

            <div id="join-fields" class="mb-3">
                <label class="form-label" for="team_id">Wybierz drużynę</label>
                <select class="form-select<?= invalid_class($errors, 'team_id') ?>" id="team_id" name="team_id">
                    <option value="">— wybierz —</option>
                    <?php foreach ($teams as $team): ?>
                        <option value="<?= (int) $team['id'] ?>" <?= old('team_id') === (string) $team['id'] ? 'selected' : '' ?>>
                            <?= e($team['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Kapitan drużyny musi potwierdzić Twoje zgłoszenie.</div>
                <?= field_error($errors, 'team_id') ?>
            </div>

            <div id="create-fields" class="mb-3">
                <label class="form-label" for="team_name">Nazwa nowej drużyny</label>
                <input class="form-control<?= invalid_class($errors, 'team_name') ?>" id="team_name" name="team_name"
                       value="<?= e(old('team_name')) ?>" maxlength="100">
                <div class="form-text">Drużyna musi zostać zatwierdzona przez administratora ligi.</div>
                <?= field_error($errors, 'team_name') ?>
            </div>

            <button class="btn btn-primary w-100" type="submit">Załóż konto</button>
        </form>

        <p class="mt-3 mb-0 text-center">Masz już konto? <a href="login.php">Zaloguj się</a></p>
    </div>
</div>
<?php view('footer'); ?>
