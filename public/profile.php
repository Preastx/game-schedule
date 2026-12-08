<?php
require __DIR__ . '/../src/bootstrap.php';

$user = require_login();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'first_name' => post_string('first_name'),
        'last_name'  => post_string('last_name'),
        'email'      => mb_strtolower(post_string('email')),
    ];
    $newPassword = (string) ($_POST['password'] ?? '');
    $changePassword = $newPassword !== '';

    $errors = validate_account(
        $data,
        $changePassword ? $newPassword : null,
        (string) ($_POST['password_repeat'] ?? ''),
        (int) $user['id']
    );

    // Zmiana e-maila lub hasła wymaga podania obecnego hasła.
    $sensitive = $changePassword || $data['email'] !== $user['email'];
    if ($sensitive && !password_verify((string) ($_POST['current_password'] ?? ''), $user['password_hash'])) {
        $errors['current_password'] = 'Podaj prawidłowe obecne hasło, aby zmienić e-mail lub hasło.';
    }

    if (!$errors) {
        query(
            'UPDATE users SET first_name = ?, last_name = ?, email = ? WHERE id = ?',
            [$data['first_name'], $data['last_name'], $data['email'], $user['id']]
        );
        if ($changePassword) {
            query('UPDATE users SET password_hash = ? WHERE id = ?',
                [password_hash($newPassword, PASSWORD_DEFAULT), $user['id']]);
        }
        flash('success', 'Dane zostały zapisane.');
        redirect('profile.php');
    }
}

view('header', ['title' => 'Moje dane']);
?>
<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-1">Moje dane</h1>
        <p class="text-muted small mb-3">
            <?= e(role_label($user['role'])) ?>
            <?php if ($user['team_name']): ?>· <?= e($user['team_name']) ?> · <?= e(squad_label($user['squad_status'])) ?><?php endif; ?>
        </p>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="row g-2">
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="first_name">Imię</label>
                    <input class="form-control<?= invalid_class($errors, 'first_name') ?>" id="first_name" name="first_name"
                           value="<?= e(old('first_name', $user['first_name'])) ?>" required maxlength="50">
                    <?= field_error($errors, 'first_name') ?>
                </div>
                <div class="col-sm-6 mb-3">
                    <label class="form-label" for="last_name">Nazwisko</label>
                    <input class="form-control<?= invalid_class($errors, 'last_name') ?>" id="last_name" name="last_name"
                           value="<?= e(old('last_name', $user['last_name'])) ?>" required maxlength="50">
                    <?= field_error($errors, 'last_name') ?>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control<?= invalid_class($errors, 'email') ?>" type="email" id="email" name="email"
                       value="<?= e(old('email', $user['email'])) ?>" required maxlength="150">
                <?= field_error($errors, 'email') ?>
            </div>

            <hr>
            <p class="small text-muted">Zostaw puste, jeśli nie zmieniasz hasła.</p>
            <div class="mb-3">
                <label class="form-label" for="password">Nowe hasło</label>
                <input class="form-control<?= invalid_class($errors, 'password') ?>" type="password" id="password" name="password" autocomplete="new-password">
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_repeat">Powtórz nowe hasło</label>
                <input class="form-control<?= invalid_class($errors, 'password_repeat') ?>" type="password" id="password_repeat" name="password_repeat" autocomplete="new-password">
                <?= field_error($errors, 'password_repeat') ?>
            </div>
            <div class="mb-3">
                <label class="form-label" for="current_password">Obecne hasło</label>
                <input class="form-control<?= invalid_class($errors, 'current_password') ?>" type="password" id="current_password" name="current_password" autocomplete="current-password">
                <div class="form-text">Wymagane przy zmianie e-maila lub hasła.</div>
                <?= field_error($errors, 'current_password') ?>
            </div>

            <button class="btn btn-primary w-100" type="submit">Zapisz</button>
        </form>
    </div>
</div>
<?php view('footer'); ?>
