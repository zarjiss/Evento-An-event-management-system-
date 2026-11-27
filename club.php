<?php
require_once 'config/helpers.php';
$activePage = 'clubs';

$slug = trim($_GET['slug'] ?? '');
$stmt = mysqli_prepare($conn, "SELECT * FROM club WHERE slug = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $slug);
mysqli_stmt_execute($stmt);
$club = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$club) {
    set_flash('error', 'Club not found.');
    header("Location: index.php#clubs-section");
    exit();
}

$evStmt = mysqli_prepare($conn, "
    SELECT e.*, o.club_organization, c.category_name
    FROM event e
    JOIN organizer o ON e.organizer_id = o.organizer_id
    LEFT JOIN category c ON e.category_id = c.category_id
    WHERE e.status = 'Approved' AND (e.club_id = ? OR e.organizer_id = ?)
    ORDER BY e.event_date ASC
");
mysqli_stmt_bind_param($evStmt, "ii", $club['club_id'], $club['organizer_id']);
mysqli_stmt_execute($evStmt);
$evRes = mysqli_stmt_get_result($evStmt);
$clubEvents = [];
if ($evRes) while ($r = mysqli_fetch_assoc($evRes)) $clubEvents[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($club['name']); ?> &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="section">
    <div class="container">
        <div class="club-banner-card">
            <div class="club-banner-img">
                <img src="<?php echo e($club['banner_image']); ?>" alt="<?php echo e($club['name']); ?>">
            </div>
            <div>
                <div class="club-head-row">
                    <img src="<?php echo e($club['logo_image']); ?>" alt="<?php echo e($club['short_name']); ?>">
                    <div>
                        <span class="badge badge-orange"><?php echo e($club['short_name']); ?> &middot; Est. <?php echo e($club['founded_year']); ?></span>
                        <h1 style="font-size:28px;color:#1d2940;margin-top:4px;"><?php echo e($club['name']); ?></h1>
                    </div>
                </div>
                <p style="color:#344054;font-size:15px;margin-bottom:14px;"><?php echo e($club['about']); ?></p>
                <div class="club-info-grid">
                    <div class="club-fact"><strong>Current President</strong><?php echo e($club['president']); ?></div>
                    <div class="club-fact"><strong>Moderator</strong><?php echo e($club['moderator']); ?></div>
                    <div class="club-fact"><strong>Official Email</strong><?php echo e($club['email']); ?></div>
                    <div class="club-fact"><strong>Founded</strong><?php echo e($club['founded_year']); ?></div>
                </div>
                <div style="margin-top:20px;display:flex;gap:12px;flex-wrap:wrap;">
                    <a href="#club-events" class="btn-primary">Club Events (<?php echo count($clubEvents); ?>)</a>
                    <a href="index.php#clubs-section" class="btn-outline">&larr; All UIU Clubs</a>
                </div>
            </div>
        </div>

        <div class="detail-sections">
            <div class="card-box">
                <h2>Main Activities</h2>
                <p style="color:#344054;margin-bottom:22px;"><?php echo e($club['activities']); ?></p>
                <h2>Key Achievements</h2>
                <p style="color:#344054;"><?php echo e($club['achievements']); ?></p>
            </div>
            <div class="card-box">
                <h2>Club Contact</h2>
                <p style="font-size:14.5px;color:#344054;margin-bottom:8px;"><strong>Email:</strong> <?php echo e($club['email']); ?></p>
                <p style="font-size:14.5px;color:#344054;margin-bottom:8px;"><strong>Campus:</strong> United International University, United City, Madani Avenue, Dhaka-1212</p>
                <p style="font-size:14px;color:#667085;">Want to organize an event for <?php echo e($club['short_name']); ?>? Sign in via the <a href="organizer/login.php" style="color:#d96b08;font-weight:700;">Organizer Portal</a>.</p>
            </div>
        </div>

        <div id="club-events" style="margin-top:44px;">
            <div class="section-header">
                <h2 class="section-title">Events by <span><?php echo e($club['short_name']); ?></span></h2>
            </div>
            <?php if (count($clubEvents) === 0): ?>
                <div class="empty-state"><p>No upcoming approved events listed for this club right now.</p></div>
            <?php else: ?>
                <div class="event-grid">
                    <?php foreach ($clubEvents as $ev): ?>
                    <a href="event_details.php?id=<?php echo (int)$ev['event_id']; ?>" class="event-card">
                        <div class="event-thumb">
                            <img src="<?php echo e(event_image_url($ev['event_image'])); ?>" alt="<?php echo e($ev['event_name']); ?>">
                            <span class="cat-tag"><?php echo e($ev['category_name'] ?? 'Event'); ?></span>
                            <span class="price-tag <?php echo (float)$ev['ticket_price'] <= 0 ? 'free' : ''; ?>"><?php echo e(format_price($ev['ticket_price'])); ?></span>
                        </div>
                        <div class="event-body">
                            <span class="event-org"><?php echo e($ev['club_organization']); ?></span>
                            <h3><?php echo e($ev['event_name']); ?></h3>
                            <div class="event-meta">
                                <span>&#128197; <?php echo e(format_date($ev['event_date'])); ?></span>
                                <span>&#128205; <?php echo e($ev['location']); ?></span>
                            </div>
                        </div>
                    </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
