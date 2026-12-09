<?php
/**
 * Data handler for the Half-Life 2: Episode One gameplay stats page
 * (status/ep1/, ?area=ep1_stats). See gameplay_lib.php for where each
 * number comes from.
 */
require_once __DIR__ . '/gameplay_lib.php';

return [
    // Episode One: app 380, game directory "episodic".
    'gs' => cms_gs_episode_overview(380, 'episodic', 'ep1_beat_game'),
    'graphs' => cms_gs_episode_graphs(380, [
        'ep1_citadel_00', 'ep1_citadel_01', 'ep1_citadel_02', 'ep1_citadel_02b', 'ep1_citadel_03',
        'ep1_citadel_04', 'ep1_c17_00', 'ep1_c17_00a', 'ep1_c17_01', 'ep1_c17_02', 'ep1_c17_02b',
        'ep1_c17_02a', 'ep1_c17_05', 'ep1_c17_06',
    ]),
];
