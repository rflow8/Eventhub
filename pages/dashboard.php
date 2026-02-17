<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

$user_id = $_SESSION['user_id'];

// User stats
$my_regs     = $conn->query("SELECT COUNT(*) as c FROM registrations WHERE user_id=$user_id AND status='confirmed'")->fetch_assoc()['c'];
$upcoming    = $conn->query("SELECT COUNT(*) as c FROM registrations r JOIN events e ON r.event_id=e.id WHERE r.user_id=$user_id AND r.status='confirmed' AND e.event_date >= CURDATE()")->fetch_assoc()['c'];
$total_events_db = $conn->query("SELECT COUNT(*) as c FROM events")->fetch_assoc()['c'];

// Recent registrations
$recent = $conn->query("
    SELECT e.title, e.event_date, e.location, e.status, r.registered_at, e.id as event_id
    FROM registrations r
    JOIN events e ON r.event_id = e.id
    WHERE r.user_id = $user_id AND r.status = 'confirmed'
    ORDER BY r.registered_at DESC
    LIMIT 5
");

// Admin stats
if (isAdmin()) {
    $total_users_admin = $conn->query("SELECT COUNT(*) as c FROM users")->fetch_assoc()['c'];
    $total_regs_admin  = $conn->query("SELECT COUNT(*) as c FROM registrations")->fetch_assoc()['c'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard  EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<!-- NAVBAR -->
<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="../index.php">Home</a></li>
        <li><a href="events.php">Events</a></li>
        <li><a href="dashboard.php" class="active">Dashboard</a></li>
        <li><a href="my_registrations.php">My Events</a></li>
        <?php if (isAdmin()): ?>
            <li><a href="admin_events.php" style="color:var(--warning);"> Manage</a></li>
        <?php endif; ?>
        <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="dashboard-layout">
    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div style="padding:1.5rem;text-align:center;border-bottom:1px solid var(--border);">
            <div style="width:70px;height:70px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--secondary));display:flex;align-items:center;justify-content:center;font-size:1.8rem;margin:0 auto 0.5rem;">
                
            </div>
            <div style="font-weight:700;font-size:1rem;"><?= htmlspecialchars($_SESSION['user_name']) ?></div>
            <div style="font-size:0.8rem;color:var(--gray);margin-top:0.25rem;">
                <?= isAdmin() ? ' Administrator' : ' Member' ?>
            </div>
        </div>
        <ul class="sidebar-menu" style="margin-top:1rem;">
            <li><a href="dashboard.php" class="active"> Dashboard</a></li>
            <li><a href="events.php"> Browse Events</a></li>
            <li><a href="my_registrations.php"> My Registrations</a></li>
            <li><a href="profile.php"> Profile Settings</a></li>
            <?php if (isAdmin()): ?>
                <li style="border-top:1px solid var(--border);margin-top:0.5rem;padding-top:0.5rem;">
                    <a href="admin_events.php"> Manage Events</a></li>
                <li><a href="admin_users.php"> Manage Users</a></li>
            <?php endif; ?>
            <li style="border-top:1px solid var(--border);margin-top:0.5rem;padding-top:0.5rem;">
                <a href="logout.php" style="color:var(--danger) !important;"> Logout</a>
            </li>
        </ul>
    </aside>

    <!-- MAIN CONTENT -->
    <main class="main-content">
        <?php flashMessage(); ?>

        <h1 style="font-size:1.8rem;font-weight:800;margin-bottom:0.5rem;">
            Welcome back, <?= htmlspecialchars(explode(' ', $_SESSION['user_name'])[0]) ?>! 
        </h1>
        <p style="color:var(--gray);margin-bottom:2rem;">Here's your activity overview</p>

        <!-- STATS ROW -->
        <div class="<?= isAdmin() ? 'grid-4' : 'grid-3' ?>" style="margin-bottom:2rem;">
            <div class="stat-card">
                <div class="stat-number"><?= $my_regs ?></div>
                <div class="stat-label">Total Registrations</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $upcoming ?></div>
                <div class="stat-label">Upcoming Events</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $total_events_db ?></div>
                <div class="stat-label">Available Events</div>
            </div>
            <?php if (isAdmin()): ?>
            <div class="stat-card" style="border-left-color:var(--warning);">
                <div class="stat-number" style="color:var(--warning);"><?= $total_users_admin ?></div>
                <div class="stat-label">Total Users</div>
            </div>
            <?php endif; ?>
        </div>

        <!-- RECENT REGISTRATIONS TABLE -->
        <div class="card" style="margin-bottom:2rem;">
            <div class="card-body">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:1rem;">
                    <h2 style="font-size:1.2rem;font-weight:700;">Recent Registrations</h2>
                    <a href="my_registrations.php" class="btn btn-outline btn-sm">View All</a>
                </div>

                <?php if ($recent->num_rows === 0): ?>
                    <div style="text-align:center;padding:2rem;color:var(--gray);">
                        <p style="font-size:2rem;"></p>
                        <p>You haven't registered for any events yet.</p>
                        <a href="events.php" class="btn btn-primary" style="margin-top:1rem;">Browse Events</a>
                    </div>
                <?php else: ?>
                    <div class="table-wrapper">
                        <table>
                            <thead>
                                <tr>
                                    <th>Event</th>
                                    <th>Date</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($r = $recent->fetch_assoc()): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($r['title']) ?></strong></td>
                                    <td><?= date('M d, Y', strtotime($r['event_date'])) ?></td>
                                    <td><?= htmlspecialchars($r['location']) ?></td>
                                    <td><span class="badge badge-<?= $r['status'] ?>"><?= ucfirst($r['status']) ?></span></td>
                                    <td><a href="event_detail.php?id=<?= $r['event_id'] ?>" class="btn btn-outline btn-sm">View</a></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="card">
            <div class="card-body">
                <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:1rem;">Quick Actions</h2>
                <div style="display:flex;flex-wrap:wrap;gap:1rem;">
                    <a href="events.php" class="btn btn-primary"> Browse Events</a>
                    <a href="my_registrations.php" class="btn btn-secondary"> My Registrations</a>
                    <a href="profile.php" class="btn btn-outline"> Update Profile</a>
                    <?php if (isAdmin()): ?>
                        <a href="admin_events.php" class="btn btn-success"> Add New Event</a>
                        <a href="admin_users.php" class="btn btn-outline"> Manage Users</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="../js/main.js"></script>
</body>
</html>
