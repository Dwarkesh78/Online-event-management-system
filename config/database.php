<?php
// Database configuration
$host = 'localhost';
$dbname = 'event_management_system';
$username = 'root'; 
$password = 'password';    

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Helper functions
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isOrganizer() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'organizer';
}

function isAudience() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'audience';
}

function redirectToLogin() {
    header('Location: ../index.html');
    exit;
}

function sanitizeInput($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>