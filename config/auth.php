<?php

// Start session if not already started.
if (session_status() === PHP_SESSION_NONE) {

    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);

    session_start();
}

// Session timeout: 30 minutes.
define('SESSION_TIMEOUT', 1800);

// Check session authentication.
function requireLogin() {

    if (
        !isset($_SESSION['username']) ||
        !isset($_SESSION['role']) ||
        !isset($_SESSION['last_activity'])
    ) {

        session_unset();
        session_destroy();

        header("Location: /ems-lanka/index.php");
        exit();
    }

    // Check session inactivity.
    if (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT) {

        $_SESSION = [];

        if (ini_get("session.use_cookies")) {

            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        header("Location: /ems-lanka/index.php?timeout=1");
        exit();
    }

    // Update last activity time.
    $_SESSION['last_activity'] = time();
}

// Check user role.
function requireRole($role) {

    requireLogin();

    if ($_SESSION['role'] !== $role) {

        http_response_code(403);
        exit("Access denied.");
    }
}

?>