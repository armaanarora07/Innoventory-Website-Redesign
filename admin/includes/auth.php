<?php
session_start();

/**
 * Require Login
 * Redirects unauthenticated users to the login page.
 */
function require_login() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Redirect If Logged In
 * Redirects authenticated users away from the login page to the dashboard.
 */
function redirect_if_logged_in() {
    if (isset($_SESSION['user_id'])) {
        header('Location: dashboard.php');
        exit;
    }
}
