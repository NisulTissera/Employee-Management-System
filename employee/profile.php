<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('employee');

require_once __DIR__ . '/../config/db.php';

$user = $_SESSION['username'];

// Find employee by email or name.
$stmt = $conn->prepare(
    "SELECT id, name, email, department, position, salary
     FROM employees
     WHERE email = ? OR name = ?
     LIMIT 1"
);

if (!$stmt) {
    error_log("Employee profile query preparation failed: " . $conn->error);
    die("Unable to load employee profile.");
}

$stmt->bind_param("ss", $user, $user);

if (!$stmt->execute()) {
    error_log("Employee profile query failed: " . $stmt->error);
    die("Unable to load employee profile.");
}

$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Check whether employee record exists.
if (!$emp) {
    http_response_code(404);
    die("Employee record not found. Please contact HR.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Employee Profile</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">

    <div class="container-fluid">

        <span class="navbar-brand">
            EMS - Employee
        </span>

        <a
            href="../logout.php"
            class="btn btn-danger btn-sm"
            onclick="return confirmLogout()"
        >
            Logout
        </a>

    </div>

</nav>

<div class="container bg-white p-4 rounded shadow">

    <h2 class="text-primary">
        👤 My Profile
    </h2>

    <table class="table table-bordered mt-3">

        <tr>
            <th>ID</th>
            <td>
                <?= htmlspecialchars((string) $emp['id'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

        <tr>
            <th>Name</th>
            <td>
                <?= htmlspecialchars($emp['name'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

        <tr>
            <th>Email</th>
            <td>
                <?= htmlspecialchars($emp['email'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

        <tr>
            <th>Department</th>
            <td>
                <?= htmlspecialchars($emp['department'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

        <tr>
            <th>Position</th>
            <td>
                <?= htmlspecialchars($emp['position'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

        <tr>
            <th>Salary</th>
            <td>
                Rs. <?= htmlspecialchars((string) $emp['salary'], ENT_QUOTES, 'UTF-8') ?>
            </td>
        </tr>

    </table>

    <a href="leave_request.php" class="btn btn-warning">
        📅 Request Leave
    </a>

    <a href="payslips.php" class="btn btn-success">
        💰 My Payslips
    </a>

    <a href="attendance.php" class="btn btn-info">
        🕒 My Attendance
    </a>

</div>

<script src="../assets/script.js"></script>

</body>
</html>
