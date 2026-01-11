<!-- audience/my-registrations.php -->
<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAudience()) {
    redirectToLogin();
}

// Handle cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_registration'])) {
    $event_id = intval($_POST['event_id']);
    
    try {
        $stmt = $pdo->prepare("DELETE FROM registrations WHERE event_id = ? AND user_id = ?");
        if ($stmt->execute([$event_id, $_SESSION['user_id']])) {
            $success = 'Registration cancelled successfully.';
        } else {
            $error = 'Failed to cancel registration.';
        }
    } catch (PDOException $e) {
        $error = 'Failed to cancel registration.';
    }
}

// Get user's registrations
$stmt = $pdo->prepare("
    SELECT e.*, r.registration_date, r.status as registration_status,
           (SELECT COUNT(*) FROM registrations r2 WHERE r2.event_id = e.id AND r2.status = 'confirmed') as registered_count
    FROM events e 
    JOIN registrations r ON e.id = r.event_id
    WHERE r.user_id = ? 
    ORDER BY e.event_date DESC
");
$stmt->execute([$_SESSION['user_id']]);
$registrations = $stmt->fetchAll();

// Separate upcoming and past events
$upcoming_events = [];
$past_events = [];

foreach ($registrations as $reg) {
    if (strtotime($reg['event_date']) > time()) {
        $upcoming_events[] = $reg;
    } else {
        $past_events[] = $reg;
    }
}

$category_icons = [
    'Technology' => '💻', 'Business' => '💼', 'Education' => '📚',
    'Entertainment' => '🎭', 'Sports' => '⚽', 'Music' => '🎵',
    'Arts' => '🎨', 'Health' => '🏥', 'Other' => '📅'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Registrations - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <h1>📋 My Registrations</h1>
                    <div class="user-info">
                        <a href="dashboard.php" class="logout-btn">← Dashboard</a>
                        <a href="events.php" class="logout-btn">Browse Events</a>
                        <a href="logout.php" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="container">
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (empty($registrations)): ?>
                <div class="alert alert-info">
                    <p>You haven't registered for any events yet. <a href="events.php">Browse events</a> to get started!</p>
                </div>
            <?php else: ?>
                
                <!-- Upcoming Events -->
                <?php if (!empty($upcoming_events)): ?>
                    <div class="section" style="margin-bottom: 3rem;">
                        <h2 style="color: #333; margin-bottom: 1.5rem;">⏰ Upcoming Events (<?php echo count($upcoming_events); ?>)</h2>
                        
                        <div class="events-grid">
                            <?php foreach ($upcoming_events as $event): ?>
                                <div class="event-card">
                                    <div class="event-image">
                                        <?php echo $category_icons[$event['category']] ?? '📅'; ?>
                                    </div>
                                    <div class="event-content">
                                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <div class="event-meta">
                                            <div>📅 <?php echo date('M j, Y', strtotime($event['event_date'])); ?></div>
                                            <div>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></div>
                                            <div>📍 <?php echo htmlspecialchars($event['venue']); ?></div>
                                            <div>🏷️ <?php echo htmlspecialchars($event['category']); ?></div>
                                            <div>📝 Registered: <?php echo date('M j, Y', strtotime($event['registration_date'])); ?></div>
                                        </div>
                                        <p class="event-description">
                                            <?php echo strlen($event['description']) > 100 ? 
                                                substr(htmlspecialchars($event['description']), 0, 100) . '...' : 
                                                htmlspecialchars($event['description']); ?>
                                        </p>
                                        <div class="event-actions">
                                            <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">ℹ️ Details</a>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="event_id" value="<?php echo $event['id']; ?>">
                                                <button type="submit" name="cancel_registration" class="btn btn-danger"
                                                        onclick="return confirm('Are you sure you want to cancel your registration?')">
                                                    ❌ Cancel
                                                </button>
                                            </form>
                                        </div>
                                        <div style="margin-top: 1rem; padding: 0.5rem; background: rgba(46, 213, 115, 0.1); border-radius: 5px; text-align: center;">
                                            <small style="color: #2ed573; font-weight: bold;">✅ You're registered for this event</small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Past Events -->
                <?php if (!empty($past_events)): ?>
                    <div class="section">
                        <h2 style="color: #333; margin-bottom: 1.5rem;">📚 Past Events (<?php echo count($past_events); ?>)</h2>
                        
                        <div class="events-grid">
                            <?php foreach ($past_events as $event): ?>
                                <div class="event-card" style="opacity: 0.8;">
                                    <div class="event-image" style="background: linear-gradient(135deg, #95a5a6 0%, #7f8c8d 100%);">
                                        <?php echo $category_icons[$event['category']] ?? '📅'; ?>
                                    </div>
                                    <div class="event-content">
                                        <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                        <div class="event-meta">
                                            <div>📅 <?php echo date('M j, Y', strtotime($event['event_date'])); ?></div>
                                            <div>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></div>
                                            <div>📍 <?php echo htmlspecialchars($event['venue']); ?></div>
                                            <div>🏷️ <?php echo htmlspecialchars($event['category']); ?></div>
                                            <div>📝 Registered: <?php echo date('M j, Y', strtotime($event['registration_date'])); ?></div>
                                        </div>
                                        <p class="event-description">
                                            <?php echo strlen($event['description']) > 100 ? 
                                                substr(htmlspecialchars($event['description']), 0, 100) . '...' : 
                                                htmlspecialchars($event['description']); ?>
                                        </p>
                                        <div style="margin-top: 1rem; padding: 0.5rem; background: rgba(149, 165, 166, 0.1); border-radius: 5px; text-align: center;">
                                            <small style="color: #7f8c8d; font-weight: bold;">✅ Event Completed</small>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

            <?php endif; ?>

            <!-- Call to Action -->
            <div style="text-align: center; margin: 3rem 0; padding: 2rem; background: rgba(102, 126, 234, 0.1); border-radius: 15px;">
                <h3 style="color: #333; margin-bottom: 1rem;">Ready for More Events?</h3>
                <p style="color: #666; margin-bottom: 1.5rem;">Discover exciting new events happening in your area!</p>
                <a href="events.php" class="btn btn-primary" style="font-size: 1.1rem; padding: 1rem 2rem;">🔍 Browse All Events</a>
            </div>
        </div>
    </div>

    <script src="../js/dashboard.js"></script>
</body>
</html>