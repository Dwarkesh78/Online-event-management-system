<!-- organizer/view-registrations.php -->
<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isOrganizer()) {
    redirectToLogin();
}

$event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;

if ($event_id) {
    // Get specific event registrations
    $stmt = $pdo->prepare("
        SELECT e.title as event_title, r.*, u.full_name, u.email, u.phone
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        WHERE r.event_id = ? AND e.organizer_id = ?
        ORDER BY r.registration_date DESC
    ");
    $stmt->execute([$event_id, $_SESSION['user_id']]);
    $registrations = $stmt->fetchAll();
    $page_title = "Event Registrations";
} else {
    // Get all registrations for organizer's events
    $stmt = $pdo->prepare("
        SELECT e.title as event_title, r.*, u.full_name, u.email, u.phone
        FROM registrations r
        JOIN users u ON r.user_id = u.id
        JOIN events e ON r.event_id = e.id
        WHERE e.organizer_id = ?
        ORDER BY r.registration_date DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $registrations = $stmt->fetchAll();
    $page_title = "All Registrations";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?> - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <h1>👥 <?php echo $page_title; ?></h1>
                    <div class="user-info">
                        <a href="dashboard.php" class="logout-btn">← Dashboard</a>
                        <a href="logout.php" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="container">
            <?php if (empty($registrations)): ?>
                <div class="alert alert-info">
                    <p>No registrations found.</p>
                </div>
            <?php else: ?>
                <div class="table-container">
                    <table>
                        <thead>
                            <tr>
                                <th>Event</th>
                                <th>Attendee Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Registration Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($registrations as $reg): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($reg['event_title']); ?></td>
                                    <td><?php echo htmlspecialchars($reg['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($reg['email']); ?></td>
                                    <td><?php echo htmlspecialchars($reg['phone'] ?: 'N/A'); ?></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($reg['registration_date'])); ?></td>
                                    <td>
                                        <span class="status-badge" style="
                                            padding: 0.3rem 0.8rem; 
                                            border-radius: 20px; 
                                            font-size: 0.8rem; 
                                            font-weight: bold;
                                            color: white;
                                            background: <?php echo $reg['status'] === 'confirmed' ? '#2ed573' : '#ff4757'; ?>;
                                        ">
                                            <?php echo ucfirst($reg['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/dashboard.js"></script>
</body>
</html>