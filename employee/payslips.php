<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('employee');

require_once __DIR__ . '/../config/db.php';

$user = $_SESSION['username'];

// Find employee by email or name.
$stmt = $conn->prepare(
    "SELECT id FROM employees WHERE email = ? OR name = ? LIMIT 1"
);

if (!$stmt) {
    error_log("Employee lookup preparation failed: " . $conn->error);
    die("Unable to load employee information.");
}

$stmt->bind_param("ss", $user, $user);
$stmt->execute();

$emp = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$emp) {
    http_response_code(404);
    die("Employee record not found. Please contact HR.");
}

$emp_id = (int) $emp['id'];

// Retrieve only the logged-in employee's payroll records.
$result = $conn->prepare(
    "SELECT id, month, amount, generated_at
     FROM payroll
     WHERE employee_id = ?
     ORDER BY id DESC"
);

if (!$result) {
    error_log("Payroll query preparation failed: " . $conn->error);
    die("Unable to load payslips.");
}

$result->bind_param("i", $emp_id);

if (!$result->execute()) {
    error_log("Payroll retrieval failed: " . $result->error);
    die("Unable to load payslips.");
}

$records = $result->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>My Payslips</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <style>
        body {
            padding: 20px;
        }

        .container {
            max-width: 900px;
        }
    </style>
</head>

<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary mb-4 rounded">

    <div class="container-fluid">

        <a class="navbar-brand" href="profile.php">
            EMS - Employee
        </a>

        <div class="d-flex">

            <button
                onclick="toggleTheme()"
                class="btn btn-outline-light me-2"
            >
                Dark Mode
            </button>

            <a
                href="../logout.php"
                class="btn btn-danger"
                onclick="return confirm('Are you sure you want to log out?');"
            >
                Logout
            </a>

        </div>

    </div>

</nav>

<div class="container bg-white p-4 shadow rounded">

    <h2 class="mb-4 text-center text-primary">
        💰 My Payslips
    </h2>

    <table class="table table-striped table-hover text-center">

        <thead class="table-dark">

            <tr>
                <th>ID</th>
                <th>Month</th>
                <th>Amount</th>
                <th>Generated At</th>
            </tr>

        </thead>

        <tbody>

            <?php if ($records->num_rows > 0): ?>

                <?php while ($row = $records->fetch_assoc()): ?>

                    <tr>

                        <td>
                            <?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                        <td>
                            <span class="badge bg-success">
                                Rs. <?= htmlspecialchars((string) $row['amount'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </td>

                        <td>
                            <?= htmlspecialchars($row['generated_at'], ENT_QUOTES, 'UTF-8') ?>
                        </td>

                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="4" class="text-muted">
                        No payslips available.
                    </td>
                </tr>

            <?php endif; ?>

        </tbody>

    </table>

    <div class="text-center mt-4">

        <a href="profile.php" class="btn btn-secondary">
            ⬅ Back to Profile
        </a>

    </div>

</div>

<script>

function toggleTheme() {

    document.body.classList.toggle("bg-dark");
    document.body.classList.toggle("text-white");

    document.querySelector(".container").classList.toggle("bg-dark");
    document.querySelector(".container").classList.toggle("text-white");

}

</script>

</body>
</html>

<?php
$result->close();
?>