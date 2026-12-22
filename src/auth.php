<?php
// Logowanie, wylogowanie i sprawdzanie uprawnień.

declare(strict_types=1);

/**
 * Zalogowany użytkownik razem z danymi drużyny albo null.
 * Dane są czytane z bazy przy każdym żądaniu, więc usunięcie konta
 * lub zmiana statusu działa od razu.
 */
function current_user(): ?array
{
    // Wynik zapamiętany na czas jednego żądania (zerowany przy logowaniu i wylogowaniu).
    if (array_key_exists('current_user', $GLOBALS)) {
        return $GLOBALS['current_user'];
    }
    $user = &$GLOBALS['current_user'];

    $id = $_SESSION['user_id'] ?? null;
    if ($id === null) {
        return $user = null;
    }

    $user = fetch_one(
        'SELECT u.*, t.name AS team_name, t.status AS team_status
         FROM users u LEFT JOIN teams t ON t.id = u.team_id
         WHERE u.id = ?',
        [$id]
    );

    // Konto usunięte albo już niedopuszczone do logowania – kończymy sesję.
    if ($user === null || login_block_reason($user) !== null) {
        logout_user();
        return $user = null;
    }

    return $user;
}

/**
 * Powód, dla którego użytkownik nie może się zalogować, albo null.
 * $user musi zawierać pola role, squad_status i team_status.
 */
function login_block_reason(array $user): ?string
{
    if ($user['role'] === 'player' && $user['squad_status'] === 'candidate') {
        return 'Twoje konto czeka na potwierdzenie przez kapitana drużyny. '
             . 'Logowanie będzie możliwe po przyjęciu Cię do drużyny.';
    }

    if ($user['role'] === 'captain' && $user['team_status'] !== 'approved') {
        return 'Twoja drużyna czeka na zatwierdzenie przez administratora ligi. '
             . 'Logowanie będzie możliwe po jej zatwierdzeniu.';
    }

    return null;
}

/**
 * Próba logowania. Zwraca null przy sukcesie albo komunikat błędu.
 */
function attempt_login(string $email, string $password): ?string
{
    $max = (int) config('security.max_login_attempts', 5);
    $minutes = (int) config('security.login_lock_minutes', 15);

    if (recent_failed_logins($email, $minutes) >= $max) {
        return 'Zbyt wiele nieudanych prób logowania. Spróbuj ponownie za ' . $minutes . ' minut.';
    }

    $user = fetch_one(
        'SELECT u.*, t.status AS team_status
         FROM users u LEFT JOIN teams t ON t.id = u.team_id
         WHERE u.email = ?',
        [$email]
    );

    if ($user === null || !password_verify($password, $user['password_hash'])) {
        query('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)',
            [$email, $_SERVER['REMOTE_ADDR'] ?? '']);
        return 'Nieprawidłowy e-mail lub hasło.';
    }

    // Poprawne hasło – czyścimy licznik nieudanych prób.
    query('DELETE FROM login_attempts WHERE email = ?', [$email]);

    $reason = login_block_reason($user);
    if ($reason !== null) {
        return $reason;
    }

    // Nowy identyfikator sesji po zalogowaniu (ochrona przed przejęciem sesji).
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    unset($GLOBALS['current_user']);

    return null;
}

function recent_failed_logins(string $email, int $minutes): int
{
    return (int) query(
        'SELECT COUNT(*) FROM login_attempts WHERE email = ? AND attempted_at > NOW() - INTERVAL ? MINUTE',
        [$email, $minutes]
    )->fetchColumn();
}

function logout_user(): void
{
    unset($_SESSION['user_id']);
    session_regenerate_id(true);
    $GLOBALS['current_user'] = null;
}

function require_login(): array
{
    $user = current_user();
    if ($user === null) {
        flash('warning', 'Zaloguj się, aby zobaczyć tę stronę.');
        redirect('login.php');
    }
    return $user;
}

/** Wpuszcza tylko użytkowników o jednej z podanych ról. */
function require_role(string ...$roles): array
{
    $user = require_login();
    if (!in_array($user['role'], $roles, true)) {
        http_response_code(403);
        view('header', ['title' => 'Brak dostępu']);
        echo '<div class="alert alert-danger">Nie masz uprawnień do tej strony.</div>';
        view('footer');
        exit;
    }
    return $user;
}

/** Domyślna strona po zalogowaniu. */
function home_path(array $user): string
{
    return $user['role'] === 'admin' ? 'admin_teams.php' : 'calendar.php';
}
