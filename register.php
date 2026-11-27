<?php
require_once 'config/helpers.php';
if (!empty($_SESSION['student_id'])) {
    header("Location: index.php");
    exit();
}
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $studentId = trim($_POST['student_id'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $dept = trim($_POST['dept'] ?? 'CSE');
        $password = $_POST['password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || $studentId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter valid name, Student ID, and email.';
        } elseif (strlen($password) < 6) {
            $error = 'Password must be at least 6 characters long.';
        } elseif ($password !== $confirm) {
            $error = 'Password and Confirm Password do not match.';
        } else {
            $chk = mysqli_prepare($conn, "SELECT student_id FROM student WHERE student_id = ? OR email = ? LIMIT 1");
            mysqli_stmt_bind_param($chk, "ss", $studentId, $email);
            mysqli_stmt_execute($chk);
            if (mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0) {
                $error = 'An account with this Student ID or Email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = mysqli_prepare($conn, "INSERT INTO student (student_id, full_name, dept, email, password) VALUES (?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($ins, "sssss", $studentId, $fullName, $dept, $email, $hash);
                if (mysqli_stmt_execute($ins)) {
                    set_flash('success', 'Registration successful! Please log in with your Student ID.');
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
    <title>Student Sign Up &mdash; Evento</title>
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
            <span class="role-tag">Student Registration</span>
            <h1>Join UIU's Event Hub</h1>
            <p>Create your student account once to register for hackathons, technical workshops, sports cups, and concerts across campus.</p>
        </div>

        <div class="auth-form-box">
            <h2>Create Student Account</h2>
            <?php if ($error): ?><div class="alert alert-error"><?php echo e($error); ?></div><?php endif; ?>

            <form method="POST" action="register.php">
                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                <div class="field"><label>Full Name</label><input type="text" name="full_name" placeholder="Enter your full name" required></div>
                <div class="field-row">
                    <div class="field"><label>Student ID</label><input type="text" name="student_id" placeholder="e.g., 0112310082" required></div>
                    <div class="field">
                        <label>Department</label>
                        <select name="dept">
                            <option value="CSE">CSE</option>
                            <option value="EEE">EEE</option>
                            <option value="BBA">BBA</option>
                            <option value="Civil Engineering">Civil Engineering</option>
                            <option value="Economics">Economics</option>
                            <option value="Data Science">Data Science</option>
                            <option value="English">English</option>
                            <option value="EDS">EDS</option>
                        </select>
                    </div>
                </div>
                <div class="field"><label>University Email</label><input type="email" name="email" placeholder="you@bscse.uiu.ac.bd" required></div>
                <div class="field-row">
                    <div class="field"><label>Password</label><input type="password" name="password" placeholder="Min 6 characters" required></div>
                    <div class="field"><label>Confirm Password</label><input type="password" name="confirm_password" placeholder="Repeat password" required></div>
                </div>
                <button type="submit" class="btn-submit">Register Account</button>
            </form>
            <p class="auth-switch">Already have an account? <a href="login.php">Sign In Here</a></p>
        </div>
    </div>
</main>
<footer class="auth-footer">Evento &mdash; United International University Event Management System &copy; <?php echo date('Y'); ?></footer>
</body>
</html>
