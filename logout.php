<?php
session_start();

// Hapus semua data session
$_SESSION = array();

// Jika menggunakan cookie session, hapus cookie session
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params['path'], $params['domain'],
        $params['secure'], $params['httponly']
    );
}

session_destroy();

// Redirect ke halaman login
header('Location: loginuser.php');
exit;
?>