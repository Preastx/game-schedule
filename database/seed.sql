-- Game Schedule – dane testowe
-- Hasło administratora: Admin123!
-- Hasło pozostałych kont: Haslo123!

USE game_schedule;
SET NAMES utf8mb4;

INSERT INTO teams (id, name, status) VALUES
    (1, 'Orły',   'approved'),
    (2, 'Wilki',  'approved'),
    (3, 'Rekiny', 'pending');

INSERT INTO users (first_name, last_name, email, password_hash, role, team_id, squad_status) VALUES
    ('Adam',    'Administrator', 'admin@gs.local',    '$2y$10$AkHaNCpnefj94fOv4tuzZeaEwiFGW93Uk5W/phwlcGpwrjw.YRRda', 'admin',   NULL, NULL),

    ('Karol',   'Kapitan',       'kapitan1@gs.local', '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'captain', 1, 'starter'),
    ('Piotr',   'Nowak',         'gracz1@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'starter'),
    ('Marek',   'Wiśniewski',    'gracz2@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'starter'),
    ('Tomasz',  'Wójcik',        'gracz3@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'starter'),
    ('Paweł',   'Kowalczyk',     'gracz4@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'reserve'),
    ('Jakub',   'Kamiński',      'gracz5@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'reserve'),
    ('Michał',  'Lewandowski',   'kandydat1@gs.local','$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  1, 'candidate'),

    ('Wojciech','Zieliński',     'kapitan2@gs.local', '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'captain', 2, 'starter'),
    ('Krzysztof','Szymański',    'gracz6@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  2, 'starter'),
    ('Łukasz',  'Woźniak',       'gracz7@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  2, 'starter'),
    ('Rafał',   'Dąbrowski',     'gracz8@gs.local',   '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'player',  2, 'reserve'),

    ('Robert',  'Kozłowski',     'kapitan3@gs.local', '$2y$10$J45B6O3ouh/pZ9/PaS47auuSGJi5/IecNm6BLk1ckluzjvVq/jAPu', 'captain', 3, 'starter');

-- Przykładowy mecz za tydzień, z zaproszeniami dla składów obu drużyn.
INSERT INTO matches (id, home_team_id, away_team_id, starts_at, created_by)
VALUES (1, 1, 2, DATE_ADD(DATE(NOW()), INTERVAL 7 DAY) + INTERVAL 18 HOUR, 2);

INSERT INTO invitations (match_id, user_id, invited_as)
SELECT 1, id, squad_status FROM users
WHERE team_id IN (1, 2) AND squad_status IN ('starter', 'reserve');

-- Mecz, który już się odbył (do pokazania w kalendarzu na szaro).
INSERT INTO matches (id, home_team_id, away_team_id, starts_at, created_by)
VALUES (2, 2, 1, DATE_SUB(DATE(NOW()), INTERVAL 3 DAY) + INTERVAL 19 HOUR, 9);

INSERT INTO invitations (match_id, user_id, invited_as, status, responded_at)
SELECT 2, id, squad_status, 'confirmed', DATE_SUB(NOW(), INTERVAL 5 DAY) FROM users
WHERE team_id IN (1, 2) AND squad_status = 'starter';
