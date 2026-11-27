<?php
require_once '../config/helpers.php';
require_admin();
$adminPage = 'payments';

$methodFilter = $_GET['method'] ?? 'All';
$where = "";
if (in_array($methodFilter, ['bKash', 'Nagad', 'Rocket', 'Card', 'Free'], true)) {
    $where = "WHERE p.payment_method = '" . mysqli_real_escape_string($conn, $methodFilter) . "'";
}

$sql = "
    SELECT p.*, s.full_name, s.dept, e.event_name, o.club_organization
    FROM payment p
    JOIN student s ON p.student_id = s.student_id
    JOIN event e ON p.event_id = e.event_id
    JOIN organizer o ON e.organizer_id = o.organizer_id
    $where
    ORDER BY p.payment_date DESC
";
$res = mysqli_query($conn, $sql);
$payments = $res ? mysqli_fetch_all($res, MYSQLI_ASSOC) : [];

$totalReceived = 0.0;
$paidCount = 0;
foreach ($payments as $p) {
    if ($p['payment_status'] === 'Paid') {
        $totalReceived += (float)$p['amount'];
        $paidCount++;
    }
}

// CSV Export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="evento_payment_report_' . date('Ymd') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Payment ID', 'Student Name', 'Student ID', 'Event Name', 'Club', 'Method', 'Transaction ID', 'Amount (BDT)', 'Status', 'Date']);
    foreach ($payments as $p) {
        fputcsv($out, [$p['payment_id'], $p['full_name'], $p['student_id'], $p['event_name'], $p['club_organization'], $p['payment_method'], $p['transaction_id'], $p['amount'], $p['payment_status'], $p['payment_date']]);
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
    <title>Payment Report &mdash; Admin Panel</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
<?php include '_layout_top.php'; ?>

<div class="dash-header">
    <div><h1>Payment &amp; Revenue Report</h1><p>Audit student transactions across all paid and free UIU events.</p></div>
    <div style="display:flex;gap:10px;" class="no-print">
        <a href="payment_report.php?method=<?php echo urlencode($methodFilter); ?>&export=csv" class="btn-secondary">Export CSV</a>
        <button onclick="window.print()" class="btn-brand">Print Report</button>
    </div>
</div>

<div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);">
    <div class="kpi-card green"><div class="kpi-label">Total Revenue Received</div><div class="kpi-value"><?php echo number_format($totalReceived, 2); ?> &#2547;</div><div class="kpi-sub">Filtered paid total</div></div>
    <div class="kpi-card navy"><div class="kpi-label">Paid Transactions</div><div class="kpi-value"><?php echo $paidCount; ?></div><div class="kpi-sub">Confirmed payments</div></div>
    <div class="kpi-card"><div class="kpi-label">Total Records</div><div class="kpi-value"><?php echo count($payments); ?></div><div class="kpi-sub">Including free RSVPs</div></div>
</div>

<div class="panel-card">
    <div class="panel-top">
        <h2>Transaction Ledger</h2>
        <div class="filter-bar">
            <form method="GET" action="payment_report.php">
                <select name="method" onchange="this.form.submit()">
                    <?php foreach (['All', 'bKash', 'Nagad', 'Rocket', 'Card', 'Free'] as $m): ?>
                        <option value="<?php echo $m; ?>" <?php echo $methodFilter === $m ? 'selected' : ''; ?>>Method: <?php echo $m; ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <input type="text" id="tableSearch" placeholder="Search student, TrxID, event...">
        </div>
    </div>

    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr><th>Student</th><th>Student ID</th><th>Event</th><th>Method</th><th>Transaction ID</th><th>Amount</th><th>Status</th><th>Date</th></tr>
            </thead>
            <tbody>
                <?php if (count($payments) === 0): ?>
                    <tr><td colspan="8" style="text-align:center;color:#667085;padding:24px;">No payment records found.</td></tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                    <tr>
                        <td><strong><?php echo e($p['full_name']); ?></strong></td>
                        <td><?php echo e($p['student_id']); ?></td>
                        <td><?php echo e($p['event_name']); ?><div style="font-size:12px;color:#667085;"><?php echo e($p['club_organization']); ?></div></td>
                        <td><?php echo e($p['payment_method']); ?></td>
                        <td><code><?php echo e($p['transaction_id'] ?: '-'); ?></code></td>
                        <td><strong><?php echo e(format_price($p['amount'])); ?></strong></td>
                        <td><span class="status-badge status-<?php echo strtolower($p['payment_status']); ?>"><?php echo e($p['payment_status']); ?></span></td>
                        <td><?php echo e(format_date($p['payment_date'])); ?></td>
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
