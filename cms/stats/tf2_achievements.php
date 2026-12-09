<?php
/**
 * Data handler for the Team Fortress 2 achievements page
 * (status/tf2/achievements.php, ?area=tf2_achievements).
 *
 * stmserver.achievement_master holds every TF2 achievement up to 2013 (448);
 * the page lists only the ones that existed in the active theme's era. TF2's
 * achievement numbers follow the order the class packs were added:
 *   1-12, 33-37   launch set (October 2007)
 *   13-32, 38-56  Medic pack (April 2008)
 *   57-94         Pyro pack (June 2008) - the archived page (Sept 2008)
 *                 lists exactly achievements 1-94
 *   95+           Heavy (Aug 2008, not yet on the archived page) and later
 * so 2007_v2 shows the launch set, 2008 the archived 1-94, 2009+ all of them.
 */
require_once __DIR__ . '/gameplay_lib.php';

$era = $rank ?? cms_theme_era_rank(cms_get_current_theme()) ?? 20080;

if ($era < 20080) {
    $keep = fn(int $n) => $n <= 12 || ($n >= 33 && $n <= 37);
} elseif ($era < 20090) {
    $keep = fn(int $n) => $n <= 94;
} else {
    $keep = null;
}

return [
    'achievements' => cms_gs_achievements(440, $keep),
];
