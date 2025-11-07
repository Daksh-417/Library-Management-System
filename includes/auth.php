<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isAdmin()) {
        if (isLoggedIn()) {
            header("Location: student_dashboard.php");
        } else {
            header("Location: login.php");
        }
        exit();
    }
}

// Add this function to handle role-based redirects
function redirectBasedOnRole() {
    if (isLoggedIn()) {
        if (isAdmin()) {
            header("Location: dashboard.php");
        } else {
            header("Location: student_dashboard.php");
        }
        exit();
    }
}
?>