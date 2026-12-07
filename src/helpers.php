<?php
// Funkcje pomocnicze używane w całej aplikacji.

declare(strict_types=1);

/** Odczyt ustawienia z konfiguracji, np. config('league.max_starters'). */
function config(string $key, mixed $default = null): mixed
{
    $value = $GLOBALS['config'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($value) || !array_key_exists($part, $value)) {
            return $default;
        }
        $value = $value[$part];
    }
    return $value;
}

/** Bezpieczne wyświetlenie tekstu w HTML (ochrona przed XSS). */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $path): never
{
    header('Location: ' . $path);
    exit;
}

/** Komunikat pokazywany raz, po przekierowaniu. Typ: success, danger, warning, info. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

/** Wartość z formularza po błędzie walidacji. */
function old(string $field, string $default = ''): string
{
    return (string) ($_POST[$field] ?? $default);
}

function post_string(string $field): string
{
    return trim((string) ($_POST[$field] ?? ''));
}

function post_int(string $field): int
{
    return (int) ($_POST[$field] ?? 0);
}

function full_name(array $user): string
{
    return $user['first_name'] . ' ' . $user['last_name'];
}

function format_datetime(string $datetime): string
{
    return date('d.m.Y, H:i', strtotime($datetime));
}

function squad_label(?string $status): string
{
    return match ($status) {
        'starter'   => 'skład podstawowy',
        'reserve'   => 'rezerwowy',
        'candidate' => 'kandydat',
        default     => '—',
    };
}

function role_label(string $role): string
{
    return match ($role) {
        'admin'   => 'Administrator ligi',
        'captain' => 'Kapitan drużyny',
        default   => 'Gracz',
    };
}

function invitation_label(string $status): string
{
    return match ($status) {
        'confirmed' => 'potwierdzona',
        'declined'  => 'odrzucona',
        default     => 'oczekuje na odpowiedź',
    };
}

/** Pełny adres strony aplikacji – do linków w e-mailach. */
function app_url(string $path = ''): string
{
    return rtrim((string) config('app.url'), '/') . '/' . ltrim($path, '/');
}

/** Dołącza szablon z przekazanymi zmiennymi. */
function view(string $template, array $data = []): void
{
    extract($data);
    require ROOT_DIR . '/templates/' . $template . '.php';
}

/**
 * Walidacja danych osobowych i hasła. Zwraca tablicę błędów: pole => komunikat.
 * Hasło sprawdzane jest tylko, gdy $password nie jest null.
 */
function validate_account(array $data, ?string $password, ?string $passwordRepeat, ?int $exceptUserId = null): array
{
    $errors = [];

    foreach (['first_name' => 'Imię', 'last_name' => 'Nazwisko'] as $field => $label) {
        $length = mb_strlen($data[$field]);
        if ($length < 2 || $length > 50) {
            $errors[$field] = $label . ' musi mieć od 2 do 50 znaków.';
        }
    }

    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($data['email']) > 150) {
        $errors['email'] = 'Podaj prawidłowy adres e-mail.';
    } elseif (email_taken($data['email'], $exceptUserId)) {
        $errors['email'] = 'Konto z tym adresem e-mail już istnieje.';
    }

    if ($password !== null) {
        if (mb_strlen($password) < 8) {
            $errors['password'] = 'Hasło musi mieć co najmniej 8 znaków.';
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Hasło musi zawierać co najmniej jedną literę i jedną cyfrę.';
        } elseif ($password !== $passwordRepeat) {
            $errors['password_repeat'] = 'Hasła nie są takie same.';
        }
    }

    return $errors;
}

/** Klasa CSS i komunikat błędu pola formularza. */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<div class="invalid-feedback d-block">' . e($errors[$field]) . '</div>' : '';
}

function invalid_class(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}
