<?php
require_once '../config/helpers.php';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $club = trim($_POST['club_organization'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone_number'] ?? '');
        $pw = $_POST['password'] ?? '';
        $cpw = $_POST['confirm_password'] ?? '';

        if ($name === '' || $club === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please fill in all required fields with a valid email.';
        } elseif (strlen($pw) < 6) {
            $error = 'Password must be at least 6 characters.';
        } elseif ($pw !== $cpw) {
            $error = 'Passwords do not match.';
        } else {
            $chk = mysqli_prepare($conn, "SELECT organizer_id FROM organizer WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($chk, "s", $email);
            mysqli_stmt_execute($chk);
            if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) {
                $error = 'An organizer account with this email already exists.';
            } else {
                $hash = password_hash($pw, PASSWORD_DEFAULT);
                $ins = mysqli_prepare($conn, "INSERT INTO organizer (name, club_organization, email, phone_number, password, status) VALUES (?, ?, ?, ?, ?, 'Pending')");
                mysqli_stmt_bind_param($ins, "sssss", $name, $club, $email, $phone, $hash);
                if (mysqli_stmt_execute($ins)) {
                    set_flash('success', 'Organizer account created! An Admin will approve your account shortly.');
                    header("Location: login.php");
                    exit();
                } else {
                    $error = 'Registration failed. Please try again.';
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
    <title>Organizer Registration &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
<header class="auth-header">
    <a href="../index.php" class="auth-brand"><img src="../assets/img/logo/evento_logo.png" alt="Evento"></a>
    <a href="login.php" class="auth-back">&larr; Organizer Login</a>
</header>
<main class="auth-main">
    <div class="auth-card organizer-theme">
        <div class="auth-left">
            <span class="role-tag">Club Registration</span>
            <h1>Become a Verified UIU Organizer</h1>
            <p>Register your club or departmental committee to create events, sell tickets, and view real-time participant lists.</p>
        </div>
        <div class="auth-form-box">
            <h2>Register Organizer Account</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>
            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field"><label>Coordinator Name</label><input type="text" name="name" required></div>
                <div class="field"><label>Club / Organization Name</label><input type="text" name="club_organization" placeholder="e.g., UIU Computer Club" required></div>
                <div class="field-row">
                    <div class="field"><label>Official Email</label><input type="email" name="email" required></div>
                    <div class="field"><label>Phone Number</label><input type="text" name="phone_number" required></div>
                </div>
                <div class="field-row">
                    <div class="field"><label>Password</label><input type="password" name="password" required></div>
                    <div class="field"><label>Confirm Password</label><input type="password" name="confirm_password" required></div>
                </div>
                <button type="submit" class="btn-submit">Submit Registration</button>
            </form>
            <p class="auth-switch">Already registered? <a href="login.php">Sign In</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento Organizer Portal &copy; <?php echo date('Y'); ?> UIU</footer>
</body>
</html>
