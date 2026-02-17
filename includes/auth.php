<?php
session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php");
        exit();
    }
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header("Location: dashboard.php");
        exit();
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

function redirect($url, $msg = '', $type = 'success') {
    if ($msg) {
        $_SESSION['flash_msg'] = $msg;
        $_SESSION['flash_type'] = $type;
    }
    header("Location: $url");
    exit();
}

function flashMessage() {
    if (isset($_SESSION['flash_msg'])) {
        $msg  = $_SESSION['flash_msg'];
        $type = $_SESSION['flash_type'] ?? 'success';
        unset($_SESSION['flash_msg'], $_SESSION['flash_type']);
        $color = $type === 'error' ? '#e74c3c' : ($type === 'warning' ? '#f39c12' : '#27ae60');
        echo "<div class='flash-msg' style='background:$color'>" . htmlspecialchars($msg) . "</div>";
    }
}
?>
