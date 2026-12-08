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

INSERT INTO clubs (name, budget) VALUES
('Projekt Warszawa', 1200000),
('Aluron CMC Warta Zawiercie', 1100000),
('Jastrzębski Węgiel', 1500000),
('ZAKSA Kędzierzyn-Koźle', 1000000)
ON CONFLICT DO NOTHING;