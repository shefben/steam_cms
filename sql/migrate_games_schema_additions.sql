-- Bring an existing steamcms database up to steam_games_2007_schema.sql.
--
-- steam_games_2007_schema.sql uses CREATE TABLE IF NOT EXISTS, so a database
-- created against an earlier revision of it keeps its old table definitions and
-- silently misses any column added since. Loading storefront_2009.sql into such
-- a database fails on the first INSERT with, for example:
--
--   ERROR 1054 (42S22) at line 11: Unknown column 'website' in 'field list'
--
-- Run this before loading the dump. Every statement uses IF NOT EXISTS, so it
-- is safe on a database that is already current and safe to run twice.

-- developers.website / publishers.website: the search URL the archived product
-- page linked the studio name to.
ALTER TABLE developers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;
ALTER TABLE publishers ADD COLUMN IF NOT EXISTS website VARCHAR(500) NULL AFTER name;

-- audio_support: how far a localization goes, as the product page's own
-- qualifier said -- "German (text only)", "(Subtitles)", "(full audio)", or the
-- asterisk its "* = full audio support" footnote defines. Most rows are
-- 'unknown' because the page only qualifies a language once a title ships more
-- than one audio track.
ALTER TABLE game_languages
    ADD COLUMN IF NOT EXISTS audio_support
    ENUM('unknown','full','subtitles','text_only') NOT NULL DEFAULT 'unknown';
ALTER TABLE trailer_languages
    ADD COLUMN IF NOT EXISTS audio_support
    ENUM('unknown','full','subtitles','text_only') NOT NULL DEFAULT 'unknown';
