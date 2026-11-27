<?php
// Expects $orgPage ('dashboard', 'add', 'manage', 'registrations')
$orgPage = $orgPage ?? '';
$orgName = $_SESSION['organizer_name'] ?? 'Organizer';
$clubOrg = $_SESSION['club_organization'] ?? 'UIU Club';
$flash   = get_flash();
?>
<header class="dash-topbar">
    <a href="dashboard.php" class="dash-brand">
        <img src="../assets/img/logo/evento_logo.png" alt="Evento">
        <span class="dash-brand-tag">Organizer Panel</span>
    </a>
    <div class="dash-top-right">
        <a href="../index.php" class="view-site">View Public Site &nearr;</a>
        <span><?php echo e($orgName); ?> (<?php echo e($clubOrg); ?>)</span>
    </div>
</header>
<div class="dash-shell">
    <aside class="dash-sidebar">
        <ul class="dash-menu">
            <li><a href="dashboard.php" class="<?php echo $orgPage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="add_event.php" class="<?php echo $orgPage === 'add' ? 'active' : ''; ?>">+ Add New Event</a></li>
            <li><a href="manage_events.php" class="<?php echo $orgPage === 'manage' ? 'active' : ''; ?>">Manage My Events</a></li>
            <li><a href="view_registrations.php" class="<?php echo $orgPage === 'registrations' ? 'active' : ''; ?>">View Registrations</a></li>
            <li><a href="logout.php" class="logout-link">Logout</a></li>
        </ul>
    </aside>
    <main class="dash-content">
        <?php if ($flash): ?>
            <div class="flash-bar <?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
