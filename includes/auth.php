<?php
// includes/auth.php
session_start();

require_once 'db.php';
require_once 'functions.php';

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function require_login() {
    if (!is_logged_in()) {
        set_flash_message('warning', 'Please log in to access this page.');
        redirect(BASE_URL . '/login.php');
    }
}

function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        set_flash_message('danger', 'Unauthorized access.');
        redirect(BASE_URL . '/index.php');
    }
}

function login_user($user) {
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];
}

function logout_user() {
    session_unset();
    session_destroy();
}
?>
