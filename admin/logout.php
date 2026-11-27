<?php
require_once '../config/helpers.php';
unset($_SESSION['admin_id'], $_SESSION['admin_name']);
set_flash('info', 'Logged out of Admin Panel.');
header("Location: login.php");
exit();
?>
