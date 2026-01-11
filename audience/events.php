<!-- audience/events.php -->
<?php
require_once '../config/database.php';

if (!isLoggedIn() || !isAudience()) {
    redirectToLogin();
}

// Get search and filter parameters
$search = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitizeInput($_GET['category']) : '';
$date_filter = isset($_GET['date_filter']) ? sanitizeInput($_GET['date_filter']) : '';

// Build the query
$where_conditions = ["e.status = 'active'"];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(e.title LIKE ? OR e.description LIKE ? OR e.venue LIKE ?)";
    $search_param = "%{$search}%";
    $params = array_merge($params, [$search_param, $search_param, $search_param]);
}

if (!empty($category)) {
    $where_conditions[] = "e.category = ?";
    $params[] = $category;
}

if ($date_filter === 'today') {
    $where_conditions[] = "e.event_date = CURDATE()";
} elseif ($date_filter === 'this_week') {
    $where_conditions[] = "e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)";
} elseif ($date_filter === 'this_month') {
    $where_conditions[] = "e.event_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
} else {
    $where_conditions[] = "e.event_date >= CURDATE()";
}

$where_clause = implode(' AND ', $where_conditions);

$stmt = $pdo->prepare("
    SELECT e.*, u.full_name as organizer_name,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status = 'confirmed') as registered_count,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.user_id = ? AND r.status = 'confirmed') as user_registered
    FROM events e 
    JOIN users u ON e.organizer_id = u.id
    WHERE {$where_clause}
    ORDER BY e.event_date ASC
");

array_unshift($params, $_SESSION['user_id']);
$stmt->execute($params);
$events = $stmt->fetchAll();

// Get categories for filter
$categories_stmt = $pdo->query("SELECT DISTINCT category FROM events WHERE status = 'active' ORDER BY category");
$categories = $categories_stmt->fetchAll();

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
    <title>Browse Events - EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <div class="dashboard">
        <header class="dashboard-header">
            <div class="container">
                <div class="dashboard-nav">
                    <h1>🔍 Browse Events</h1>
                    <div class="user-info">
                        <a href="dashboard.php" class="logout-btn">← Dashboard</a>
                        <a href="logout.php" class="logout-btn">Logout</a>
                    </div>
                </div>
            </div>
        </header>

        <div class="container">
            <!-- Search and Filter Form -->
            <div style="background: white; padding: 2rem; border-radius: 15px; margin: 2rem 0; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);">
                <form method="GET" style="display: grid; grid-template-columns: 2fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                    <div class="form-group">
                        <label for="search">Search Events</label>
                        <input type="text" id="search" name="search" placeholder="Search by title, description, or venue..." 
                               value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="category">Category</label>
                        <select id="category" name="category">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                        <?php echo $category === $cat['category'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['category']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="date_filter">Date Filter</label>
                        <select id="date_filter" name="date_filter">
                            <option value="">All Dates</option>
                            <option value="today" <?php echo $date_filter === 'today' ? 'selected' : ''; ?>>Today</option>
                            <option value="this_week" <?php echo $date_filter === 'this_week' ? 'selected' : ''; ?>>This Week</option>
                            <option value="this_month" <?php echo $date_filter === 'this_month' ? 'selected' : ''; ?>>This Month</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <button type="submit" class="btn btn-primary">🔍 Search</button>
                    </div>
                </form>
            </div>

            <!-- Results Summary -->
            <div style="margin: 2rem 0;">
                <p style="color: #666; font-size: 1.1rem;">
                    Found <?php echo count($events); ?> event(s)
                    <?php if (!empty($search)): ?>
                        matching "<?php echo htmlspecialchars($search); ?>"
                    <?php endif; ?>
                    <?php if (!empty($category)): ?>
                        in <?php echo htmlspecialchars($category); ?>
                    <?php endif; ?>
                </p>
                
                <?php if (!empty($search) || !empty($category) || !empty($date_filter)): ?>
                    <a href="events.php" class="btn btn-secondary" style="font-size: 0.9rem; padding: 0.5rem 1rem;">Clear Filters</a>
                <?php endif; ?>
            </div>

            <!-- Events Grid -->
            <?php if (empty($events)): ?>
                <div class="alert alert-info">
                    <p>No events found matching your criteria. Try adjusting your search filters.</p>
                </div>
            <?php else: ?>
                <div class="events-grid">
                    <?php foreach ($events as $event): ?>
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
                                    <div>👤 <?php echo htmlspecialchars($event['organizer_name']); ?></div>
                                    <div>🏷️ <?php echo htmlspecialchars($event['category']); ?></div>
                                    <div style="color: <?php echo $event['registered_count'] >= $event['capacity'] ? '#ff4757' : '#2ed573'; ?>;">
                                        👥 <?php echo $event['registered_count']; ?>/<?php echo $event['capacity']; ?> registered
                                    </div>
                                </div>
                                <p class="event-description">
                                    <?php echo strlen($event['description']) > 120 ? 
                                        substr(htmlspecialchars($event['description']), 0, 120) . '...' : 
                                        htmlspecialchars($event['description']); ?>
                                </p>
                                <div class="event-actions">
                                    <?php if ($event['user_registered'] > 0): ?>
                                        <span class="btn btn-success" style="cursor: default;">✅ Registered</span>
                                    <?php elseif ($event['registered_count'] >= $event['capacity']): ?>
                                        <span class="btn btn-danger" style="cursor: default;">❌ Full</span>
                                    <?php elseif (strtotime($event['event_date']) <= time()): ?>
                                        <span class="btn" style="background: #ffa502; color: white; cursor: default;">⏰ Started</span>
                                    <?php else: ?>
                                        <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-primary">📝 Register</a>
                                    <?php endif; ?>
                                    <a href="event-details.php?id=<?php echo $event['id']; ?>" class="btn btn-secondary">ℹ️ Details</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../js/dashboard.js"></script>
</body>
</html>