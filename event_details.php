<?php
require_once 'config/helpers.php';
$activePage = 'events';

$eventId = (int)($_GET['id'] ?? 0);
$stmt = mysqli_prepare($conn, "
    SELECT e.*, o.name AS organizer_person, o.club_organization, o.email AS organizer_email,
           c.category_name, v.name AS venue_name, v.location_details, cl.slug AS club_slug
    FROM event e
    JOIN organizer o ON e.organizer_id = o.organizer_id
    LEFT JOIN category c ON e.category_id = c.category_id
    LEFT JOIN venue v ON e.venue_id = v.venue_id
    LEFT JOIN club cl ON e.club_id = cl.club_id
    WHERE e.event_id = ?
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "i", $eventId);
mysqli_stmt_execute($stmt);
$event = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$event || ($event['status'] !== 'Approved' && empty($_SESSION['admin_id']) && ($_SESSION['organizer_id'] ?? 0) != $event['organizer_id'])) {
    set_flash('error', 'The requested event could not be found.');
    header("Location: events.php");
    exit();
}

$rcStmt = mysqli_prepare($conn, "SELECT COUNT(*) AS c FROM event_registration WHERE event_id = ? AND status = 'Registered'");
mysqli_stmt_bind_param($rcStmt, "i", $eventId);
mysqli_stmt_execute($rcStmt);
$regCount = (int)(mysqli_fetch_assoc(mysqli_stmt_get_result($rcStmt))['c'] ?? 0);
$maxSeats = max(1, (int)$event['max_participants']);
$seatsLeft = max(0, $maxSeats - $regCount);
$fillPct = min(100, (int)round(($regCount / $maxSeats) * 100));

$alreadyRegistered = false;
if (!empty($_SESSION['student_id'])) {
    $chk = mysqli_prepare($conn, "SELECT registration_id FROM event_registration WHERE student_id = ? AND event_id = ? AND status = 'Registered' LIMIT 1");
    mysqli_stmt_bind_param($chk, "si", $_SESSION['student_id'], $eventId);
    mysqli_stmt_execute($chk);
    $alreadyRegistered = mysqli_num_rows(mysqli_stmt_get_result($chk)) > 0;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($event['event_name']); ?> &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="section">
    <div class="container">
        <div class="detail-hero">
            <div class="detail-poster">
                <img src="<?php echo e(event_image_url($event['event_image'])); ?>" alt="<?php echo e($event['event_name']); ?>">
            </div>

            <div class="detail-info">
                <div class="detail-badges">
                    <span class="badge badge-orange"><?php echo e($event['category_name'] ?? 'UIU Event'); ?></span>
                    <span class="badge badge-navy"><?php echo e($event['event_type']); ?></span>
                    <?php if ($alreadyRegistered): ?>
                        <span class="badge badge-green">You're Registered &#10003;</span>
                    <?php endif; ?>
                </div>

                <h1><?php echo e($event['event_name']); ?></h1>
                <div class="detail-price"><?php echo e(format_price($event['ticket_price'])); ?></div>

                <ul class="detail-meta-list">
                    <li><strong>Organized By:</strong>
                        <?php if (!empty($event['club_slug'])): ?>
                            <a href="club.php?slug=<?php echo urlencode($event['club_slug']); ?>" style="color:#d96b08;font-weight:700;"><?php echo e($event['club_organization']); ?></a>
                        <?php else: ?>
                            <?php echo e($event['club_organization']); ?>
                        <?php endif; ?>
                    </li>
                    <li><strong>Event Date:</strong> <?php echo e(format_date($event['event_date'])); ?></li>
                    <li><strong>Time:</strong> <?php echo e(format_time($event['start_time'])); ?> &ndash; <?php echo e(format_time($event['end_time'])); ?></li>
                    <li><strong>Venue / Location:</strong> <?php echo e($event['location']); ?></li>
                    <li><strong>Reg. Deadline:</strong> <?php echo e(format_date($event['registration_deadline'] ?: $event['event_date'])); ?></li>
                </ul>

                <div style="font-size:13.5px;color:#475467;display:flex;justify-content:space-between;">
                    <span>Seats Taken: <strong><?php echo $regCount; ?> / <?php echo $maxSeats; ?></strong></span>
                    <span><strong><?php echo $seatsLeft; ?></strong> seats remaining</span>
                </div>
                <div class="seats-bar"><div class="seats-fill" style="width:<?php echo $fillPct; ?>%"></div></div>

                <div style="display:flex;gap:12px;flex-wrap:wrap;">
                    <?php if ($alreadyRegistered): ?>
                        <a href="invoice.php?event_id=<?php echo $eventId; ?>" class="btn-primary">View E-Ticket / Invoice</a>
                        <a href="user_profile.php" class="btn-outline">My Profile</a>
                    <?php elseif ($seatsLeft <= 0): ?>
                        <span class="btn-outline" style="opacity:0.6;cursor:not-allowed;">Sold Out</span>
                    <?php elseif (!empty($_SESSION['student_id'])): ?>
                        <a href="book_event.php?id=<?php echo $eventId; ?>" class="btn-primary">
                            <?php echo (float)$event['ticket_price'] <= 0 ? 'Register Now (Free)' : 'Book Ticket &mdash; ' . e(format_price($event['ticket_price'])); ?>
                        </a>
                    <?php else: ?>
                        <a href="login.php?next=<?php echo urlencode('book_event.php?id=' . $eventId); ?>" class="btn-primary">Log In to Book Ticket</a>
                    <?php endif; ?>
                    <a href="events.php" class="btn-outline">&larr; All Events</a>
                </div>
            </div>
        </div>

        <div class="detail-sections">
            <div class="card-box">
                <h2>About This Event</h2>
                <p style="white-space:pre-line;color:#344054;margin-bottom:20px;"><?php echo e($event['description']); ?></p>
                <?php if (!empty($event['requirements'])): ?>
                    <h2 style="margin-top:24px;">Requirements &amp; Guidelines</h2>
                    <p style="white-space:pre-line;color:#344054;"><?php echo e($event['requirements']); ?></p>
                <?php endif; ?>
            </div>

            <div class="card-box">
                <h2>Organizer Contact</h2>
                <p style="margin-bottom:10px;"><strong><?php echo e($event['club_organization']); ?></strong></p>
                <p style="font-size:14px;color:#667085;margin-bottom:6px;">Coordinator: <?php echo e($event['organizer_person']); ?></p>
                <p style="font-size:14px;color:#667085;margin-bottom:14px;">Email: <?php echo e($event['organizer_email']); ?></p>
                <?php if (!empty($event['location_details'])): ?>
                    <h2 style="margin-top:20px;">Venue Details</h2>
                    <p style="font-size:14px;color:#475467;"><?php echo e($event['venue_name']); ?> &mdash; <?php echo e($event['location_details']); ?></p>
                <?php endif; ?>
                <div style="margin-top:18px;padding:12px;background:#fff7ec;border-radius:10px;font-size:13px;color:#7a3d00;">
                    <strong>Terms:</strong> Please carry your valid UIU Student ID card and digital Evento invoice QR code on event day. Paid registration fees are non-refundable.
                </div>
            </div>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
