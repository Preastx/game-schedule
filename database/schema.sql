-- Game Schedule – struktura bazy danych (MySQL / MariaDB)

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS game_schedule
    CHARACTER SET utf8mb4 COLLATE utf8mb4_polish_ci;
USE game_schedule;

DROP TABLE IF EXISTS login_attempts;
DROP TABLE IF EXISTS invitations;
DROP TABLE IF EXISTS matches;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS teams;

-- Drużyny. Nowa drużyna czeka na zatwierdzenie przez administratora.
CREATE TABLE teams (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100) NOT NULL UNIQUE,
    status      ENUM('pending', 'approved') NOT NULL DEFAULT 'pending',
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Użytkownicy. Rola mówi, co użytkownik może robić,
-- squad_status mówi, gdzie jest w składzie (kapitan też gra).
CREATE TABLE users (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name    VARCHAR(50)  NOT NULL,
    last_name     VARCHAR(50)  NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('admin', 'captain', 'player') NOT NULL DEFAULT 'player',
    team_id       INT UNSIGNED NULL,
    squad_status  ENUM('candidate', 'starter', 'reserve') NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_users_team FOREIGN KEY (team_id)
        REFERENCES teams (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Mecze między dwiema drużynami.
CREATE TABLE matches (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    home_team_id  INT UNSIGNED NOT NULL,
    away_team_id  INT UNSIGNED NOT NULL,
    starts_at     DATETIME NOT NULL,
    created_by    INT UNSIGNED NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_matches_home FOREIGN KEY (home_team_id)
        REFERENCES teams (id) ON DELETE CASCADE,
    CONSTRAINT fk_matches_away FOREIGN KEY (away_team_id)
        REFERENCES teams (id) ON DELETE CASCADE,
    CONSTRAINT fk_matches_creator FOREIGN KEY (created_by)
        REFERENCES users (id) ON DELETE SET NULL,
    CONSTRAINT chk_matches_teams CHECK (home_team_id <> away_team_id)
) ENGINE=InnoDB;

-- Zaproszenia graczy na mecz. invited_as zapamiętuje, czy gracz
-- był w chwili zaproszenia podstawowym czy rezerwowym.
CREATE TABLE invitations (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    match_id      INT UNSIGNED NOT NULL,
    user_id       INT UNSIGNED NOT NULL,
    invited_as    ENUM('starter', 'reserve') NOT NULL,
    status        ENUM('pending', 'confirmed', 'declined') NOT NULL DEFAULT 'pending',
    responded_at  DATETIME NULL,
    UNIQUE KEY uq_invitation (match_id, user_id),
    CONSTRAINT fk_inv_match FOREIGN KEY (match_id)
        REFERENCES matches (id) ON DELETE CASCADE,
    CONSTRAINT fk_inv_user FOREIGN KEY (user_id)
        REFERENCES users (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Nieudane próby logowania – ochrona przed zgadywaniem haseł.
CREATE TABLE login_attempts (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email         VARCHAR(150) NOT NULL,
    ip_address    VARCHAR(45)  NOT NULL,
    attempted_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_login_attempts_email (email, attempted_at)
) ENGINE=InnoDB;
