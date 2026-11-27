<?php
require_once 'config/helpers.php';
$activePage = 'host';
if (!empty($_SESSION['organizer_id'])) {
    header("Location: organizer/add_event.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>List Your Event &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<main class="section">
    <div class="container" style="max-width:860px;">
        <div class="card-box" style="text-align:center;padding:48px 32px;">
            <span class="badge badge-orange">For UIU Clubs &amp; Departments</span>
            <h1 style="font-size:34px;color:#1d2940;margin:14px 0 12px;">Host Your Next Campus Event on Evento</h1>
            <p style="color:#475467;font-size:16px;max-width:620px;margin:0 auto 28px;">
                Publish event posters, collect free or paid student registrations, track seat capacity, and download attendance rosters &mdash; all through the Organizer Portal.
            </p>
            <div style="display:flex;justify-content:center;gap:14px;flex-wrap:wrap;">
                <a href="organizer/login.php" class="btn-primary">Log In as Organizer</a>
                <a href="organizer/register.php" class="btn-outline">Register New Club Account</a>
            </div>
            <div class="stats-strip" style="margin-top:36px;grid-template-columns:repeat(3,1fr);">
                <div class="stat-pill"><strong>1. Submit</strong><span>Create event &amp; upload banner</span></div>
                <div class="stat-pill"><strong>2. Approval</strong><span>Fast Admin verification</span></div>
                <div class="stat-pill"><strong>3. Go Live</strong><span>Students register &amp; get QR tickets</span></div>
            </div>
        </div>
    </div>
</main>
<?php include 'includes/footer.php'; ?>
</body>
</html>
