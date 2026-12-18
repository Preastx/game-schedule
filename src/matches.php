<?php
// Logika meczów i zaproszeń.

declare(strict_types=1);

function find_match(int $id): ?array
{
    return fetch_one(
        'SELECT m.*, h.name AS home_name, a.name AS away_name
         FROM matches m
         JOIN teams h ON h.id = m.home_team_id
         JOIN teams a ON a.id = m.away_team_id
         WHERE m.id = ?',
        [$id]
    );
}

/** Mecze do kalendarza w podanym zakresie dat. */
function matches_between(string $from, string $to): array
{
    return fetch_all(
        'SELECT m.id, m.starts_at, m.home_team_id, m.away_team_id,
                h.name AS home_name, a.name AS away_name
         FROM matches m
         JOIN teams h ON h.id = m.home_team_id
         JOIN teams a ON a.id = m.away_team_id
         WHERE m.starts_at >= ? AND m.starts_at < ?
         ORDER BY m.starts_at',
        [$from, $to]
    );
}

/** Zaproszenia na mecz z danymi graczy. */
function match_invitations(int $matchId): array
{
    return fetch_all(
        "SELECT i.*, u.first_name, u.last_name, u.team_id, u.role
         FROM invitations i JOIN users u ON u.id = i.user_id
         WHERE i.match_id = ?
         ORDER BY i.invited_as = 'starter' DESC, u.last_name, u.first_name",
        [$matchId]
    );
}

function match_is_past(array $match): bool
{
    return strtotime($match['starts_at']) <= time();
}

/**
 * Kapitan dodaje mecz swojej drużyny z wybranym przeciwnikiem.
 * Zaproszenia dostają wszyscy przyjęci gracze obu drużyn (z kapitanami).
 * Zwraca id meczu albo komunikat błędu.
 */
function create_match(array $captain, int $opponentId, string $startsAt): int|string
{
    $opponent = find_team($opponentId);
    if ($opponent === null || $opponent['status'] !== 'approved' || $opponentId === (int) $captain['team_id']) {
        return 'Wybierz przeciwnika z listy.';
    }

    $timestamp = strtotime($startsAt);
    if ($timestamp === false) {
        return 'Podaj prawidłową datę i godzinę meczu.';
    }
    if ($timestamp <= time()) {
        return 'Termin meczu musi być w przyszłości.';
    }

    $date = date('Y-m-d H:i:00', $timestamp);

    return transaction(function (PDO $pdo) use ($captain, $opponentId, $date) {
        query(
            'INSERT INTO matches (home_team_id, away_team_id, starts_at, created_by) VALUES (?, ?, ?, ?)',
            [$captain['team_id'], $opponentId, $date, $captain['id']]
        );
        $matchId = (int) $pdo->lastInsertId();

        create_invitations($matchId, [(int) $captain['team_id'], $opponentId]);
        return $matchId;
    });
}

/** Tworzy zaproszenia dla przyjętych graczy podanych drużyn. */
function create_invitations(int $matchId, array $teamIds): void
{
    query(
        "INSERT IGNORE INTO invitations (match_id, user_id, invited_as)
         SELECT ?, id, squad_status FROM users
         WHERE team_id IN (?, ?) AND squad_status IN ('starter', 'reserve')",
        [$matchId, $teamIds[0], $teamIds[1]]
    );
}

/** Nowo przyjęty gracz dostaje zaproszenia na przyszłe mecze swojej drużyny. */
function invite_to_future_matches(int $userId, int $teamId, string $squadStatus): void
{
    query(
        'INSERT IGNORE INTO invitations (match_id, user_id, invited_as)
         SELECT id, ?, ? FROM matches
         WHERE (home_team_id = ? OR away_team_id = ?) AND starts_at > NOW()',
        [$userId, $squadStatus, $teamId, $teamId]
    );
}

/** Po zmianie statusu gracza aktualizujemy jego nierozpatrzone zaproszenia na przyszłe mecze. */
function update_pending_invitations_role(int $userId, string $squadStatus): void
{
    query(
        "UPDATE invitations i JOIN matches m ON m.id = i.match_id
         SET i.invited_as = ?
         WHERE i.user_id = ? AND i.status = 'pending' AND m.starts_at > NOW()",
        [$squadStatus, $userId]
    );
}

