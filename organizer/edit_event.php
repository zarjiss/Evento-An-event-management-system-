<?php
require_once '../config/helpers.php';
require_organizer();
$orgPage = 'manage';
$orgId = (int)$_SESSION['organizer_id'];
$eventId = (int)($_GET['id'] ?? $_POST['event_id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT * FROM event WHERE event_id = ? AND organizer_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "ii", $eventId, $orgId);
mysqli_stmt_execute($stmt);
$ev = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$ev) {
    set_flash('error', 'Event not found or access denied.');
    header("Location: manage_events.php");
    exit();
}

$categories = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM category ORDER BY category_name ASC"), MYSQLI_ASSOC);
$venues     = mysqli_fetch_all(mysqli_query($conn, "SELECT * FROM venue ORDER BY name ASC"), MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $eventName = trim($_POST['event_name'] ?? $ev['event_name']);
    $catId     = (int)($_POST['category_id'] ?? $ev['category_id']) ?: null;
    $venueId   = (int)($_POST['venue_id'] ?? $ev['venue_id']) ?: null;
    $eventType = ($_POST['event_type'] ?? '') === 'Member Only' ? 'Member Only' : 'Open For All';
    $eventDate = $_POST['event_date'] ?? $ev['event_date'];
    $startTime = $_POST['start_time'] ?? $ev['start_time'];
    $endTime   = $_POST['end_time'] ?? $ev['end_time'];
    $deadline  = !empty($_POST['registration_deadline']) ? $_POST['registration_deadline'] : $eventDate;
    $location  = trim($_POST['location'] ?? $ev['location']);
    $price     = max(0, (float)($_POST['ticket_price'] ?? 0));
    $maxSeats  = max(10, (int)($_POST['max_participants'] ?? 200));
    $desc      = trim($_POST['description'] ?? '');
    $reqs      = trim($_POST['requirements'] ?? '');

    $newBanner = upload_event_image($_FILES['event_image'] ?? []);
    $bannerPath = $newBanner ?? $ev['event_image'];

    $up = mysqli_prepare($conn, "
        UPDATE event SET
            category_id=?, venue_id=?, event_name=?, event_type=?,
            event_date=?, start_time=?, end_time=?, registration_deadline=?,
            location=?, description=?, requirements=?, ticket_price=?, max_participants=?, event_image=?
        WHERE event_id=? AND organizer_id=?
    ");
    mysqli_stmt_bind_param(
        $up, "iisssssssssdisii",
        $catId, $venueId, $eventName, $eventType,
        $eventDate, $startTime, $endTime, $deadline,
        $location, $desc, $reqs, $price, $maxSeats, $bannerPath, $eventId, $orgId
    );
    mysqli_stmt_execute($up);
    set_flash('success', 'Event updated successfully!');
    header("Location: manage_events.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Event &mdash; Organizer Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Edit Event</h1><p>Update details for <strong><?php echo e($ev['event_name']); ?></strong></p></div>
    <a href="manage_events.php" class="btn-secondary">&larr; Back to Manage Events</a>
</div>

<div class="panel-card">
    <form method="POST" action="edit_event.php" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
        <input type="hidden" name="event_id" value="<?php echo $eventId; ?>">
        <div class="form-grid">
            <div class="dash-field form-full"><label>Event Title</label><input type="text" name="event_name" value="<?php echo e($ev['event_name']); ?>" required></div>
            <div class="dash-field">
                <label>Category</label>
                <select name="category_id">
                    <?php foreach ($categories as $c): ?>
                        <option value="<?php echo (int)$c['category_id']; ?>" <?php echo (int)$c['category_id'] === (int)$ev['category_id'] ? 'selected' : ''; ?>><?php echo e($c['category_name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="dash-field">
                <label>Venue</label>
                <select name="venue_id">
                    <?php foreach ($venues as $v): ?>
                        <option value="<?php echo (int)$v['venue_id']; ?>" <?php echo (int)$v['venue_id'] === (int)$ev['venue_id'] ? 'selected' : ''; ?>><?php echo e($v['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="dash-field"><label>Event Date</label><input type="date" name="event_date" value="<?php echo e($ev['event_date']); ?>" required></div>
            <div class="dash-field"><label>Registration Deadline</label><input type="date" name="registration_deadline" value="<?php echo e($ev['registration_deadline']); ?>"></div>
            <div class="dash-field"><label>Start Time</label><input type="time" name="start_time" value="<?php echo e(substr($ev['start_time'], 0, 5)); ?>" required></div>
            <div class="dash-field"><label>End Time</label><input type="time" name="end_time" value="<?php echo e(substr($ev['end_time'], 0, 5)); ?>" required></div>
            <div class="dash-field"><label>Location</label><input type="text" name="location" value="<?php echo e($ev['location']); ?>" required></div>
            <div class="dash-field"><label>Ticket Fee (BDT)</label><input type="number" name="ticket_price" step="0.01" min="0" value="<?php echo e($ev['ticket_price']); ?>"></div>
            <div class="dash-field"><label>Max Participants</label><input type="number" name="max_participants" min="10" value="<?php echo (int)$ev['max_participants']; ?>"></div>
            <div class="dash-field">
                <label>Event Type</label>
                <select name="event_type">
                    <option value="Open For All" <?php echo $ev['event_type'] === 'Open For All' ? 'selected' : ''; ?>>Open For All</option>
                    <option value="Member Only" <?php echo $ev['event_type'] === 'Member Only' ? 'selected' : ''; ?>>Member Only</option>
                </select>
            </div>
            <div class="dash-field form-full">
                <label>Replace Banner Image (Leave blank to keep existing)</label>
                <input type="file" name="event_image" id="eventImageInput" accept="image/*">
                <div class="preview-box"><img id="bannerPreview" src="<?php echo e(event_image_url($ev['event_image'], '../')); ?>" alt="Current banner" style="width:100%;"></div>
            </div>
            <div class="dash-field form-full"><label>Description</label><textarea name="description" required><?php echo e($ev['description']); ?></textarea></div>
            <div class="dash-field form-full"><label>Requirements</label><textarea name="requirements" style="min-height:80px;"><?php echo e($ev['requirements']); ?></textarea></div>
        </div>
        <div style="margin-top:20px;"><button type="submit" class="btn-brand">Save Changes</button></div>
    </form>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
