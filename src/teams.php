<?php
// Logika drużyn: rejestracja, zatwierdzanie drużyn, zarządzanie składem.
// Funkcje zmieniające dane zwracają null przy sukcesie albo komunikat błędu.

declare(strict_types=1);

const SQUAD_STATUSES = ['starter', 'reserve'];

function approved_teams(): array
{
    return fetch_all("SELECT * FROM teams WHERE status = 'approved' ORDER BY name");
}

function find_team(int $id): ?array
{
    return fetch_one('SELECT * FROM teams WHERE id = ?', [$id]);
}

function find_user(int $id): ?array
{
    return fetch_one('SELECT * FROM users WHERE id = ?', [$id]);
}

function team_captain(int $teamId): ?array
{
    return fetch_one("SELECT * FROM users WHERE team_id = ? AND role = 'captain'", [$teamId]);
}

/** Wszyscy członkowie drużyny (z kandydatami), kapitan na początku. */
function team_members(int $teamId): array
{
    return fetch_all(
        "SELECT * FROM users WHERE team_id = ?
         ORDER BY role = 'captain' DESC, last_name, first_name",
        [$teamId]
    );
}

function email_taken(string $email, ?int $exceptUserId = null): bool
{
    return fetch_one(
        'SELECT id FROM users WHERE email = ? AND id <> ?',
        [$email, $exceptUserId ?? 0]
    ) !== null;
}

function team_name_taken(string $name, ?int $exceptTeamId = null): bool
{
    return fetch_one(
        'SELECT id FROM teams WHERE name = ? AND id <> ?',
        [$name, $exceptTeamId ?? 0]
    ) !== null;
}

function validate_team_name(string $name, ?int $exceptTeamId = null): ?string
{
    $length = mb_strlen($name);
    if ($length < 2 || $length > 100) {
        return 'Nazwa drużyny musi mieć od 2 do 100 znaków.';
    }
    if (team_name_taken($name, $exceptTeamId)) {
        return 'Drużyna o takiej nazwie już istnieje.';
    }
    return null;
}

/** Liczba graczy podstawowych. Wywoływać w transakcji po lock_team(). */
function count_starters(int $teamId): int
{
    return (int) query(
        "SELECT COUNT(*) FROM users WHERE team_id = ? AND squad_status = 'starter'",
        [$teamId]
    )->fetchColumn();
}

/**
 * Blokuje wiersz drużyny do końca transakcji, żeby dwie równoczesne
 * zmiany nie przekroczyły limitu graczy podstawowych.
 */
function lock_team(int $teamId): void
{
    query('SELECT id FROM teams WHERE id = ? FOR UPDATE', [$teamId]);
}

function starters_limit_error(): string
{
    return 'Skład podstawowy jest pełny (maksymalnie ' . config('league.max_starters') . ' graczy). '
         . 'Najpierw przenieś kogoś do rezerwowych.';
}

// ---------------------------------------------------------------------------
// Rejestracja
// ---------------------------------------------------------------------------

/** Nowy gracz – kandydat do istniejącej, zatwierdzonej drużyny. */
function register_player(array $data, int $teamId): ?string
{
    $team = find_team($teamId);
    if ($team === null || $team['status'] !== 'approved') {
        return 'Wybierz drużynę z listy.';
    }

    query(
        "INSERT INTO users (first_name, last_name, email, password_hash, role, team_id, squad_status)
         VALUES (?, ?, ?, ?, 'player', ?, 'candidate')",
        [$data['first_name'], $data['last_name'], $data['email'],
         password_hash($data['password'], PASSWORD_DEFAULT), $teamId]
    );

    $captain = team_captain($teamId);
    if ($captain !== null) {
        notify_captain_new_candidate($captain, $data, $team['name']);
    }
    return null;
}

/** Nowy kapitan zakłada drużynę, która czeka na zatwierdzenie. */
function register_captain(array $data, string $teamName): ?string
{
    $error = validate_team_name($teamName);
    if ($error !== null) {
        return $error;
    }

    transaction(function (PDO $pdo) use ($data, $teamName) {
        query("INSERT INTO teams (name, status) VALUES (?, 'pending')", [$teamName]);
        $teamId = (int) $pdo->lastInsertId();

        // Kapitan też gra – na start trafia do składu podstawowego.
        query(
            "INSERT INTO users (first_name, last_name, email, password_hash, role, team_id, squad_status)
             VALUES (?, ?, ?, ?, 'captain', ?, 'starter')",
            [$data['first_name'], $data['last_name'], $data['email'],
             password_hash($data['password'], PASSWORD_DEFAULT), $teamId]
        );
    });

    notify_admins_new_team($teamName, $data);
    return null;
}

// ---------------------------------------------------------------------------
// Administrator: zatwierdzanie drużyn
// ---------------------------------------------------------------------------

function pending_teams(): array
{
    return fetch_all(
        "SELECT t.*, u.first_name, u.last_name, u.email
         FROM teams t LEFT JOIN users u ON u.team_id = t.id AND u.role = 'captain'
         WHERE t.status = 'pending' ORDER BY t.created_at"
    );
}

