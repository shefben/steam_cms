<?php
/**
 * Counter-Strike: Source Weapons Market (stats/csmarket/, 2006_v2 - 2009).
 *
 * Tables:
 *   csmarket_weapons  - one row per purchasable item. weapon_id is the number
 *                       Valve used in the page (weaponN, ico_weapon_N.gif).
 *                       weapon_group splits the economy like the archive:
 *                       'primary' (PRIMARY WEAPONS + EQUIPMENT) / 'pistol'
 *                       (SECONDARY WEAPONS). Price change % and "dollars spent
 *                       this week" (purchases x current price) are derived.
 *   csmarket_bargain  - the "Hot Bargain / Deal of the Week" box; its price is
 *                       the bargain weapon's current price (as in the archive).
 *   csmarket_settings - single row: date the dynamic pricing started
 *                       ("Starting October 11th") and the date of the current
 *                       weekly price update.
 *
 * Seeded from archived_steampowered/status_pages/2007_survey_stats/csmarket.html
 * (Wayback capture of 2006-11-09). Idempotent.
 */
function cms_install_csmarket(PDO $pdo): void
{
    $pdo->exec("CREATE TABLE IF NOT EXISTS csmarket_weapons (
        weapon_id SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
        name VARCHAR(100) NOT NULL,
        weapon_group ENUM('primary','pistol') NOT NULL DEFAULT 'primary',
        price_current INT UNSIGNED NOT NULL DEFAULT 0,
        price_projected INT UNSIGNED NOT NULL DEFAULT 0,
        purchases_week BIGINT UNSIGNED NOT NULL DEFAULT 0,
        `order` INT NOT NULL DEFAULT 0,
        KEY idx_csmarket_weapons_group (weapon_group, `order`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS csmarket_bargain (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        weapon_id SMALLINT UNSIGNED NOT NULL,
        description VARCHAR(500) NOT NULL DEFAULT '',
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        CONSTRAINT fk_csmarket_bargain_weapon FOREIGN KEY (weapon_id)
            REFERENCES csmarket_weapons (weapon_id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("CREATE TABLE IF NOT EXISTS csmarket_settings (
        id TINYINT UNSIGNED NOT NULL PRIMARY KEY,
        launch_date DATE NOT NULL,
        prices_updated DATE DEFAULT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Daily price history for the per-weapon price graphs (one row per weapon per day).
    $pdo->exec("CREATE TABLE IF NOT EXISTS csmarket_price_history (
        weapon_id SMALLINT UNSIGNED NOT NULL,
        price_date DATE NOT NULL,
        price INT UNSIGNED NOT NULL,
        PRIMARY KEY (weapon_id, price_date),
        CONSTRAINT fk_csmarket_history_weapon FOREIGN KEY (weapon_id)
            REFERENCES csmarket_weapons (weapon_id) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // [weapon_id, name, group, current price, projected price, purchases this week, order]
    $weapons = [
        [32, 'Assault Suit', 'primary', 1450, 1796, 6261857, 10],
        [21, 'Maverick M4A1 Carbine', 'primary', 4312, 4919, 1242851, 20],
        [27, 'CV-47', 'primary', 3346, 3796, 1558188, 30],
        [4, 'HE Grenade', 'primary', 328, 342, 5175275, 40],
        [24, 'Flashbang', 'primary', 216, 224, 6710866, 50],
        [31, 'Kevlar', 'primary', 607, 620, 1538695, 60],
        [9, 'Smoke Grenade', 'primary', 218, 219, 1476431, 70],
        [17, 'Magnum Sniper Rifle', 'primary', 4736, 4728, 547301, 80],
        [19, 'M249', 'primary', 5686, 5658, 123829, 90],
        [8, 'Bullpup', 'primary', 3442, 3423, 303441, 100],
        [26, 'Krieg 552', 'primary', 3458, 3438, 282126, 110],
        [3, 'Schmidt Scout', 'primary', 2715, 2699, 443078, 120],
        [29, 'ES C90', 'primary', 2315, 2300, 555702, 130],
        [15, 'Clarion 5.56', 'primary', 2205, 2189, 555269, 140],
        [5, 'Leone YG1265 Auto Shotgun', 'primary', 2941, 2914, 245327, 150],
        [13, 'Krieg 550 Commando', 'primary', 4072, 4022, 90158, 160],
        [14, 'IDF Defender', 'primary', 1932, 1908, 442456, 170],
        [18, 'K&M Sub-Machine Gun', 'primary', 1460, 1441, 704751, 180],
        [23, 'D3/AU-1', 'primary', 4857, 4791, 57765, 190],
        [20, 'Leone 12 Gauge Super', 'primary', 1650, 1627, 524660, 200],
        [12, 'K&M UMP45', 'primary', 1505, 1450, 233298, 210],
        [22, 'Schmidt Machine Pistol', 'primary', 1074, 1023, 351677, 220],
        [7, 'Ingram MAC-10', 'primary', 1162, 992, 96166, 230],
        [33, 'Nightvision Goggles', 'primary', 1054, 867, 94811, 240],
        [25, 'Night Hawk .50C', 'pistol', 2057, 3810, 1925950, 250],
        [10, '.40 Dual Elites', 'pistol', 780, 771, 334448, 260],
        [11, 'ES Five-Seven', 'pistol', 716, 700, 211356, 270],
        [1, '228 Compact', 'pistol', 583, 569, 303556, 280],
        [16, 'K&M .45 Tactical', 'pistol', 452, 419, 165092, 290],
        [2, '9x19mm Sidearm', 'pistol', 290, 178, 71675, 300],
    ];
    $ins = $pdo->prepare('INSERT IGNORE INTO csmarket_weapons
        (weapon_id, name, weapon_group, price_current, price_projected, purchases_week, `order`)
        VALUES (?, ?, ?, ?, ?, ?, ?)');
    foreach ($weapons as $w) {
        $ins->execute($w);
    }

    if ((int)$pdo->query('SELECT COUNT(*) FROM csmarket_bargain')->fetchColumn() === 0) {
        $pdo->prepare('INSERT INTO csmarket_bargain (weapon_id, description, is_active) VALUES (?, ?, 1)')
            ->execute([33, 'A run on Assault Suit buying has caused a significant price drop on the Nightvision Goggles. Outfit your militia force today and save big!']);
    }

    // Pricing went live 2006-10-11; the seeded figures are the Monday
    // 2006-11-06 update (captured 2006-11-09).
    $pdo->exec("INSERT IGNORE INTO csmarket_settings (id, launch_date, prices_updated)
        VALUES (1, '2006-10-11', '2006-11-06')");
}
