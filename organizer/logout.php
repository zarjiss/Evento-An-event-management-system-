<?php
require_once '../config/helpers.php';
unset($_SESSION['organizer_id'], $_SESSION['organizer_name'], $_SESSION['club_organization']);
set_flash('info', 'Logged out of Organizer Portal.');
header("Location: login.php");
exit();
?>
