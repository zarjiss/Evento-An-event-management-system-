<?php $basePrefix = $basePrefix ?? ''; ?>
<footer class="site-footer">
    <div class="footer-grid">
        <div class="footer-col">
            <h2 class="footer-brand">Evento</h2>
            <p class="footer-desc">Evento is United International University's unified event management platform — discover campus hackathons, seminars, workshops, sports tournaments, and cultural nights in one place.</p>
            <div class="footer-portals">
                <a href="<?php echo $basePrefix; ?>organizer/login.php">Organizer Portal</a>
                <span>&middot;</span>
                <a href="<?php echo $basePrefix; ?>admin/login.php">Admin Portal</a>
            </div>
        </div>
        <div class="footer-col">
            <h3>Plan Events</h3>
            <ul>
                <li><a href="<?php echo $basePrefix; ?>list_your_event.php">Create &amp; Host Event</a></li>
                <li><a href="<?php echo $basePrefix; ?>organizer/register.php">Register as Organizer</a></li>
                <li><a href="<?php echo $basePrefix; ?>events.php?price=free">Free Campus Events</a></li>
                <li><a href="<?php echo $basePrefix; ?>events.php?price=paid">Paid Competitions</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Explore Evento</h3>
            <ul>
                <li><a href="<?php echo $basePrefix; ?>index.php">Home</a></li>
                <li><a href="<?php echo $basePrefix; ?>events.php">Find Events</a></li>
                <li><a href="<?php echo $basePrefix; ?>index.php#clubs-section">UIU Clubs</a></li>
                <li><a href="<?php echo $basePrefix; ?>about.php">About &amp; Contact</a></li>
                <li><a href="<?php echo $basePrefix; ?>user_profile.php">My Tickets</a></li>
            </ul>
        </div>
        <div class="footer-col">
            <h3>Stay In The Loop</h3>
            <p class="footer-desc">Join our UIU mailing list for alerts on upcoming hackathons, workshops, and concerts.</p>
            <form class="newsletter-form" id="newsletterForm" data-endpoint="<?php echo $basePrefix; ?>api_newsletter.php">
                <input type="email" name="email" id="newsletterEmail" placeholder="Enter your UIU email..." required>
                <button type="submit">Subscribe</button>
            </form>
            <p class="newsletter-msg" id="newsletterMsg"></p>
        </div>
    </div>
    <div class="footer-bottom">
        <p>Copyright &copy; <?php echo date('Y'); ?> Evento &mdash; United International University Event Management System.</p>
    </div>
</footer>
<script src="<?php echo $basePrefix; ?>assets/js/main.js"></script>
