<?php
require_once '../config/helpers.php';
require_admin();
$adminPage = 'organizers';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf($_POST['csrf_token'] ?? '')) {
    $orgId = (int)($_POST['organizer_id'] ?? 0);
    $act   = $_POST['action'] ?? '';
    if ($act === 'approve') {
        $s = mysqli_prepare($conn, "UPDATE organizer SET status='Active' WHERE organizer_id=?");
        mysqli_stmt_bind_param($s, "i", $orgId); mysqli_stmt_execute($s);
        set_flash('success', 'Organizer account activated!');
    } elseif ($act === 'suspend') {
        $s = mysqli_prepare($conn, "UPDATE organizer SET status='Suspended' WHERE organizer_id=?");
        mysqli_stmt_bind_param($s, "i", $orgId); mysqli_stmt_execute($s);
        set_flash('warning', 'Organizer account suspended.');
    } elseif ($act === 'delete') {
        $s = mysqli_prepare($conn, "DELETE FROM organizer WHERE organizer_id=?");
        mysqli_stmt_bind_param($s, "i", $orgId); mysqli_stmt_execute($s);
        set_flash('warning', 'Organizer account removed.');
    }
    header("Location: manage_organizers.php");
    exit();
}

$organizers = mysqli_query($conn, "
    SELECT o.*, (SELECT COUNT(*) FROM event e WHERE e.organizer_id = o.organizer_id) AS event_count
    FROM organizer o
    ORDER BY FIELD(o.status, 'Pending', 'Active', 'Suspended'), o.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Organizers &mdash; Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Manage Organizers</h1><p>Approve, suspend, or remove UIU club organizer accounts.</p></div>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Registered Club Organizers</h2>
        <div class="filter-bar"><input type="text" id="tableSearch" placeholder="Search name, club, or email..."></div>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Coordinator</th><th>Club / Organization</th><th>Email</th><th>Phone</th><th>Events</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php if ($organizers && mysqli_num_rows($organizers) > 0): ?>
                    <?php while ($o = mysqli_fetch_assoc($organizers)): ?>
                    <tr>
                        <td><strong><?php echo e($o['name']); ?></strong></td>
                        <td><?php echo e($o['club_organization']); ?></td>
                        <td><?php echo e($o['email']); ?></td>
                        <td><?php echo e($o['phone_number']); ?></td>
                        <td><?php echo (int)$o['event_count']; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($o['status']); ?>"><?php echo e($o['status']); ?></span></td>
                        <td style="white-space:nowrap;">
                            <form method="POST" action="manage_organizers.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="organizer_id" value="<?php echo (int)$o['organizer_id']; ?>">
                                <?php if ($o['status'] !== 'Active'): ?>
                                    <button name="action" value="approve" class="btn-sm btn-approve">Approve</button>
                                <?php else: ?>
                                    <button name="action" value="suspend" class="btn-sm btn-reject">Suspend</button>
                                <?php endif; ?>
                                <button name="action" value="delete" class="btn-sm btn-delete" onclick="return confirm('Remove this organizer and all their events?');">Remove</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;padding:24px;">No organizers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
