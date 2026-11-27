<?php
require_once 'config/helpers.php';
$activePage = 'home';

// Stats
$totalEvents = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM event WHERE status='Approved'"))['c'] ?? 0);
$totalClubs  = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM club"))['c'] ?? 0);
$totalRegs   = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM event_registration WHERE status='Registered'"))['c'] ?? 0);
$totalStuds  = (int)(mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM student"))['c'] ?? 0);

// Hero slides (top 3 featured approved events)
$heroEvents = [];
$hRes = mysqli_query($conn, "SELECT e.*, o.club_organization, c.category_name FROM event e JOIN organizer o ON e.organizer_id = o.organizer_id LEFT JOIN category c ON e.category_id = c.category_id WHERE e.status='Approved' AND e.is_featured=1 ORDER BY e.event_date ASC LIMIT 3");
if ($hRes) while ($r = mysqli_fetch_assoc($hRes)) $heroEvents[] = $r;

// Featured events (8)
$featuredEvents = [];
$fRes = mysqli_query($conn, "SELECT e.*, o.club_organization, c.category_name FROM event e JOIN organizer o ON e.organizer_id = o.organizer_id LEFT JOIN category c ON e.category_id = c.category_id WHERE e.status='Approved' AND e.is_featured=1 ORDER BY e.event_date ASC LIMIT 8");
if ($fRes) while ($r = mysqli_fetch_assoc($fRes)) $featuredEvents[] = $r;

// Upcoming / More events (8)
$upcomingEvents = [];
$uRes = mysqli_query($conn, "SELECT e.*, o.club_organization, c.category_name FROM event e JOIN organizer o ON e.organizer_id = o.organizer_id LEFT JOIN category c ON e.category_id = c.category_id WHERE e.status='Approved' AND e.is_featured=0 ORDER BY e.event_date ASC LIMIT 8");
if ($uRes) while ($r = mysqli_fetch_assoc($uRes)) $upcomingEvents[] = $r;

// Categories for search dropdown
$categories = [];
$cRes = mysqli_query($conn, "SELECT * FROM category ORDER BY category_name ASC");
if ($cRes) while ($r = mysqli_fetch_assoc($cRes)) $categories[] = $r;

// Clubs (all 12)
$clubs = [];
$clRes = mysqli_query($conn, "SELECT * FROM club ORDER BY club_id ASC");
if ($clRes) while ($r = mysqli_fetch_assoc($clRes)) $clubs[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Evento &mdash; UIU Event Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main>
    <!-- Hero Slider -->
    <div class="hero-wrap">
        <div class="hero-slider">
            <?php foreach ($heroEvents as $i => $ev): ?>
            <div class="hero-slide <?php echo $i === 0 ? 'active' : ''; ?>">
                <img src="<?php echo e(event_image_url($ev['event_image'])); ?>" alt="<?php echo e($ev['event_name']); ?>">
                <div class="hero-overlay">
                    <span class="hero-badge"><?php echo e($ev['category_name'] ?? 'UIU Event'); ?> &middot; <?php echo e(format_date($ev['event_date'])); ?></span>
                    <h1><?php echo e($ev['event_name']); ?></h1>
                    <p><?php echo e(mb_strimwidth($ev['description'], 0, 150, '...')); ?></p>
                    <div class="hero-actions">
                        <a href="event_details.php?id=<?php echo (int)$ev['event_id']; ?>" class="btn-primary">View Details &amp; Register</a>
                        <a href="events.php" class="btn-outline" style="background:rgba(255,255,255,0.12);color:#fff;border-color:#fff;">Browse All Events</a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
            <div class="hero-dots">
                <?php foreach ($heroEvents as $i => $ev): ?>
                <button class="hero-dot <?php echo $i === 0 ? 'active' : ''; ?>" aria-label="Slide <?php echo $i + 1; ?>"></button>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Quick Search Bar -->
        <form action="events.php" method="GET" class="quick-search-bar">
            <input type="text" name="q" placeholder="Search UIU events, hackathons, workshops, clubs...">
            <select name="cat[]">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?php echo (int)$cat['category_id']; ?>"><?php echo e($cat['category_name']); ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn-primary">Find Events</button>
        </form>
    </div>

    <!-- Stats Strip -->
    <div class="container">
        <div class="stats-strip">
            <div class="stat-pill"><strong><?php echo $totalEvents; ?>+</strong><span>Active Campus Events</span></div>
            <div class="stat-pill"><strong><?php echo $totalClubs; ?></strong><span>Official UIU Clubs</span></div>
            <div class="stat-pill"><strong><?php echo $totalRegs; ?>+</strong><span>Tickets Booked</span></div>
            <div class="stat-pill"><strong><?php echo $totalStuds; ?>+</strong><span>Registered Students</span></div>
        </div>
    </div>

    <!-- Featured Events -->
    <section class="section">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Featured <span>Events</span></h2>
                    <p class="section-sub">Flagship hackathons, orientations, workshops, and showcases at United International University.</p>
                </div>
                <a href="events.php" class="view-all-link">Explore All Events &rarr;</a>
            </div>
            <div class="event-grid">
                <?php foreach ($featuredEvents as $ev): ?>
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
                            <span>&#128197; <?php echo e(format_date($ev['event_date'])); ?> &middot; <?php echo e(format_time($ev['start_time'])); ?></span>
                            <span>&#128205; <?php echo e($ev['location']); ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Upcoming Events -->
    <?php if (count($upcomingEvents) > 0): ?>
    <section class="section" style="background:#fff;border-top:1px solid #eceef2;border-bottom:1px solid #eceef2;">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Upcoming <span>Campus Life</span></h2>
                    <p class="section-sub">Tournaments, festivals, volunteer drives, and technical challenges coming up soon.</p>
                </div>
                <a href="events.php" class="view-all-link">See Full Calendar &rarr;</a>
            </div>
            <div class="event-grid">
                <?php foreach ($upcomingEvents as $ev): ?>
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
                            <span>&#128197; <?php echo e(format_date($ev['event_date'])); ?> &middot; <?php echo e(format_time($ev['start_time'])); ?></span>
                            <span>&#128205; <?php echo e($ev['location']); ?></span>
                        </div>
                    </div>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- UIU Clubs Section -->
    <section class="section" id="clubs-section">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-title">UIU <span>Clubs &amp; Forums</span></h2>
                    <p class="section-sub">Explore all 12 active student clubs and discover events organized by each community.</p>
                </div>
            </div>
            <div class="clubs-grid">
                <?php foreach ($clubs as $cl): ?>
                <a href="club.php?slug=<?php echo urlencode($cl['slug']); ?>" class="club-card">
                    <img src="<?php echo e($cl['logo_image']); ?>" alt="<?php echo e($cl['name']); ?>">
                    <h3><?php echo e($cl['name']); ?></h3>
                    <span>Est. <?php echo e($cl['founded_year']); ?> &middot; View Club &rarr;</span>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
