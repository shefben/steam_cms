<?php
require_once __DIR__.'/db.php';
// Plain footer text for hand-built PHP pages; layouts use {{ footer() }}.
echo cms_render_footer('', true);
