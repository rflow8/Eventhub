<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

// Get filter params
$search   = sanitize($_GET['search'] ?? '');
$category = sanitize($_GET['category'] ?? '');
$status   = sanitize($_GET['status'] ?? 'upcoming');

// Build query dynamically
$where = ["1=1"];
$params = [];
$types  = "";

if ($search) {
    $where[] = "(e.title LIKE ? OR e.description LIKE ? OR e.location LIKE ?)";
    $s = "%$search%";
    $params = array_merge($params, [$s, $s, $s]);
    $types .= "sss";
}
if ($category) {
    $where[] = "e.category = ?";
    $params[] = $category;
    $types .= "s";
}
if ($status) {
    $where[] = "e.status = ?";
    $params[] = $status;
    $types .= "s";
}

$sql = "SELECT e.*, u.full_name as organizer,
        (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status='confirmed') AS registered
        FROM events e
        LEFT JOIN users u ON e.created_by = u.id
        WHERE " . implode(' AND ', $where) . "
        ORDER BY e.event_date ASC";

$stmt = $conn->prepare($sql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$events = $stmt->get_result();

// Categories for filter
$cats = $conn->query("SELECT DISTINCT category FROM events ORDER BY category")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Events – EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="../index.php">Home</a></li>
        <li><a href="events.php" class="active">Events</a></li>
        <?php if (isLoggedIn()): ?>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="my_registrations.php">My Events</a></li>
            <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <?php else: ?>
            <li><a href="login.php" class="btn btn-outline btn-sm">Login</a></li>
            <li><a href="register.php" class="btn btn-primary btn-sm">Register</a></li>
        <?php endif; ?>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="container" style="padding-top:2rem;padding-bottom:3rem;">
    <h1 style="font-size:2rem;font-weight:800;margin-bottom:0.5rem;">All Events</h1>
    <p style="color:var(--gray);margin-bottom:2rem;">Browse and register for upcoming events</p>

    <?php flashMessage(); ?>

    <!-- FILTERS (server-side form + client-side JS) -->
    <form method="GET" style="margin-bottom:2rem;">
        <div class="filters">
            <div class="search-wrapper" style="flex:2;min-width:220px;">
                <input type="text" id="searchInput" name="search" class="search-input"
                       placeholder="Search events..." value="<?= htmlspecialchars($search) ?>">
            </div>
            <select id="categoryFilter" name="category" class="form-control" style="flex:1;min-width:150px;">
                <option value="">All Categories</option>
                <?php foreach ($cats as $cat): ?>
                    <option value="<?= htmlspecialchars($cat['category']) ?>"
                        <?= $category === $cat['category'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['category']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <select name="status" class="form-control" style="flex:1;min-width:140px;">
                <option value="">All Status</option>
                <option value="upcoming"   <?= $status==='upcoming'   ? 'selected' : '' ?>>Upcoming</option>
                <option value="ongoing"    <?= $status==='ongoing'    ? 'selected' : '' ?>>Ongoing</option>
                <option value="completed"  <?= $status==='completed'  ? 'selected' : '' ?>>Completed</option>
                <option value="cancelled"  <?= $status==='cancelled'  ? 'selected' : '' ?>>Cancelled</option>
            </select>
            <button type="submit" class="btn btn-primary">Search</button>
            <?php if ($search || $category || $status): ?>
                <a href="events.php" class="btn btn-outline">Clear</a>
            <?php endif; ?>
        </div>
    </form>

    <!-- EVENT GRID -->
    <div class="grid-3" id="eventsGrid">
    <?php if ($events->num_rows === 0): ?>
        <p style="color:var(--gray);padding:2rem;grid-column:1/-1;text-align:center;">
            No events found. Try adjusting your filters.
        </p>
    <?php else: ?>
        <?php while ($event = $events->fetch_assoc()): ?>
        <div class="card event-card"
             data-title="<?= htmlspecialchars($event['title']) ?>"
             data-category="<?= htmlspecialchars(strtolower($event['category'])) ?>">

            <div class="card-img" style="background:linear-gradient(135deg,#4f46e5,#06b6d4);">
                <?php if ($event['image'] && file_exists('../uploads/' . $event['image'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($event['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>
                    
                <?php endif; ?>
            </div>

            <div class="card-body">
                <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;flex-wrap:wrap;gap:0.3rem;">
                    <span class="badge badge-upcoming"><?= htmlspecialchars($event['category']) ?></span>
                    <span class="badge badge-<?= $event['status'] ?>"><?= ucfirst($event['status']) ?></span>
                    <span class="badge <?= $event['price'] > 0 ? 'badge-paid' : 'badge-free' ?>">
                        <?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free' ?>
                    </span>
                </div>
                <div class="card-title"><?= htmlspecialchars($event['title']) ?></div>
                <div class="card-text"><?= htmlspecialchars(substr($event['description'], 0, 90)) ?>...</div>
                <div class="event-meta">
                    <span> <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
                    <span> <?= date('g:i A', strtotime($event['event_time'])) ?></span>
                    <span> <?= htmlspecialchars($event['location']) ?></span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center;margin-top:1rem;">
                    <span style="font-size:0.8rem;color:var(--gray);">
                         <?= $event['registered'] ?>/<?= $event['capacity'] ?> registered
                    </span>
                    <a href="event_detail.php?id=<?= $event['id'] ?>" class="btn btn-primary btn-sm">Details</a>
                </div>
            </div>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
    </div>
</div>

<footer>
    <p> EventHub &copy; <?= date('Y') ?> </p>
</footer>

<script src="../js/main.js"></script>
</body>
</html>
