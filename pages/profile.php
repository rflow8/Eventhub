<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';
requireLogin();

$user = $conn->query("SELECT * FROM users WHERE id = {$_SESSION['user_id']}")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profile'])) {
        $name  = sanitize($_POST['full_name'] ?? '');
        $email = sanitize($_POST['email'] ?? '');

        if (empty($name) || empty($email)) {
            $error = 'Name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address.';
        } else {
            // Check email not taken by another user
            $check = $conn->prepare("SELECT id FROM users WHERE email=? AND id!=?");
            $check->bind_param("si", $email, $_SESSION['user_id']);
            $check->execute();
            if ($check->get_result()->num_rows > 0) {
                $error = 'Email is already in use.';
            } else {
                $stmt = $conn->prepare("UPDATE users SET full_name=?, email=? WHERE id=?");
                $stmt->bind_param("ssi", $name, $email, $_SESSION['user_id']);
                $stmt->execute();
                $_SESSION['user_name'] = $name;
                redirect('profile.php', 'Profile updated successfully!');
            }
        }
    }

    if (isset($_POST['update_password'])) {
        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if (!password_verify($current, $user['password'])) {
            $pw_error = 'Current password is incorrect.';
        } elseif (strlen($new) < 6) {
            $pw_error = 'New password must be at least 6 characters.';
        } elseif ($new !== $confirm) {
            $pw_error = 'New passwords do not match.';
        } else {
            $hashed = password_hash($new, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE users SET password=? WHERE id=?");
            $stmt->bind_param("si", $hashed, $_SESSION['user_id']);
            $stmt->execute();
            redirect('profile.php', 'Password changed successfully!');
        }
    }

    if (isset($_POST['update_preferences'])) {
        $theme    = in_array($_POST['theme'], ['light','dark']) ? $_POST['theme'] : 'light';
        $language = sanitize($_POST['language'] ?? 'en');
        $stmt = $conn->prepare("UPDATE users SET theme=?, language=? WHERE id=?");
        $stmt->bind_param("ssi", $theme, $language, $_SESSION['user_id']);
        $stmt->execute();
        setcookie('theme', $theme, time() + 30*86400, '/');
        redirect('profile.php', 'Preferences saved!');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile – EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>

<nav class="navbar">
    <a href="../index.php" class="logo"> EventHub</a>
    <ul class="nav-links">
        <li><a href="dashboard.php">Dashboard</a></li>
        <li><a href="events.php">Events</a></li>
        <li><a href="profile.php" class="active">Profile</a></li>
        <li><a href="logout.php" class="btn btn-outline btn-sm">Logout</a></li>
        <li><button id="themeToggle" onclick="toggleTheme()" class="btn btn-outline btn-sm">🌙 Dark</button></li>
    </ul>
    <div class="hamburger"><span></span><span></span><span></span></div>
</nav>

<div class="container" style="padding:2rem 1.5rem;max-width:800px;">
    <?php flashMessage(); ?>

    <h1 style="font-size:1.8rem;font-weight:800;margin-bottom:2rem;"> Profile Settings</h1>

    <!-- UPDATE PROFILE -->
    <div class="card" style="margin-bottom:2rem;">
        <div class="card-body">
            <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:1.5rem;">Personal Information</h2>
            <?php if (!empty($error)): ?>
                <div class="flash-msg" style="background:#ef4444;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <form method="POST" data-validate>
                <div class="grid-2">
                    <div class="form-group">
                        <label>Full Name *</label>
                        <input type="text" name="full_name" class="form-control" required
                               value="<?= htmlspecialchars($user['full_name']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Email Address *</label>
                        <input type="email" name="email" class="form-control" required
                               value="<?= htmlspecialchars($user['email']) ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Account Role</label>
                    <input type="text" class="form-control" value="<?= ucfirst($user['role']) ?>" disabled
                           style="background:var(--light-gray);cursor:not-allowed;">
                </div>
                <div class="form-group">
                    <label>Member Since</label>
                    <input type="text" class="form-control" value="<?= date('F d, Y', strtotime($user['created_at'])) ?>" disabled
                           style="background:var(--light-gray);cursor:not-allowed;">
                </div>
                <button type="submit" name="update_profile" class="btn btn-primary"> Save Changes</button>
            </form>
        </div>
    </div>

    <!-- CHANGE PASSWORD -->
    <div class="card" style="margin-bottom:2rem;">
        <div class="card-body">
            <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:1.5rem;">Change Password</h2>
            <?php if (!empty($pw_error)): ?>
                <div class="flash-msg" style="background:#ef4444;"><?= htmlspecialchars($pw_error) ?></div>
            <?php endif; ?>
            <form method="POST" data-validate>
                <div class="form-group">
                    <label>Current Password *</label>
                    <input type="password" name="current_password" class="form-control" required placeholder="Enter current password">
                </div>
                <div class="grid-2">
                    <div class="form-group">
                        <label>New Password *</label>
                        <input type="password" name="new_password" class="form-control" required placeholder="Min. 6 characters">
                    </div>
                    <div class="form-group">
                        <label>Confirm New Password *</label>
                        <input type="password" name="confirm_password" class="form-control" required placeholder="Repeat new password">
                    </div>
                </div>
                <button type="submit" name="update_password" class="btn btn-primary"> Change Password</button>
            </form>
        </div>
    </div>

    <!-- PREFERENCES (Cookies & Personalization) -->
    <div class="card">
        <div class="card-body">
            <h2 style="font-size:1.2rem;font-weight:700;margin-bottom:0.5rem;"> Preferences</h2>
            <p style="color:var(--gray);font-size:0.875rem;margin-bottom:1.5rem;">
                Your preferences are stored using cookies and saved to your account for a personalized experience.
            </p>
            <form method="POST">
                <div class="grid-2">
                    <div class="form-group">
                        <label>Theme</label>
                        <select name="theme" class="form-control" onchange="applyTheme(this.value)">
                            <option value="light" <?= $user['theme']==='light' ? 'selected' : '' ?>> Light</option>
                            <option value="dark"  <?= $user['theme']==='dark'  ? 'selected' : '' ?>> Dark</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Language</label>
                        <select name="language" class="form-control">
                            <option value="en" <?= $user['language']==='en' ? 'selected' : '' ?>> English</option>
                            <option value="fr" <?= $user['language']==='fr' ? 'selected' : '' ?>> French</option>
                            <option value="es" <?= $user['language']==='es' ? 'selected' : '' ?>> Spanish</option>
                            <option value="sw" <?= $user['language']==='sw' ? 'selected' : '' ?>> Swahili</option>
                        </select>
                    </div>
                </div>
                <button type="submit" name="update_preferences" class="btn btn-primary"> Save Preferences</button>
            </form>
        </div>
    </div>
</div>

<footer>
    <p> EventHub &copy; <?= date('Y') ?> </p>
</footer>

<script src="../js/main.js"></script>
</body>
</html>
