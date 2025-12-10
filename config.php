<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_NAME', 'master_xpend');
define('DB_USER', 'root');
define('DB_PASS', '');

define('APP_NAME', 'MasterXpend');
define('APP_COLOR_PRIMARY', '#7C3AED');
define('APP_COLOR_DARK', '#121212');
define('APP_COLOR_LIGHT', '#FFFFFF');

require_once 'includes/db.php';
require_once 'includes/auth.php';

$protected_pages = ['dashboard.php', 'transactions.php', 'budgets.php', 'categories.php', 'profile.php'];
$current_page = basename($_SERVER['PHP_SELF']);

if (in_array($current_page, $protected_pages) && !is_logged_in()) {
    header('Location: login.php');
    exit();
}
?>