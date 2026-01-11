<!-- organizer/delete-event.php -->
<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isOrganizer()) {
    redirectToLogin();
}

$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$event_id) {
    header('Location: dashboard.php');
    exit;
}

// Check if event belongs to the current organizer
$stmt = $pdo->prepare("SELECT id FROM events WHERE id = ? AND organizer_id = ?");
$stmt->execute([$event_id, $_SESSION['user_id']]);

if (!$stmt->fetch()) {
    header('Location: dashboard.php');
    exit;
}

try {
    // Delete the event (registrations will be deleted due to CASCADE)
    $stmt = $pdo->prepare("DELETE FROM events WHERE id = ? AND organizer_id = ?");
    $stmt->execute([$event_id, $_SESSION['user_id']]);
    
    header('Location: dashboard.php?message=Event deleted successfully');
    exit;
} catch (PDOException $e) {
    header('Location: dashboard.php?error=Failed to delete event');
    exit;
}
?>