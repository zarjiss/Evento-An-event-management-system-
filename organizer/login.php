<?php
require_once '../config/helpers.php';
if (!empty($_SESSION['organizer_id'])) {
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
        $stmt = mysqli_prepare($conn, "SELECT * FROM organizer WHERE email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $org = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($org && verify_user_password($conn, $password, $org['password'], 'organizer', 'organizer_id', $org['organizer_id'])) {
            if ($org['status'] === 'Suspended') {
                $error = 'Your organizer account is suspended. Please contact the Evento Admin.';
            } elseif ($org['status'] === 'Pending') {
                $error = 'Your organizer account is awaiting Admin approval.';
            } else {
                session_regenerate_id(true);
                $_SESSION['organizer_id']      = (int)$org['organizer_id'];
                $_SESSION['organizer_name']    = $org['name'];
                $_SESSION['club_organization'] = $org['club_organization'];
                set_flash('success', 'Welcome to the Organizer Panel, ' . $org['name'] . '!');
                header("Location: dashboard.php");
                exit();
            }
        } else {
            $error = 'Invalid organizer email or password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Login &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="../index.php" class="auth-brand"><img src="../assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="../index.php" class="auth-back">&larr; Back to Home</a>
</header>
<main class="auth-main">
    <div class="auth-card organizer-theme">
        <div class="auth-left">
            <span class="role-tag">Organizer Portal</span>
            <h1>Manage Your Club Events</h1>
            <p>Submit new UIU events, upload posters, track approval status, and monitor real-time student registrations &amp; revenue.</p>
            <div class="demo-box">
                <strong>Demo Organizer Account:</strong><br>
                Email: <strong>computerclub@uiu.ac.bd</strong><br>
                Password: <strong>password123</strong>
            </div>
        </div>
        <div class="auth-form-box">
            <h2>Organizer Sign In</h2>
            <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'info'; ?>"><?php echo e($flash['message']); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field"><label>Official Club Email</label><input type="email" name="email" placeholder="computerclub@uiu.ac.bd" required></div>
                <div class="field"><label>Password</label><input type="password" name="password" placeholder="Enter password" required></div>
                <button type="submit" class="btn-submit">Sign In to Organizer Panel</button>
            </form>
            <div class="divider-or">Switch Portal</div>
            <div class="portal-btns">
                <a href="../login.php" class="portal-btn">Student Login</a>
                <a href="../admin/login.php" class="portal-btn">Admin Panel</a>
            </div>
            <p class="auth-switch">New UIU club representative? <a href="register.php">Register Organizer Account</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento Organizer Portal &copy; <?php echo date('Y'); ?> United International University</footer>
</body>
</html>
