<?php
require_once 'config/helpers.php';
$activePage = 'about';

$sent = false;
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $err = 'Invalid request token.';
    } else {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $msg = trim($_POST['message'] ?? '');
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $subject === '' || $msg === '') {
            $err = 'Please fill in all fields with a valid email address.';
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO contact_message (name, email, subject, message) VALUES (?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssss", $name, $email, $subject, $msg);
            if (mysqli_stmt_execute($stmt)) $sent = true;
            else $err = 'Could not send message right now.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us &amp; Support &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-title">About <span>Evento</span></h1>
                <p class="section-sub">The central campus event management platform built for United International University.</p>
            </div>
        </div>

        <div class="detail-sections">
            <div class="card-box">
                <h2>Our Mission</h2>
                <p style="margin-bottom:14px;color:#344054;">Evento connects UIU students, 12+ active clubs, and university administration in a single modern workflow. Students can discover workshops, hackathons, seminars, sports tournaments, and cultural nights, register online, and download QR-verified e-tickets instantly.</p>
                <p style="margin-bottom:20px;color:#344054;">Club organizers manage event submissions and attendee rosters from a dedicated Organizer Panel, while university administrators review pending events, verify club accounts, and monitor payment reports in real time.</p>

                <h2>Contact Support</h2>
                <?php if ($sent): ?>
                    <div style="padding:14px;background:#dcfce7;color:#166534;border-radius:10px;font-weight:600;margin-bottom:16px;">Thank you! Your message has been received by the Evento support team.</div>
                <?php elseif ($err): ?>
                    <div style="padding:14px;background:#fee2e2;color:#991b1b;border-radius:10px;font-weight:600;margin-bottom:16px;"><?php echo e($err); ?></div>
                <?php endif; ?>

                <form method="POST" action="about.php">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-field"><label>Your Name</label><input type="text" name="name" required></div>
                        <div class="form-field"><label>Email Address</label><input type="email" name="email" required></div>
                    </div>
                    <div class="form-field"><label>Subject</label><input type="text" name="subject" required></div>
                    <div class="form-field"><label>Message</label><textarea name="message" rows="4" required></textarea></div>
                    <button type="submit" class="btn-primary">Send Message</button>
                </form>
            </div>

            <div class="card-box">
                <h2>Campus Office</h2>
                <p style="font-size:14.5px;color:#344054;margin-bottom:10px;"><strong>United International University</strong><br>United City, Madani Avenue, Badda, Dhaka-1212, Bangladesh</p>
                <p style="font-size:14.5px;color:#344054;margin-bottom:10px;"><strong>Support Email:</strong><br>universityevent@uiu.ac.bd</p>
                <p style="font-size:14.5px;color:#344054;margin-bottom:20px;"><strong>Hotline:</strong><br>+880 1910-700990</p>
                <h2>Role Portals</h2>
                <div style="display:grid;gap:10px;">
                    <a href="login.php" class="btn-outline">Student Login</a>
                    <a href="organizer/login.php" class="btn-navy">Organizer Portal</a>
                    <a href="admin/login.php" class="btn-primary">Admin Panel</a>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
