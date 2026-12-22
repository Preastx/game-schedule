<?php
// Wspólny start każdej strony: konfiguracja, sesja i funkcje pomocnicze.

declare(strict_types=1);

define('ROOT_DIR', dirname(__DIR__));

$configFile = ROOT_DIR . '/config/config.php';
if (!is_file($configFile)) {
    http_response_code(500);
    exit('Brak pliku config/config.php. Skopiuj config/config.example.php jako config/config.php i uzupełnij dane.');
}
$GLOBALS['config'] = require $configFile;

date_default_timezone_set($GLOBALS['config']['app']['timezone'] ?? 'Europe/Warsaw');

// Nagłówki bezpieczeństwa.
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');

// Biblioteki z Composera (PHPMailer), jeśli zostały zainstalowane.
if (is_file(ROOT_DIR . '/vendor/autoload.php')) {
    require ROOT_DIR . '/vendor/autoload.php';
}

require __DIR__ . '/helpers.php';
require __DIR__ . '/db.php';
require __DIR__ . '/csrf.php';
require __DIR__ . '/auth.php';
require __DIR__ . '/mailer.php';
require __DIR__ . '/notifications.php';
require __DIR__ . '/teams.php';
require __DIR__ . '/matches.php';

// Bezpieczne ustawienia ciasteczka sesji.
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

// Każdy formularz wysyłany metodą POST musi mieć poprawny token CSRF.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
}
