<?php
session_start();

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'vra_portal');

define('VRA_URL', 'https://vra.az.com');
define('VRA_USER', 'farhad');
define('VRA_PASS', 'Aa12345678%');
define('VRA_PROJECT_ID', '050d3da0-0acd-425f-a323-26d84ea2b06d');  // ⚠️ این رو با ID واقعی جایگزین کن

function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) die("خطا در اتصال: " . $conn->connect_error);
    $conn->set_charset("utf8mb4");
    return $conn;
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: index.php");
        exit;
    }
}

function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header("Location: dashboard.php");
        exit;
    }
}
?>