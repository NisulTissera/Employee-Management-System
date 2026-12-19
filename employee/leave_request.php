<?php

require_once __DIR__ . '/../config/auth.php';
requireRole('employee');

require_once __DIR__ . '/../config/db.php';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$user = $_SESSION['username'];
$msg = '';
$msg_type = 'danger';

// Find the employee associated with the logged-in account.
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
    die("Employee record not found.");
}

$emp_id = (int) $emp['id'];

// Handle leave request submission.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request'])) {

    // Verify CSRF token.
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals($_SESSION['csrf_token'], $token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $start = trim($_POST['start_date'] ?? '');
    $end = trim($_POST['end_date'] ?? '');

    // Validate date format.
    $start_date = DateTime::createFromFormat('!Y-m-d', $start);
    $end_date = DateTime::createFromFormat('!Y-m-d', $end);

    $valid_start = $start_date &&
        $start_date->format('Y-m-d') === $start;

    $valid_end = $end_date &&
        $end_date->format('Y-m-d') === $end;

    if (!$valid_start || !$valid_end) {

        $msg = "Please enter valid start and end dates.";

    } elseif ($end_date < $start_date) {

        $msg = "The end date cannot be earlier than the start date.";

    } else {

        // Insert leave request using a prepared statement.
        $insert = $conn->prepare(
            "INSERT INTO leave_requests (employee_id, start_date, end_date)
             VALUES (?, ?, ?)"
        );

        if (!$insert) {

            error_log("Leave request preparation failed: " . $conn->error);
            $msg = "Unable to submit your leave request.";

        } else {

            $insert->bind_param("iss", $emp_id, $start, $end);

            if ($insert->execute()) {

                $insert->close();

                header("Location: leave_request.php");
                exit();

            } else {

                error_log("Leave request insertion failed: " . $insert->error);
                $msg = "Unable to submit your leave request.";
                $insert->close();
            }
        }
    }
}

// Fetch only the logged-in employee's leave requests.
$result = $conn->prepare(
    "SELECT id, start_date, end_date, status
     FROM leave_requests
     WHERE employee_id = ?
     ORDER BY id DESC"
);

if (!$result) {
    error_log("Leave request retrieval preparation failed: " . $conn->error);
    die("Unable to load leave requests.");
}

$result->bind_param("i", $emp_id);

if (!$result->execute()) {
    error_log("Leave request retrieval failed: " . $result->error);
    die("Unable to load leave requests.");
}

$records = $result->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Leave Requests</title>

    <link
        href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
        rel="stylesheet"
    >
</head>

<body class="bg-light">

<div class="container mt-4 bg-white p-4 rounded shadow">

    <h2 class="text-primary">📅 Leave Requests</h2>

    <?php if ($msg): ?>
        <div class="alert alert-<?= htmlspecialchars($msg_type, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="row g-3 mb-4">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="col">
            <input
                type="date"
                name="start_date"
                class="form-control"
                required
            >
        </div>

        <div class="col">
            <input
                type="date"
                name="end_date"
                class="form-control"
                required
            >
        </div>

        <div class="col">
            <button
                type="submit"
                name="request"
                class="btn btn-primary w-100"
            >
                Request
            </button>
        </div>

    </form>

    <table class="table table-striped text-center">

        <thead class="table-dark">
            <tr>
                <th>ID</th>
                <th>Start</th>
                <th>End</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

            <?php while ($row = $records->fetch_assoc()): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['start_date'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>
                        <?= htmlspecialchars($row['end_date'], ENT_QUOTES, 'UTF-8') ?>
                    </td>

                    <td>

                        <?php if ($row['status'] === 'approved'): ?>

                            <span class="badge bg-success">Approved</span>

                        <?php elseif ($row['status'] === 'rejected'): ?>

                            <span class="badge bg-danger">Rejected</span>

                        <?php else: ?>

                            <span class="badge bg-warning text-dark">Pending</span>

                        <?php endif; ?>

                    </td>

                </tr>

            <?php endwhile; ?>

        </tbody>

    </table>

    <a href="profile.php" class="btn btn-secondary">⬅ Back</a>

</div>

</body>
</html>

<?php
$result->close();
?>