<?php

require_once __DIR__ . '/../config/auth.php';

// Only HR users can access this page.
requireRole('hr');

require_once __DIR__ . '/../config/db.php';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = '';

// Handle leave approval and rejection.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    // Verify CSRF token.
    if (
        !is_string($submittedToken) ||
        !hash_equals($_SESSION['csrf_token'], $submittedToken)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    $id = filter_var(
        $_POST['leave_id'] ?? null,
        FILTER_VALIDATE_INT
    );

    $action = $_POST['action'] ?? '';

    if ($id === false || $id === null || $id <= 0) {

        $error = "Invalid leave request selected.";

    } elseif (!in_array($action, ['approve', 'reject'], true)) {

        $error = "Invalid action selected.";

    } else {

        $status = ($action === 'approve') ? 'approved' : 'rejected';

        $stmt = $conn->prepare(
            "UPDATE leave_requests
             SET status = ?
             WHERE id = ? AND status = 'pending'"
        );

        if ($stmt) {

            $stmt->bind_param("si", $status, $id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    header("Location: approve_leaves.php?updated=1");
                    exit();
                } else {
                    $error = "Leave request not found or already processed.";
                }

            } else {

                error_log("Leave update failed: " . $stmt->error);
                $error = "Unable to update leave request.";
            }

            $stmt->close();

        } else {

            error_log("Leave update query failed: " . $conn->error);
            $error = "Unable to process your request.";
        }
    }
}

// Success message.
$success = '';

if (isset($_GET['updated'])) {
    $success = "Leave request updated successfully.";
}

// Fetch leave requests.
$requests = $conn->query("
    SELECT leave_requests.id, employees.name,
           leave_requests.start_date,
           leave_requests.end_date,
           leave_requests.status
    FROM leave_requests
    JOIN employees ON leave_requests.employee_id = employees.id
");

if (!$requests) {
    error_log("Leave retrieval failed: " . $conn->error);
    die("Unable to retrieve leave requests.");
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR - Leave Approval</title>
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

    <h2 class="text-primary mb-4">📋 Leave Requests</h2>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <table class="table table-bordered table-striped">

        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Employee</th>
                <th>Start Date</th>
                <th>End Date</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = $requests->fetch_assoc()): ?>

            <tr>
                <td><?= (int) $row['id'] ?></td>

                <td>
                    <?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?= htmlspecialchars($row['start_date'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?= htmlspecialchars($row['end_date'], ENT_QUOTES, 'UTF-8') ?>
                </td>

                <td>
                    <?php
                        $statusColor = [
                            'pending' => 'warning',
                            'approved' => 'success',
                            'rejected' => 'danger'
                        ];

                        $color = $statusColor[$row['status']] ?? 'secondary';
                    ?>

                    <span class="badge bg-<?= $color ?>">
                        <?= htmlspecialchars(ucfirst($row['status']), ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </td>

                <td>

                    <?php if ($row['status'] === 'pending'): ?>

                        <form method="POST" class="d-inline">

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                            >

                            <input
                                type="hidden"
                                name="leave_id"
                                value="<?= (int) $row['id'] ?>"
                            >

                            <button
                                type="submit"
                                name="action"
                                value="approve"
                                class="btn btn-success btn-sm"
                            >
                                Approve
                            </button>

                            <button
                                type="submit"
                                name="action"
                                value="reject"
                                class="btn btn-danger btn-sm ms-1"
                            >
                                Reject
                            </button>

                        </form>

                    <?php else: ?>

                        <span class="text-muted">
                            <?= htmlspecialchars(ucfirst($row['status']), ENT_QUOTES, 'UTF-8') ?>
                        </span>

                    <?php endif; ?>

                </td>
            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

    <a href="dashboard.php" class="btn btn-secondary">Back</a>

</div>

</body>
</html>
