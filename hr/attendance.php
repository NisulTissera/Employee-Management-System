<?php

require_once __DIR__ . '/../config/auth.php';

// Only HR users can access this page.
requireRole('hr');

require_once __DIR__ . '/../config/db.php';

// Fetch all attendance records with employee information.
$sql = "SELECT a.*, e.name, e.email, e.department, e.position
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        ORDER BY a.date DESC, a.start_time DESC";

$records = $conn->query($sql);

if (!$records) {
    error_log("Attendance retrieval failed: " . $conn->error);
    die("Unable to retrieve attendance records.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR - Attendance Monitor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <span class="navbar-brand">EMS - HR</span>
        <a href="../logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">Logout</a>
    </div>
</nav>

<div class="container bg-white p-4 rounded shadow">

    <h2 class="text-primary mb-3">📊 Employees Attendance</h2>

    <table class="table table-bordered table-striped">

        <thead>
            <tr>
                <th>Employee Name</th>
                <th>Email</th>
                <th>Department</th>
                <th>Position</th>
                <th>Date</th>
                <th>Status</th>
                <th>Start Time</th>
                <th>End Time</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = $records->fetch_assoc()): ?>

            <tr>
                <td><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['position'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['date'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['start_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['end_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

    <a href="dashboard.php" class="btn btn-secondary">Back</a>

</div>

</body>
</html>