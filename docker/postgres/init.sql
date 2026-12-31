CREATE TABLE IF NOT EXISTS users (
    id SERIAL PRIMARY KEY,
    email VARCHAR(255) UNIQUE NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(50) NOT NULL DEFAULT 'USER',
    avatar_path VARCHAR(255),
    created_at TIMESTAMP WITH TIME ZONE DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS clubs (
    id SERIAL PRIMARY KEY,
    user_id INT REFERENCES users(id) ON DELETE SET NULL,
    name VARCHAR(150) NOT NULL,
    budget INT NOT NULL DEFAULT 500000,
    points INT NOT NULL DEFAULT 0,
    sets_won INT NOT NULL DEFAULT 0,
    sets_lost INT NOT NULL DEFAULT 0
);

INSERT INTO users (email, password_hash, role)
VALUES ('admin@volleyball.pl', '$2y$12$eA.dEsu0d7vO2wGq7GfWkeaA0nK.d8YQyqX9vIqF3zJ3rR5kZ0fOe', 'ADMIN')
ON CONFLICT (email) DO NOTHING;

CREATE TABLE IF NOT EXISTS players (
    id SERIAL PRIMARY KEY,
    club_id INT REFERENCES clubs(id) ON DELETE RESTRICT,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    position VARCHAR(10) NOT NULL CHECK (position IN ('OH', 'MB', 'OPP', 'S', 'L')),
    attack_stat INT NOT NULL CHECK (attack_stat BETWEEN 1 AND 99),
    block_stat INT NOT NULL CHECK (block_stat BETWEEN 1 AND 99),
    serve_stat INT NOT NULL CHECK (serve_stat BETWEEN 1 AND 99),
    receive_stat INT NOT NULL CHECK (receive_stat BETWEEN 1 AND 99),
    salary INT NOT NULL DEFAULT 15000,
    photo_path VARCHAR(255)
);

CREATE TABLE IF NOT EXISTS matches (
    id SERIAL PRIMARY KEY,
    home_club_id INT NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
    away_club_id INT NOT NULL REFERENCES clubs(id) ON DELETE CASCADE,
    round INT NOT NULL DEFAULT 1,
    home_sets INT NOT NULL DEFAULT 0,
    away_sets INT NOT NULL DEFAULT 0,
    is_played BOOLEAN NOT NULL DEFAULT FALSE,
    played_at TIMESTAMP WITH TIME ZONE
);

CREATE TABLE IF NOT EXISTS match_events (
    id SERIAL PRIMARY KEY,
    match_id INT NOT NULL REFERENCES matches(id) ON DELETE CASCADE,
    set_number INT NOT NULL,
    home_points INT NOT NULL,
    away_points INT NOT NULL,
    description TEXT NOT NULL
);

-- Widok SQL wyliczający aktualną tabelę ligową (wymóg: widoki/wyzwalacze/funkcje w PostgreSQL)
CREATE OR REPLACE VIEW v_league_standings AS
SELECT
    c.id,
    c.name,
    c.budget,
    c.points,
    c.sets_won,
    c.sets_lost,
    (c.sets_won - c.sets_lost) AS set_diff,
    COUNT(m.id) AS matches_played
FROM clubs c
LEFT JOIN matches m
    ON (m.home_club_id = c.id OR m.away_club_id = c.id) AND m.is_played = TRUE
GROUP BY c.id, c.name, c.budget, c.points, c.sets_won, c.sets_lost
ORDER BY c.points DESC, set_diff DESC, c.name ASC;
