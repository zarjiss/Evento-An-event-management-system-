<?php
require_once '../config/helpers.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $name = trim($_POST['admin_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $pw = $_POST['password'] ?? '';
        $cpw = $_POST['confirm_password'] ?? '';

        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid admin name and email.';
        } elseif (strlen($pw) < 6 || $pw !== $cpw) {
            $error = 'Passwords must match and be at least 6 characters.';
        } else {
            $chk = mysqli_prepare($conn, "SELECT admin_id FROM admin WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($chk, "s", $email);
            mysqli_stmt_execute($chk);
            if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) {
                $error = 'An admin with this email already exists.';
            } else {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $ins = mysqli_prepare($conn, "INSERT INTO admin (admin_name, email, phone_number, password) VALUES (?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, "ssss", $name, $email, $phone, $hash);
                if (mysqli_stmt_execute($ins)) {
                    set_flash('success', 'Admin account created! Please sign in.');
                    header("Location: login.php");
                    exit();
                } else {
                    $error = 'Could not register admin account.';
                }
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
    <title>Admin Registration &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="../index.php" class="auth-brand"><img src="../assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="login.php" class="auth-back">&larr; Admin Login</a>
</header>
<main class="auth-main">
    <div class="auth-card admin-theme">
        <div class="auth-left">
            <span class="role-tag">Admin Onboarding</span>
            <h1>Create Admin Account</h1>
            <p>Register an authorized university event administrator to manage clubs, approvals, and payment audits.</p>
        </div>
        <div class="auth-form-box">
            <h2>Register Admin</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field"><label>Admin Name</label><input type="text" name="admin_name" required></div>
                <div class="field"><label>Admin Email</label><input type="email" name="email" required></div>
                <div class="field"><label>Phone Number</label><input type="text" name="phone_number" required></div>
                <div class="field-row">
                    <div class="field"><label>Password</label><input type="password" name="password" required></div>
                    <div class="field"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
                </div>
                <button type="submit" class="btn-submit">Register Admin</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="login.php">Sign In</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento Admin Panel &copy; <?php echo date('Y'); ?> UIU</footer>
</body>
</html>