// ---------------------------------------------------------------------------
// Potwierdzanie i odrzucanie obecności
// ---------------------------------------------------------------------------

/** Do kiedy gracz podstawowy może odpowiedzieć na zaproszenie (znacznik czasu). */
function starter_deadline(array $match): int
{
    return strtotime($match['starts_at']) - (int) config('league.starter_deadline_hours') * 3600;
}

/** Liczba potwierdzonych graczy danej drużyny na mecz. */
function confirmed_count(int $matchId, int $teamId): int
{
    return (int) query(
        "SELECT COUNT(*) FROM invitations i JOIN users u ON u.id = i.user_id
         WHERE i.match_id = ? AND u.team_id = ? AND i.status = 'confirmed'",
        [$matchId, $teamId]
    )->fetchColumn();
}

function user_invitation(int $matchId, int $userId): ?array
{
    return fetch_one('SELECT * FROM invitations WHERE match_id = ? AND user_id = ?', [$matchId, $userId]);
}

/**
 * Co gracz może zrobić ze swoim zaproszeniem.
 * Zasady:
 *  - podstawowy odpowiada, dopóki nie minął okres zaproszenia
 *    (league.starter_deadline_hours przed meczem),
 *  - rezerwowy odpowiada, dopóki mecz się nie zaczął i drużyna nie ma pełnej piątki,
 *  - potwierdzić można tylko, gdy drużyna nie ma jeszcze pełnej piątki.
 *
 * Zwraca ['confirm' => bool, 'decline' => bool, 'info' => ?string].
 */
function invitation_options(array $match, array $invitation, int $confirmedInTeam): array
{
    $now = time();
    $max = (int) config('league.max_starters');
    $full = $confirmedInTeam >= $max;

    if ($now >= strtotime($match['starts_at'])) {
        return ['confirm' => false, 'decline' => false, 'info' => 'Mecz już się rozpoczął, nie można zmienić odpowiedzi.'];
    }

    if ($invitation['invited_as'] === 'starter' && $now >= starter_deadline($match)) {
        return ['confirm' => false, 'decline' => false,
                'info' => 'Okres zaproszenia minął ' . date('d.m.Y, H:i', starter_deadline($match)) . '.'];
    }

    $canConfirm = $invitation['status'] !== 'confirmed' && !$full;
    $canDecline = $invitation['status'] !== 'declined';
    $info = null;

    if ($invitation['status'] !== 'confirmed' && $full) {
        $info = 'Twoja drużyna ma już pełną piątkę potwierdzonych graczy.';
    } elseif ($invitation['invited_as'] === 'starter') {
        $info = 'Możesz odpowiedzieć do ' . date('d.m.Y, H:i', starter_deadline($match)) . '.';
    } else {
        $info = 'Jako rezerwowy możesz odpowiedzieć do rozpoczęcia meczu, dopóki drużyna nie ma pełnej piątki.';
    }

    return ['confirm' => $canConfirm, 'decline' => $canDecline, 'info' => $info];
}

/** Odpowiedź gracza na zaproszenie: 'confirmed' albo 'declined'. */
function respond_to_invitation(array $user, int $matchId, string $answer): ?string
{
    if (!in_array($answer, ['confirmed', 'declined'], true)) {
        return 'Nieprawidłowa odpowiedź.';
    }

    return transaction(function () use ($user, $matchId, $answer) {
        // Blokada meczu: dwie równoczesne odpowiedzi nie przekroczą limitu piątki.
        query('SELECT id FROM matches WHERE id = ? FOR UPDATE', [$matchId]);

        $match = find_match($matchId);
        $invitation = $match ? user_invitation($matchId, (int) $user['id']) : null;
        if ($invitation === null) {
            return 'Nie masz zaproszenia na ten mecz.';
        }

        if ($invitation['status'] === $answer) {
            return $answer === 'confirmed' ? 'Obecność jest już potwierdzona.' : 'Zaproszenie jest już odrzucone.';
        }

        $options = invitation_options($match, $invitation, confirmed_count($matchId, (int) $user['team_id']));
        $allowed = $answer === 'confirmed' ? $options['confirm'] : $options['decline'];
        if (!$allowed) {
            return $options['info'] ?? 'Nie możesz teraz zmienić odpowiedzi.';
        }

        query(
            'UPDATE invitations SET status = ?, responded_at = NOW() WHERE id = ?',
            [$answer, $invitation['id']]
        );
        return null;
    });
}

