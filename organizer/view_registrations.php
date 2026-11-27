<?php
require_once '../config/helpers.php';
require_organizer();
$orgPage = 'registrations';
$orgId = (int)$_SESSION['organizer_id'];
$selEventId = (int)($_GET['event_id'] ?? 0);

// Fetch organizer's events for dropdown
$eStmt = mysqli_prepare($conn, "SELECT event_id, event_name FROM event WHERE organizer_id = ? ORDER BY event_date DESC");
mysqli_stmt_bind_param($eStmt, "i", $orgId);
mysqli_stmt_execute($eStmt);
$orgEvents = mysqli_fetch_all(mysqli_stmt_get_result($eStmt), MYSQLI_ASSOC);

// Fetch registrations
$where = "e.organizer_id = ?";
$types = "i";
$params = [$orgId];
if ($selEventId > 0) {
    $where .= " AND e.event_id = ?";
    $types .= "i";
    $params[] = $selEventId;
}

$sql = "
    SELECT er.ticket_code, er.status AS reg_status, er.registration_date,
           s.student_id, s.full_name, s.dept, s.email,
           e.event_name,
           p.payment_method, p.amount, p.payment_status, p.transaction_id
    FROM event_registration er
    JOIN student s ON er.student_id = s.student_id
    JOIN event e ON er.event_id = e.event_id
    LEFT JOIN payment p ON p.registration_id = er.registration_id
    WHERE $where
    ORDER BY er.registration_date DESC
";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$rows = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="evento_registrations_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Ticket Code', 'Student Name', 'Student ID', 'Dept', 'Email', 'Event', 'Status', 'Payment', 'Amount (BDT)', 'Registered At']);
    foreach ($rows as $r) {
        fputcsv($out, [$r['ticket_code'], $r['full_name'], $r['student_id'], $r['dept'], $r['email'], $r['event_name'], $r['reg_status'], $r['payment_status'] ?: 'Free', $r['amount'] ?? 0, $r['registration_date']]);
    }
    fclose($out);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Registrations &mdash; Organizer Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Student Registrations</h1><p>Filter participants by event and export attendance CSV.</p></div>
    <a href="view_registrations.php?event_id=<?php echo $selEventId; ?>&export=csv" class="btn-brand">Export CSV</a>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Attendee Roster (<?php echo count($rows); ?>)</h2>
        <form method="GET" action="view_registrations.php" class="filter-bar">
            <select name="event_id" onchange="this.form.submit()">
                <option value="0">All My Events</option>
                <?php foreach ($orgEvents as $oe): ?>
                    <option value="<?php echo (int)$oe['event_id']; ?>" <?php echo (int)$oe['event_id'] === $selEventId ? 'selected' : ''; ?>><?php echo e($oe['event_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" id="tableSearch" placeholder="Search student ID or name...">
        </form>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Ticket Code</th><th>Student</th><th>ID / Dept</th><th>Email</th><th>Event</th><th>Payment</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php if (count($rows) === 0): ?>
                    <tr><td colspan="8" style="text-align:center;color:#667085;padding:24px;">No student registrations found for this selection.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><code><?php echo e($r['ticket_code']); ?></code></td>
                        <td><strong><?php echo e($r['full_name']); ?></strong></td>
                        <td><?php echo e($r['student_id']); ?> (<?php echo e($r['dept']); ?>)</td>
                        <td><?php echo e($r['email']); ?></td>
                        <td><?php echo e($r['event_name']); ?></td>
                        <td><?php echo e($r['payment_status'] ?: 'Free'); ?> &middot; <?php echo e(format_price($r['amount'] ?? 0)); ?></td>
                        <td><span class="status-badge status-<?php echo strtolower($r['reg_status']); ?>"><?php echo e($r['reg_status']); ?></span></td>
                        <td><?php echo e(format_date($r['registration_date'])); ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php include '_layout_bottom.php'; ?>
</body>
</html>
