<?php
require_once '../config/helpers.php';
require_organizer();
$orgPage = 'dashboard';
$orgId = (int)$_SESSION['organizer_id'];

// KPIs
$s1 = mysqli_prepare($conn, "SELECT COUNT(*) AS total, SUM(status='Approved') AS approved, SUM(status='Pending') AS pending FROM event WHERE organizer_id = ?");
mysqli_stmt_bind_param($s1, "i", $orgId);
mysqli_stmt_execute($s1);
$evStats = mysqli_fetch_assoc(mysqli_stmt_get_result($s1));

$s2 = mysqli_prepare($conn, "SELECT COUNT(*) AS total_regs FROM event_registration er JOIN event e ON er.event_id=e.event_id WHERE e.organizer_id = ? AND er.status='Registered'");
mysqli_stmt_bind_param($s2, "i", $orgId);
mysqli_stmt_execute($s2);
$totalRegs = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($s2))['total_regs'] ?? 0);

$s3 = mysqli_prepare($conn, "SELECT COALESCE(SUM(p.amount), 0) AS rev FROM payment p JOIN event e ON p.event_id=e.event_id WHERE e.organizer_id = ? AND p.payment_status='Paid'");
mysqli_stmt_bind_param($s3, "i", $orgId);
mysqli_stmt_execute($s3);
$totalRev = (float)(mysqli_fetch_assoc(mysqli_stmt_get_result($s3))['rev'] ?? 0);

// Recent events
$rStmt = mysqli_prepare($conn, "
    SELECT e.*, (SELECT COUNT(*) FROM event_registration er WHERE er.event_id=e.event_id AND er.status='Registered') AS reg_count
    FROM event e WHERE e.organizer_id = ? ORDER BY e.created_at DESC LIMIT 8
");
mysqli_stmt_bind_param($rStmt, "i", $orgId);
mysqli_stmt_execute($rStmt);
$recentEvents = mysqli_stmt_get_result($rStmt);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Organizer Dashboard &mdash; Evento</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div>
        <h1>Organizer Dashboard</h1>
        <p>Overview of <?php echo e($_SESSION['club_organization'] ?? 'your club'); ?> events and student registrations.</p>
    </div>
    <a href="add_event.php" class="btn-brand">+ Create New Event</a>
</div>

<div class="kpi-grid">
    <div class="kpi-card"><div class="kpi-label">Total Events</div><div class="kpi-value"><?php echo (int)($evStats['total'] ?? 0); ?></div><div class="kpi-sub"><?php echo (int)($evStats['approved'] ?? 0); ?> Approved</div></div>
    <div class="kpi-card amber"><div class="kpi-label">Pending Review</div><div class="kpi-value"><?php echo (int)($evStats['pending'] ?? 0); ?></div><div class="kpi-sub">Awaiting Admin approval</div></div>
    <div class="kpi-card navy"><div class="kpi-label">Registrations</div><div class="kpi-value"><?php echo $totalRegs; ?></div><div class="kpi-sub">Active student seats</div></div>
    <div class="kpi-card green"><div class="kpi-label">Ticket Revenue</div><div class="kpi-value"><?php echo number_format($totalRev, 0); ?> &#2547;</div><div class="kpi-sub">Paid transactions</div></div>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Your Recent Events</h2>
        <a href="manage_events.php" class="btn-secondary">Manage All &rarr;</a>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Event</th><th>Date</th><th>Location</th><th>Price</th><th>Registered</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php if ($recentEvents && mysqli_num_rows($recentEvents) > 0): ?>
                    <?php while ($ev = mysqli_fetch_assoc($recentEvents)): ?>
                    <tr>
                        <td><strong><?php echo e($ev['event_name']); ?></strong></td>
                        <td><?php echo e(format_date($ev['event_date'])); ?></td>
                        <td><?php echo e($ev['location']); ?></td>
                        <td><?php echo e(format_price($ev['ticket_price'])); ?></td>
                        <td><?php echo (int)$ev['reg_count']; ?> / <?php echo (int)$ev['max_participants']; ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($ev['status']); ?>"><?php echo e($ev['status']); ?></span></td>
                        <td>
                            <a href="edit_event.php?id=<?php echo (int)$ev['event_id']; ?>" class="btn-sm btn-edit">Edit</a>
                            <a href="view_registrations.php?event_id=<?php echo (int)$ev['event_id']; ?>" class="btn-sm btn-approve">Roster</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="7" style="text-align:center;color:#667085;">No events created yet. Click "+ Create New Event" to get started.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
