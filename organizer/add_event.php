<?php
require_once '../config/helpers.php';
require_organizer();
$orgPage = 'add';
$orgId = (int)$_SESSION['organizer_id'];

$categories = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM category ORDER BY category_name ASC"), MYSQLI_ASSOC);
$venues     = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM venue ORDER BY name ASC"), MYSQLI_ASSOC);
$clubs      = mysqli_fetch_all(mysqli_query($conn, "SELECT club_id, name FROM club ORDER BY name ASC"), MYSQLI_ASSOC);

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token.';
    } else {
        $eventName = trim($_POST['event_name'] ?? '');
        $catId     = (int)($_POST['category_id'] ?? 0) ?: null;
        $venueId   = (int)($_POST['venue_id'] ?? 0) ?: null;
        $clubId    = (int)($_POST['club_id'] ?? 0) ?: null;
        $eventType = ($_POST['event_type'] ?? '') === 'Member Only' ? 'Member Only' : 'Open For All';
        $eventDate = $_POST['event_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime   = $_POST['end_time'] ?? '';
        $deadline  = !empty($_POST['registration_deadline']) ? $_POST['registration_deadline'] : $eventDate;
        $location  = trim($_POST['location'] ?? '');
        $price     = max(0, (float)($_POST['ticket_price'] ?? 0));
        $maxSeats  = max(10, (int)($_POST['max_participants'] ?? 200));
        $desc      = trim($_POST['description'] ?? '');
        $reqs      = trim($_POST['requirements'] ?? '');

        if ($eventName === '' || $eventDate === '' || $startTime === '' || $endTime === '' || $location === '' || $desc === '') {
            $error = 'Please fill in all required event details.';
        } else {
            $bannerPath = upload_event_image($_FILES['event_image'] ?? []);
            if ($bannerPath === null) $bannerPath = 'assets/img/events/hackday.jpg';

            $stmt = mysqli_prepare($conn, "
                INSERT INTO event (
                    organizer_id, club_id, category_id, venue_id, event_name, event_type,
                    event_date, start_time, end_time, registration_deadline,
                    location, description, requirements, ticket_price, max_participants, event_image, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending')
            ");
            mysqli_stmt_bind_param(
                $stmt, "iiiisssssssssdis",
                $orgId, $clubId, $catId, $venueId, $eventName, $eventType,
                $eventDate, $startTime, $endTime, $deadline,
                $location, $desc, $reqs, $price, $maxSeats, $bannerPath
            );
            if (mysqli_stmt_execute($stmt)) {
                set_flash('success', 'Event submitted successfully! It will go live once approved by the Admin.');
                header("Location: manage_events.php");
                exit();
            } else {
                $error = 'Failed to save event: ' . mysqli_error($conn);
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
    <title>Add New Event &mdash; Organizer Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div>
        <h1>Add New Event</h1>
        <p>Submit event information and poster banner for Admin approval.</p>
    </div>
    <a href="manage_events.php" class="btn-secondary">&larr; Back to My Events</a>
</div>

<div class="panel-card">
    <?php if ($error): ?><div class="flash-bar error"><?php echo e($error); ?></div><?php endif; ?>

    <form method="POST" action="add_event.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <div class="form-grid">
            <div class="dash-field form-full">
                <label>Event Title *</label>
                <input type="text" name="event_name" placeholder="e.g., UIU AI & ML Hackathon 2026" required>
            </div>

            <div class="dash-field">
                <label>Category *</label>
                <select name="category_id" required>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo (int)$c['category_id']; ?>"><?php echo e($c['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dash-field">
                <label>Associated UIU Club (Optional)</label>
                <select name="club_id">
                    <option value="">-- General / Authority --</option>
                    <?php foreach ($clubs as $cl): ?>
                        <option value="<?php echo (int)$cl['club_id']; ?>"><?php echo e($cl['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dash-field">
                <label>Event Date *</label>
                <input type="date" name="event_date" required>
            </div>

            <div class="dash-field">
                <label>Registration Deadline</label>
                <input type="date" name="registration_deadline">
            </div>

            <div class="dash-field">
                <label>Start Time *</label>
                <input type="time" name="start_time" required>
            </div>

            <div class="dash-field">
                <label>End Time *</label>
                <input type="time" name="end_time" required>
            </div>

            <div class="dash-field">
                <label>Campus Venue *</label>
                <select name="venue_id" required>
                    <?php foreach ($venues as $v): ?>
                        <option value="<?php echo (int)$v['venue_id']; ?>"><?php echo e($v['name']); ?> (Cap: <?php echo (int)$v['capacity']; ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="dash-field">
                <label>Specific Room / Location *</label>
                <input type="text" name="location" placeholder="e.g., UIU Multipurpose Hall / Room 126" required>
            </div>

            <div class="dash-field">
                <label>Ticket Fee (BDT, 0 for Free)</label>
                <input type="number" name="ticket_price" min="0" step="0.01" value="0">
            </div>

            <div class="dash-field">
                <label>Maximum Participants</label>
                <input type="number" name="max_participants" min="10" value="250">
            </div>

            <div class="dash-field">
                <label>Event Access Type</label>
                <select name="event_type">
                    <option value="Open For All">Open For All</option>
                    <option value="Member Only">Member Only</option>
                </select>
            </div>

            <div class="dash-field">
                <label>Event Banner Image (JPG/PNG/WEBP, Max 5MB)</label>
                <input type="file" name="event_image" id="eventImageInput" accept="image/*">
                <div class="preview-box"><img id="bannerPreview" src="" alt="Preview" style="display:none;width:100%;"></div>
            </div>

            <div class="dash-field form-full">
                <label>About Event / Full Description *</label>
                <textarea name="description" placeholder="Describe agenda, speakers, prizes, and highlights..." required></textarea>
            </div>

            <div class="dash-field form-full">
                <label>Participant Requirements (Optional)</label>
                <textarea name="requirements" placeholder="e.g., Bring laptop, UIU Student ID card, team size..." style="min-height:80px;"></textarea>
            </div>
        </div>

        <div style="margin-top:22px;">
            <button type="submit" class="btn-brand">Submit Event for Approval</button>
        </div>
    </form>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
