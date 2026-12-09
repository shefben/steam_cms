<?php
/**
 * Data handler for the Half-Life 2: Episode Two achievements page
 * (status/ep2/achievements.php, ?area=ep2_achievements): all 22 Episode Two
 * achievements, most-earned first (see cms_gs_achievements()).
 */
require_once __DIR__ . '/gameplay_lib.php';

return [
    'achievements' => cms_gs_achievements(420),
];
