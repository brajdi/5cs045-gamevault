-- Creates the tables and adds sample games
DROP TABLE IF EXISTS steam_cache;
DROP TABLE IF EXISTS videogames;
DROP TABLE IF EXISTS gv_members;

/* GAMES TABLE */
CREATE TABLE videogames (
  game_id          INT UNSIGNED  NOT NULL AUTO_INCREMENT PRIMARY KEY,
  game_name        VARCHAR(120)  NOT NULL,
  game_description TEXT          NOT NULL,
  released_date    DATE          NOT NULL,
  rating           DECIMAL(3,1)  NOT NULL,
  genre            VARCHAR(30)   NOT NULL,
  platform         VARCHAR(30)   NOT NULL,
  price            DECIMAL(6,2)  NOT NULL,
  developer        VARCHAR(80)   NOT NULL,
  cover_image      VARCHAR(64)   NULL,
  steam_appid      INT UNSIGNED  NULL,
  trailer_id       CHAR(11)      NULL,
  added_by         INT UNSIGNED  NULL,
  CONSTRAINT chk_rating CHECK (rating BETWEEN 0 AND 10),
  CONSTRAINT chk_price  CHECK (price >= 0),
  INDEX idx_search (genre, platform, released_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* MEMBERS TABLE */
CREATE TABLE gv_members (
  member_id     INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  recovery_hash VARCHAR(255) NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* STEAM CACHE */
-- Saved Steam answers so the site doesn't ask Steam on every visit
CREATE TABLE steam_cache (
  appid      INT UNSIGNED NOT NULL PRIMARY KEY,
  data       TEXT         NOT NULL,
  fetched_at DATETIME     NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/* FOREIGN KEY */
-- Link each game to the member who added it
ALTER TABLE videogames
  ADD CONSTRAINT fk_added_by FOREIGN KEY (added_by) REFERENCES gv_members (member_id) ON DELETE SET NULL;

/* SAMPLE GAMES */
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
('Among Us', 'Social deduction game: find the impostor on the spaceship.', '2018-06-15', 8.0, 'Party', 'Mobile', 0.00, 'Innersloth');

/* STEAM IDS */
-- Steam store IDs for the games that are on Steam
UPDATE videogames SET steam_appid = 1245620 WHERE game_name = 'Elden Ring';
UPDATE videogames SET steam_appid = 1086940 WHERE game_name = 'Baldur''s Gate 3';
UPDATE videogames SET steam_appid = 2322010 WHERE game_name = 'God of War Ragnarok';
UPDATE videogames SET steam_appid = 2651280 WHERE game_name = 'Marvel''s Spider-Man 2';
UPDATE videogames SET steam_appid = 1551360 WHERE game_name = 'Forza Horizon 5';
UPDATE videogames SET steam_appid = 1240440 WHERE game_name = 'Halo Infinite';
UPDATE videogames SET steam_appid = 1716740 WHERE game_name = 'Starfield';
UPDATE videogames SET steam_appid = 1145360 WHERE game_name = 'Hades';
UPDATE videogames SET steam_appid = 413150 WHERE game_name = 'Stardew Valley';
UPDATE videogames SET steam_appid = 289070 WHERE game_name = 'Civilization VI';
UPDATE videogames SET steam_appid = 2050650 WHERE game_name = 'Resident Evil 4';
UPDATE videogames SET steam_appid = 2195250 WHERE game_name = 'EA Sports FC 24';
UPDATE videogames SET steam_appid = 1003590 WHERE game_name = 'Tetris Effect: Connected';
UPDATE videogames SET steam_appid = 620 WHERE game_name = 'Portal 2';
UPDATE videogames SET steam_appid = 945360 WHERE game_name = 'Among Us';

/* COVERS */
-- Cover pictures that come with the site
UPDATE videogames SET cover_image = 'seed-zelda-totk.jpg' WHERE game_name = 'The Legend of Zelda: Tears of the Kingdom';
UPDATE videogames SET cover_image = 'seed-elden-ring.jpg' WHERE game_name = 'Elden Ring';
UPDATE videogames SET cover_image = 'seed-baldurs-gate-3.jpg' WHERE game_name = 'Baldur''s Gate 3';
UPDATE videogames SET cover_image = 'seed-god-of-war-ragnarok.jpg' WHERE game_name = 'God of War Ragnarok';
UPDATE videogames SET cover_image = 'seed-spider-man-2.jpg' WHERE game_name = 'Marvel''s Spider-Man 2';
UPDATE videogames SET cover_image = 'seed-forza-horizon-5.jpg' WHERE game_name = 'Forza Horizon 5';
UPDATE videogames SET cover_image = 'seed-halo-infinite.jpg' WHERE game_name = 'Halo Infinite';
UPDATE videogames SET cover_image = 'seed-starfield.jpg' WHERE game_name = 'Starfield';
UPDATE videogames SET cover_image = 'seed-hades.jpg' WHERE game_name = 'Hades';
UPDATE videogames SET cover_image = 'seed-stardew-valley.jpg' WHERE game_name = 'Stardew Valley';
UPDATE videogames SET cover_image = 'seed-civilization-6.jpg' WHERE game_name = 'Civilization VI';
UPDATE videogames SET cover_image = 'seed-resident-evil-4.jpg' WHERE game_name = 'Resident Evil 4';
UPDATE videogames SET cover_image = 'seed-alan-wake-2.jpg' WHERE game_name = 'Alan Wake 2';
UPDATE videogames SET cover_image = 'seed-ea-sports-fc-24.jpg' WHERE game_name = 'EA Sports FC 24';
UPDATE videogames SET cover_image = 'seed-tetris-effect.jpg' WHERE game_name = 'Tetris Effect: Connected';
UPDATE videogames SET cover_image = 'seed-portal-2.jpg' WHERE game_name = 'Portal 2';
UPDATE videogames SET cover_image = 'seed-among-us.jpg' WHERE game_name = 'Among Us';

/* TRAILERS */
-- Official YouTube trailers
UPDATE videogames SET trailer_id = 'uHGShqcAHlQ' WHERE game_name = 'The Legend of Zelda: Tears of the Kingdom' AND platform = 'Switch';
UPDATE videogames SET trailer_id = 'K_03kFqWfqs' WHERE game_name = 'Elden Ring' AND platform = 'PC';
UPDATE videogames SET trailer_id = 'XuCfkgaaa08' WHERE game_name = 'Baldur''s Gate 3' AND platform = 'PC';
UPDATE videogames SET trailer_id = '_wW4Fdh6zFM' WHERE game_name = 'Baldur''s Gate 3' AND platform = 'PS5';
UPDATE videogames SET trailer_id = 'g1wr0DfV73E' WHERE game_name = 'God of War Ragnarok' AND platform = 'PS5';
UPDATE videogames SET trailer_id = '9fVYKsEmuRo' WHERE game_name = 'Marvel''s Spider-Man 2' AND platform = 'PS5';
UPDATE videogames SET trailer_id = 'Rv7xLt5yNsM' WHERE game_name = 'Forza Horizon 5' AND platform = 'Xbox';
UPDATE videogames SET trailer_id = 'PyMlV5_HRWk' WHERE game_name = 'Halo Infinite' AND platform = 'Xbox';
UPDATE videogames SET trailer_id = 'pYqyVpCV-3c' WHERE game_name = 'Starfield' AND platform = 'Xbox';
UPDATE videogames SET trailer_id = 'Bz8l935Bv0Y' WHERE game_name = 'Hades' AND platform = 'Switch';
UPDATE videogames SET trailer_id = 'ot7uXNQskhs' WHERE game_name = 'Stardew Valley' AND platform = 'PC';
UPDATE videogames SET trailer_id = '5KdE0p2joJw' WHERE game_name = 'Civilization VI' AND platform = 'PC';
UPDATE videogames SET trailer_id = 'Id2EaldBaWw' WHERE game_name = 'Resident Evil 4' AND platform = 'PS5';
UPDATE videogames SET trailer_id = 'MEWgOlTIW4Y' WHERE game_name = 'Alan Wake 2' AND platform = 'PC';
UPDATE videogames SET trailer_id = 'N91EB85mq4E' WHERE game_name = 'EA Sports FC 24' AND platform = 'PS5';
UPDATE videogames SET trailer_id = 'CCBpwyS0E1o' WHERE game_name = 'Tetris Effect: Connected' AND platform = 'Xbox';
UPDATE videogames SET trailer_id = 'A88YiZdXugA' WHERE game_name = 'Portal 2' AND platform = 'PC';
UPDATE videogames SET trailer_id = '0YKjFoGxbec' WHERE game_name = 'Among Us' AND platform = 'Mobile';
