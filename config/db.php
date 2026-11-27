<?php
// Evento - Database Configuration (XAMPP default: root / empty password)
$DB_HOST = "localhost";
$DB_USER = "root";
$DB_PASS = "";
$DB_NAME = "Evento";

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);

if (!$conn) {
    http_response_code(500);
    die('<div style="font-family:Arial,sans-serif;max-width:620px;margin:60px auto;padding:28px;border-radius:12px;background:#fff7ec;border:1px solid #EE910F;color:#222;">
        <h2 style="color:#d9530f;margin-top:0;">Evento Database Connection Failed</h2>
        <p>Could not connect to MySQL database <strong>Evento</strong>.</p>
        <ol style="line-height:1.8;">
            <li>Start <strong>Apache</strong> and <strong>MySQL</strong> in XAMPP / WAMP.</li>
            <li>Open <strong>phpMyAdmin</strong> and import <code>database/evento.sql</code>.</li>
            <li>Update credentials in <code>config/db.php</code> if needed.</li>
        </ol>
        <p style="font-size:13px;color:#666;">Error: ' . htmlspecialchars(mysqli_connect_error()) . '</p>
    </div>');
}
mysqli_set_charset($conn, "utf8mb4");
?>
