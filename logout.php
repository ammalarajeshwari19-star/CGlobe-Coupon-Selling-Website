<?php
require_once 'includes/db.php';
require_once 'includes/functions.php';
require_once 'includes/auth.php';

logout_user();
set_flash_message('success', 'You have been logged out successfully.');
redirect(BASE_URL . '/login.php');
?>
