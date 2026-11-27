<?php
require_once 'config/helpers.php';
if (!empty($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}

$next = $_GET['next'] ?? $_POST['next'] ?? 'index.php';
if (str_starts_with($next, 'http://') || str_starts_with($next, 'https://') || str_starts_with($next, '//')) {
    $next = 'index.php';
}
$error = '';
$flash = get_flash();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $identifier = trim($_POST['student_id'] ?? '');
        $password   = $_POST['password'] ?? '';

        $stmt = mysqli_prepare($conn, "SELECT * FROM student WHERE student_id = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $identifier, $identifier);
        mysqli_stmt_execute($stmt);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if ($student && verify_user_password($conn, $password, $student['password'], 'student', 'student_id', $student['student_id'])) {
            session_regenerate_id(true);
            $_SESSION['student_id']   = $student['student_id'];
            $_SESSION['student_name'] = $student['full_name'];
            $_SESSION['student_email']= $student['email'];
            set_flash('success', 'Welcome back, ' . $student['full_name'] . '!');
            header("Location: $next");
            exit();
        } else {
            $error = 'Invalid Student ID / Email or Password.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="index.php" class="auth-brand"><img src="assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="index.php" class="auth-back">&larr; Back to Home</a>
</header>

<main class="auth-main">
    <div class="auth-card">
        <div class="auth-left">
            <span class="role-tag">Student Portal</span>
            <h1>Login to Your Evento Account</h1>
            <p>Discover UIU hackathons, seminars, concerts, and club recruitments — register in seconds and access your QR e-tickets anytime.</p>
            <div class="demo-box">
                <strong>Demo Student Account:</strong><br>
                Student ID: <strong>0112310082</strong><br>
                Password: <strong>password123</strong>
            </div>
        </div>

        <div class="auth-form-box">
            <h2>Student Sign In</h2>
            <?php if ($flash): ?><div class="alert alert-<?php echo $flash['type'] === 'success' ? 'success' : 'info'; ?>"><?php echo e($flash['message']); ?></div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

            <form method="POST" action="login.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <input type="hidden" name="next" value="<?php echo e($next); ?>">

                <div class="field">
                    <label for="sid">Student ID or UIU Email</label>
                    <input type="text" id="sid" name="student_id" placeholder="e.g., 0112310082" required>
                </div>
                <div class="field">
                    <label for="pw">Password</label>
                    <input type="password" id="pw" name="password" placeholder="Enter your password" required>
                </div>
                <div class="form-extra">
                    <a href="forgot_password.php">Forgot Password?</a>
                </div>
                <button type="submit" class="btn-submit">Login Account</button>
            </form>

            <div class="divider-or">Or Switch Portal</div>
            <div class="portal-btns">
                <a href="organizer/login.php" class="portal-btn">Organizer Portal</a>
                <a href="admin/login.php" class="portal-btn">Admin Panel</a>
            </div>
            <p class="auth-switch">Don't have an account? <a href="register.php">Create Student Account</a></p>
        </div>
    </div>
</main>

<footer class="auth-footer">Evento &mdash; United International University Event Management System &copy; <?php echo date('Y'); ?></footer>
</body>
</html>
