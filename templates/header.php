<?php
/** @var string $title */
$user = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);

$navLinks = [];
if ($user !== null) {
    $navLinks['calendar.php'] = 'Terminarz';
    if ($user['role'] === 'captain') {
        $navLinks['match_add.php'] = 'Dodaj mecz';
    }
    if (in_array($user['role'], ['player', 'captain'], true)) {
        $navLinks['team.php'] = 'Moja drużyna';
    }
    if ($user['role'] === 'admin') {
        $navLinks['admin_teams.php'] = 'Drużyny';
    }
    $navLinks['profile.php'] = 'Moje dane';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Game Schedule') ?> – Game Schedule</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/app.css">
</head>
<body>
<nav class="navbar navbar-expand-md navbar-dark bg-dark mb-4">
    <div class="container">
        <a class="navbar-brand" href="index.php">Game Schedule</a>
        <?php if ($user !== null): ?>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav me-auto">
                    <?php foreach ($navLinks as $href => $label): ?>
                        <li class="nav-item">
                            <a class="nav-link<?= $currentPage === $href ? ' active' : '' ?>" href="<?= e($href) ?>"><?= e($label) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <span class="navbar-text me-3 small">
                    <?= e(full_name($user)) ?> · <?= e(role_label($user['role'])) ?>
                    <?php if ($user['team_name']): ?>· <?= e($user['team_name']) ?><?php endif; ?>
                </span>
                <form method="post" action="logout.php" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-outline-light btn-sm">Wyloguj</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</nav>
<main class="container pb-5">
    <?php foreach (take_flashes() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
