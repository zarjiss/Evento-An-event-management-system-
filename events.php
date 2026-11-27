<?php
require_once 'config/helpers.php';
$activePage = 'events';

$q         = trim($_GET['q'] ?? '');
$selCats   = array_values(array_filter(array_map('intval', (array)($_GET['cat'] ?? []))));
$type      = $_GET['type'] ?? '';
$price     = $_GET['price'] ?? '';
$dateFrom  = $_GET['date_from'] ?? '';
$dateTo    = $_GET['date_to'] ?? '';
$sort      = $_GET['sort'] ?? 'date_asc';

$where  = ["e.status = 'Approved'"];
$params = [];
$types  = "";

if ($q !== '') {
    $where[] = "(e.event_name LIKE ? OR e.description LIKE ? OR o.club_organization LIKE ? OR e.location LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
    $types .= "ssss";
}
if (!empty($selCats)) {
    $holders = implode(',', array_fill(0, count($selCats), '?'));
    $where[] = "e.category_id IN ($holders)";
    foreach ($selCats as $cid) {
        $params[] = $cid;
        $types .= "i";
    }
}
if ($type === 'Open For All' || $type === 'Member Only') {
    $where[] = "e.event_type = ?";
    $params[] = $type;
    $types .= "s";
}
if ($price === 'free') {
    $where[] = "e.ticket_price = 0";
} elseif ($price === 'paid') {
    $where[] = "e.ticket_price > 0";
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = "e.event_date >= ?";
    $params[] = $dateFrom;
    $types .= "s";
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = "e.event_date <= ?";
    $params[] = $dateTo;
    $types .= "s";
}

$orderSql = "e.event_date ASC";
if ($sort === 'date_desc') $orderSql = "e.event_date DESC";
elseif ($sort === 'price_asc') $orderSql = "e.ticket_price ASC, e.event_date ASC";
elseif ($sort === 'price_desc') $orderSql = "e.ticket_price DESC, e.event_date ASC";

$sql = "
    SELECT e.*, o.club_organization, c.category_name,
           (SELECT COUNT(*) FROM event_registration er WHERE er.event_id = e.event_id AND er.status='Registered') AS reg_count
    FROM event e
    JOIN organizer o ON e.organizer_id = o.organizer_id
    LEFT JOIN category c ON e.category_id = c.category_id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY $orderSql
";

$stmt = mysqli_prepare($conn, $sql);
if ($types !== '') {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$events = [];
if ($res) while ($r = mysqli_fetch_assoc($res)) $events[] = $r;

$categories = [];
$cRes = mysqli_query($conn, "SELECT * FROM category ORDER BY category_name ASC");
if ($cRes) while ($r = mysqli_fetch_assoc($cRes)) $categories[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Events &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-title">Find <span>UIU Events</span></h1>
                <p class="section-sub">Filter approved events by category, ticket price, date range, or organizer.</p>
            </div>
        </div>

        <div class="events-layout">
            <!-- Filter Sidebar -->
            <aside class="filter-sidebar">
                <h2>Requirement Filters</h2>
                <form method="GET" action="events.php">
                    <div class="filter-group">
                        <label class="group-label" for="searchQ">Search Keyword</label>
                        <input type="text" id="searchQ" name="q" value="<?php echo e($q); ?>" placeholder="Hackday, Robotics, Hall...">
                    </div>

                    <div class="filter-group">
                        <label class="group-label">Categories</label>
                        <div class="check-list">
                            <?php foreach ($categories as $cat): ?>
                            <label class="check-item">
                                <span><?php echo e($cat['category_name']); ?></span>
                                <input type="checkbox" name="cat[]" value="<?php echo (int)$cat['category_id']; ?>" <?php echo in_array((int)$cat['category_id'], $selCats, true) ? 'checked' : ''; ?>>
                            </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label class="group-label">Event Type</label>
                        <div class="check-list">
                            <label class="check-item"><span>Any</span><input type="radio" name="type" value="" <?php echo $type === '' ? 'checked' : ''; ?>></label>
                            <label class="check-item"><span>Open For All</span><input type="radio" name="type" value="Open For All" <?php echo $type === 'Open For All' ? 'checked' : ''; ?>></label>
                            <label class="check-item"><span>Member Only</span><input type="radio" name="type" value="Member Only" <?php echo $type === 'Member Only' ? 'checked' : ''; ?>></label>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label class="group-label">Ticket Price</label>
                        <div class="check-list">
                            <label class="check-item"><span>All Prices</span><input type="radio" name="price" value="" <?php echo $price === '' ? 'checked' : ''; ?>></label>
                            <label class="check-item"><span>Free Only</span><input type="radio" name="price" value="free" <?php echo $price === 'free' ? 'checked' : ''; ?>></label>
                            <label class="check-item"><span>Paid Only</span><input type="radio" name="price" value="paid" <?php echo $price === 'paid' ? 'checked' : ''; ?>></label>
                        </div>
                    </div>

                    <div class="filter-group">
                        <label class="group-label">Date Range</label>
                        <input type="date" name="date_from" value="<?php echo e($dateFrom); ?>" style="margin-bottom:8px;">
                        <input type="date" name="date_to" value="<?php echo e($dateTo); ?>">
                    </div>

                    <div class="filter-group">
                        <label class="group-label" for="sortSelect">Sort By</label>
                        <select name="sort" id="sortSelect">
                            <option value="date_asc" <?php echo $sort === 'date_asc' ? 'selected' : ''; ?>>Soonest First</option>
                            <option value="date_desc" <?php echo $sort === 'date_desc' ? 'selected' : ''; ?>>Latest First</option>
                            <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                            <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                        </select>
                    </div>

                    <div style="display:flex;gap:8px;">
                        <button type="submit" class="btn-primary" style="flex:1;">Apply</button>
                        <a href="events.php" class="btn-outline">Reset</a>
                    </div>
                </form>
            </aside>

            <!-- Results -->
            <section>
                <div class="results-topbar">
                    <p>Showing <strong><?php echo count($events); ?></strong> approved event<?php echo count($events) === 1 ? '' : 's'; ?></p>
                </div>

                <?php if (count($events) === 0): ?>
                    <div class="empty-state">
                        <h3>No events matched your filters</h3>
                        <p style="margin:8px 0 18px;">Try clearing a category or broadening your search keyword.</p>
                        <a href="events.php" class="btn-primary">Show All Events</a>
                    </div>
                <?php else: ?>
                    <div class="events-results-grid">
                        <?php foreach ($events as $ev): ?>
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
                                    <span>&#127915; <?php echo max(0, (int)$ev['max_participants'] - (int)$ev['reg_count']); ?> seats left</span>
                                </div>
                            </div>
                        </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
</body>
</html>
