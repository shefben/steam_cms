<?php
/**
 * Data handler for the Half-Life 2: Episode Two gameplay stats page
 * (status/ep2/ep2_stats.php, ?area=ep2_stats). See gameplay_lib.php for
 * where each number comes from.
 */
require_once __DIR__ . '/gameplay_lib.php';

return [
    // Episode Two: app 420, game directory "ep2".
    'gs' => cms_gs_episode_overview(420, 'ep2', 'ep2_beat_game'),
    'graphs' => cms_gs_episode_graphs(420, [
        'ep2_outland_01', 'ep2_outland_01a', 'ep2_outland_02', 'ep2_outland_03', 'ep2_outland_04',
        'ep2_outland_05', 'ep2_outland_06', 'ep2_outland_06a', 'ep2_outland_07', 'ep2_outland_08',
        'ep2_outland_09', 'ep2_outland_10', 'ep2_outland_10a', 'ep2_outland_11', 'ep2_outland_11a',
        'ep2_outland_11b', 'ep2_outland_12', 'ep2_outland_12a',
    ], true),
];
