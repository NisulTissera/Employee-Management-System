<?php

// Configure session security before starting the session.
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

require_once __DIR__ . '/config/db.php';

// Error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Initialize variables
$username = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {

        $error = "Please enter both username and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, username, password, role
             FROM users
             WHERE username = ?
             LIMIT 1"
        );

        if (!$stmt) {
            error_log("Login query preparation failed: " . $conn->error);
            $error = "Unable to process your login. Please try again.";

        } else {

            $stmt->bind_param("s", $username);
            $stmt->execute();

            $result = $stmt->get_result();
            $user = $result->fetch_assoc();

            $isValid = false;

            if ($user) {

                $storedHash = $user['password'];

                // Check for legacy MD5 passwords.
                if (
                    strlen($storedHash) === 32 &&
                    ctype_xdigit($storedHash)
                ) {

                    $isValid = hash_equals(
                        strtolower($storedHash),
                        md5($password)
                    );

                    // Upgrade MD5 password after successful login.
                    if ($isValid) {

                        $newHash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $updateStmt = $conn->prepare(
                            "UPDATE users SET password = ? WHERE id = ?"
                        );

                        if ($updateStmt) {

                            $updateStmt->bind_param(
                                "si",
                                $newHash,
                                $user['id']
                            );

                            $updateStmt->execute();
                            $updateStmt->close();

                        } else {
                            error_log("Password upgrade failed: " . $conn->error);
                        }
                    }

                } else {

                    // Verify modern password hashes.
                    $isValid = password_verify(
                        $password,
                        $storedHash
                    );

                    // Update hash if PHP's default algorithm changes.
                    if (
                        $isValid &&
                        password_needs_rehash(
                            $storedHash,
                            PASSWORD_DEFAULT
                        )
                    ) {

                        $newHash = password_hash(
                            $password,
                            PASSWORD_DEFAULT
                        );

                        $updateStmt = $conn->prepare(
                            "UPDATE users SET password = ? WHERE id = ?"
                        );

                        if ($updateStmt) {

                            $updateStmt->bind_param(
                                "si",
                                $newHash,
                                $user['id']
                            );

                            $updateStmt->execute();
                            $updateStmt->close();

                        } else {
                            error_log("Password rehash failed: " . $conn->error);
                        }
                    }
                }
            }

            // Record login attempt.
            $logStmt = $conn->prepare(
                "INSERT INTO login_logs
                 (username, success, timestamp)
                 VALUES (?, ?, NOW())"
            );

            if ($logStmt) {

                $logStmt->bind_param(
                    "si",
                    $username,
                    $isValid
                );

                $logStmt->execute();
                $logStmt->close();

            } else {
                error_log("Login logging failed: " . $conn->error);
            }

            if ($isValid && $user) {

                // Validate user role.
                $allowedRoles = [
                    'admin',
                    'hr',
                    'employee'
                ];

                if (in_array($user['role'], $allowedRoles, true)) {

                    // Prevent session fixation.
                    session_regenerate_id(true);

                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['last_activity'] = time();

                    // Redirect based on role.
                    if ($user['role'] === 'admin') {

                        header("Location: admin/manage_users.php");

                    } elseif ($user['role'] === 'hr') {

                        header("Location: hr/dashboard.php");

                    } elseif ($user['role'] === 'employee') {

                        header("Location: employee/profile.php");
                    }

                    exit();

                } else {

                    $error = "Unable to process your login.";
                }

            } else {

                $error = "Invalid username or password.";
            }

            $stmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title> EMS Lanka </title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container mt-5">
    <div class="middle-box d-flex justify-content-center align-items-center" style="height : 70vh;">
        <div class="col-md-4">
            <div class="card shadow">
                <div class="card-body">
                    <h3 class="card-title text-center mb-4">🔐EMS</h3>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="post">
                        <div class="mb-3">
                            <label for="username" class="form-label">Username</label>
                            <input type="text" name="username" id="username" class="form-control" required autofocus>
                        </div>
                        <div class="mb-3">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" name="password" id="password" class="form-control" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
