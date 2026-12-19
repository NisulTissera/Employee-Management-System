<?php

require_once __DIR__ . '/../config/auth.php';

// Only HR users can access this page.
requireRole('hr');

require_once __DIR__ . '/../config/db.php';

// Generate CSRF token.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg = "";
$error = "";

// Generate payroll for an employee.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate'])) {

    // Verify CSRF token.
    $csrf_token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($csrf_token) ||
        !hash_equals($_SESSION['csrf_token'], $csrf_token)
    ) {
        http_response_code(403);
        exit("Invalid request. Please refresh the page and try again.");
    }

    // Validate employee ID.
    $emp_id = filter_input(INPUT_POST, 'employee_id', FILTER_VALIDATE_INT);

    // Validate month.
    $month = trim($_POST['month'] ?? '');

    // Validate amount.
    $amount_input = $_POST['amount'] ?? '';

    if (
        !$emp_id ||
        $emp_id <= 0 ||
        $month === '' ||
        strlen($month) > 50 ||
        !is_numeric($amount_input) ||
        !is_finite((float)$amount_input) ||
        (float)$amount_input <= 0
    ) {
        $error = "Please enter valid employee, month, and payroll amount details.";
    } else {

        $amount = (float)$amount_input;

        $stmt = $conn->prepare(
            "INSERT INTO payroll (employee_id, month, amount)
             VALUES (?, ?, ?)"
        );

        if ($stmt) {

            $stmt->bind_param("isd", $emp_id, $month, $amount);

            if ($stmt->execute()) {

                $msg = "Payroll generated for employee ID $emp_id for $month.";

            } else {

                error_log("Payroll generation failed: " . $stmt->error);
                $error = "Unable to generate payroll. Please try again.";
            }

            $stmt->close();

        } else {

            error_log("Payroll statement preparation failed: " . $conn->error);
            $error = "Unable to generate payroll. Please try again.";
        }
    }
}

// Fetch employees.
$employees = $conn->query(
    "SELECT id, name, department, position, salary FROM employees"
);

if (!$employees) {
    error_log("Employee retrieval failed: " . $conn->error);
    die("Unable to load employee records.");
}

// Fetch payroll records.
$payrolls = $conn->query("
    SELECT p.id, e.name, e.department, e.position,
           p.month, p.amount, p.generated_at
    FROM payroll p
    JOIN employees e ON p.employee_id = e.id
    ORDER BY p.generated_at DESC
");

if (!$payrolls) {
    error_log("Payroll retrieval failed: " . $conn->error);
    die("Unable to load payroll records.");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR - Generate Payroll</title>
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

    <h2 class="text-primary mb-4">💰 Generate Payroll</h2>

    <?php if ($msg !== ''): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($msg, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="row g-3 mb-4">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <div class="col-md-3">
            <select name="employee_id" class="form-select" required>
                <option value="">Select Employee</option>

                <?php while ($emp = $employees->fetch_assoc()): ?>
                    <option value="<?= (int)$emp['id'] ?>">
                        <?= htmlspecialchars($emp['name'], ENT_QUOTES, 'UTF-8') ?>
                        (<?= htmlspecialchars($emp['department'], ENT_QUOTES, 'UTF-8') ?>,
                        <?= htmlspecialchars($emp['position'], ENT_QUOTES, 'UTF-8') ?>)
                    </option>
                <?php endwhile; ?>

            </select>
        </div>

        <div class="col-md-3">
            <input
                type="text"
                name="month"
                class="form-control"
                placeholder="Month (e.g. September 2025)"
                maxlength="50"
                required
            >
        </div>

        <div class="col-md-3">
            <input
                type="number"
                name="amount"
                step="0.01"
                min="0.01"
                class="form-control"
                placeholder="Amount"
                required
            >
        </div>

        <div class="col-md-3">
            <button type="submit" name="generate" class="btn btn-success w-100">
                Generate Payroll
            </button>
        </div>

    </form>

    <h4 class="mb-3 text-success">Payroll Records</h4>

    <table class="table table-bordered table-striped">

        <thead class="table-success">
            <tr>
                <th>ID</th>
                <th>Employee</th>
                <th>Department</th>
                <th>Position</th>
                <th>Month</th>
                <th>Amount</th>
                <th>Generated At</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = $payrolls->fetch_assoc()): ?>

            <tr>
                <td><?= (int)$row['id'] ?></td>
                <td><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['position'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['month'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                <td><?= htmlspecialchars($row['generated_at'], ENT_QUOTES, 'UTF-8') ?></td>
            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

    <a href="dashboard.php" class="btn btn-secondary">Back</a>

</div>

</body>
</html>
