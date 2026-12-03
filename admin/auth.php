<?php
// admin/auth.php
require_once __DIR__ . '/../config/helpers.php';
initSecureSession();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ' . getAdminBasePath() . 'login.php');
    exit;
}
