<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAudience()) {
    redirectToLogin();
}

// Get available events
$events_stmt = $pdo->prepare("
    SELECT e.*, u.full_name as organizer_name,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'confirmed') as user_registered
    FROM events e 
    JOIN users u ON e.organizer_id = u.id
    WHERE e.status = 'active' AND e.event_date >= CURDATE()
    ORDER BY e.event_date ASC
");
$events_stmt->execute([$_SESSION['user_id']]);
$events = $events_stmt->fetchAll();

// Get user's registrations
$registrations_stmt = $pdo->prepare("
    SELECT e.*, r.registration_date, r.status as registration_status
    FROM events e 
    JOIN registrations r ON e.id = r.event_id
    WHERE r.user_id = ? 
    ORDER BY r.registration_date DESC
");
$registrations_stmt->execute([$_SESSION['user_id']]);
$user_registrations = $registrations_stmt->fetchAll();

// Get statistics
$stats_stmt = $pdo->prepare("
    SELECT 
        COUNT(r.id) as total_registrations,
        COUNT(CASE WHEN e.event_date > CURDATE() THEN 1 END) as upcoming_events,
        COUNT(CASE WHEN e.event_date <= CURDATE() THEN 1 END) as past_events
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE r.user_id = ? AND r.status = 'confirmed'
");
$stats_stmt->execute([$_SESSION['user_id']]);
$stats = $stats_stmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Audience Dashboard - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <h1>🎪 Audience Dashboard</h1>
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
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">📝</div>
                    <h3><?php echo $stats['total_registrations'] ?: 0; ?></h3>
                    <p>Total Registrations</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #2ed573 0%, #1e90ff 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">⏰</div>
                    <h3><?php echo $stats['upcoming_events'] ?: 0; ?></h3>
                    <p>Upcoming Events</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ffa502 0%, #ff6348 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">✅</div>
                    <h3><?php echo $stats['past_events'] ?: 0; ?></h3>
                    <p>Past Events</p>
                </div>
                <div class="stat-card" style="background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%); color: white; padding: 2rem; border-radius: 15px; text-align: center;">
                    <div style="font-size: 2.5rem; margin-bottom: 0.5rem;">🎯</div>
                    <h3><?php echo count($events); ?></h3>
                    <p>Available Events</p>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="text-align: center; margin: 2rem 0;">
                <a href="events.php" class="btn btn-primary" style="margin: 0 0.5rem;">🔍 Browse All Events</a>
                <a href="my-registrations.php" class="btn btn-secondary" style="margin: 0 0.5rem;">📋 My Registrations</a>
            </div>

            <!-- Available Events Section -->
            <div class="section">
                <h2 style="margin-bottom: 1rem; color: #333;">🎯 Available Events</h2>
                
                <?php if (empty($events)): ?>
                    <div class="alert alert-info">
                        <p>No events available at the moment. Check back later!</p>
                    </div>
                <?php else: ?>
                    <div class="events-grid">
                        <?php foreach (array_slice($events, 0, 6) as $event): ?>
                            <div class="event-card">
                                <div class="event-image">
                                    <?php
                                    $category_icons = [
                                        'Technology' => '💻',
                                        'Business' => '💼',
                                        'Education' => '📚',
                                        'Entertainment' => '🎭',
                                        'Sports' => '⚽',
                                        'Music' => '🎵',
                                        'Arts' => '🎨',
                                        'Health' => '🏥',
                                        'Other' => '📅'
                                    ];
                                    echo $category_icons[$event['category']] ?? '📅';
                                    ?>
                                </div>
                                <div class="event-content">
                                    <h3 class="event-title"><?php echo htmlspecialchars($event['title']); ?></h3>
                                    <div class="event-meta">
                                        <div>📅 <?php echo date('M j, Y', strtotime($event['event_date'])); ?></div>
                                        <div>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></div>
                                        <div>📍 <?php echo htmlspecialchars($event['venue']); ?></div>
                                        <div>👤 Organized by <?php echo htmlspecialchars($event['organizer_name']); ?></div>
                                        <div>👥 <?php echo $event['registered_count']; ?>/<?php echo $event['capacity']; ?> registered</div>
                                    </div>
                                    <p class="event-description">
                                        <?php echo strlen($event['description']) > 100 ? 
                                            substr(htmlspecialchars($event['description']), 0, 100) . '...' : 
                                            htmlspecialchars($event['description']); ?>
                                    </p>
                                    <div class="event-actions">
                                        <?php if ($event['user_registered'] > 0): ?>
                                            <button class="btn btn-success" disabled>✅ Registered</button>
                                        <?php elseif ($event['registered_count'] >= $event['capacity']): ?>
                                            <button class="btn btn-danger" disabled>❌ Full</button>
                                        <?php else: ?>
                                            <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">📝 Register</a>
                                        <?php endif; ?>
                                        <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-secondary">ℹ️ Details</a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <?php if (count($events) > 6): ?>
                        <div style="text-align: center; margin-top: 2rem;">
                            <a href="events.php" class="btn btn-primary">View All Events</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- Recent Registrations -->
            <div class="section" style="margin-top: 3rem;">
                <h2 style="margin-bottom: 1rem; color: #333;">📋 Recent Registrations</h2>
                
                <?php if (empty($user_registrations)): ?>
                    <div class="alert alert-info">
                        <p>You haven't registered for any events yet. <a href="events.php">Browse events</a> to get started!</p>
                    </div>
                <?php else: ?>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Date & Time</th>
                                    <th>Venue</th>
                                    <th>Registration Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($user_registrations, 0, 5) as $registration): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo htmlspecialchars($registration['title']); ?></strong>
                                            <br><small style="color: #666;"><?php echo htmlspecialchars($registration['category']); ?></small>
                                        </td>
                                        <td>
                                            <?php echo date('M j, Y', strtotime($registration['event_date'])); ?>
                                            <br><small><?php echo date('g:i A', strtotime($registration['event_time'])); ?></small>
                                        </td>
                                        <td><?php echo htmlspecialchars($registration['venue']); ?></td>
                                        <td><?php echo date('M j, Y g:i A', strtotime($registration['registration_date'])); ?></td>
                                        <td>
                                            <span class="status-badge" style="
                                                padding: 0.3rem 0.8rem; 
                                                border-radius: 20px; 
                                                font-size: 0.8rem; 
                                                font-weight: bold;
                                                color: white;
                                                background: <?php echo $registration['registration_status'] === 'confirmed' ? '#2ed573' : '#ff4757'; ?>;
                                            ">
                                                <?php echo ucfirst($registration['registration_status']); ?>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if (count($user_registrations) > 5): ?>
                        <div style="text-align: center; margin-top: 2rem;">
                            <a href="my-registrations.php" class="btn btn-primary">View All Registrations</a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../js/dashboard.js"></script>
</body>
</html>