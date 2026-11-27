<?php
require_once '../config/helpers.php';
if (!empty($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit();
}
$error = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $admin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($admin && verify_user_password($conn, $password, $admin['password'], 'admin', 'admin_id', $admin['admin_id'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']   = (int)$admin['admin_id'];
            $_SESSION['admin_name'] = $admin['admin_name'];
            set_flash('success', 'Signed in to Evento Admin Control Panel.');
            header("Location: dashboard.php");
            exit();
        } else {
            $error = 'Invalid admin email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="../index.php" class="auth-brand"><img src="../assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="../index.php" class="auth-back">&larr; Back to Home</a>
</header>
<main class="auth-main">
    <div class="auth-card admin-theme">
        <div class="auth-left">
            <span class="role-tag">System Administration</span>
            <h1>Evento Admin Control Panel</h1>
            <p>Approve or reject club event submissions, verify organizer accounts, and monitor university-wide ticketing &amp; payment reports.</p>
            <div class="demo-box">
                <strong>Demo Admin Account:</strong><br>
                Email: <strong>admin@uiu.ac.bd</strong><br>
                Password: <strong>password123</strong>
            </div>
        </div>
        <div class="auth-form-box">
            <h2>Admin Sign In</h2>
            <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'info'; ?>"><?php echo e($flash['message']); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field"><label>Admin Email</label><input type="email" name="email" placeholder="admin@uiu.ac.bd" required></div>
                <div class="field"><label>Password</label><input type="password" name="password" placeholder="Enter password" required></div>
                <button type="submit" class="btn-submit">Login as Admin</button>
            </form>
            <div class="divider-or">Switch Portal</div>
            <div class="portal-btns">
                <a href="../login.php" class="portal-btn">Student Login</a>
                <a href="../organizer/login.php" class="portal-btn">Organizer Portal</a>
            </div>
            <p class="auth-switch">Need another admin account? <a href="register.php">Register Admin</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento Admin Panel &copy; <?php echo date('Y'); ?> United International University</footer>
</body>
</html>
