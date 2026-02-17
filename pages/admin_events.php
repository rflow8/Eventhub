<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireAdmin();

// Handle DELETE
if (isset($_GET['delete'])) {
    $del_id = (int)$_GET['delete'];
    $conn->query("DELETE FROM events WHERE id = $del_id");
    redirect('admin_events.php', 'Event deleted successfully.', 'success');
}

// Handle ADD / EDIT
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $edit_id     = (int)($_POST['edit_id'] ?? 0);
    $title       = sanitize($_POST['title'] ?? '');
    $description = sanitize($_POST['description'] ?? '');
    $category    = sanitize($_POST['category'] ?? '');
    $event_date  = sanitize($_POST['event_date'] ?? '');
    $event_time  = sanitize($_POST['event_time'] ?? '');
    $location    = sanitize($_POST['location'] ?? '');
    $capacity    = (int)($_POST['capacity'] ?? 100);
    $price       = (float)($_POST['price'] ?? 0);
    $status      = sanitize($_POST['status'] ?? 'upcoming');

    // Image upload
    $image = '';
    if (!empty($_FILES['image']['name'])) {
        $allowed = ['jpg','jpeg','png','gif','webp'];
        $ext     = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed) && $_FILES['image']['size'] < 5*1024*1024) {
            $image = uniqid('ev_') . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], '../uploads/' . $image);
        }
    }

    if ($edit_id) {
        $img_sql = $image ? ", image='$image'" : "";
        $stmt = $conn->prepare("UPDATE events SET title=?, description=?, category=?, event_date=?, event_time=?, location=?, capacity=?, price=?, status=?$img_sql WHERE id=?");
        $stmt->bind_param("ssssssiisi", $title, $description, $category, $event_date, $event_time, $location, $capacity, $price, $status, $edit_id);
        $stmt->execute();
        redirect('admin_events.php', 'Event updated successfully!');
    } else {
        $stmt = $conn->prepare("INSERT INTO events (title, description, category, event_date, event_time, location, capacity, price, status, image, created_by) VALUES (?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param("ssssssiissi", $title, $description, $category, $event_date, $event_time, $location, $capacity, $price, $status, $image, $_SESSION['user_id']);
        $stmt->execute();
        redirect('admin_events.php', 'Event created successfully! ');
    }
}

// Fetch event for editing
$edit_event = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_event = $conn->query("SELECT * FROM events WHERE id=$edit_id")->fetch_assoc();
}

