<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

$id = (int)($_GET['id'] ?? 0);
if (!$id) redirect('events.php', 'Event not found.', 'error');

$stmt = $conn->prepare("
    SELECT e.*, u.full_name as organizer,
    (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id AND r.status='confirmed') AS registered
    FROM events e
    LEFT JOIN users u ON e.created_by = u.id
    WHERE e.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$event = $stmt->get_result()->fetch_assoc();

if (!$event) redirect('events.php', 'Event not found.', 'error');

// Check if user is already registered
$already_registered = false;
if (isLoggedIn()) {
    $check = $conn->prepare("SELECT id FROM registrations WHERE user_id = ? AND event_id = ? AND status = 'confirmed'");
    $check->bind_param("ii", $_SESSION['user_id'], $id);
    $check->execute();
    $already_registered = $check->get_result()->num_rows > 0;
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    requireLogin();

    if ($_POST['action'] === 'register') {
        if ($already_registered) {
            redirect("event_detail.php?id=$id", 'You are already registered for this event.', 'warning');
        }
        if ($event['registered'] >= $event['capacity']) {
            redirect("event_detail.php?id=$id", 'Sorry, this event is fully booked.', 'error');
        }
        $reg = $conn->prepare("INSERT INTO registrations (user_id, event_id) VALUES (?, ?)");
        $reg->bind_param("ii", $_SESSION['user_id'], $id);
        $reg->execute() 
            ? redirect("event_detail.php?id=$id", 'Successfully registered! See you there ')
            : redirect("event_detail.php?id=$id", 'Registration failed. Try again.', 'error');
    }

    if ($_POST['action'] === 'cancel') {
        $cancel = $conn->prepare("UPDATE registrations SET status='cancelled' WHERE user_id=? AND event_id=?");
        $cancel->bind_param("ii", $_SESSION['user_id'], $id);
        $cancel->execute();
        redirect("event_detail.php?id=$id", 'Your registration has been cancelled.');
    }
}

$spots_left = $event['capacity'] - $event['registered'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= htmlspecialchars($event['title']) ?> - <?= htmlspecialchars(substr($event['description'],0,150)) ?>">
    <title><?= htmlspecialchars($event['title']) ?> – EventHub</title>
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

<div class="container" style="padding:2rem 1.5rem;">

    <?php flashMessage(); ?>

    <a href="events.php" style="color:var(--primary);text-decoration:none;font-size:0.9rem;">← Back to Events</a>

    <div class="grid-2" style="margin-top:1.5rem;gap:2rem;align-items:start;">

        <!-- EVENT DETAILS -->
        <div>
            <div style="border-radius:var(--radius);overflow:hidden;margin-bottom:1.5rem;height:300px;background:linear-gradient(135deg,#4f46e5,#06b6d4);display:flex;align-items:center;justify-content:center;font-size:5rem;">
                <?php if ($event['image'] && file_exists('../uploads/' . $event['image'])): ?>
                    <img src="../uploads/<?= htmlspecialchars($event['image']) ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                <?php else: ?>  <?php endif; ?>
            </div>

            <h1 style="font-size:2rem;font-weight:800;margin-bottom:1rem;"><?= htmlspecialchars($event['title']) ?></h1>

            <div style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-bottom:1.5rem;">
                <span class="badge badge-upcoming"><?= htmlspecialchars($event['category']) ?></span>
                <span class="badge badge-<?= $event['status'] ?>"><?= ucfirst($event['status']) ?></span>
                <span class="badge <?= $event['price'] > 0 ? 'badge-paid' : 'badge-free' ?>">
                    <?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free Entry' ?>
                </span>
            </div>

            <p style="color:var(--gray);line-height:1.8;margin-bottom:1.5rem;"><?= nl2br(htmlspecialchars($event['description'])) ?></p>

            <div style="background:var(--light-gray);border-radius:var(--radius);padding:1.5rem;">
                <h3 style="margin-bottom:1rem;font-size:1.1rem;">Event Details</h3>
                <div style="display:grid;gap:0.8rem;">
                    <div> <strong>Date:</strong> <?= date('l, F d, Y', strtotime($event['event_date'])) ?></div>
                    <div> <strong>Time:</strong> <?= date('g:i A', strtotime($event['event_time'])) ?></div>
                    <div> <strong>Location:</strong> <?= htmlspecialchars($event['location']) ?></div>
                    <div> <strong>Organizer:</strong> <?= htmlspecialchars($event['organizer'] ?? 'EventHub') ?></div>
                    <div> <strong>Capacity:</strong> <?= $event['capacity'] ?> attendees</div>
                    <div> <strong>Registered:</strong> <?= $event['registered'] ?> people</div>
                    <div> <strong>Spots Left:</strong>
                        <span style="color:<?= $spots_left > 10 ? 'var(--success)' : ($spots_left > 0 ? 'var(--warning)' : 'var(--danger)') ?>">
                            <?= $spots_left > 0 ? $spots_left . ' spots available' : 'Fully Booked' ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- REGISTRATION CARD -->
        <div>
            <div class="card" style="position:sticky;top:80px;">
                <div class="card-body">
                    <h3 style="font-size:1.3rem;font-weight:700;margin-bottom:0.5rem;">
                        <?= $event['price'] > 0 ? '$' . number_format($event['price'], 2) : 'Free Event' ?>
                    </h3>
                    <p style="color:var(--gray);margin-bottom:1.5rem;">
                        <?= $spots_left > 0 ? "$spots_left spots remaining" : "No spots available" ?>
                    </p>

                    <!-- Progress bar -->
                    <?php $pct = min(100, ($event['registered'] / max(1, $event['capacity'])) * 100); ?>
                    <div style="background:var(--border);border-radius:50px;height:8px;margin-bottom:1.5rem;">
                        <div style="width:<?= $pct ?>%;background:<?= $pct >= 90 ? 'var(--danger)' : 'var(--primary)' ?>;height:100%;border-radius:50px;transition:width 0.5s;"></div>
                    </div>
                    <p style="font-size:0.8rem;color:var(--gray);margin-bottom:1.5rem;text-align:center;">
                        <?= $event['registered'] ?> of <?= $event['capacity'] ?> spots filled (<?= round($pct) ?>%)
                    </p>

                    <?php if (!isLoggedIn()): ?>
                        <a href="login.php" class="btn btn-primary" style="width:100%;justify-content:center;padding:0.9rem;">
                            Login to Register
                        </a>
                        <p style="text-align:center;margin-top:0.8rem;font-size:0.85rem;color:var(--gray);">
                            <a href="register.php" style="color:var(--primary);">Create free account</a>
                        </p>

                    <?php elseif ($already_registered): ?>
                        <div style="background:#d1fae5;color:#065f46;border-radius:8px;padding:1rem;text-align:center;margin-bottom:1rem;">
                             You're registered for this event!
                        </div>
                        <form method="POST">
                            <input type="hidden" name="action" value="cancel">
                            <button type="submit" class="btn btn-danger" style="width:100%;justify-content:center;"
                                    data-confirm="Are you sure you want to cancel your registration?">
                                Cancel Registration
                            </button>
                        </form>

                    <?php elseif ($event['status'] === 'cancelled'): ?>
                        <div style="background:#fee2e2;color:#991b1b;border-radius:8px;padding:1rem;text-align:center;">
                             This event has been cancelled
                        </div>

                    <?php elseif ($spots_left <= 0): ?>
                        <div style="background:#fef3c7;color:#92400e;border-radius:8px;padding:1rem;text-align:center;">
                             This event is fully booked
                        </div>

                    <?php else: ?>
                        <form method="POST">
                            <input type="hidden" name="action" value="register">
                            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;padding:0.9rem;font-size:1rem;">
                                 Register Now
                            </button>
                        </form>
                    <?php endif; ?>

                    <div style="margin-top:1.5rem;padding-top:1rem;border-top:1px solid var(--border);">
                        <p style="font-size:0.85rem;color:var(--gray);text-align:center;">Share this event:</p>
                        <div style="display:flex;gap:0.5rem;justify-content:center;margin-top:0.5rem;">
                            <button onclick="navigator.clipboard.writeText(window.location.href);alert('Link copied!')"
                                    class="btn btn-outline btn-sm"> Copy Link</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer>
    <p> EventHub &copy; <?= date('Y') ?> </p>
</footer>

<script src="../js/main.js"></script>
</body>
</html>
