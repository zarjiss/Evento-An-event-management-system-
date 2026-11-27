<?php
require_once 'config/helpers.php';
require_student('login.php?next=' . urlencode($_SERVER['REQUEST_URI']));

$studentId = $_SESSION['student_id'];
$eventId   = (int)($_POST['event_id'] ?? $_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "SELECT e.*, o.club_organization FROM event e JOIN organizer o ON e.organizer_id = o.organizer_id WHERE e.event_id = ? AND e.status = 'Approved' LIMIT 1");
mysqli_stmt_bind_param($stmt, "i", $eventId);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$event) {
    set_flash('error', 'Event is not available for booking.');
    header("Location: events.php");
    exit();
}

// Check existing registration
$chk = mysqli_prepare($conn, "SELECT registration_id, status FROM event_registration WHERE student_id = ? AND event_id = ? LIMIT 1");
mysqli_stmt_bind_param($chk, "si", $studentId, $eventId);
mysqli_stmt_execute($chk);
$existingReg = mysqli_fetch_assoc(mysqli_stmt_get_result($chk));
if ($existingReg && $existingReg['status'] === 'Registered') {
    set_flash('info', 'You are already registered for this event.');
    header("Location: invoice.php?event_id=$eventId");
    exit();
}

// Student info
$sStmt = mysqli_prepare($conn, "SELECT student_id, full_name, dept, email FROM student WHERE student_id = ? LIMIT 1");
mysqli_stmt_bind_param($sStmt, "s", $studentId);
mysqli_stmt_execute($sStmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($sStmt));

