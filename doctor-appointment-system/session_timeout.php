<?php
// Auto-logout pas 15 min pa aktivitet.
// Përfshi këtë file menjëherë pas session_start().
$__timeout_seconds = 15 * 60;

if (session_status() === PHP_SESSION_ACTIVE) {
    if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY']) > $__timeout_seconds) {
        session_unset();
        session_destroy();

        // gjej root e projektit: /project/...
        $script = $_SERVER['SCRIPT_NAME'] ?? '';
        $parts = explode('/', trim($script, '/'));
        $project = $parts[0] ?? '';
        $target = '/' . $project . '/login.php?timeout=1';

        header("Location: " . $target);
        exit;
    }
    $_SESSION['LAST_ACTIVITY'] = time();
}
?>