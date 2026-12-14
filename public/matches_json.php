<?php
// Lista meczów w formacie JSON dla kalendarza FullCalendar.
require __DIR__ . '/../src/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Brak logowania']);
    exit;
}

// FullCalendar przesyła zakres widocznych dat w parametrach start i end.
$start = strtotime((string) ($_GET['start'] ?? '')) ?: strtotime('first day of this month');
$end   = strtotime((string) ($_GET['end'] ?? '')) ?: strtotime('+1 month', $start);

$events = [];
foreach (matches_between(date('Y-m-d H:i:s', $start), date('Y-m-d H:i:s', $end)) as $match) {
    $ownTeam = $user['team_id'] !== null
        && in_array((int) $user['team_id'], [(int) $match['home_team_id'], (int) $match['away_team_id']], true);

    $color = match (true) {
        match_is_past($match) => '#adb5bd',
        $ownTeam              => '#0d6efd',
        default               => '#6c757d',
    };

    $events[] = [
        'id'    => (int) $match['id'],
        'title' => $match['home_name'] . ' – ' . $match['away_name'],
        'start' => date('c', strtotime($match['starts_at'])),
        'url'   => 'match.php?id=' . (int) $match['id'],
        'color' => $color,
    ];
}

echo json_encode($events, JSON_UNESCAPED_UNICODE);
