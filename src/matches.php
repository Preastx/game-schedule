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
