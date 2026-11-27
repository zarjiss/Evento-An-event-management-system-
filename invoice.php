<?php
require_once 'config/helpers.php';
require_student();

$studentId = $_SESSION['student_id'];
$eventId = (int)($_GET['event_id'] ?? 0);

$stmt = mysqli_prepare($conn, "
    SELECT er.registration_id, er.ticket_code, er.status AS reg_status, er.registration_date,
           s.student_id, s.full_name, s.dept, s.email,
           e.event_id, e.event_name, e.event_date, e.start_time, e.end_time, e.location, e.ticket_price,
           o.club_organization,
           p.amount, p.payment_method, p.transaction_id, p.payment_status, p.payment_date
    FROM event_registration er
    JOIN student s ON er.student_id = s.student_id
    JOIN event e ON er.event_id = e.event_id
    JOIN organizer o ON e.organizer_id = o.organizer_id
    LEFT JOIN payment p ON p.registration_id = er.registration_id
    WHERE er.student_id = ? AND er.event_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "si", $studentId, $eventId);
mysqli_stmt_execute($stmt);
$inv = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$inv) {
    set_flash('error', 'Invoice not found for your account.');
    header("Location: user_profile.php");
    exit();
}

$amount = (float)($inv['amount'] ?? $inv['ticket_price'] ?? 0);
$payStatus = $inv['payment_status'] ?: ($amount <= 0 ? 'Free' : 'Paid');
$invoiceNo = 'INV-' . str_pad((string)$inv['registration_id'], 5, '0', STR_PAD_LEFT);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice <?php echo e($invoiceNo); ?> &mdash; <?php echo e($inv['event_name']); ?></title>
    <link rel="stylesheet" href="assets/css/invoice.css">
</head>
<body>
    <div class="invoice-actions">
        <a href="user_profile.php" class="btn-back">&larr; Back to Profile</a>
        <button onclick="window.print()" class="btn-print">&#128424; Print / Download PDF</button>
    </div>

    <main class="invoice-sheet">
        <header class="inv-head">
            <img src="assets/img/logo/evento_logo.png" alt="Evento">
            <div class="inv-title">
                <h1>E-TICKET &amp; INVOICE</h1>
                <p>United International University Event Pass</p>
            </div>
        </header>

        <section class="inv-top-grid">
            <div class="inv-info-box">
                <div class="inv-row"><span>Invoice Number</span><strong><?php echo e($invoiceNo); ?></strong></div>
                <div class="inv-row"><span>Ticket Code</span><strong><?php echo e($inv['ticket_code']); ?></strong></div>
                <div class="inv-row"><span>Issued Date</span><strong><?php echo e(format_date($inv['registration_date'])); ?></strong></div>
                <div class="inv-row"><span>Registration Status</span><strong style="color:#16a34a;"><?php echo e($inv['reg_status']); ?> &#10003;</strong></div>
                <div class="inv-row"><span>Payment Status</span><strong><?php echo e($payStatus); ?> (<?php echo e($inv['payment_method'] ?: 'Free'); ?>)</strong></div>
            </div>

            <div class="qr-panel">
                <img src="assets/img/logo/qr1.png" alt="Ticket QR Code">
                <small><?php echo e($inv['ticket_code']); ?></small>
            </div>
        </section>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:24px;">
            <div class="inv-info-box">
                <div class="inv-row" style="background:#fff7ec;"><span><strong>Attendee Details</strong></span><strong></strong></div>
                <div class="inv-row"><span>Student Name</span><strong><?php echo e($inv['full_name']); ?></strong></div>
                <div class="inv-row"><span>Student ID</span><strong><?php echo e($inv['student_id']); ?></strong></div>
                <div class="inv-row"><span>Department</span><strong><?php echo e($inv['dept']); ?></strong></div>
                <div class="inv-row"><span>Email</span><strong><?php echo e($inv['email']); ?></strong></div>
            </div>

            <div class="inv-info-box">
                <div class="inv-row" style="background:#fff7ec;"><span><strong>Event Schedule</strong></span><strong></strong></div>
                <div class="inv-row"><span>Event</span><strong><?php echo e($inv['event_name']); ?></strong></div>
                <div class="inv-row"><span>Organizer</span><strong><?php echo e($inv['club_organization']); ?></strong></div>
                <div class="inv-row"><span>Date &amp; Time</span><strong><?php echo e(format_date($inv['event_date'])); ?>, <?php echo e(format_time($inv['start_time'])); ?></strong></div>
                <div class="inv-row"><span>Venue</span><strong><?php echo e($inv['location']); ?></strong></div>
            </div>
        </div>

        <table class="inv-table">
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Transaction ID</th>
                    <th>Qty</th>
                    <th style="text-align:right;">Amount</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><?php echo e($inv['event_name']); ?> &mdash; Participant Pass</td>
                    <td><?php echo e($inv['transaction_id'] ?: 'N/A'); ?></td>
                    <td>1</td>
                    <td style="text-align:right;font-weight:700;"><?php echo e(format_price($amount)); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="inv-total-box">
            <div class="inv-total-line"><span>Subtotal</span><span><?php echo e(format_price($amount)); ?></span></div>
            <div class="inv-total-line"><span>Platform Fee</span><span>0.00 BDT</span></div>
            <div class="inv-total-line grand"><span>Total Paid</span><span><?php echo e(format_price($amount)); ?></span></div>
        </div>

        <footer class="inv-footer">
            <span>Present this ticket with your UIU Student ID at the venue entrance.</span>
            <span>Evento &copy; <?php echo date('Y'); ?> UIU</span>
        </footer>
    </main>
</body>
</html>
