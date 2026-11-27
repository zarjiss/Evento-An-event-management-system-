<?php
require_once 'config/helpers.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $ident = trim($_POST['identifier'] ?? '');
        $stmt = mysqli_prepare($conn, "SELECT student_id, email FROM student WHERE student_id = ? OR email = ? LIMIT 1");
        mysqli_stmt_bind_param($stmt, "ss", $ident, $ident);
        mysqli_stmt_execute($stmt);
        $student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

        if (!$student) {
            $error = 'No student account found with that Student ID or Email.';
        } else {
            $otp = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $expires = date('Y-m-d H:i:s', time() + 600);
            $ins = mysqli_prepare($conn, "INSERT INTO password_reset_otp (student_id, email, otp_code, expires_at) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($ins, "ssss", $student['student_id'], $student['email'], $otp, $expires);
            mysqli_stmt_execute($ins);

            $_SESSION['reset_student_id'] = $student['student_id'];
            $_SESSION['reset_demo_otp']   = $otp; // Shown in local XAMPP dev mode
            header("Location: verify_otp.php");
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset Password &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="index.php" class="auth-brand"><img src="assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="login.php" class="auth-back">&larr; Back to Login</a>
</header>
<main class="auth-main">
    <div class="auth-card">
        <div class="auth-left">
            <span class="role-tag">Password Recovery</span>
            <h1>Forgot Your Password?</h1>
            <p>Enter your UIU Student ID or registered university email and we will generate a 6-digit verification OTP to reset your password safely.</p>
        </div>
        <div class="auth-form-box">
            <h2>Request Reset Code</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="forgot_password.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field">
                    <label>Student ID or Registered Email</label>
                    <input type="text" name="identifier" placeholder="e.g., 0112310082 or zarjis@bscse.uiu.ac.bd" required>
                </div>
                <button type="submit" class="btn-submit">Generate 6-Digit OTP</button>
            </form>
            <p class="auth-switch"><a href="login.php">&larr; Return to Login</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento &mdash; UIU Event Management System &copy; <?php echo date('Y'); ?></footer>
</body>
</html>
