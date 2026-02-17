<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];

$registrations = $conn->query("
    SELECT r.id as reg_id, r.registered_at, r.status as reg_status,
           e.id as event_id, e.title, e.event_date, e.event_time,
           e.location, e.category, e.price, e.status as event_status, e.capacity,
           (SELECT COUNT(*) FROM registrations r2 WHERE r2.event_id=e.id AND r2.status='confirmed') AS registered
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE r.user_id = $user_id
    ORDER BY e.event_date ASC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Registrations  EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="../index.php">Home</a></li>
        <li><a href="events.php">Events</a></li>
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="my_registrations.php" class="active">My Events</a></li>
        <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="container" style="padding:2rem 1.5rem;">
    <?php flashMessage(); ?>

    <h1 style="font-size:1.8rem;font-weight:800;margin-bottom:0.5rem;">My Registrations </h1>
    <p style="color:var(--gray);margin-bottom:2rem;">All events you've registered for</p>

    <?php if ($registrations->num_rows === 0): ?>
        <div class="card" style="text-align:center;padding:3rem;">
            <div style="font-size:4rem;"></div>
            <h2 style="margin:1rem 0;">No registrations yet</h2>
            <p style="color:var(--gray);margin-bottom:1.5rem;">You haven't registered for any events yet. Browse events to get started!</p>
            <a href="events.php" class="btn btn-primary">Browse Events</a>
        </div>
    <?php else: ?>
        <div class="grid-2">
        <?php while ($r = $registrations->fetch_assoc()): ?>
            <div class="card" style="opacity:<?= $r['reg_status'] === 'cancelled' ? '0.6' : '1' ?>;">
                <div class="card-body">
                    <div style="display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.8rem;">
                        <span class="badge badge-upcoming"><?= htmlspecialchars($r['category']) ?></span>
                        <span class="badge badge-<?= $r['event_status'] ?>"><?= ucfirst($r['event_status']) ?></span>
                        <?php if ($r['reg_status'] === 'cancelled'): ?>
                            <span class="badge" style="background:#fee2e2;color:#991b1b;">Cancelled</span>
                        <?php endif; ?>
                    </div>

                    <div class="card-title"><?= htmlspecialchars($r['title']) ?></div>

                    <div class="event-meta" style="margin:0.8rem 0;">
                        <span> <?= date('M d, Y', strtotime($r['event_date'])) ?></span>
                        <span> <?= date('g:i A', strtotime($r['event_time'])) ?></span>
                        <span> <?= htmlspecialchars($r['location']) ?></span>
                        <span> <?= $r['price'] > 0 ? '$'.number_format($r['price'],2) : 'Free' ?></span>
                    </div>

                    <p style="font-size:0.8rem;color:var(--gray);">
                        Registered on: <?= date('M d, Y g:i A', strtotime($r['registered_at'])) ?>
                    </p>

                    <div style="display:flex;gap:0.5rem;margin-top:1rem;flex-wrap:wrap;">
                        <a href="event_detail.php?id=<?= $r['event_id'] ?>" class="btn btn-outline btn-sm">View Event</a>
                        <?php if ($r['reg_status'] === 'confirmed' && $r['event_date'] >= date('Y-m-d')): ?>
                            <form method="POST" action="event_detail.php?id=<?= $r['event_id'] ?>" style="display:inline;">
                                <input type="hidden" name="action" value="cancel">
                                <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm="Cancel registration for this event?">Cancel</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>
        </div>
    <?php endif; ?>
</div>

<footer>
    <p> EventHub &copy; <?= date('Y') ?> </p>
</footer>

<script src="../js/main.js"></script>
</body>
</html>
