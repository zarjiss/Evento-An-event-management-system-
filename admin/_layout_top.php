<?php
$adminPage = $adminPage ?? '';
$adminName = $_SESSION['admin_name'] ?? 'Admin';
$flash     = get_flash();
?>
<header class="dash-topbar">
    <a href="dashboard.php" class="dash-brand">
        <img src="../assets/img/logo/evento_logo.png" alt="Evento">
        <span class="dash-brand-tag" style="background:#1d2940;">Admin Panel</span>
    </a>
    <div class="dash-top-right">
        <a href="../index.php" class="view-site">View Public Site &nearr;</a>
        <span>Welcome, <?php echo e($adminName); ?></span>
    </div>
</header>
<div class="dash-shell">
    <aside class="dash-sidebar">
        <ul class="dash-menu">
            <li><a href="dashboard.php" class="<?php echo $adminPage === 'dashboard' ? 'active' : ''; ?>">Dashboard</a></li>
            <li><a href="manage_events.php" class="<?php echo $adminPage === 'events' ? 'active' : ''; ?>">Manage Events</a></li>
            <li><a href="manage_organizers.php" class="<?php echo $adminPage === 'organizers' ? 'active' : ''; ?>">Manage Organizers</a></li>
            <li><a href="payment_report.php" class="<?php echo $adminPage === 'payments' ? 'active' : ''; ?>">Payment Report</a></li>
            <li><a href="logout.php" class="logout-link">Logout</a></li>
        </ul>
    </aside>
    <main class="dash-content">
        <?php if ($flash): ?>
            <div class="flash-bar <?php echo e($flash['type']); ?>"><?php echo e($flash['message']); ?></div>
        <?php endif; ?>
