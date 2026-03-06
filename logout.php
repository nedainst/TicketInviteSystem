<?php
session_start();
require_once 'config.php';

// Log activity sebelum logout
if (isset($_SESSION['admin_id'])) {
    logActivity($pdo, $_SESSION['admin_id'], 'logout', 'Logout dari sistem');
}

// Hapus semua session
session_destroy();

// Redirect ke login
header('Location: login.php');
exit;
