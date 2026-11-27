<?php
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/db.php';

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool {
    return isset($_SESSION['csrf_token']) && is_string($token) && hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash(): ?array {
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function verify_user_password(mysqli $conn, string $plain, string $stored, string $table, string $idCol, $idVal): bool {
    $valid = false;
    $needsUpgrade = false;
    if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$') || str_starts_with($stored, '$argon2')) {
        $valid = password_verify($plain, $stored);
        $needsUpgrade = $valid && password_needs_rehash($stored, PASSWORD_DEFAULT);
    } elseif (str_starts_with($stored, 'sha256:')) {
        $valid = hash_equals(substr($stored, 7), hash('sha256', $plain));
        $needsUpgrade = $valid;
    } else {
        $valid = hash_equals($stored, $plain);
        $needsUpgrade = $valid;
    }
    if ($valid && $needsUpgrade) {
        $newHash = password_hash($plain, PASSWORD_DEFAULT);
        $allowed = ['student' => 'student_id', 'organizer' => 'organizer_id', 'admin' => 'admin_id'];
        if (isset($allowed[$table]) && $allowed[$table] === $idCol) {
            $stmt = mysqli_prepare($conn, "UPDATE `$table` SET `password` = ? WHERE `$idCol` = ?");
            if ($stmt) {
                $idStr = (string)$idVal;
                mysqli_stmt_bind_param($stmt, "ss", $newHash, $idStr);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
            }
        }
    }
    return $valid;
}

function require_student(string $redirect = 'login.php'): void {
    if (empty($_SESSION['student_id'])) {
        set_flash('warning', 'Please log in with your student account to continue.');
        header("Location: $redirect");
        exit();
    }
}

function require_organizer(string $redirect = 'login.php'): void {
    if (empty($_SESSION['organizer_id'])) {
        set_flash('warning', 'Please log in to the Organizer Portal.');
        header("Location: $redirect");
        exit();
    }
}

function require_admin(string $redirect = 'login.php'): void {
    if (empty($_SESSION['admin_id'])) {
        set_flash('warning', 'Please log in to the Admin Panel.');
        header("Location: $redirect");
        exit();
    }
}

function format_price($amount): string {
    $val = (float)$amount;
    return $val <= 0 ? 'Free' : number_format($val, 2) . ' BDT';
}

function format_date(?string $date): string {
    if (empty($date)) return 'TBA';
    return date('d M Y', strtotime($date));
}

function format_time(?string $time): string {
    if (empty($time)) return '';
    return date('g:i A', strtotime($time));
}

function event_image_url(?string $path, string $prefix = ''): string {
    if (empty($path)) return $prefix . 'assets/img/events/hackday.jpg';
    $clean = str_replace('\\', '/', trim($path));
    if (str_starts_with($clean, 'http://') || str_starts_with($clean, 'https://') || str_starts_with($clean, 'data:')) {
        return $clean;
    }
    return $prefix . ltrim($clean, '/');
}

function upload_event_image(array $file, string $destFolder = 'assets/uploads/events'): ?string {
    if (empty($file['name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return null;
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) return null;
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) return null;
    $absDir = dirname(__DIR__) . '/' . trim($destFolder, '/');
    if (!is_dir($absDir)) mkdir($absDir, 0775, true);
    $safeName = 'evt_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], $absDir . '/' . $safeName)) {
        return trim($destFolder, '/') . '/' . $safeName;
    }
    return null;
}

function generate_ticket_code(int $eventId, string $studentId): string {
    $suffix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $studentId), -4));
    return 'EVT-' . date('Y') . '-' . str_pad((string)$eventId, 4, '0', STR_PAD_LEFT) . '-' . $suffix . '-' . strtoupper(bin2hex(random_bytes(2)));
}
?>
