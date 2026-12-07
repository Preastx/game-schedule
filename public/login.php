<?php
require __DIR__ . '/../src/bootstrap.php';

if (current_user() !== null) {
    redirect(home_path(current_user()));
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = mb_strtolower(post_string('email'));
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $error = 'Podaj e-mail i hasło.';
    } else {
        $error = attempt_login($email, $password);
        if ($error === null) {
            redirect(home_path(current_user()));
        }
    }
}

view('header', ['title' => 'Logowanie']);
?>
<div class="card auth-card">
    <div class="card-body p-4">
        <h1 class="h4 mb-3">Logowanie</h1>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="email">E-mail</label>
                <input class="form-control" type="email" id="email" name="email" value="<?= e(old('email')) ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Hasło</label>
                <input class="form-control" type="password" id="password" name="password" required>
            </div>
            <button class="btn btn-primary w-100" type="submit">Zaloguj się</button>
        </form>

        <p class="mt-3 mb-0 text-center">Nie masz konta? <a href="register.php">Zarejestruj się</a></p>
    </div>
</div>
<?php view('footer'); ?>
