<?php

require_once __DIR__ . '/../config/auth.php';

// Only HR users can access this page.
requireRole('hr');

require_once __DIR__ . '/../config/db.php';

// Fetch summary counts.
$total_employees = $conn->query("SELECT COUNT(*) AS c FROM employees")->fetch_assoc()['c'];
$pending_leaves  = $conn->query("SELECT COUNT(*) AS c FROM leave_requests WHERE status='pending'")->fetch_assoc()['c'];
$payroll_entries = $conn->query("SELECT COUNT(*) AS c FROM payroll")->fetch_assoc()['c'];

// Fetch recent leave requests.
$leaves = $conn->query("SELECT l.*, e.name FROM leave_requests l JOIN employees e ON l.employee_id=e.id ORDER BY l.id DESC LIMIT 5");

// Fetch recent payrolls.
$payrolls = $conn->query("SELECT p.*, e.name FROM payroll p JOIN employees e ON p.employee_id=e.id ORDER BY p.id DESC LIMIT 5");

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>HR Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-dark bg-success mb-4">
  <div class="container-fluid">
    <span class="navbar-brand">EMS - HR Dashboard</span>
    <div class="d-flex">
      <button onclick="toggleTheme()" class="btn btn-outline-light me-2">🌙 Dark Mode</button>
      <a href="../logout.php" class="btn btn-danger" onclick="return confirm('Are you sure you want to log out?');">Logout</a>
    </div>
  </div>
</nav>

<div class="container">

  <!-- Summary Cards -->
  <div class="row mb-4">
    <div class="col-md-4">
      <div class="card text-white bg-primary shadow rounded">
        <div class="card-body text-center">
          <h5>Total Employees</h5>
          <h2><?= $total_employees ?></h2>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-white bg-warning shadow rounded">
        <div class="card-body text-center">
          <h5>Pending Leaves</h5>
          <h2><?= $pending_leaves ?></h2>
        </div>
      </div>
    </div>
    <div class="col-md-4">
      <div class="card text-white bg-success shadow rounded">
        <div class="card-body text-center">
          <h5>Payroll Records</h5>
          <h2><?= $payroll_entries ?></h2>
        </div>
      </div>
    </div>
  </div>

  <!-- Recent Leave Requests -->
  <div class="card mb-4 shadow">
    <div class="card-header bg-primary text-white">📅 Recent Leave Requests</div>
    <div class="card-body">
      <table class="table table-striped text-center">
        <thead class="table-dark">
          <tr><th>ID</th><th>Employee</th><th>Start</th><th>End</th><th>Status</th></tr>
        </thead>
        <tbody>
          <?php while($row=$leaves->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id']?></td>
            <td><?= $row['name']?></td>
            <td><?= $row['start_date']?></td>
            <td><?= $row['end_date']?></td>
            <td>
              <?php if($row['status']=='approved'): ?>
                <span class="badge bg-success">Approved</span>
              <?php elseif($row['status']=='rejected'): ?>
                <span class="badge bg-danger">Rejected</span>
              <?php else: ?>
                <span class="badge bg-warning text-dark">Pending</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Recent Payrolls -->
  <div class="card shadow">
    <div class="card-header bg-success text-white">💰 Recent Payrolls</div>
    <div class="card-body">
      <table class="table table-hover text-center">
        <thead class="table-dark">
          <tr><th>ID</th><th>Employee</th><th>Month</th><th>Amount</th><th>Date</th></tr>
        </thead>
        <tbody>
          <?php while($row=$payrolls->fetch_assoc()): ?>
          <tr>
            <td><?= $row['id']?></td>
            <td><?= $row['name']?></td>
            <td><?= $row['month']?></td>
            <td><span class="badge bg-success">Rs. <?= $row['amount']?></span></td>
            <td><?= $row['generated_at']?></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Quick Navigation Links -->
  <div class="mt-4 text-center">
    <a href="manage_employees.php" class="btn btn-primary">👥 Manage Employees</a>
    <a href="approve_leaves.php" class="btn btn-warning">✅ Approve Leaves</a>
    <a href="generate_payroll.php" class="btn btn-success">💰 Generate Payroll</a>
    <a href="attendance.php" class="btn btn-info">🔎 Monitor Attendance</a>
  </div>

</div> <!-- End of container -->

<script>
function toggleTheme() {
  document.body.classList.toggle("bg-dark");
  document.body.classList.toggle("text-white");
}
</script>

</body>
</html>
