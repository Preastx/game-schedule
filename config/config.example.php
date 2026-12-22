<?php
// Skopiuj ten plik jako config.php i uzupełnij własne dane.
// Plik config.php nie trafia do repozytorium (.gitignore).

return [
    'app' => [
        'name'     => 'Game Schedule',
        // Pełny adres katalogu public – potrzebny w linkach w e-mailach.
        'url'      => 'http://localhost/game-schedule/public',
        'timezone' => 'Europe/Warsaw',
        // true tylko podczas pracy nad aplikacją – pokazuje szczegóły błędów.
        'debug'    => false,
    ],

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'game_schedule',
        'user'     => 'root',
        'password' => '',
    ],

    // Reguły ligi
    'league' => [
        'max_starters'          => 5,   // maksymalna liczba graczy podstawowych
        'starter_deadline_hours'=> 48,  // do ilu godzin przed meczem podstawowy może odpowiedzieć
    ],

    // Ochrona przed zgadywaniem haseł
    'security' => [
        'max_login_attempts'  => 5,   // nieudane próby logowania na jeden e-mail...
        'login_lock_minutes'  => 15,  // ...w ciągu tylu minut blokują logowanie
    ],

    'mail' => [
        // false = e-maile nie są wysyłane, tylko zapisywane w storage/mail.log
        'enabled'    => false,
        'host'       => 'sandbox.smtp.mailtrap.io',
        'port'       => 2525,
        'username'   => '',
        'password'   => '',
        'encryption' => 'tls',
        'from_email' => 'no-reply@gameschedule.local',
        'from_name'  => 'Game Schedule',
    ],
];