$isPaid = (float)$event['ticket_price'] > 0;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        $error = 'Invalid session token. Please refresh and try again.';
    } else {
        $price = (float)$event['ticket_price'];
        $method = 'Free';
        $trxId = 'FREE-' . strtoupper(bin2hex(random_bytes(4)));
        $payStatus = 'Free';

        if ($isPaid) {
            $allowedMethods = ['bKash', 'Nagad', 'Rocket', 'Card'];
            $method = $_POST['payment_method'] ?? 'bKash';
            if (!in_array($method, $allowedMethods, true)) $method = 'bKash';
            $trxId = trim($_POST['transaction_id'] ?? '');
            if (strlen($trxId) < 5) {
                $error = 'Please enter a valid Transaction ID (at least 5 characters) or click Auto-Generate Demo TrxID.';
            }
            $payStatus = 'Paid';
        }

        if ($error === '') {
            $ticketCode = generate_ticket_code($eventId, $studentId);
            mysqli_begin_transaction($conn);
            try {
                if ($existingReg) {
                    $uStmt = mysqli_prepare($conn, "UPDATE event_registration SET status='Registered', ticket_code=?, registration_date=NOW() WHERE registration_id=?");
                    mysqli_stmt_bind_param($uStmt, "si", $ticketCode, $existingReg['registration_id']);
                    mysqli_stmt_execute($uStmt);
                    $regId = (int)$existingReg['registration_id'];
                } else {
                    $rStmt = mysqli_prepare($conn, "INSERT INTO event_registration (student_id, event_id, ticket_code, status) VALUES (?, ?, ?, 'Registered')");
                    mysqli_stmt_bind_param($rStmt, "sis", $studentId, $eventId, $ticketCode);
                    mysqli_stmt_execute($rStmt);
                    $regId = (int)mysqli_insert_id($conn);
                }

                $pStmt = mysqli_prepare($conn, "INSERT INTO payment (registration_id, student_id, event_id, amount, payment_method, transaction_id, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($pStmt, "isidsss", $regId, $studentId, $eventId, $price, $method, $trxId, $payStatus);
                mysqli_stmt_execute($pStmt);

                mysqli_commit($conn);
                set_flash('success', 'Registration confirmed! Your e-ticket and invoice are ready.');
                header("Location: invoice.php?event_id=$eventId");
                exit();
            } catch (Throwable $ex) {
                mysqli_rollback($conn);
                $error = 'Could not complete registration. Please try again.';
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
    <title>Event Checkout &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-title">Complete <span>Registration</span></h1>
                <p class="section-sub">Review your attendee details and confirm your seat.</p>
            </div>
        </div>

        <div class="checkout-grid">
            <div class="card-box">
                <h2>Attendee &amp; <?php echo $isPaid ? 'Payment' : 'RSVP'; ?> Details</h2>
                <?php if ($error): ?>
                    <div style="padding:12px 14px;background:#fee2e2;color:#991b1b;border-radius:10px;margin-bottom:16px;font-weight:600;"><?php echo e($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="book_event.php">
                    <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                    <input type="hidden" name="event_id" value="<?php echo $eventId; ?>">

                    <div class="form-field">
                        <label>Full Name</label>
                        <input type="text" value="<?php echo e($student['full_name']); ?>" readonly style="background:#f8f9fb;">
                    </div>
                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                        <div class="form-field">
                            <label>Student ID</label>
                            <input type="text" value="<?php echo e($student['student_id']); ?>" readonly style="background:#f8f9fb;">
                        </div>
                        <div class="form-field">
                            <label>Department</label>
                            <input type="text" value="<?php echo e($student['dept']); ?>" readonly style="background:#f8f9fb;">
                        </div>
                    </div>

                    <?php if ($isPaid): ?>
                        <h3 style="font-size:16px;color:#1d2940;margin:18px 0 8px;">Select Payment Method</h3>
                        <div class="pay-methods">
                            <label class="pay-option"><input type="radio" name="payment_method" value="bKash" checked> bKash</label>
                            <label class="pay-option"><input type="radio" name="payment_method" value="Nagad"> Nagad</label>
                            <label class="pay-option"><input type="radio" name="payment_method" value="Rocket"> Rocket</label>
                            <label class="pay-option"><input type="radio" name="payment_method" value="Card"> Debit / Credit Card</label>
                        </div>

                        <div style="background:#fff7ec;border:1px solid #f5cba0;padding:12px 14px;border-radius:10px;font-size:13.5px;margin-bottom:16px;color:#7a3d00;">
                            Send <strong><?php echo e(format_price($event['ticket_price'])); ?></strong> to UIU Evento Merchant <strong>01711-000000</strong> and enter the Transaction ID below.
                        </div>

                        <div class="form-field">
                            <label for="trxInput">Transaction ID</label>
                            <div style="display:flex;gap:8px;">
                                <input type="text" id="trxInput" name="transaction_id" placeholder="e.g., BKS9A7281920" required>
                                <button type="button" class="btn-outline" style="white-space:nowrap;border-radius:10px;" onclick="document.getElementById('trxInput').value='TXN'+Math.floor(100000000+Math.random()*900000000);">Demo TrxID</button>
                            </div>
                        </div>
                    <?php else: ?>
                        <div style="background:#dcfce7;border:1px solid #86efac;padding:14px;border-radius:10px;color:#166534;font-weight:600;margin:14px 0 20px;">
                            This is a FREE UIU campus event. Click confirm below to immediately generate your digital ticket.
                        </div>
                    <?php endif; ?>

                    <button type="submit" class="btn-primary" style="width:100%;padding:13px;font-size:16px;">
                        <?php echo $isPaid ? 'Confirm Payment &amp; Get Ticket' : 'Confirm Free Registration'; ?>
                    </button>
                </form>
            </div>

            <div class="card-box">
                <h2>Order Summary</h2>
                <img src="<?php echo e(event_image_url($event['event_image'])); ?>" alt="<?php echo e($event['event_name']); ?>" style="border-radius:10px;height:170px;width:100%;object-fit:cover;margin-bottom:14px;">
                <h3 style="color:#1d2940;margin-bottom:6px;"><?php echo e($event['event_name']); ?></h3>
                <p style="font-size:13.5px;color:#d96b08;font-weight:700;margin-bottom:12px;"><?php echo e($event['club_organization']); ?></p>
                <p style="font-size:14px;color:#475467;margin-bottom:6px;">&#128197; <?php echo e(format_date($event['event_date'])); ?> &middot; <?php echo e(format_time($event['start_time'])); ?></p>
                <p style="font-size:14px;color:#475467;margin-bottom:16px;">&#128205; <?php echo e($event['location']); ?></p>
                <div style="border-top:1px dashed #d5dae2;padding-top:14px;display:flex;justify-content:space-between;font-size:18px;font-weight:800;color:#1d2940;">
                    <span>Total Payable</span>
                    <span style="color:#ff5a12;"><?php echo e(format_price($event['ticket_price'])); ?></span>
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
