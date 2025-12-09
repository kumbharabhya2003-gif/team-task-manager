<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// ✅ Fetch company info (for print header)
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

// Fetch employees for dropdown
$employees = $conn->query("SELECT id, CONCAT(first_name,' ',last_name) AS name, role FROM developers ORDER BY first_name ASC");

// Initialize tasks array
$tasks = [];
$showTasks = false;
$selected_employee = "";

if(isset($_POST['show'])) {
    $employee_id = $_POST['employee_id'];
    $from_date   = !empty($_POST['from_date']) ? $_POST['from_date'] : null;
    $to_date     = !empty($_POST['to_date']) ? $_POST['to_date'] : null;

    // Get employee name for print header
    $emp_stmt = $conn->prepare("SELECT CONCAT(first_name,' ',last_name) AS name FROM developers WHERE id = ?");
    $emp_stmt->bind_param("i", $employee_id);
    $emp_stmt->execute();
    $emp_result = $emp_stmt->get_result()->fetch_assoc();
    $selected_employee = $emp_result['name'] ?? "";

    if ($from_date && $to_date) {
        $stmt = $conn->prepare("
            SELECT project_task, start_date, end_date, remark
            FROM tasks
            WHERE developer_id = ? AND start_date >= ? AND end_date <= ?
            ORDER BY start_date ASC
        ");
        $stmt->bind_param("iss", $employee_id, $from_date, $to_date);
    } else {
        $stmt = $conn->prepare("
            SELECT project_task, start_date, end_date, remark
            FROM tasks
            WHERE developer_id = ?
            ORDER BY start_date ASC
        ");
        $stmt->bind_param("i", $employee_id);
    }

    $stmt->execute();
    $tasks = $stmt->get_result();
    $showTasks = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Employee Task Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #f0f4f7; padding: 20px; }
.card { margin: auto; padding: 25px; max-width: 950px; border-radius: 12px; background: #fff; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
.card h3 { font-size: 1.8rem; font-weight: 600; }
.action-buttons { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
.action-buttons .btn { flex: 1; }
.table-responsive { margin-top: 25px; }
.table th, .table td { vertical-align: middle; text-align: center; }
.print-header { text-align: center; margin-bottom: 20px; }
.print-header h4 { margin: 0; font-weight: 700; }
.print-header p { margin: 2px 0; font-size: 0.95rem; }
.report-title { text-align: center; margin: 15px 0; font-size: 1.3rem; font-weight: 600; text-transform: uppercase; }
@media (max-width: 575px) { .action-buttons { flex-direction: column; } }
</style>
<script>
function printReport() {
    var printContents = `
        <div class='print-header'>
            <h4><?= htmlspecialchars($company_info['company_name'] ?? 'Company Name') ?></h4>
            <p><?= htmlspecialchars($company_info['address'] ?? '') ?></p>
            <p>Email: <?= htmlspecialchars($company_info['email'] ?? '') ?> | Mobile: <?= htmlspecialchars($company_info['mobile'] ?? '') ?></p>
            <hr>
            <h5>Employee: <?= htmlspecialchars($selected_employee) ?></h5>
            <div class='report-title'>Employee Task Report</div>
        </div>
    ` + document.getElementById('reportTable').outerHTML;

    var originalContents = document.body.innerHTML;
    document.body.innerHTML = printContents;
    window.print();
    document.body.innerHTML = originalContents;
}
</script>
</head>
<body>
<div class="card">
    <h3 class="mb-4 text-center">📋 Employee Task Report</h3>

    <form method="POST" class="row g-3">
        <div class="col-md-4 col-12">
            <label>Employee</label>
            <select name="employee_id" class="form-select" required>
                <option value="">Select Employee</option>
                <?php while($emp = $employees->fetch_assoc()): ?>
                    <option value="<?= $emp['id'] ?>" <?= (isset($_POST['employee_id']) && $_POST['employee_id']==$emp['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($emp['name'].' ('.$emp['role'].')') ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3 col-6">
            <label>From Date</label>
            <input type="date" name="from_date" class="form-control" value="<?= $_POST['from_date'] ?? '' ?>">
        </div>
        <div class="col-md-3 col-6">
            <label>To Date</label>
            <input type="date" name="to_date" class="form-control" value="<?= $_POST['to_date'] ?? '' ?>">
        </div>
        <div class="col-12 action-buttons">
            <button type="submit" name="show" class="btn btn-success">Show</button>
            <a href="employee_report.php" class="btn btn-warning">Cancel</a>
            <a href="dashboard.php" class="btn" style="background-color:orange;color:white;">Dashboard</a>
            <?php if($showTasks && !empty($tasks) && $tasks->num_rows > 0): ?>
                <button type="button" class="btn btn-secondary" onclick="printReport()">Print</button>
            <?php endif; ?>
        </div>
        <small class="text-muted mt-1">Leave dates empty to see all tasks for this employee.</small>
    </form>

    <?php if($showTasks && !empty($tasks) && $tasks->num_rows > 0): ?>
    <div class="table-responsive" id="reportTable">
        <table class="table table-bordered table-hover mt-3">
            <thead class="table-light">
                <tr>
                    <th>Sr. No.</th>
                    <th>Task</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $sr=1; while($row = $tasks->fetch_assoc()): ?>
                <tr>
                    <td><?= $sr++ ?></td>
                    <td><?= htmlspecialchars($row['project_task']) ?></td>
                    <td><?= $row['start_date'] ?></td>
                    <td><?= $row['end_date'] ?></td>
                    <td><?= htmlspecialchars($row['remark']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php elseif($showTasks): ?>
        <p class="text-center text-muted mt-3">No tasks found for selected criteria.</p>
    <?php endif; ?>
</div>
</body>
</html>
