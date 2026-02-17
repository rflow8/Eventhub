<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireAdmin();

// Handle role toggle
if (isset($_GET['toggle_role'])) {
    $uid = (int)$_GET['toggle_role'];
    if ($uid !== $_SESSION['user_id']) { // Can't change own role
        $u = $conn->query("SELECT role FROM users WHERE id=$uid")->fetch_assoc();
        $new_role = $u['role'] === 'admin' ? 'user' : 'admin';
        $conn->query("UPDATE users SET role='$new_role' WHERE id=$uid");
        redirect('admin_users.php', 'User role updated.');
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $uid = (int)$_GET['delete'];
    if ($uid !== $_SESSION['user_id']) {
        $conn->query("DELETE FROM users WHERE id=$uid");
        redirect('admin_users.php', 'User deleted.', 'success');
    } else {
        redirect('admin_users.php', 'You cannot delete your own account.', 'error');
    }
}

$users = $conn->query("
    SELECT u.*, COUNT(r.id) as reg_count
    FROM users u
    LEFT JOIN registrations r ON r.user_id = u.id AND r.status = 'confirmed'
    GROUP BY u.id
    ORDER BY u.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users  EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="admin_events.php">Events</a></li>
        <li><a href="admin_users.php" class="active">Users</a></li>
        <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="container" style="padding:2rem 1.5rem;">
    <?php flashMessage(); ?>

    <h1 style="font-size:1.8rem;font-weight:800;margin-bottom:0.5rem;"> Manage Users</h1>
    <p style="color:var(--gray);margin-bottom:2rem;">View and manage registered users</p>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>#</th><th>Name</th><th>Email</th><th>Role</th>
                    <th>Registrations</th><th>Joined</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
            <?php while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= $u['id'] ?></td>
                    <td>
                        <strong><?= htmlspecialchars($u['full_name']) ?></strong>
                        <?php if ($u['id'] === $_SESSION['user_id']): ?>
                            <span style="font-size:0.7rem;color:var(--primary);margin-left:0.3rem;">(you)</span>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($u['email']) ?></td>
                    <td>
                        <span class="badge" style="background:<?= $u['role']==='admin' ? '#fef3c7' : '#dbeafe' ?>;color:<?= $u['role']==='admin' ? '#92400e' : '#1d4ed8' ?>">
                            <?= ucfirst($u['role']) ?>
                        </span>
                    </td>
                    <td><?= $u['reg_count'] ?> events</td>
                    <td><?= date('M d, Y', strtotime($u['created_at'])) ?></td>
                    <td style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                        <?php if ($u['id'] !== $_SESSION['user_id']): ?>
                            <a href="?toggle_role=<?= $u['id'] ?>" class="btn btn-outline btn-sm"
                               data-confirm="Change role for <?= htmlspecialchars($u['full_name']) ?>?">
                                <?= $u['role'] === 'admin' ? ' Make User' : ' Make Admin' ?>
                            </a>
                            <a href="?delete=<?= $u['id'] ?>" class="btn btn-danger btn-sm"
                               data-confirm="Delete user '<?= htmlspecialchars($u['full_name']) ?>'? This will also delete all their registrations.">
                                
                            </a>
                        <?php else: ?>
                            <span style="color:var(--gray);font-size:0.8rem;">—</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="../js/main.js"></script>
</body>
</html>
