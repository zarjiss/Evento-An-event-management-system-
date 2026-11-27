<?php
require_once '../config/helpers.php';
require_admin();
$adminPage = 'dashboard';

$totalEvents = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM event"))['c'] ?? 0);
$pendingEvents = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM event WHERE status='Pending'"))['c'] ?? 0);
$totalOrgs = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM organizer"))['c'] ?? 0);
$pendingOrgs = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM organizer WHERE status='Pending'"))['c'] ?? 0);
$totalRev = (float)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(amount),0) s FROM payment WHERE payment_status='Paid'"))['s'] ?? 0);

$recentPending = mysqli_query($conn, "
    SELECT e.event_id, e.event_name, e.event_date, e.location, e.ticket_price, e.status, o.club_organization
    FROM event e JOIN organizer o ON e.organizer_id = o.organizer_id
    WHERE e.status = 'Pending'
    ORDER BY e.created_at DESC LIMIT 8
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Admin Dashboard</h1><p>Central control for UIU events, club organizers, and ticketing revenue.</p></div>
    <a href="manage_events.php" class="btn-brand">Review Pending Events (<?php echo $pendingEvents; ?>)</a>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label">Total Events</div><div class="kpi-value"><?php echo $totalEvents; ?></div><div class="kpi-sub">All club submissions</div></div>
    <div class="kpi-card amber"><div class="kpi-label">Pending Approval</div><div class="kpi-value"><?php echo $pendingEvents; ?></div><div class="kpi-sub">Needs review</div></div>
    <div class="kpi-card navy"><div class="kpi-label">Organizers</div><div class="kpi-value"><?php echo $totalOrgs; ?></div><div class="kpi-sub"><?php echo $pendingOrgs; ?> pending verification</div></div>
    <div class="kpi-card green"><div class="kpi-label">Total Revenue</div><div class="kpi-value"><?php echo number_format($totalRev, 0); ?> &#2547;</div><div class="kpi-sub">Confirmed payments</div></div>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Pending Event Approvals</h2>
        <a href="manage_events.php" class="btn-secondary">View All Events &rarr;</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Event Name</th><th>Club / Organizer</th><th>Date</th><th>Location</th><th>Fee</th><th>Quick Action</th></tr>
            </thead>
            <tbody>
                <?php if ($recentPending && mysqli_num_rows($recentPending) > 0): ?>
                    <?php while ($r = mysqli_fetch_assoc($recentPending)): ?>
                    <tr>
                        <td><strong><?php echo e($r['event_name']); ?></strong></td>
                        <td><?php echo e($r['club_organization']); ?></td>
                        <td><?php echo e(format_date($r['event_date'])); ?></td>
                        <td><?php echo e($r['location']); ?></td>
                        <td><?php echo e(format_price($r['ticket_price'])); ?></td>
                        <td>
                            <form method="POST" action="manage_events.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                <input type="hidden" name="event_id" value="<?php echo (int)$r['event_id']; ?>">
                                <button name="action" value="approve" class="btn-sm btn-approve">Approve</button>
                                <button name="action" value="reject" class="btn-sm btn-reject">Reject</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" style="text-align:center;color:#166534;padding:24px;">All caught up! No pending events waiting for review.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
