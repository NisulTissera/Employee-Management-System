<?php

require_once dirname(__FILE__) . '/config/auth.php';

// Check authentication and session timeout.
requireLogin();

// Validate permitted roles.
$allowedRoles = ['admin', 'hr', 'employee'];

if (!in_array($GLOBALS['_SESSION']['role'], $allowedRoles, true)) {

    $GLOBALS['_SESSION'] = [];

    if (ini_get('session.use_cookies')) {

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

    header("Location: index.php");
    exit();
}

// Redirect based on role.
if ($GLOBALS['_SESSION']['role'] === 'admin') {

    header("Location: admin/manage_users.php");

} elseif ($GLOBALS['_SESSION']['role'] === 'hr') {

    header("Location: hr/dashboard.php");

} elseif ($GLOBALS['_SESSION']['role'] === 'employee') {

    header("Location: employee/profile.php");
}

exit();

?>