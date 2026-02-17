<?php
require_once 'includes/auth.php';
require_once 'includes/db.php';

// Fetch upcoming events for homepage
$events_result = $conn->query("
    SELECT e.*, u.full_name as organizer,
           (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status='confirmed') AS registered
    FROM events e
    LEFT JOIN users u ON e.created_by = u.id
    WHERE e.status = 'upcoming'
    ORDER BY e.event_date ASC
    LIMIT 6
");

// Stats
$total_events = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];
$total_users  = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
$total_regs   = $conn->query("SELECT COUNT(*) as c FROM registrations")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="EventHub - Discover and register for amazing events near you.">
    <title>EventHub - Event Management System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="index.php" class="active">Home</a></li>
        <li><a href="pages/events.php">Events</a></li>
        <?php if (isLoggedIn()): ?>
            <li><a href="pages/dashboard.php">Dashboard</a></li>
            <li><a href="pages/my_registrations.php">My Events</a></li>
            <li><a href="pages/logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <?php else: ?>
            <li><a href="pages/login.php" class="btn btn-outline btn-sm">Login</a></li>
            <li><a href="pages/register.php" class="btn btn-primary btn-sm">Register</a></li>
        <?php endif; ?>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<!-- HERO -->
<section class="hero">
    <h1>Discover Amazing Events</h1>
    <p>Find and register for conferences, workshops, concerts, and more - all in one place.</p>
    <div style="display:flex;gap:1rem;justify-content:center;flex-wrap:wrap;">
        <a href="pages/events.php" class="btn btn-primary" style="background:white;color:var(--primary);">Browse Events</a>
        <?php if (!isLoggedIn()): ?>
        <a href="pages/register.php" class="btn btn-outline" style="border-color:white;color:white;">Get Started</a>
        <?php endif; ?>
    </div>
</section>

<!-- STATS -->
<section style="padding:3rem 0;background:var(--white);">
    <div class="container">
        <div class="grid-3">
            <div class="stat-card">
                <div class="stat-number"><?= $total_events ?></div>
                <div class="stat-label">Total Events</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $total_users ?></div>
                <div class="stat-label">Registered Users</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $total_regs ?></div>
                <div class="stat-label">Event Registrations</div>
            </div>
        </div>
    </div>
</section>

<!-- UPCOMING EVENTS -->
<section style="padding:3rem 0;">
    <div class="container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;">
            <h2 style="font-size:1.8rem;font-weight:700;">Upcoming Events</h2>
            <a href="pages/events.php" class="btn btn-outline">View All </a>
        </div>

        <?php flashMessage(); ?>

        <div class="grid-3">
        <?php while ($event = $events_result->fetch_assoc()): ?>
            <div class="card event-card"
                 data-title="<?= htmlspecialchars($event['title']) ?>"
                 data-category="<?= htmlspecialchars(strtolower($event['category'])) ?>">

                <div class="card-img" style="background:linear-gradient(135deg,#4f46e5,#06b6d4);">
                    <?php if ($event['image'] && file_exists('uploads/' . $event['image'])): ?>
                        <img src="uploads/<?= htmlspecialchars($event['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        
                    <?php endif; ?>
                </div>

                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;margin-bottom:0.5rem;">
                        <span class="badge badge-upcoming"><?= htmlspecialchars($event['category']) ?></span>
                        <span class="badge <?= $event['price'] > 0 ? 'badge-paid' : 'badge-free' ?>">
                            <?= $event['price'] > 0 ? '$' . number_format($event['price'],2) : 'Free' ?>
                        </span>
                    </div>
                    <div class="card-title"><?= htmlspecialchars($event['title']) ?></div>
                    <div class="card-text"><?= htmlspecialchars(substr($event['description'], 0, 100)) ?>...</div>
                    <div class="event-meta">
                        <span> <?= date('M d, Y', strtotime($event['event_date'])) ?></span>
                        <span> <?= date('g:i A', strtotime($event['event_time'])) ?></span>
                        <span> <?= htmlspecialchars($event['location']) ?></span>
                        <span> <?= $event['registered'] ?>/<?= $event['capacity'] ?></span>
                    </div>
                    <div style="margin-top:1rem;">
                        <a href="pages/event_detail.php?id=<?= $event['id'] ?>" class="btn btn-primary btn-sm">View Details</a>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    </div>
</section>

<!-- FOOTER -->
<footer>
    <p> EventHub &copy; <?= date('Y') ?> </p>
</footer>

<script src="js/main.js"></script>
</body>
</html>