/** Nadchodzące mecze, na które gracz jest zaproszony. */
function upcoming_invitations(int $userId): array
{
    return fetch_all(
        'SELECT i.status, i.invited_as, m.id AS match_id, m.starts_at, h.name AS home_name, a.name AS away_name
         FROM invitations i
         JOIN matches m ON m.id = i.match_id
         JOIN teams h ON h.id = m.home_team_id
         JOIN teams a ON a.id = m.away_team_id
         WHERE i.user_id = ? AND m.starts_at > NOW()
         ORDER BY m.starts_at
         LIMIT 10',
        [$userId]
    );
}

// ---------------------------------------------------------------------------
// Administrator: edycja i usuwanie meczów
// ---------------------------------------------------------------------------

/** Gracze zaproszeni na mecz – do powiadomień. */
function match_invitees(int $matchId): array
{
    return fetch_all(
        'SELECT u.* FROM invitations i JOIN users u ON u.id = i.user_id WHERE i.match_id = ?',
        [$matchId]
    );
}

/**
 * Zmiana drużyn lub terminu meczu, który się jeszcze nie odbył.
 * Zaproszenia tworzone są od nowa, bo gracze muszą odpowiedzieć na nowy termin lub skład.
 */
function update_match(int $matchId, int $homeId, int $awayId, string $startsAt): ?string
{
    $match = find_match($matchId);
    if ($match === null) {
        return 'Nie znaleziono meczu.';
    }
    if (match_is_past($match)) {
        return 'Nie można edytować meczu, który już się odbył.';
    }
    if ($homeId === $awayId) {
        return 'Drużyny muszą być różne.';
    }
    foreach ([$homeId, $awayId] as $teamId) {
        $team = find_team($teamId);
        if ($team === null || $team['status'] !== 'approved') {
            return 'Wybierz drużyny z listy.';
        }
    }
    $timestamp = strtotime($startsAt);
    if ($timestamp === false) {
        return 'Podaj prawidłową datę i godzinę meczu.';
    }
    if ($timestamp <= time()) {
        return 'Termin meczu musi być w przyszłości.';
    }
    $date = date('Y-m-d H:i:00', $timestamp);

    if ($homeId === (int) $match['home_team_id'] && $awayId === (int) $match['away_team_id']
        && $date === date('Y-m-d H:i:00', strtotime($match['starts_at']))) {
        return 'Nie wprowadzono żadnych zmian.';
    }

    $oldInvitees = match_invitees($matchId);

    transaction(function () use ($matchId, $homeId, $awayId, $date) {
        query('UPDATE matches SET home_team_id = ?, away_team_id = ?, starts_at = ? WHERE id = ?',
            [$homeId, $awayId, $date, $matchId]);
        query('DELETE FROM invitations WHERE match_id = ?', [$matchId]);
        create_invitations($matchId, [$homeId, $awayId]);
    });

    // Powiadomienie dla wszystkich – dotychczas i teraz zaproszonych.
    $recipients = [];
    foreach (array_merge($oldInvitees, match_invitees($matchId)) as $person) {
        $recipients[$person['id']] = $person;
    }
    $updated = find_match($matchId);
    foreach ($recipients as $person) {
        notify_match_changed($person, $match, $updated);
    }
    return null;
}

function delete_match(int $matchId): ?string
{
    $match = find_match($matchId);
    if ($match === null) {
        return 'Nie znaleziono meczu.';
    }
    if (match_is_past($match)) {
        return 'Nie można usunąć meczu, który już się odbył.';
    }

    $invitees = match_invitees($matchId);
    query('DELETE FROM matches WHERE id = ?', [$matchId]);

    foreach ($invitees as $person) {
        notify_match_cancelled($person, $match);
    }
    return null;
}
