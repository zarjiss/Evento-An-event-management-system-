<?php
require_once 'config/helpers.php';
require_student();
$activePage = 'profile';

$studentId = $_SESSION['student_id'];

// Load student core record
$stmt = mysqli_prepare($conn, "SELECT student_id, full_name, dept, email FROM student WHERE student_id = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $studentId);
mysqli_stmt_execute($stmt);
$student = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
if (!$student) {
    header("Location: logout.php");
    exit();
}

// Handle POST actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_photo') {
        header('Content-Type: application/json');
        if (!verify_csrf($_POST['csrf_token'] ?? '')) {
            echo json_encode(['ok' => false, 'message' => 'Session expired. Reload page.']);
            exit();
        }
        $photo = $_POST['profile_photo'] ?? '';
        if (!str_starts_with($photo, 'data:image/')) {
            echo json_encode(['ok' => false, 'message' => 'Invalid image format.']);
            exit();
        }
        $pStmt = mysqli_prepare($conn, "INSERT INTO student_profile (student_id, profile_photo) VALUES (?, ?) ON DUPLICATE KEY UPDATE profile_photo = VALUES(profile_photo)");
        mysqli_stmt_bind_param($pStmt, "ss", $studentId, $photo);
        $ok = mysqli_stmt_execute($pStmt);
        echo json_encode(['ok' => $ok, 'message' => $ok ? 'Profile photo updated!' : 'Could not save photo.']);
        exit();
    }

    if (!verify_csrf($_POST['csrf_token'] ?? '')) {
        set_flash('error', 'Invalid CSRF token. Please try again.');
        header("Location: user_profile.php");
        exit();
    }

    if ($action === 'save_personal') {
        $phone = trim($_POST['phone'] ?? '') ?: null;
        $dob   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['date_of_birth'] ?? '') ? $_POST['date_of_birth'] : null;
        $gender = in_array($_POST['gender'] ?? '', ['Male', 'Female', 'Other'], true) ? $_POST['gender'] : null;
        $bio = trim($_POST['bio'] ?? '') ?: null;

        $up = mysqli_prepare($conn, "
            INSERT INTO student_profile (student_id, phone, date_of_birth, gender, bio)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE phone=VALUES(phone), date_of_birth=VALUES(date_of_birth), gender=VALUES(gender), bio=VALUES(bio)
        ");
        mysqli_stmt_bind_param($up, "sssss", $studentId, $phone, $dob, $gender, $bio);
        mysqli_stmt_execute($up);
        set_flash('success', 'Personal information saved!');
        header("Location: user_profile.php");
        exit();
    }

    if ($action === 'save_education') {
        $address = trim($_POST['address'] ?? '') ?: null;
        $city    = trim($_POST['city'] ?? '') ?: null;
        $country = trim($_POST['country'] ?? '') ?: null;
        $batch   = trim($_POST['batch'] ?? '') ?: null;

        $up = mysqli_prepare($conn, "
            INSERT INTO student_profile (student_id, address, city, country, batch)
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE address=VALUES(address), city=VALUES(city), country=VALUES(country), batch=VALUES(batch)
        ");
        mysqli_stmt_bind_param($up, "sssss", $studentId, $address, $city, $country, $batch);
        mysqli_stmt_execute($up);
        set_flash('success', 'Address & education details saved!');
        header("Location: user_profile.php");
        exit();
    }

    if ($action === 'cancel_registration') {
        $evId = (int)($_POST['event_id'] ?? 0);
        $cStmt = mysqli_prepare($conn, "UPDATE event_registration SET status = 'Cancelled' WHERE student_id = ? AND event_id = ?");
        mysqli_stmt_bind_param($cStmt, "si", $studentId, $evId);
        mysqli_stmt_execute($cStmt);
        set_flash('warning', 'Your event registration has been cancelled.');
        header("Location: user_profile.php");
        exit();
    }
}

// Load profile
$profile = ['phone'=>'','date_of_birth'=>'','gender'=>'','address'=>'','city'=>'Dhaka','country'=>'Bangladesh','batch'=>'','bio'=>'','profile_photo'=>''];
$prStmt = mysqli_prepare($conn, "SELECT * FROM student_profile WHERE student_id = ? LIMIT 1");
mysqli_stmt_bind_param($prStmt, "s", $studentId);
mysqli_stmt_execute($prStmt);
$prRow = mysqli_fetch_assoc(mysqli_stmt_get_result($prStmt));
if ($prRow) $profile = array_merge($profile, $prRow);

