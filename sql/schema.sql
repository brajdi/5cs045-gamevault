-- GameVault - database for the 5CS045 coursework.
-- On mi-linux: open phpMyAdmin, select YOUR database (db + student number), then paste this
-- script into the "SQL" tab. Do not run the CREATE DATABASE lines there.
-- Author: Brajdi Lik-kola

-- Local XAMPP only (on mi-linux your database already exists):
-- CREATE DATABASE IF NOT EXISTS gamevault CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE gamevault;

DROP TABLE IF EXISTS videogames;
DROP TABLE IF EXISTS gv_members;

-- Same table as the week 3/4 worksheets, plus genre, platform, price and developer.
CREATE TABLE videogames (
  game_id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  game_name        VARCHAR(120)  NOT NULL,
  game_description TEXT          NOT NULL,
  released_date    DATE          NOT NULL,
  rating           DECIMAL(3,1)  NOT NULL,           -- 0.0 to 10.0
  genre            VARCHAR(30)   NOT NULL,
  platform         VARCHAR(30)   NOT NULL,
  price            DECIMAL(6,2)  NOT NULL,           -- euro
  developer        VARCHAR(80)   NOT NULL,
  cover_image      VARCHAR(64)   NULL,               -- file name in uploads/covers (random, set by PHP)
  added_by         INT UNSIGNED  NULL,               -- member who added the game
  CONSTRAINT chk_rating CHECK (rating BETWEEN 0 AND 10),
  CONSTRAINT chk_price  CHECK (price >= 0),
  INDEX idx_search (genre, platform, released_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Member accounts. Not called "users": week 9 shows that attackers guess that name first.
-- Passwords are stored only as password_hash() values (bcrypt), never as plain text.
CREATE TABLE gv_members (
  member_id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE videogames
  ADD CONSTRAINT fk_added_by FOREIGN KEY (added_by) REFERENCES gv_members (member_id) ON DELETE SET NULL;

INSERT INTO videogames (game_name, game_description, released_date, rating, genre, platform, price, developer) VALUES
('The Legend of Zelda: Tears of the Kingdom', 'Open-world adventure in the skies and depths of Hyrule. Build machines and solve shrines.', '2023-05-12', 9.6, 'Adventure', 'Switch', 59.99, 'Nintendo EPD'),
('Elden Ring', 'Open-world action RPG with hard bosses and a large map to explore.', '2022-02-25', 9.5, 'RPG', 'PC', 49.99, 'FromSoftware'),
('Baldur''s Gate 3', 'Party-based RPG based on Dungeons & Dragons 5th edition, with turn-based combat.', '2023-08-03', 9.6, 'RPG', 'PC', 59.99, 'Larian Studios'),
('Baldur''s Gate 3', 'Console version of the party-based D&D role-playing game.', '2023-09-06', 9.5, 'RPG', 'PS5', 69.99, 'Larian Studios'),
('God of War Ragnarok', 'Kratos and Atreus travel the nine realms before Ragnarok.', '2022-11-09', 9.4, 'Action', 'PS5', 59.99, 'Santa Monica Studio'),
('Marvel''s Spider-Man 2', 'Play as Peter Parker and Miles Morales in an open-world New York.', '2023-10-20', 9.0, 'Action', 'PS5', 69.99, 'Insomniac Games'),
('Forza Horizon 5', 'Open-world racing festival set in Mexico.', '2021-11-09', 9.2, 'Racing', 'Xbox', 59.99, 'Playground Games'),
('Halo Infinite', 'Master Chief returns in a semi-open world on Zeta Halo.', '2021-12-08', 8.7, 'Shooter', 'Xbox', 39.99, '343 Industries'),
('Starfield', 'Space exploration RPG with more than 1000 planets.', '2023-09-06', 8.3, 'RPG', 'Xbox', 69.99, 'Bethesda Game Studios'),
('Hades', 'Rogue-like dungeon crawler: escape from the Greek underworld.', '2020-09-17', 9.3, 'Action', 'Switch', 24.99, 'Supergiant Games'),
('Stardew Valley', 'Farming and life simulation in a small rural town.', '2016-02-26', 8.9, 'Simulation', 'PC', 13.99, 'ConcernedApe'),
('Civilization VI', 'Turn-based strategy: build an empire to stand the test of time.', '2016-10-21', 8.8, 'Strategy', 'PC', 29.99, 'Firaxis Games'),
('Resident Evil 4', 'Remake of the survival horror classic. Leon rescues the president''s daughter.', '2023-03-24', 9.2, 'Horror', 'PS5', 39.99, 'Capcom'),
('Alan Wake 2', 'Survival horror story split between two playable characters.', '2023-10-27', 8.9, 'Horror', 'PC', 49.99, 'Remedy Entertainment'),
('EA Sports FC 24', 'Football simulation with men''s and women''s clubs.', '2023-09-29', 7.5, 'Sports', 'PS5', 69.99, 'EA Vancouver'),
('Tetris Effect: Connected', 'Tetris with music and visual effects, plus online co-op.', '2020-11-10', 9.0, 'Puzzle', 'Xbox', 39.99, 'Resonair'),
('Portal 2', 'First-person puzzle game with portals and a co-op campaign.', '2011-04-19', 9.5, 'Puzzle', 'PC', 9.99, 'Valve'),
('Mario Kart 8 Deluxe', 'Kart racing with 48 tracks and local multiplayer.', '2017-04-28', 9.2, 'Racing', 'Switch', 49.99, 'Nintendo EPD'),
('Among Us', 'Social deduction game: find the impostor on the spaceship.', '2018-06-15', 8.0, 'Party', 'Mobile', 0.00, 'Innersloth'),
('Genshin Impact', 'Free-to-play open-world action RPG with gacha characters.', '2020-09-28', 8.1, 'RPG', 'Mobile', 0.00, 'HoYoverse');
