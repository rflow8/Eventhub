<?php
require_once '../includes/auth.php';
require_once '../includes/db.php';

if (isLoggedIn()) redirect('dashboard.php');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['role']      = $user['role'];

            // Apply saved theme from DB
            setcookie('theme', $user['theme'], time() + 30*86400, '/');

            redirect('dashboard.php', 'Welcome back, ' . $user['full_name'] . '!');
        } else {
            $error = 'Invalid email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login – EventHub</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<div class="auth-page">
    <div class="auth-box">
        <h2>Welcome Back </h2>
        <p>Login to your EventHub account</p>

        <?php if ($error): ?>
            <div class="flash-msg" style="background:#ef4444;"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" data-validate>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control"
                       placeholder="you@example.com" required
                       value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control"
                       placeholder="Enter your password" required>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;padding:0.8rem;font-size:1rem;">
                Login
            </button>
        </form>

        <div class="divider">or</div>
        <p style="text-align:center;color:var(--gray);font-size:0.9rem;">
            Don't have an account?
            <a href="register.php" style="color:var(--primary);font-weight:600;">Register here</a>
        </p>
        <p style="text-align:center;margin-top:0.5rem;">
            <a href="../index.php" style="color:var(--gray);font-size:0.85rem;"> Back to Home</a>
        </p>

        <!-- Demo credentials hint -->
        <div style="margin-top:1.5rem;background:#f1f5f9;border-radius:8px;padding:1rem;font-size:0.8rem;color:var(--gray);">
            <strong>Demo Admin:</strong> admin@events.com / Admin@123
        </div>
    </div>
</div>
<script src="../js/main.js"></script>
</body>
</html>
