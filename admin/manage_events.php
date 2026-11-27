<?php
require_once '../config/helpers.php';
require_admin();
$adminPage = 'events';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $evId = (int)($_POST['event_id'] ?? 0);
    $act  = $_POST['action'] ?? '';
    if ($act === 'approve') {
        $s = mysqli_prepare($conn, "UPDATE event SET status='Approved' WHERE event_id=?");
        mysqli_stmt_bind_param($s, "i", $evId); mysqli_stmt_execute($s);
        set_flash('success', 'Event approved and published live!');
    } elseif ($act === 'reject') {
        $s = mysqli_prepare($conn, "UPDATE event SET status='Rejected' WHERE event_id=?");
        mysqli_stmt_bind_param($s, "i", $evId); mysqli_stmt_execute($s);
        set_flash('warning', 'Event marked as Rejected.');
    } elseif ($act === 'toggle_featured') {
        $s = mysqli_prepare($conn, "UPDATE event SET is_featured = IF(is_featured=1, 0, 1) WHERE event_id=?");
        mysqli_stmt_bind_param($s, "i", $evId); mysqli_stmt_execute($s);
        set_flash('success', 'Featured status updated.');
    } elseif ($act === 'delete') {
        $s = mysqli_prepare($conn, "DELETE FROM event WHERE event_id=?");
        mysqli_stmt_bind_param($s, "i", $evId); mysqli_stmt_execute($s);
        set_flash('warning', 'Event deleted.');
    }
    header("Location: manage_events.php");
    exit();
}

$statusFilter = $_GET['status'] ?? 'All';
$where = "";
if (in_array($statusFilter, ['Pending', 'Approved', 'Rejected', 'Completed'], true)) {
    $where = "WHERE e.status = '" . mysqli_real_escape_string($conn, $statusFilter) . "'";
}

$events = mysqli_query($conn, "
    SELECT e.*, o.club_organization, c.category_name
    FROM event e
    JOIN organizer o ON e.organizer_id = o.organizer_id
    LEFT JOIN category c ON e.category_id = c.category_id
    $where
    ORDER BY FIELD(e.status, 'Pending', 'Approved', 'Rejected', 'Completed'), e.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Events &mdash; Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Manage All Events</h1><p>Approve, reject, feature on homepage, or remove organizer events.</p></div>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Event Submissions</h2>
        <div class="filter-bar">
            <form method="GET" action="manage_events.php">
                <select name="status" onchange="this.form.submit()">
                    <?php foreach (['All', 'Pending', 'Approved', 'Rejected', 'Completed'] as $st): ?>
                        <option value="<?php echo $st; ?>" <?php echo $statusFilter === $st ? 'selected' : ''; ?>>Status: <?php echo $st; ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <input type="text" id="tableSearch" placeholder="Search event or club...">
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Event</th><th>Organizer</th><th>Date</th><th>Location</th><th>Fee</th><th>Featured</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($events && mysqli_num_rows($events) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($events)): ?>
                    <tr>
                        <td><strong><?php echo e($r['event_name']); ?></strong><div style="font-size:12px;color:#667085;"><?php echo e($r['category_name'] ?? ''); ?></div></td>
                        <td><?php echo e($r['club_organization']); ?></td>
                        <td><?php echo e(format_date($r['event_date'])); ?></td>
                        <td><?php echo e($r['location']); ?></td>
                        <td><?php echo e(format_price($r['ticket_price'])); ?></td>
                        <td><?php echo $r['is_featured'] ? '&#9733; Yes' : 'No'; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($r['status']); ?>"><?php echo e($r['status']); ?></span></td>
                        <td style="white-space:nowrap;">
                            <form method="POST" action="manage_events.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="event_id" value="<?php echo (int)$r['event_id']; ?>">
                                <?php if ($r['status'] !== 'Approved'): ?>
                                    <button name="action" value="approve" class="btn-sm btn-approve">Approve</button>
                                <?php endif; ?>
                                <?php if ($r['status'] !== 'Rejected'): ?>
                                    <button name="action" value="reject" class="btn-sm btn-reject">Reject</button>
                                <?php endif; ?>
                                <button name="action" value="toggle_featured" class="btn-sm btn-edit"><?php echo $r['is_featured'] ? 'Unfeature' : 'Feature'; ?></button>
                                <button name="action" value="delete" class="btn-sm btn-delete" onclick="return confirm('Permanently delete this event?');">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" style="text-align:center;color:#667085;padding:24px;">No events match this filter.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
