<?php

require_once __DIR__ . '/../config/auth.php';

// Only administrators can access this page.
requireRole('admin');

require_once __DIR__ . '/../config/db.php';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';
$success = '';

// Handle form submissions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {

        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");

    }

    // Add User.
    if (isset($_POST['add'])) {

        $username = trim($_POST['username'] ?? '');
        $plainPassword = $_POST['password'] ?? '';
        $role = $_POST['role'] ?? '';

        // Validate username.
        if (
            $username === '' ||
            strlen($username) > 50 ||
            !preg_match('/^[a-zA-Z0-9_.-]+$/', $username)
        ) {

            $error = "Please enter a valid username (maximum 50 characters; letters, numbers, dots, underscores and hyphens only).";

        } elseif (
            !is_string($plainPassword) ||
            strlen($plainPassword) < 8 ||
            strlen($plainPassword) > 72
        ) {

            $error = "Password must contain between 8 and 72 characters.";

        } elseif (!in_array($role, ['hr', 'employee'], true)) {

            $error = "Invalid user role selected.";

        } else {

            // Hash password securely.
            $passwordHash = password_hash(
                $plainPassword,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users (username, password, role)
                 VALUES (?, ?, ?)"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "sss",
                    $username,
                    $passwordHash,
                    $role
                );

                if ($stmt->execute()) {

                    header("Location: manage_users.php?added=1");
                    exit();

                } else {

                    if ($stmt->errno === 1062) {
                        $error = "This username already exists.";
                    } else {
                        error_log("User creation failed: " . $stmt->error);
                        $error = "Unable to create user. Please try again.";
                    }
                }

                $stmt->close();

            } else {

                error_log("User creation query failed: " . $conn->error);
                $error = "Unable to process your request.";
            }
        }
    }

    // Delete User.
    elseif (isset($_POST['delete'])) {

        $id = filter_var(
            $_POST['user_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if ($id === false || $id === null || $id <= 0) {

            $error = "Invalid user selected.";

        } else {

            $stmt = $conn->prepare(
                "DELETE FROM users
                 WHERE id = ? AND username <> ?"
            );

            if ($stmt) {

                $currentUsername = $_SESSION['username'];

                $stmt->bind_param(
                    "is",
                    $id,
                    $currentUsername
                );

                if ($stmt->execute()) {

                    if ($stmt->affected_rows > 0) {

                        header("Location: manage_users.php?deleted=1");
                        exit();

                    } else {

                        $error = "User not found or you cannot delete your own account.";
                    }

                } else {

                    error_log("User deletion failed: " . $stmt->error);
                    $error = "Unable to delete user.";
                }

                $stmt->close();

            } else {

                error_log("User deletion query failed: " . $conn->error);
                $error = "Unable to process your request.";
            }
        }
    }
}

// Success messages after redirect.
if (isset($_GET['added'])) {
    $success = "User created successfully.";
}

if (isset($_GET['deleted'])) {
    $success = "User deleted successfully.";
}

// Retrieve users.
$result = $conn->query(
    "SELECT id, username, role FROM users ORDER BY id ASC"
);

if (!$result) {
    error_log("User retrieval failed: " . $conn->error);
    die("Unable to retrieve users.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Manage Users</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container mt-4">

    <h2 class="text-primary mb-4">👤 Admin</h2>

    <!-- Success Message -->
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <!-- Add User Form -->
<form method="POST" class="row g-3 mb-4">

    <input
        type="hidden"
        name="csrf_token"
        value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
    >

    <div class="col-md-4">
        <input
            type="text"
            name="username"
            placeholder="Username"
            class="form-control"
            maxlength="50"
            required
        >
    </div>

    <div class="col-md-4">
        <input
            type="password"
            name="password"
            placeholder="Password (minimum 8 characters)"
            class="form-control"
            minlength="8"
            maxlength="72"
            required
        >
    </div>

    <div class="col-md-3">
        <select name="role" class="form-select" required>
            <option value="hr">HR Manager</option>
            <option value="employee">Employee</option>
        </select>
    </div>

    <div class="col-md-1">
        <button
            type="submit"
            name="add"
            class="btn btn-primary w-100"
        >
            Add
        </button>
    </div>

</form>

<!-- Users Table -->
<table class="table table-bordered table-striped text-center">

    <thead class="table-dark">
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Action</th>
        </tr>
    </thead>

    <tbody>

    <?php while ($row = $result->fetch_assoc()): ?>

        <tr>
            <td><?= (int) $row['id'] ?></td>

            <td>
                <?= htmlspecialchars($row['username'], ENT_QUOTES, 'UTF-8') ?>
            </td>

            <td>
                <span class="badge bg-info text-dark">
                    <?= htmlspecialchars(ucfirst($row['role']), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </td>

            <td>

                <?php if ($row['username'] !== $_SESSION['username']): ?>

                    <form
                        method="POST"
                        action="manage_users.php"
                        onsubmit="return confirm('Delete this user?');"
                    >

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <input
                            type="hidden"
                            name="user_id"
                            value="<?= (int) $row['id'] ?>"
                        >

                        <button
                            type="submit"
                            name="delete"
                            class="btn btn-sm btn-danger"
                        >
                            Delete
                        </button>

                    </form>

                <?php else: ?>

                    <span class="text-muted">Current account</span>

                <?php endif; ?>

            </td>
        </tr>

    <?php endwhile; ?>

    </tbody>

</table>

<a href="../logout.php" class="btn btn-secondary">
    Logout
</a>

</div>

</body>
</html>