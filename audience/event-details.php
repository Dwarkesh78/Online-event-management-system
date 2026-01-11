<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAudience()) {
    redirectToLogin();
}

$error = '';
$success = '';
$event_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (!$event_id) {
    header('Location: events.php');
    exit;
}

// Get event details
$stmt = $pdo->prepare("
    SELECT e.*, u.full_name as organizer_name, u.email as organizer_email,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'confirmed') as user_registered
    FROM events e 
    JOIN users u ON e.organizer_id = u.id
    WHERE e.id = ?
");
$stmt->execute([$_SESSION['user_id'], $event_id]);
$event = $stmt->fetch();

if (!$event) {
    header('Location: events.php');
    exit;
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register'])) {
    if ($event['user_registered'] > 0) {
        $error = 'You are already registered for this event.';
    } elseif ($event['registered_count'] >= $event['capacity']) {
        $error = 'This event is full. Registration is no longer available.';
    } elseif (strtotime($event['event_date']) <= time()) {
        $error = 'Registration is closed for past events.';
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO registrations (event_id, user_id) VALUES (?, ?)");
            if ($stmt->execute([$event_id, $_SESSION['user_id']])) {
                $success = 'Successfully registered for the event!';
                // Update event info to reflect new registration
                $stmt = $pdo->prepare("
                    SELECT e.*, u.full_name as organizer_name, u.email as organizer_email,
                           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count,
                           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'confirmed') as user_registered
                    FROM events e 
                    JOIN users u ON e.organizer_id = u.id
                    WHERE e.id = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $event_id]);
                $event = $stmt->fetch();
            } else {
                $error = 'Registration failed. Please try again.';
            }
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) { // Duplicate entry
                $error = 'You are already registered for this event.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
    }
}

