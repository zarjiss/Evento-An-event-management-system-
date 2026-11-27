<?php
$activePage = $activePage ?? '';
$basePrefix = $basePrefix ?? '';
$flash = get_flash();
?>
<header class="site-navbar">
    <div class="nav-container">
        <a href="<?php echo $basePrefix; ?>index.php" class="nav-brand">
            <img src="<?php echo $basePrefix; ?>assets/img/logo/evento_logo.png" alt="Evento Logo">
        </a>
        <button class="nav-toggle" id="navToggle" aria-label="Toggle menu"><span></span><span></span><span></span></button>
        <nav class="nav-links" id="navLinks">
            <a href="<?php echo $basePrefix; ?>index.php" class="<?php echo $activePage === 'home' ? 'active' : ''; ?>">Home</a>
            <a href="<?php echo $basePrefix; ?>events.php" class="<?php echo $activePage === 'events' ? 'active' : ''; ?>">Find Events</a>
            <a href="<?php echo $basePrefix; ?>index.php#clubs-section" class="<?php echo $activePage === 'clubs' ? 'active' : ''; ?>">Clubs</a>
            <a href="<?php echo $basePrefix; ?>list_your_event.php" class="<?php echo $activePage === 'host' ? 'active' : ''; ?>">List Event</a>
            <a href="<?php echo $basePrefix; ?>about.php" class="<?php echo $activePage === 'about' ? 'active' : ''; ?>">About Us</a>
            <?php if (!empty($_SESSION['student_id'])): ?>
                <a href="<?php echo $basePrefix; ?>user_profile.php" class="<?php echo $activePage === 'profile' ? 'active' : ''; ?>">My Profile</a>
            <?php elseif (!empty($_SESSION['organizer_id'])): ?>
                <a href="<?php echo $basePrefix; ?>organizer/dashboard.php">Organizer Panel</a>
            <?php elseif (!empty($_SESSION['admin_id'])): ?>
                <a href="<?php echo $basePrefix; ?>admin/dashboard.php">Admin Panel</a>
            <?php endif; ?>
        </nav>
        <div class="nav-auth">
            <?php if (!empty($_SESSION['student_id'])): ?>
                <a href="<?php echo $basePrefix; ?>user_profile.php" class="user-pill"><span class="user-dot"></span><?php echo e(explode(' ', $_SESSION['student_name'] ?? 'Student')[0]); ?></a>
                <a href="<?php echo $basePrefix; ?>logout.php" class="btn-outline">Log Out</a>
            <?php elseif (!empty($_SESSION['organizer_id'])): ?>
                <a href="<?php echo $basePrefix; ?>organizer/dashboard.php" class="btn-primary">Dashboard</a>
                <a href="<?php echo $basePrefix; ?>logout.php" class="btn-outline">Log Out</a>
            <?php elseif (!empty($_SESSION['admin_id'])): ?>
                <a href="<?php echo $basePrefix; ?>admin/dashboard.php" class="btn-primary">Admin</a>
                <a href="<?php echo $basePrefix; ?>logout.php" class="btn-outline">Log Out</a>
            <?php else: ?>
                <a href="<?php echo $basePrefix; ?>login.php" class="btn-outline">Log-in</a>
                <a href="<?php echo $basePrefix; ?>register.php" class="btn-primary">Sign-up</a>
            <?php endif; ?>
        </div>
    </div>
</header>
<?php if ($flash): ?>
<div class="flash-banner flash-<?php echo e($flash['type']); ?>" id="flashBanner">
    <div class="flash-inner">
        <span><?php echo e($flash['message']); ?></span>
        <button type="button" class="flash-close" onclick="this.closest('#flashBanner').remove()">&times;</button>
    </div>
</div>
<?php endif; ?>
