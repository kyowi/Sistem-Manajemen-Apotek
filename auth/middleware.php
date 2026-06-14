<?php
session_start();

function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: /sistem-apotek/auth/login.php");
        exit();
    }
}

function checkRole($allowedRoles) {
    checkLogin();
    if (!in_array($_SESSION['role'], $allowedRoles)) {
        echo "<script>alert('Akses Ditolak!'); window.history.back();</script>";
        exit();
    }
}
?>