function approved_teams_with_stats(): array
{
    return fetch_all(
        "SELECT t.*,
                CONCAT(c.first_name, ' ', c.last_name) AS captain_name,
                SUM(u.squad_status = 'starter')   AS starters,
                SUM(u.squad_status = 'reserve')   AS reserves,
                SUM(u.squad_status = 'candidate') AS candidates
         FROM teams t
         LEFT JOIN users c ON c.team_id = t.id AND c.role = 'captain'
         LEFT JOIN users u ON u.team_id = t.id
         WHERE t.status = 'approved'
         GROUP BY t.id, captain_name
         ORDER BY t.name"
    );
}

function approve_team(int $teamId): ?string
{
    $team = find_team($teamId);
    if ($team === null || $team['status'] !== 'pending') {
        return 'Nie znaleziono drużyny oczekującej na zatwierdzenie.';
    }

    query("UPDATE teams SET status = 'approved' WHERE id = ?", [$teamId]);

    $captain = team_captain($teamId);
    if ($captain !== null) {
        notify_team_approved($captain, $team['name']);
    }
    return null;
}

/** Odrzucenie drużyny usuwa ją razem z kontem kapitana (ON DELETE CASCADE). */
function reject_team(int $teamId): ?string
{
    $team = find_team($teamId);
    if ($team === null || $team['status'] !== 'pending') {
        return 'Nie znaleziono drużyny oczekującej na zatwierdzenie.';
    }

    $captain = team_captain($teamId);
    query('DELETE FROM teams WHERE id = ?', [$teamId]);

    if ($captain !== null) {
        notify_team_rejected($captain, $team['name']);
    }
    return null;
}

// ---------------------------------------------------------------------------
// Kapitan: zarządzanie drużyną
// ---------------------------------------------------------------------------

/** Członek drużyny kapitana albo null – kapitan nie może ruszać innych drużyn. */
function find_team_member(array $captain, int $userId): ?array
{
    return fetch_one('SELECT * FROM users WHERE id = ? AND team_id = ?', [$userId, $captain['team_id']]);
}

function accept_candidate(array $captain, int $userId, string $status): ?string
{
    if (!in_array($status, SQUAD_STATUSES, true)) {
        return 'Nieprawidłowy status gracza.';
    }

    $error = transaction(function () use ($captain, $userId, $status) {
        lock_team((int) $captain['team_id']);

        $player = find_team_member($captain, $userId);
        if ($player === null || $player['squad_status'] !== 'candidate') {
            return 'Nie znaleziono takiego kandydata w Twojej drużynie.';
        }
        if ($status === 'starter' && count_starters((int) $captain['team_id']) >= config('league.max_starters')) {
            return starters_limit_error();
        }

        query('UPDATE users SET squad_status = ? WHERE id = ?', [$status, $userId]);
        invite_to_future_matches($userId, (int) $captain['team_id'], $status);
        return null;
    });

    if ($error === null) {
        notify_player_accepted(find_user($userId), $captain['team_name'], $status);
    }
    return $error;
}

function reject_candidate(array $captain, int $userId): ?string
{
    $player = find_team_member($captain, $userId);
    if ($player === null || $player['squad_status'] !== 'candidate') {
        return 'Nie znaleziono takiego kandydata w Twojej drużynie.';
    }

    query('DELETE FROM users WHERE id = ?', [$userId]);
    notify_player_rejected($player, $captain['team_name']);
    return null;
}

function change_squad_status(array $captain, int $userId, string $status): ?string
{
    if (!in_array($status, SQUAD_STATUSES, true)) {
        return 'Nieprawidłowy status gracza.';
    }

    $player = null;
    $error = transaction(function () use ($captain, $userId, $status, &$player) {
        lock_team((int) $captain['team_id']);

        $player = find_team_member($captain, $userId);
        if ($player === null || !in_array($player['squad_status'], SQUAD_STATUSES, true)) {
            return 'Nie znaleziono takiego gracza w Twojej drużynie.';
        }
        if ($player['squad_status'] === $status) {
            return 'Gracz ma już ten status.';
        }
        if ($status === 'starter' && count_starters((int) $captain['team_id']) >= config('league.max_starters')) {
            return starters_limit_error();
        }

        query('UPDATE users SET squad_status = ? WHERE id = ?', [$status, $userId]);
        update_pending_invitations_role($userId, $status);
        return null;
    });

    if ($error === null && (int) $player['id'] !== (int) $captain['id']) {
        notify_player_status_changed($player, $captain['team_name'], $status);
    }
    return $error;
}

function remove_player(array $captain, int $userId): ?string
{
    if ($userId === (int) $captain['id']) {
        return 'Nie możesz usunąć własnego konta kapitana.';
    }

    $player = find_team_member($captain, $userId);
    if ($player === null || $player['squad_status'] === 'candidate') {
        return 'Nie znaleziono takiego gracza w Twojej drużynie.';
    }

    query('DELETE FROM users WHERE id = ?', [$userId]);
    notify_player_removed($player, $captain['team_name']);
    return null;
}

function rename_team(array $captain, string $name): ?string
{
    $error = validate_team_name($name, (int) $captain['team_id']);
    if ($error !== null) {
        return $error;
    }
    query('UPDATE teams SET name = ? WHERE id = ?', [$name, $captain['team_id']]);
    return null;
}
