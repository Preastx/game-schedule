<?php
// Ochrona formularzy przed CSRF: każdy formularz ma ukryty token,
// który musi zgadzać się z tokenem zapisanym w sesji.

declare(strict_types=1);

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $sent = (string) ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(419);
        exit('Sesja formularza wygasła lub żądanie jest nieprawidłowe. Wróć, odśwież stronę i spróbuj ponownie.');
    }
}