// Handle unregistration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['unregister'])) {
    if ($event['user_registered'] == 0) {
        $error = 'You are not registered for this event.';
    } else {
        try {
            $stmt = $pdo->prepare("DELETE FROM registrations WHERE event_id = ? AND user_id = ?");
            if ($stmt->execute([$event_id, $_SESSION['user_id']])) {
                $success = 'Successfully unregistered from the event.';
                // Update event info
                $stmt = $pdo->prepare("
                    SELECT e.*, u.full_name as organizer_name, u.email as organizer_email,
                           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count,
                           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'confirmed') as user_registered
                    FROM events e 
                    JOIN users u ON e.organizer_id = u.id
                    WHERE e.id = ?
                ");
                $stmt->execute([$_SESSION['user_id'], $event_id]);
                $event = $stmt->fetch();
            } else {
                $error = 'Unregistration failed. Please try again.';
            }
        } catch (PDOException $e) {
            $error = 'Unregistration failed. Please try again.';
        }
    }
}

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
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($event['title']); ?> - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-brand">
                <h1><a href="dashboard.php" style="color: white; text-decoration: none;">EventHub</a></h1>
            </div>
            <div class="user-info">
                <a href="events.php" class="logout-btn">← Browse Events</a>
                <a href="dashboard.php" class="logout-btn">Dashboard</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="container" style="background: rgba(255, 255, 255, 0.95); border-radius: 20px; padding: 3rem; margin: 2rem auto;">
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>

            <!-- Event Header -->
            <div style="display: grid; grid-template-columns: auto 1fr auto; gap: 2rem; align-items: start; margin-bottom: 2rem;">
                <div style="font-size: 4rem;">
                    <?php echo $category_icons[$event['category']] ?? '📅'; ?>
                </div>
                <div>
                    <h1 style="color: #333; margin-bottom: 0.5rem; font-size: 2.5rem;">
                        <?php echo htmlspecialchars($event['title']); ?>
                    </h1>
                    <div style="display: flex; flex-wrap: wrap; gap: 1rem; color: #666; font-size: 1.1rem;">
                        <span>📅 <?php echo date('l, F j, Y', strtotime($event['event_date'])); ?></span>
                        <span>⏰ <?php echo date('g:i A', strtotime($event['event_time'])); ?></span>
                        <span>📍 <?php echo htmlspecialchars($event['venue']); ?></span>
                    </div>
                </div>
                <div style="text-align: center;">
                    <?php if ($event['user_registered'] > 0): ?>
                        <div style="background: #2ed573; color: white; padding: 1rem; border-radius: 10px; margin-bottom: 1rem;">
                            <strong>✅ You're Registered!</strong>
                        </div>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="unregister" class="btn btn-danger" 
                                    onclick="return confirm('Are you sure you want to unregister from this event?')">
                                Cancel Registration
                            </button>
                        </form>
                    <?php elseif ($event['registered_count'] >= $event['capacity']): ?>
                        <div style="background: #ff4757; color: white; padding: 1rem; border-radius: 10px;">
                            <strong>❌ Event Full</strong><br>
                            <small>No spots available</small>
                        </div>
                    <?php elseif (strtotime($event['event_date']) <= time()): ?>
                        <div style="background: #ffa502; color: white; padding: 1rem; border-radius: 10px;">
                            <strong>⏰ Registration Closed</strong><br>
                            <small>Event has started</small>
                        </div>
                    <?php else: ?>
                        <form method="POST" style="display: inline;">
                            <button type="submit" name="register" class="btn btn-primary" style="font-size: 1.1rem; padding: 1rem 2rem;">
                                📝 Register Now
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Event Details Grid -->
            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 3rem; margin-bottom: 2rem;">
                
                <!-- Left Column: Description -->
                <div>
                    <h2 style="color: #333; margin-bottom: 1rem;">📖 Event Description</h2>
                    <div style="background: #f8f9fa; padding: 2rem; border-radius: 10px; line-height: 1.6;">
                        <?php if (!empty($event['description'])): ?>
                            <p style="color: #333; margin: 0; white-space: pre-line;">
                                <?php echo htmlspecialchars($event['description']); ?>
                            </p>
                        <?php else: ?>
                            <p style="color: #666; font-style: italic; margin: 0;">
                                No description provided for this event.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Event Info -->
                <div>
                    <h2 style="color: #333; margin-bottom: 1rem;">ℹ️ Event Information</h2>
                    
                    <div style="background: #f8f9fa; padding: 2rem; border-radius: 10px;">
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="color: #333;">Category:</strong><br>
                            <span style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 0.3rem 0.8rem; border-radius: 20px; font-size: 0.9rem;">
                                <?php echo htmlspecialchars($event['category']); ?>
                            </span>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="color: #333;">Organizer:</strong><br>
                            <span style="color: #666;"><?php echo htmlspecialchars($event['organizer_name']); ?></span>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="color: #333;">Capacity:</strong><br>
                            <span style="color: #666;"><?php echo $event['capacity']; ?> attendees</span>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="color: #333;">Registered:</strong><br>
                            <div style="background: #e9ecef; border-radius: 10px; overflow: hidden; margin-top: 0.5rem;">
                                <div style="
                                    background: linear-gradient(135deg, #2ed573 0%, #1e90ff 100%); 
                                    height: 20px; 
                                    width: <?php echo ($event['registered_count'] / $event['capacity'] * 100); ?>%;
                                    transition: width 0.3s ease;
                                "></div>
                            </div>
                            <span style="color: #666; font-size: 0.9rem;">
                                <?php echo $event['registered_count']; ?> / <?php echo $event['capacity']; ?> 
                                (<?php echo round(($event['registered_count'] / $event['capacity']) * 100); ?>%)
                            </span>
                        </div>
                        
                        <div style="margin-bottom: 1.5rem;">
                            <strong style="color: #333;">Status:</strong><br>
                            <span style="
                                background: <?php echo $event['status'] === 'active' ? '#2ed573' : ($event['status'] === 'cancelled' ? '#ff4757' : '#ffa502'); ?>;
                                color: white;
                                padding: 0.3rem 0.8rem;
                                border-radius: 20px;
                                font-size: 0.9rem;
                            ">
                                <?php echo ucfirst($event['status']); ?>
                            </span>
                        </div>
                        
                        <div>
                            <strong style="color: #333;">Event Date Status:</strong><br>
                            <span style="color: <?php echo strtotime($event['event_date']) > time() ? '#2ed573' : '#ff4757'; ?>;">
                                <?php 
                                if (strtotime($event['event_date']) > time()) {
                                    $days_until = ceil((strtotime($event['event_date']) - time()) / (60 * 60 * 24));
                                    echo $days_until == 1 ? 'Tomorrow' : "In {$days_until} days";
                                } else {
                                    echo 'Past Event';
                                }
                                ?>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div style="text-align: center; padding-top: 2rem; border-top: 1px solid #e9ecef;">
                <a href="events.php" class="btn btn-secondary" style="margin: 0 0.5rem;">← Browse More Events</a>
                <a href="dashboard.php" class="btn btn-primary" style="margin: 0 0.5rem;">🏠 Dashboard</a>
                <a href="my-registrations.php" class="btn btn-secondary" style="margin: 0 0.5rem;">📋 My Registrations</a>
            </div>
        </div>
    </main>

    <script>
        // Refresh page every 30 seconds to update registration counts
        setTimeout(() => {
            location.reload();
        }, 30000);
    </script>
</body>
</html>