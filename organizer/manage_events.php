<?php
require_once '../config/helpers.php';
require_organizer();
$orgPage = 'manage';
$orgId = (int)$_SESSION['organizer_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $delId = (int)($_POST['event_id'] ?? 0);
    $dStmt = mysqli_prepare($conn, "DELETE FROM event WHERE event_id = ? AND organizer_id = ?");
    mysqli_stmt_bind_param($dStmt, "ii", $delId, $orgId);
    mysqli_stmt_execute($dStmt);
    set_flash('warning', 'Event deleted permanently.');
    header("Location: manage_events.php");
    exit();
}

$stmt = mysqli_prepare($conn, "
    SELECT e.*, c.category_name,
           (SELECT COUNT(*) FROM event_registration er WHERE er.event_id = e.event_id AND er.status='Registered') AS reg_count
    FROM event e
    LEFT JOIN category c ON e.category_id = c.category_id
    WHERE e.organizer_id = ?
    ORDER BY e.created_at DESC
");
mysqli_stmt_bind_param($stmt, "i", $orgId);
mysqli_stmt_execute($stmt);
$events = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage My Events &mdash; Organizer Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Manage My Events</h1><p>Edit, inspect registrations, or delete your submitted events.</p></div>
    <a href="add_event.php" class="btn-brand">+ Add New Event</a>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>All Submitted Events</h2>
        <div class="filter-bar"><input type="text" id="tableSearch" placeholder="Search events..."></div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Banner</th><th>Event Name</th><th>Date &amp; Time</th><th>Location</th><th>Fee</th><th>Seats</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($events && mysqli_num_rows($events) > 0): ?>
                    <?php while ($row = mysqli_fetch_assoc($events)): ?>
                    <tr>
                        <td><img src="<?php echo e(event_image_url($row['event_image'], '../')); ?>" class="thumb-sm" alt="Poster"></td>
                        <td><strong><?php echo e($row['event_name']); ?></strong><div style="font-size:12px;color:#667085;"><?php echo e($row['category_name'] ?? ''); ?></div></td>
                        <td><?php echo e(format_date($row['event_date'])); ?><div style="font-size:12px;color:#667085;"><?php echo e(format_time($row['start_time'])); ?></div></td>
                        <td><?php echo e($row['location']); ?></td>
                        <td><?php echo e(format_price($row['ticket_price'])); ?></td>
                        <td><?php echo (int)$row['reg_count']; ?> / <?php echo (int)$row['max_participants']; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($row['status']); ?>"><?php echo e($row['status']); ?></span></td>
                        <td style="white-space:nowrap;">
                            <a href="edit_event.php?id=<?php echo (int)$row['event_id']; ?>" class="btn-sm btn-edit">Edit</a>
                            <a href="view_registrations.php?event_id=<?php echo (int)$row['event_id']; ?>" class="btn-sm btn-approve">Students</a>
                            <form method="POST" action="manage_events.php" style="display:inline;" onsubmit="return confirm('Delete this event and all its registrations?');">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="event_id" value="<?php echo (int)$row['event_id']; ?>">
                                <button type="submit" class="btn-sm btn-delete">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center;color:#667085;padding:24px;">You haven't created any events yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