// All events
$events = $conn->query("
    SELECT e.*, (SELECT COUNT(*) FROM registrations r WHERE r.event_id=e.id AND r.status='confirmed') AS registered
    FROM events e ORDER BY e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events  EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="admin_events.php" class="active">Events</a></li>
        <li><a href="admin_users.php">Users</a></li>
        <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="container" style="padding:2rem 1.5rem;">
    <?php flashMessage(); ?>

    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:2rem;flex-wrap:wrap;gap:1rem;">
        <div>
            <h1 style="font-size:1.8rem;font-weight:800;">Manage Events</h1>
            <p style="color:var(--gray);">Create, edit and delete events</p>
        </div>
        <button class="btn btn-primary" data-modal="eventModal"> Add New Event</button>
    </div>

    <!-- EVENTS TABLE -->
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Title</th><th>Date</th><th>Category</th>
                    <th>Capacity</th><th>Registered</th><th>Price</th><th>Status</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($e = $events->fetch_assoc()): ?>
                <tr>
                    <td><?= $e['id'] ?></td>
                    <td><strong><?= htmlspecialchars($e['title']) ?></strong></td>
                    <td><?= date('M d, Y', strtotime($e['event_date'])) ?></td>
                    <td><?= htmlspecialchars($e['category']) ?></td>
                    <td><?= $e['capacity'] ?></td>
                    <td><?= $e['registered'] ?></td>
                    <td><?= $e['price'] > 0 ? '$'.number_format($e['price'],2) : 'Free' ?></td>
                    <td><span class="badge badge-<?= $e['status'] ?>"><?= ucfirst($e['status']) ?></span></td>
                    <td style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <a href="?edit=<?= $e['id'] ?>" class="btn btn-outline btn-sm"> Edit</a>
                        <a href="?delete=<?= $e['id'] ?>" class="btn btn-danger btn-sm"
                           data-confirm="Delete '<?= htmlspecialchars($e['title']) ?>'? This cannot be undone."></a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD/EDIT MODAL -->
<div class="modal-overlay <?= ($edit_event || isset($_POST['title'])) ? 'active' : '' ?>" id="eventModal">
    <div class="modal" style="max-width:650px;">
        <div class="modal-header">
            <h3 class="modal-title"><?= $edit_event ? ' Edit Event' : ' Add New Event' ?></h3>
            <button class="modal-close" onclick="document.getElementById('eventModal').classList.remove('active')"></button>
        </div>

        <form method="POST" enctype="multipart/form-data" data-validate>
            <?php if ($edit_event): ?>
                <input type="hidden" name="edit_id" value="<?= $edit_event['id'] ?>">
            <?php endif; ?>

            <div class="grid-2">
                <div class="form-group">
                    <label>Event Title *</label>
                    <input type="text" name="title" class="form-control" required
                           value="<?= htmlspecialchars($edit_event['title'] ?? '') ?>"
                           placeholder="e.g. Tech Conference 2025">
                </div>
                <div class="form-group">
                    <label>Category *</label>
                    <select name="category" class="form-control" required>
                        <option value="">Select Category</option>
                        <?php foreach(['Technology','Business','Education','Entertainment','Sports','Health','Art','Other'] as $cat): ?>
                            <option value="<?= $cat ?>" <?= ($edit_event['category'] ?? '') === $cat ? 'selected' : '' ?>><?= $cat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="form-group">
                <label>Description *</label>
                <textarea name="description" class="form-control" rows="3" required
                          placeholder="Describe the event..."><?= htmlspecialchars($edit_event['description'] ?? '') ?></textarea>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Date *</label>
                    <input type="date" name="event_date" class="form-control" required
                           value="<?= $edit_event['event_date'] ?? '' ?>">
                </div>
                <div class="form-group">
                    <label>Time *</label>
                    <input type="time" name="event_time" class="form-control" required
                           value="<?= $edit_event['event_time'] ?? '' ?>">
                </div>
            </div>

            <div class="form-group">
                <label>Location *</label>
                <input type="text" name="location" class="form-control" required
                       value="<?= htmlspecialchars($edit_event['location'] ?? '') ?>"
                       placeholder="e.g. Convention Center, Hall A">
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Capacity</label>
                    <input type="number" name="capacity" class="form-control" min="1"
                           value="<?= $edit_event['capacity'] ?? 100 ?>">
                </div>
                <div class="form-group">
                    <label>Price ($) — 0 for Free</label>
                    <input type="number" name="price" class="form-control" min="0" step="0.01"
                           value="<?= $edit_event['price'] ?? 0 ?>">
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <?php foreach(['upcoming','ongoing','completed','cancelled'] as $s): ?>
                            <option value="<?= $s ?>" <?= ($edit_event['status'] ?? 'upcoming') === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Event Image</label>
                    <input type="file" id="eventImage" name="image" class="form-control" accept="image/*">
                </div>
            </div>

            <div style="display:flex;gap:1rem;justify-content:flex-end;margin-top:1rem;">
                <button type="button" class="btn btn-outline"
                        onclick="document.getElementById('eventModal').classList.remove('active')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <?= $edit_event ? ' Save Changes' : ' Create Event' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../js/main.js"></script>
<?php if ($edit_event): ?>
<script>document.getElementById('eventModal').classList.add('active');</script>
<?php endif; ?>
</body>
</html>
