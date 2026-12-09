-- Steam Subscriptions (packages) 2009 Archive Database Schema
-- Extracted from Wayback Machine archives of store.steampowered.com/sub/<id>
-- Normalized structure following SteamCMS project guidelines
--
-- parse_steam_subs_wayback_urls_to_sql.py writes these tables and the game
-- tables both; the game side is defined in steam_games_2007_schema.sql, which
-- also owns the shared developers, publishers, genres and languages lookups
-- this file points its foreign keys at. Load that schema first.

-- Main subscriptions table.
-- The four money columns are kept as the page printed them, strikethrough and
-- all ("$22.48$9.99-$2.50"), because the archived markup does not separate the
-- struck-out list price from the sale price cleanly enough to trust a number.
CREATE TABLE IF NOT EXISTS subs (
    sub_id INT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    individual_total VARCHAR(100) NULL,
    package_price VARCHAR(100) NULL,
    cost_to_you VARCHAR(100) NULL,
    you_save VARCHAR(100) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Apps included in a package.
-- app_name, item_price and item_rating are the package page's own wording for
-- the row, which can differ from the app's product page, so they are stored
-- here rather than being read back off games.
CREATE TABLE IF NOT EXISTS sub_apps (
    sub_id INT,
    app_id INT,
    app_name VARCHAR(255) NULL,
    item_price VARCHAR(100) NULL,
    item_rating VARCHAR(50) NULL,
    PRIMARY KEY (sub_id, app_id),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE,
    INDEX idx_app (app_id)
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Package release date, kept apart from subs because most captures have none.
CREATE TABLE IF NOT EXISTS sub_dates (
    sub_id INT PRIMARY KEY,
    release_date DATE NULL,
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Developer junction table
CREATE TABLE IF NOT EXISTS sub_developers (
    sub_id INT,
    developer_id INT,
    PRIMARY KEY (sub_id, developer_id),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE,
    FOREIGN KEY (developer_id) REFERENCES developers(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Publisher junction table
CREATE TABLE IF NOT EXISTS sub_publishers (
    sub_id INT,
    publisher_id INT,
    PRIMARY KEY (sub_id, publisher_id),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE,
    FOREIGN KEY (publisher_id) REFERENCES publishers(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Genre junction table
CREATE TABLE IF NOT EXISTS sub_genres (
    sub_id INT,
    genre_id INT,
    PRIMARY KEY (sub_id, genre_id),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE,
    FOREIGN KEY (genre_id) REFERENCES genres(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Language junction table
CREATE TABLE IF NOT EXISTS sub_languages (
    sub_id INT,
    language_id INT,
    PRIMARY KEY (sub_id, language_id),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE,
    FOREIGN KEY (language_id) REFERENCES languages(id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- The footnote under the language table ("Full audio support may not be present
-- for all languages..."), kept as the markup the page carried.
CREATE TABLE IF NOT EXISTS sub_language_notes (
    sub_id INT PRIMARY KEY,
    note_html TEXT NOT NULL,
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Package specs ("Multi-player", "Valve Anti-Cheat enabled", ...).
-- Free text rather than a lookup: the archived wording drifts between captures
-- and the game side stores its equivalent the same way.
CREATE TABLE IF NOT EXISTS sub_specs (
    sub_id INT,
    spec_name VARCHAR(100),
    PRIMARY KEY (sub_id, spec_name),
    FOREIGN KEY (sub_id) REFERENCES subs(sub_id) ON DELETE CASCADE
) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
