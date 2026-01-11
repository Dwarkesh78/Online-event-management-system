<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isOrganizer()) {
    redirectToLogin();
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = sanitizeInput($_POST['title']);
    $description = sanitizeInput($_POST['description']);
    $event_date = sanitizeInput($_POST['event_date']);
    $event_time = sanitizeInput($_POST['event_time']);
    $venue = sanitizeInput($_POST['venue']);
    $capacity = intval($_POST['capacity']);
    $category = sanitizeInput($_POST['category']);
    $duration = intval($_POST['duration'] ?? 60); // Default 60 minutes if not provided
    
    // Validation
    if (empty($title) || empty($event_date) || empty($event_time) || empty($venue) || $capacity <= 0) {
        $error = 'Please fill in all required fields.';
    } elseif (strtotime($event_date) < strtotime(date('Y-m-d'))) {
        $error = 'Event date must be in the future.';
    } else {
        // Check for venue conflicts
        try {
            // Calculate event end time
            $event_datetime = strtotime("$event_date $event_time");
            $event_end_datetime = $event_datetime + ($duration * 60);
            $event_end_time = date('H:i:s', $event_end_datetime);
            
            // Check if venue is already booked at this time
            $conflict_check = $pdo->prepare("
                SELECT title, event_time, 
                       ADDTIME(event_time, SEC_TO_TIME(COALESCE(duration, 60) * 60)) as end_time
                FROM events 
                WHERE LOWER(TRIM(venue)) = LOWER(TRIM(?)) 
                AND event_date = ? 
                AND status = 'active'
                AND (
                    (event_time <= ? AND ADDTIME(event_time, SEC_TO_TIME(COALESCE(duration, 60) * 60)) > ?)
                    OR (event_time < ? AND ADDTIME(event_time, SEC_TO_TIME(COALESCE(duration, 60) * 60)) >= ?)
                    OR (event_time >= ? AND event_time < ?)
                )
            ");
            
            $conflict_check->execute([
                $venue, 
                $event_date, 
                $event_time, 
                $event_time,
                $event_end_time,
                $event_end_time,
                $event_time,
                $event_end_time
            ]);
            
            $conflicting_event = $conflict_check->fetch();
            
            if ($conflicting_event) {
                $conflict_start = date('g:i A', strtotime($conflicting_event['event_time']));
                $conflict_end = date('g:i A', strtotime($conflicting_event['end_time']));
                $error = "This venue is already booked for \"{$conflicting_event['title']}\" from {$conflict_start} to {$conflict_end} on this date. Please choose a different time or venue.";
            } else {
                // No conflict, proceed with insertion
                $stmt = $pdo->prepare("INSERT INTO events (organizer_id, title, description, event_date, event_time, venue, capacity, category, duration) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt->execute([$_SESSION['user_id'], $title, $description, $event_date, $event_time, $venue, $capacity, $category, $duration])) {
                    $success = 'Event created successfully!';
                    $_POST = array();
                } else {
                    $error = 'Failed to create event. Please try again.';
                }
            }
        } catch (PDOException $e) {
            $error = 'Failed to create event. Please try again.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Event - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header class="header">
        <nav class="navbar">
            <div class="nav-brand">
                <h1><a href="dashboard.php" style="color: white; text-decoration: none;">EventHub</a></h1>
            </div>
            <div class="user-info">
                <a href="dashboard.php" class="logout-btn">← Dashboard</a>
                <a href="logout.php" class="logout-btn">Logout</a>
            </div>
        </nav>
    </header>

    <main class="main-content">
        <div class="form-container" style="max-width: 800px;">
            <h2>➕ Add New Event</h2>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <form method="POST" id="addEventForm">
                <div class="form-group">
                    <label for="title">Event Title *</label>
                    <input type="text" id="title" name="title" required 
                           value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>">
                </div>
                
                <div class="form-group">
                    <label for="description">Event Description</label>
                    <textarea id="description" name="description" rows="4" 
                              placeholder="Describe your event..."><?php echo isset($_POST['description']) ? htmlspecialchars($_POST['description']) : ''; ?></textarea>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="event_date">Event Date *</label>
                        <input type="date" id="event_date" name="event_date" required 
                               value="<?php echo isset($_POST['event_date']) ? $_POST['event_date'] : ''; ?>"
                               min="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="event_time">Start Time *</label>
                        <input type="time" id="event_time" name="event_time" required 
                               value="<?php echo isset($_POST['event_time']) ? $_POST['event_time'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="duration">Duration (minutes) *</label>
                        <input type="number" id="duration" name="duration" required min="15" step="15" value="<?php echo isset($_POST['duration']) ? $_POST['duration'] : '60'; ?>">
                    </div>
                </div>
                
                <div class="form-group">
                    <label for="venue">Venue *</label>
                    <input type="text" id="venue" name="venue" required 
                           value="<?php echo isset($_POST['venue']) ? htmlspecialchars($_POST['venue']) : ''; ?>"
                           placeholder="Event location or venue">
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <div class="form-group">
                        <label for="capacity">Maximum Capacity *</label>
                        <input type="number" id="capacity" name="capacity" required min="1" 
                               value="<?php echo isset($_POST['capacity']) ? $_POST['capacity'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Event Category</label>
                        <select id="category" name="category">
                            <option value="Technology" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Technology') ? 'selected' : ''; ?>>Technology</option>
                            <option value="Business" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Business') ? 'selected' : ''; ?>>Business</option>
                            <option value="Education" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Education') ? 'selected' : ''; ?>>Education</option>
                            <option value="Entertainment" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Entertainment') ? 'selected' : ''; ?>>Entertainment</option>
                            <option value="Sports" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Sports') ? 'selected' : ''; ?>>Sports</option>
                            <option value="Music" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Music') ? 'selected' : ''; ?>>Music</option>
                            <option value="Arts" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Arts') ? 'selected' : ''; ?>>Arts</option>
                            <option value="Health" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Health') ? 'selected' : ''; ?>>Health</option>
                            <option value="Other" <?php echo (isset($_POST['category']) && $_POST['category'] === 'Other') ? 'selected' : ''; ?>>Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="form-group">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Create Event</button>
                </div>
            </form>
        </div>
    </main>

    <script src="../js/validation.js"></script>
</body>
</html>