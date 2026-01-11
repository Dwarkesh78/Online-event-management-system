<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isOrganizer()) {
    redirectToLogin();
}

// Get organizer's events
$stmt = $pdo->prepare("
    SELECT e.*, 
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count
    FROM events e 
    WHERE e.organizer_id = ? 
    ORDER BY e.event_date ASC
");
$stmt->execute([$_SESSION['user_id']]);
$events = $stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(e.id) as total_events,
        COUNT(CASE WHEN e.status = 'active' THEN 1 END) as active_events,
        COUNT(CASE WHEN e.event_date > CURDATE() THEN 1 END) as upcoming_events,
        COALESCE(SUM(CASE WHEN r.status = 'confirmed' THEN 1 ELSE 0 END), 0) as total_registrations
    FROM events e
    LEFT JOIN registrations r ON e.id = r.event_id
    WHERE e.organizer_id = ?
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <h1>📊 Organizer Dashboard</h1>
                    <div class="user-info">
                        <span>Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>!</span>
                        <a href="logout.php" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="container">
            <!-- Statistics Cards -->
            <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 2rem; margin: 2rem 0;">
                <div class="stat-card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📅</div>
                    <h3><?php echo $stats['total_events']; ?></h3>
                    <p>Total Events</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #2ed573 0%, #1e90ff 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">✅</div>
                    <h3><?php echo $stats['active_events']; ?></h3>
                    <p>Active Events</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">⏰</div>
                    <h3><?php echo $stats['upcoming_events']; ?></h3>
                    <p>Upcoming Events</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ffa502 0%, #ff6348 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">👥</div>
                    <h3><?php echo $stats['total_registrations']; ?></h3>
                    <p>Total Registrations</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="text-align: center; margin: 2rem 0;">
                <a href="add-event.php" class="btn btn-primary" style="margin: 0 0.5rem;">➕ Add New Event</a>
                <a href="view-registrations.php" class="btn btn-secondary" style="margin: 0 0.5rem;">👥 View All Registrations</a>
            </div>

            <!-- Events Table -->
            <div class="section">
                <h2 style="margin-bottom: 1rem; color: #333;">Your Events</h2>
                
                <?php if (empty($events)): ?>
                    <div class="alert alert-info">
                        <p>You haven't created any events yet. <a href="add-event.php">Create your first event!</a></p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event Title</th>
                                    <th>Date & Time</th>
                                    <th>Venue</th>
                                    <th>Capacity</th>
                                    <th>Registered</th>
                                    <th>Status</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($events as $event): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($event['title']); ?></strong>
                                            <br><small style="color: #666;"><?php echo htmlspecialchars($event['category']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($event['event_date'])); ?>
                                            <br><small><?php echo date('g:i A', strtotime($event['event_time'])); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($event['venue']); ?></td>
                                        <td><?php echo $event['capacity']; ?></td>
                                        <td>
                                            <span style="font-weight: bold; color: <?php echo $event['registered_count'] >= $event['capacity'] ? '#ff4757' : '#2ed573'; ?>">
                                                <?php echo $event['registered_count']; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="status-badge" style="
                                                padding: 0.3rem 0.8rem; 
                                                border-radius: 20px; 
                                                font-size: 0.8rem; 
                                                font-weight: bold;
                                                color: white;
                                                background: <?php 
                                                    echo $event['status'] === 'active' ? '#2ed573' : 
                                                        ($event['status'] === 'cancelled' ? '#ff4757' : '#ffa502'); 
                                                ?>;
                                            ">
                                                <?php echo ucfirst($event['status']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <a href="edit-event.php?id=<?php echo $event['id']; ?>" class="btn btn-primary" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">Edit</a>
                                            <a href="view-registrations.php?event_id=<?php echo $event['id']; ?>" class="btn btn-secondary" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;">View Registrations</a>
                                            <a href="delete-event.php?id=<?php echo $event['id']; ?>" class="btn btn-danger" style="padding: 0.3rem 0.8rem; font-size: 0.8rem;" onclick="return confirm('Are you sure you want to delete this event?')">Delete</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/dashboard.js"></script>
</body>
</html>