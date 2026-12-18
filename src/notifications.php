<?php
// Treści powiadomień e-mail.

declare(strict_types=1);

const DATA_DELETED_NOTICE =
    "WAŻNE: Twoje konto oraz WSZYSTKIE Twoje dane zostały trwale usunięte z systemu Game Schedule.\n"
  . "Nie przechowujemy żadnych Twoich danych osobowych. Jeśli zechcesz ponownie korzystać z systemu, "
  . "musisz założyć nowe konto.";

function mail_footer(): string
{
    return "\n\n--\nGame Schedule\n" . app_url();
}

function notify_captain_new_candidate(array $captain, array $candidate, string $teamName): void
{
    send_mail(
        $captain['email'],
        full_name($captain),
        'Nowy kandydat do drużyny ' . $teamName,
        "Cześć " . $captain['first_name'] . ",\n\n"
        . full_name($candidate) . " (" . $candidate['email'] . ") zarejestrował się i chce dołączyć do drużyny "
        . $teamName . ".\n\nZaloguj się, aby potwierdzić lub odrzucić kandydata:\n" . app_url('team.php')
        . mail_footer()
    );
}

function notify_admins_new_team(string $teamName, array $captain): void
{
    $admins = fetch_all("SELECT * FROM users WHERE role = 'admin'");
    foreach ($admins as $admin) {
        send_mail(
            $admin['email'],
            full_name($admin),
            'Nowa drużyna do zatwierdzenia: ' . $teamName,
            "Cześć " . $admin['first_name'] . ",\n\n"
            . full_name($captain) . " (" . $captain['email'] . ") założył drużynę " . $teamName . ".\n\n"
            . "Zatwierdź lub odrzuć ją w panelu administratora:\n" . app_url('admin_teams.php')
            . mail_footer()
        );
    }
}

function notify_team_approved(array $captain, string $teamName): void
{
    send_mail(
        $captain['email'],
        full_name($captain),
        'Drużyna ' . $teamName . ' została zatwierdzona',
        "Cześć " . $captain['first_name'] . ",\n\n"
        . "Administrator ligi zatwierdził Twoją drużynę " . $teamName . ". Możesz się już zalogować:\n"
        . app_url('login.php')
        . mail_footer()
    );
}

function notify_team_rejected(array $captain, string $teamName): void
{
    send_mail(
        $captain['email'],
        full_name($captain),
        'Drużyna ' . $teamName . ' została odrzucona – Twoje dane zostały usunięte',
        "Cześć " . $captain['first_name'] . ",\n\n"
        . "Administrator ligi odrzucił zgłoszenie drużyny " . $teamName . ". Drużyna nie została dodana do ligi.\n\n"
        . DATA_DELETED_NOTICE
        . mail_footer()
    );
}

function notify_player_accepted(array $player, string $teamName, string $squadStatus): void
{
    send_mail(
        $player['email'],
        full_name($player),
        'Zostałeś przyjęty do drużyny ' . $teamName,
        "Cześć " . $player['first_name'] . ",\n\n"
        . "Kapitan przyjął Cię do drużyny " . $teamName . " (" . squad_label($squadStatus) . ").\n"
        . "Możesz się już zalogować:\n" . app_url('login.php')
        . mail_footer()
    );
}

function notify_player_rejected(array $player, string $teamName): void
{
    send_mail(
        $player['email'],
        full_name($player),
        'Zgłoszenie do drużyny ' . $teamName . ' odrzucone – Twoje dane zostały usunięte',
        "Cześć " . $player['first_name'] . ",\n\n"
        . "Kapitan drużyny " . $teamName . " odrzucił Twoje zgłoszenie.\n\n"
        . DATA_DELETED_NOTICE
        . mail_footer()
    );
}

function notify_player_removed(array $player, string $teamName): void
{
    send_mail(
        $player['email'],
        full_name($player),
        'Usunięcie z drużyny ' . $teamName . ' – Twoje dane zostały usunięte',
        "Cześć " . $player['first_name'] . ",\n\n"
        . "Kapitan drużyny " . $teamName . " usunął Twoje konto.\n\n"
        . DATA_DELETED_NOTICE
        . mail_footer()
    );
}

function notify_player_status_changed(array $player, string $teamName, string $squadStatus): void
{
    send_mail(
        $player['email'],
        full_name($player),
        'Zmiana Twojego statusu w drużynie ' . $teamName,
        "Cześć " . $player['first_name'] . ",\n\n"
        . "Kapitan zmienił Twój status w drużynie " . $teamName . " na: " . squad_label($squadStatus) . "."
        . mail_footer()
    );
}

function match_title(array $match): string
{
    return $match['home_name'] . ' – ' . $match['away_name'];
}

function notify_match_changed(array $person, array $old, array $new): void
{
    send_mail(
        $person['email'],
        full_name($person),
        'Zmiana meczu ' . match_title($old),
        "Cześć " . $person['first_name'] . ",\n\n"
        . "Administrator ligi zmienił mecz.\n\n"
        . "Było: " . match_title($old) . ", " . format_datetime($old['starts_at']) . "\n"
        . "Jest: " . match_title($new) . ", " . format_datetime($new['starts_at']) . "\n\n"
        . "Wcześniejsze odpowiedzi na zaproszenie zostały wyzerowane. Jeśli jesteś zaproszony, "
        . "potwierdź lub odrzuć obecność ponownie:\n" . app_url('match.php?id=' . (int) $new['id'])
        . mail_footer()
    );
}

function notify_match_cancelled(array $person, array $match): void
{
    send_mail(
        $person['email'],
        full_name($person),
        'Mecz odwołany: ' . match_title($match),
        "Cześć " . $person['first_name'] . ",\n\n"
        . "Administrator ligi odwołał mecz " . match_title($match) . " zaplanowany na "
        . format_datetime($match['starts_at']) . "."
        . mail_footer()
    );
}
