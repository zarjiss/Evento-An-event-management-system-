<?php
require_once 'config/helpers.php';
if (empty($_SESSION['reset_student_id'])) {
    header("Location: forgot_password.php");
    exit();
}
$sid = $_SESSION['reset_student_id'];
$demoOtp = $_SESSION['reset_demo_otp'] ?? '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $otp = trim($_POST['otp_code'] ?? '');
        $newPw = $_POST['new_password'] ?? '';
        $confPw = $_POST['confirm_password'] ?? '';

        if (strlen($newPw) < 6) {
            $error = 'New password must be at least 6 characters.';
        } elseif ($newPw !== $confPw) {
            $error = 'Passwords do not match.';
        } else {
            $stmt = mysqli_prepare($conn, "SELECT id FROM password_reset_otp WHERE student_id = ? AND otp_code = ? AND used = 0 AND expires_at >= NOW() ORDER BY id DESC LIMIT 1");
            mysqli_stmt_bind_param($stmt, "ss", $sid, $otp);
            mysqli_stmt_execute($stmt);
            $row = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

            if (!$row) {
                $error = 'Invalid or expired 6-digit OTP code.';
            } else {
                $hash = password_hash($newPw, PASSWORD_DEFAULT);
                $u1 = mysqli_prepare($conn, "UPDATE student SET password = ? WHERE student_id = ?");
                mysqli_stmt_bind_param($u1, "ss", $hash, $sid);
                mysqli_stmt_execute($u1);

                $u2 = mysqli_prepare($conn, "UPDATE password_reset_otp SET used = 1 WHERE id = ?");
                mysqli_stmt_bind_param($u2, "i", $row['id']);
                mysqli_stmt_execute($u2);

                unset($_SESSION['reset_student_id'], $_SESSION['reset_demo_otp']);
                set_flash('success', 'Password updated successfully! Please log in with your new password.');
                header("Location: login.php");
                exit();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify OTP &mdash; Evento</title>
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
            <span class="role-tag">OTP Verification</span>
            <h1>Verify Code &amp; Set New Password</h1>
            <p>Enter the 6-digit verification code valid for 10 minutes to finish resetting your account password.</p>
            <?php if ($demoOtp): ?>
            <div class="demo-box">
                <strong>Local XAMPP Demo Mode:</strong><br>
                Your generated OTP is: <strong style="font-size:20px;letter-spacing:3px;"><?php echo e($demoOtp); ?></strong>
            </div>
            <?php endif; ?>
        </div>
        <div class="auth-form-box">
            <h2>Enter OTP &amp; New Password</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="verify_otp.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field">
                    <label>6-Digit OTP Code</label>
                    <input type="text" name="otp_code" maxlength="6" placeholder="Enter 6-digit code" required style="letter-spacing:4px;font-weight:700;font-size:18px;">
                </div>
                <div class="field">
                    <label>New Password</label>
                    <input type="password" name="new_password" placeholder="Min 6 characters" required>
                </div>
                <div class="field">
                    <label>Confirm New Password</label>
                    <input type="password" name="confirm_password" placeholder="Repeat new password" required>
                </div>
                <button type="submit" class="btn-submit">Verify &amp; Reset Password</button>
            </form>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento &mdash; UIU Event Management System &copy; <?php echo date('Y'); ?></footer>
</body>
</html>
