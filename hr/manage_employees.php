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
$edit = null;
$form_data = [];

// Process employee form submissions.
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

    // Collect and trim form data.
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dept = trim($_POST['department'] ?? '');
    $pos = trim($_POST['position'] ?? '');
    $salary_input = $_POST['salary'] ?? '';

    $form_data = [
        'name' => $name,
        'email' => $email,
        'department' => $dept,
        'position' => $pos,
        'salary' => $salary_input
    ];

    // Validate employee information.
    if (
        $name === '' ||
        $email === '' ||
        $dept === '' ||
        $pos === '' ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) ||
        strlen($salary_input) > 20 ||
        !is_numeric($salary_input) ||
        !is_finite((float)$salary_input) ||
        (float)$salary_input < 0
    ) {
        $error = "Please enter valid employee details and salary.";

    } else {

        $salary = (float)$salary_input;

        // Add employee.
        if (isset($_POST['add'])) {

            $stmt = $conn->prepare(
                "INSERT INTO employees
                (name, email, department, position, salary)
                VALUES (?, ?, ?, ?, ?)"
            );

            if ($stmt) {

                $stmt->bind_param(
                    "ssssd",
                    $name,
                    $email,
                    $dept,
                    $pos,
                    $salary
                );

                if ($stmt->execute()) {
                    header("Location: manage_employees.php?added=1");
                    exit();
                } else {
                    error_log("Employee insertion failed: " . $stmt->error);
                    $error = "Unable to add employee. Please check the details and try again.";
                }

                $stmt->close();

            } else {
                error_log("Employee insert preparation failed: " . $conn->error);
                $error = "Unable to add employee. Please try again.";
            }
        }

        // Update employee.
        elseif (isset($_POST['update'])) {

            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

            if (!$id || $id <= 0) {

                $error = "Invalid employee ID.";

            } else {

                $stmt = $conn->prepare(
                    "UPDATE employees
                     SET name = ?, email = ?, department = ?,
                         position = ?, salary = ?
                     WHERE id = ?"
                );

                if ($stmt) {

                    $stmt->bind_param(
                        "ssssdi",
                        $name,
                        $email,
                        $dept,
                        $pos,
                        $salary,
                        $id
                    );

                    if ($stmt->execute()) {
                        header("Location: manage_employees.php?updated=1");
                        exit();
                    } else {
                        error_log("Employee update failed: " . $stmt->error);
                        $error = "Unable to update employee. Please try again.";
                    }

                    $stmt->close();

                } else {
                    error_log("Employee update preparation failed: " . $conn->error);
                    $error = "Unable to update employee. Please try again.";
                }
            }

            // Preserve the employee ID for the edit form.
            $edit = ['id' => $id ?: ''];
        }
    }
}

// Delete employee using POST only.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {

    $id = filter_input(INPUT_POST, 'delete_id', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {

        $error = "Invalid employee ID.";

    } else {

        $stmt = $conn->prepare("DELETE FROM employees WHERE id = ?");

        if ($stmt) {

            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {

                if ($stmt->affected_rows > 0) {
                    header("Location: manage_employees.php?deleted=1");
                    exit();
                } else {
                    $error = "Employee record not found.";
                }

            } else {
                error_log("Employee deletion failed: " . $stmt->error);
                $error = "Unable to delete employee. The employee may have related records.";
            }

            $stmt->close();

        } else {
            error_log("Employee delete preparation failed: " . $conn->error);
            $error = "Unable to delete employee. Please try again.";
        }
    }
}

// Success messages.
if (isset($_GET['added'])) {
    $msg = "Employee added successfully.";
} elseif (isset($_GET['updated'])) {
    $msg = "Employee updated successfully.";
} elseif (isset($_GET['deleted'])) {
    $msg = "Employee deleted successfully.";
}

// Fetch employee records.
$result = $conn->query("SELECT * FROM employees");

if (!$result) {
    error_log("Employee retrieval failed: " . $conn->error);
    die("Unable to load employee records.");
}

// Fetch employee details for editing.
if (isset($_GET['edit'])) {

    $eid = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);

    if (!$eid || $eid <= 0) {

        $error = "Invalid employee ID.";

    } else {

        $stmt = $conn->prepare("SELECT * FROM employees WHERE id = ?");

        if ($stmt) {

            $stmt->bind_param("i", $eid);
            $stmt->execute();

            $edit_result = $stmt->get_result();
            $edit = $edit_result->fetch_assoc();

            $stmt->close();

            if (!$edit) {
                $error = "Employee record not found.";
            }

        } else {
            error_log("Employee edit preparation failed: " . $conn->error);
            $error = "Unable to load employee details.";
        }
    }
}

// Preserve entered values if validation or database operations fail.
if (!empty($form_data)) {
    $edit = array_merge($edit ?? [], $form_data);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>HR - Employees CRUD</title>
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

    <h2 class="text-primary mb-4">👥 Employee Records</h2>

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

    <!-- Add/Edit Form -->
    <form method="POST" class="row g-3 mb-4">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
        >

        <?php if ($edit): ?>
            <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
        <?php endif; ?>

        <div class="col-md-2">
            <input
                type="text"
                name="name"
                class="form-control"
                placeholder="Name"
                required
                value="<?= htmlspecialchars($edit['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="col-md-2">
            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="Email"
                required
                value="<?= htmlspecialchars($edit['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="col-md-2">
            <input
                type="text"
                name="department"
                class="form-control"
                placeholder="Department"
                required
                value="<?= htmlspecialchars($edit['department'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="col-md-2">
            <input
                type="text"
                name="position"
                class="form-control"
                placeholder="Position"
                required
                value="<?= htmlspecialchars($edit['position'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="col-md-2">
            <input
                type="number"
                name="salary"
                step="0.01"
                min="0"
                class="form-control"
                placeholder="Salary"
                required
                value="<?= htmlspecialchars($edit['salary'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
            >
        </div>

        <div class="col-md-2">

            <?php if ($edit): ?>

                <button type="submit" name="update" class="btn btn-warning w-100">
                    Update
                </button>

                <a href="manage_employees.php" class="btn btn-secondary w-100 mt-2">
                    Cancel
                </a>

            <?php else: ?>

                <button type="submit" name="add" class="btn btn-success w-100">
                    Add Employee
                </button>

            <?php endif; ?>

        </div>

    </form>

    <!-- Employee Table -->
    <table class="table table-bordered table-striped">

        <thead class="table-primary">
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Dept</th>
                <th>Pos</th>
                <th>Salary</th>
                <th>Action</th>
            </tr>
        </thead>

        <tbody>

        <?php while ($row = $result->fetch_assoc()): ?>

            <tr>
                <td><?= (int)$row['id'] ?></td>

                <td><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['position'], ENT_QUOTES, 'UTF-8') ?></td>

                <td><?= htmlspecialchars($row['salary'], ENT_QUOTES, 'UTF-8') ?></td>

                <td>

                    <a
                        href="manage_employees.php?edit=<?= (int)$row['id'] ?>"
                        class="btn btn-warning btn-sm"
                    >
                        Edit
                    </a>

                    <form method="POST" class="d-inline"
                          onsubmit="return confirm('Delete employee?')">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>"
                        >

                        <input
                            type="hidden"
                            name="delete_id"
                            value="<?= (int)$row['id'] ?>"
                        >

                        <button type="submit" name="delete" class="btn btn-danger btn-sm">
                            Delete
                        </button>

                    </form>

                </td>
            </tr>

        <?php endwhile; ?>

        </tbody>

    </table>

    <a href="dashboard.php" class="btn btn-secondary">Back</a>

</div>

</body>
</html>
