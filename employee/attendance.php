<?php

require_once __DIR__ . '/../config/auth.php';

// Only employees can access this page.
requireRole('employee');

require_once __DIR__ . '/../config/db.php';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user = $_SESSION['username'];
$msg = "";
$error = "";

$date = date('Y-m-d');

// Fetch the logged-in employee.
$stmt = $conn->prepare(
    "SELECT * FROM employees WHERE email = ? OR name = ? LIMIT 1"
);

if (!$stmt) {
    error_log("Employee lookup preparation failed: " . $conn->error);
    die("Unable to retrieve employee information.");
}

$stmt->bind_param("ss", $user, $user);
$stmt->execute();

$emp_result = $stmt->get_result();
$emp = $emp_result->fetch_assoc();

$stmt->close();

if (!$emp) {
    die("Employee not found.");
}

$emp_id = (int)$emp['id'];

// Process attendance actions.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Verify CSRF token.
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Start shift.
    if (isset($_POST['start_shift'])) {

        $start_time = date('Y-m-d H:i:s');

        // Check whether attendance already exists today.
        $stmt = $conn->prepare(
            "SELECT id FROM attendance
             WHERE employee_id = ? AND date = ? LIMIT 1"
        );

        if ($stmt) {

            $stmt->bind_param("is", $emp_id, $date);
            $stmt->execute();

            $check = $stmt->get_result();

            if ($check->num_rows === 0) {

                $stmt->close();

                // Insert attendance record.
                $insert = $conn->prepare(
                    "INSERT INTO attendance
                    (employee_id, date, status, start_time)
                    VALUES (?, ?, 'Present', ?)"
                );

                if ($insert) {

                    $insert->bind_param(
                        "iss",
                        $emp_id,
                        $date,
                        $start_time
                    );

                    if ($insert->execute()) {
                        $msg = "Shift started at $start_time!";
                    } else {
                        error_log("Attendance insertion failed: " . $insert->error);
                        $error = "Unable to start your shift. Please try again.";
                    }

                    $insert->close();

                } else {
                    error_log("Attendance insert preparation failed: " . $conn->error);
                    $error = "Unable to start your shift. Please try again.";
                }

            } else {

                $stmt->close();
                $msg = "You have already started your shift today.";
            }

        } else {
            error_log("Attendance check preparation failed: " . $conn->error);
            $error = "Unable to check your attendance. Please try again.";
        }
    }

    // End shift.
    elseif (isset($_POST['end_shift'])) {

        $end_time = date('Y-m-d H:i:s');

        // Check today's attendance record.
        $stmt = $conn->prepare(
            "SELECT id, end_time FROM attendance
             WHERE employee_id = ? AND date = ? LIMIT 1"
        );

        if ($stmt) {

            $stmt->bind_param("is", $emp_id, $date);
            $stmt->execute();

            $check = $stmt->get_result();
            $row = $check->fetch_assoc();

            $stmt->close();

            if ($row && empty($row['end_time'])) {

                // Update the existing attendance record.
                $update = $conn->prepare(
                    "UPDATE attendance
                     SET end_time = ?
                     WHERE id = ? AND employee_id = ?
                     AND end_time IS NULL"
                );

                if ($update) {

                    $attendance_id = (int)$row['id'];

                    $update->bind_param(
                        "sii",
                        $end_time,
                        $attendance_id,
                        $emp_id
                    );

                    if ($update->execute()) {

                        if ($update->affected_rows > 0) {
                            $msg = "Shift ended at $end_time!";
                        } else {
                            $msg = "Your shift has already ended.";
                        }

                    } else {
                        error_log("Attendance update failed: " . $update->error);
                        $error = "Unable to end your shift. Please try again.";
                    }

                    $update->close();

                } else {
                    error_log("Attendance update preparation failed: " . $conn->error);
                    $error = "Unable to end your shift. Please try again.";
                }

            } elseif ($row && !empty($row['end_time'])) {

                $msg = "You have already ended your shift today.";

            } else {

                $msg = "You need to start your shift before ending it.";
            }

        } else {
            error_log("Attendance lookup preparation failed: " . $conn->error);
            $error = "Unable to check your attendance. Please try again.";
        }
    }
}

// Fetch attendance records for the logged-in employee only.
$stmt = $conn->prepare(
    "SELECT * FROM attendance
     WHERE employee_id = ?
     ORDER BY date DESC"
);

if (!$stmt) {
    error_log("Attendance retrieval preparation failed: " . $conn->error);
    die("Unable to retrieve attendance records.");
}

$stmt->bind_param("i", $emp_id);
$stmt->execute();

$records = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Attendance</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">

<nav class="navbar navbar-dark bg-primary mb-4">
    <div class="container-fluid">
        <span class="navbar-brand">EMS - Employee</span>
        <a href="../logout.php" class="btn btn-danger btn-sm" onclick="return confirm('Logout?')">Logout</a>
    </div>
</nav>

<div class="container bg-white p-4 rounded shadow">

    <h2 class="text-primary mb-3">🕒 My Attendance</h2>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-info">
            <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="mb-3 d-flex gap-2">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <button type="submit" name="start_shift" class="btn btn-success">
            Start Shift
        </button>

        <button type="submit" name="end_shift" class="btn btn-danger">
            End Shift
        </button>

    </form>

    <table class="table table-bordered">

        <thead>
            <tr>
                <th>Date</th>
                <th>Status</th>
                <th>Start Time</th>
                <th>End Time</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = $records->fetch_assoc()): ?>

            <tr>
                <td><?= htmlspecialchars($row['date'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['status'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['start_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['end_time'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

    <a href="profile.php" class="btn btn-secondary btn-sm">
        Back to Profile
    </a>

</div>

</body>
</html>
<?php
$stmt->close();
?>
