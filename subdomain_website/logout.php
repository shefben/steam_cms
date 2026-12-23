<?php
/**
 * Logout Handler
 * Author: MiniMax Agent
 */

// Explicitly load config first
if (!defined('DOMAIN')) {
    require_once 'config.php';
}

require_once 'includes/functions.php';

startSession();
session_destroy();
redirect('index.php');
?>