// Load registered events
$regs = [];
$rStmt = mysqli_prepare($conn, "
    SELECT er.registration_id, er.ticket_code, er.status AS reg_status, er.registration_date,
           e.event_id, e.event_name, e.event_date, e.location, e.ticket_price,
           p.payment_status, p.amount, p.payment_method
    FROM event_registration er
    JOIN event e ON er.event_id = e.event_id
    LEFT JOIN payment p ON p.registration_id = er.registration_id
    WHERE er.student_id = ?
    ORDER BY er.registration_date DESC
");
mysqli_stmt_bind_param($rStmt, "s", $studentId);
mysqli_stmt_execute($rStmt);
$rRes = mysqli_stmt_get_result($rStmt);
if ($rRes) while ($r = mysqli_fetch_assoc($rRes)) $regs[] = $r;

$activeRegsCount = count(array_filter($regs, fn($x) => $x['reg_status'] === 'Registered'));
$totalSpent = array_reduce($regs, fn($carry, $x) => $carry + (($x['payment_status'] === 'Paid') ? (float)$x['amount'] : 0), 0.0);
$photoSrc = !empty($profile['profile_photo']) ? $profile['profile_photo'] : 'assets/img/logo/default-avatar.svg';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile &mdash; Evento</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/profile.css">
</head>
<body>
<?php include 'includes/navbar.php'; ?>
<input type="hidden" id="profileCsrf" value="<?php echo e(csrf_token()); ?>">

<main class="profile-wrap">
    <aside class="profile-sidebar">
        <div class="photo-box">
            <img id="profilePhotoPreview" src="<?php echo e($photoSrc); ?>" alt="Profile Photo">
        </div>
        <label class="upload-photo-btn">
            Change Photo
            <input type="file" id="photoFileInput" accept="image/*">
        </label>
        <p id="photoStatus" style="font-size:12px;margin-top:6px;min-height:16px;color:#667085;"></p>

        <h1><?php echo e($student['full_name']); ?></h1>
        <p class="profile-sid">ID: <?php echo e($student['student_id']); ?></p>
        <p class="profile-email"><?php echo e($student['email']); ?></p>
        <div class="profile-badge"><span class="user-dot"></span> Active UIU Student</div>

        <div class="profile-stats">
            <div class="p-stat"><strong><?php echo $activeRegsCount; ?></strong><span>Active Tickets</span></div>
            <div class="p-stat"><strong><?php echo number_format($totalSpent, 0); ?> &#2547;</strong><span>Total Paid</span></div>
        </div>
    </aside>

    <section class="profile-main">
        <!-- Personal Information -->
        <form method="POST" action="user_profile.php" id="personalCardForm" class="profile-card profile-form">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_personal">
            <div class="profile-card-head">
                <h2>Personal Information</h2>
                <button type="button" class="edit-toggle-btn" data-edit-card="personalCardForm">Edit</button>
            </div>
            <div class="info-grid">
                <div class="info-field"><label>Full Name <small>Fixed</small></label><input type="text" value="<?php echo e($student['full_name']); ?>" readonly class="fixed-field"></div>
                <div class="info-field"><label>Student ID <small>Fixed</small></label><input type="text" value="<?php echo e($student['student_id']); ?>" readonly class="fixed-field"></div>
                <div class="info-field"><label>University Email <small>Fixed</small></label><input type="email" value="<?php echo e($student['email']); ?>" readonly class="fixed-field"></div>
                <div class="info-field"><label>Phone Number <small>Optional</small></label><input type="tel" name="phone" value="<?php echo e($profile['phone']); ?>" placeholder="017XXXXXXXX" readonly></div>
                <div class="info-field"><label>Date of Birth <small>Optional</small></label><input type="date" name="date_of_birth" value="<?php echo e($profile['date_of_birth']); ?>" readonly></div>
                <div class="info-field">
                    <label>Gender <small>Optional</small></label>
                    <select name="gender" disabled>
                        <option value="">Select gender</option>
                        <?php foreach (['Male', 'Female', 'Other'] as $g): ?>
                            <option value="<?php echo $g; ?>" <?php echo $profile['gender'] === $g ? 'selected' : ''; ?>><?php echo $g; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="info-field full"><label>About Me / Bio <small>Optional</small></label><textarea name="bio" rows="3" readonly placeholder="Write a short bio..."><?php echo e($profile['bio']); ?></textarea></div>
            </div>
            <div class="save-row"><button type="submit" class="btn-primary">Save Personal Info</button></div>
        </form>

        <!-- Education & Address -->
        <form method="POST" action="user_profile.php" id="eduCardForm" class="profile-card profile-form">
            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
            <input type="hidden" name="action" value="save_education">
            <div class="profile-card-head">
                <h2>Education &amp; Address</h2>
                <button type="button" class="edit-toggle-btn" data-edit-card="eduCardForm">Edit</button>
            </div>
            <div class="info-grid">
                <div class="info-field"><label>University <small>Fixed</small></label><input type="text" value="United International University" readonly class="fixed-field"></div>
                <div class="info-field"><label>Department <small>Fixed</small></label><input type="text" value="<?php echo e($student['dept']); ?>" readonly class="fixed-field"></div>
                <div class="info-field"><label>Batch / Trimester <small>Optional</small></label><input type="text" name="batch" value="<?php echo e($profile['batch']); ?>" placeholder="e.g., Spring 2023" readonly></div>
                <div class="info-field"><label>Address <small>Optional</small></label><input type="text" name="address" value="<?php echo e($profile['address']); ?>" placeholder="Street address" readonly></div>
                <div class="info-field"><label>City <small>Optional</small></label><input type="text" name="city" value="<?php echo e($profile['city']); ?>" readonly></div>
                <div class="info-field"><label>Country <small>Optional</small></label><input type="text" name="country" value="<?php echo e($profile['country']); ?>" readonly></div>
            </div>
            <div class="save-row"><button type="submit" class="btn-primary">Save Education Info</button></div>
        </form>

        <!-- Registered Events Table -->
        <div class="profile-card">
            <div class="profile-card-head">
                <h2>My Registered Events &amp; Tickets</h2>
                <a href="events.php" class="btn-outline" style="padding:6px 14px;font-size:13px;">+ Browse Events</a>
            </div>
            <div style="overflow-x:auto;">
                <table class="reg-table">
                    <thead>
                        <tr>
                            <th>Event</th>
                            <th>Date</th>
                            <th>Status</th>
                            <th>Payment</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($regs) === 0): ?>
                            <tr><td colspan="5" style="text-align:center;color:#667085;padding:24px;">You haven't registered for any events yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($regs as $r): ?>
                            <tr>
                                <td>
                                    <a href="event_details.php?id=<?php echo (int)$r['event_id']; ?>" style="font-weight:700;color:#1d2940;text-decoration:none;"><?php echo e($r['event_name']); ?></a>
                                    <div style="font-size:12px;color:#667085;"><?php echo e($r['ticket_code']); ?></div>
                                </td>
                                <td><?php echo e(format_date($r['event_date'])); ?></td>
                                <td><span class="badge <?php echo $r['reg_status'] === 'Registered' ? 'badge-green' : 'badge-orange'; ?>"><?php echo e($r['reg_status']); ?></span></td>
                                <td><?php echo e($r['payment_status'] ?? 'Free'); ?> (<?php echo e(format_price($r['amount'] ?? $r['ticket_price'])); ?>)</td>
                                <td style="white-space:nowrap;">
                                    <?php if ($r['reg_status'] === 'Registered'): ?>
                                        <a href="invoice.php?event_id=<?php echo (int)$r['event_id']; ?>" class="ticket-btn">E-Ticket</a>
                                        <form method="POST" action="user_profile.php" style="display:inline;" onsubmit="return confirm('Cancel your registration for this event?');">
                                            <input type="hidden" name="csrf_token" value="<?php echo e(csrf_token()); ?>">
                                            <input type="hidden" name="action" value="cancel_registration">
                                            <input type="hidden" name="event_id" value="<?php echo (int)$r['event_id']; ?>">
                                            <button type="submit" class="cancel-btn">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <a href="book_event.php?id=<?php echo (int)$r['event_id']; ?>" class="ticket-btn" style="background:#EE910F;">Re-Book</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>

<?php include 'includes/footer.php'; ?>
<script src="assets/js/profile.js"></script>
</body>
</html>
