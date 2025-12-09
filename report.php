<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// ✅ Fetch company info
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

// Default date range = today
$start_date = $_GET['start_date'] ?? date("Y-m-d");
$end_date   = $_GET['end_date'] ?? date("Y-m-d");
$developer  = $_GET['developer'] ?? "";

// ✅ Employees Section
$employees_sql = "
    SELECT id, first_name, last_name, mobile, gender, qualification, created_at
    FROM developers
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY created_at DESC
";
$employees = $conn->query($employees_sql);

// ✅ Tasks Section
$tasks_sql = "
    SELECT t.id, t.project_name, t.project_task, t.remark, t.start_date, t.end_date, 
           CONCAT(d.first_name, ' ', d.last_name) AS developer, t.created_at
    FROM tasks t
    LEFT JOIN developers d ON t.developer_id = d.id
    WHERE DATE(t.created_at) BETWEEN '$start_date' AND '$end_date'
";
if ($developer !== "") {
    $tasks_sql .= " AND CONCAT(d.first_name, ' ', d.last_name) LIKE '%$developer%'";
}
$tasks_sql .= " ORDER BY t.created_at DESC";
$tasks = $conn->query($tasks_sql);

// ✅ Tickets Section
$tickets_sql = "
    SELECT id, title, description, created_at, status
    FROM tickets
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY created_at DESC
";
$tickets = $conn->query($tickets_sql);

// ✅ Customers Section
$customers_sql = "
    SELECT id, customer_name, amc_amount, fixed_amc, expiry_date, status, created_at
    FROM customers
    WHERE DATE(created_at) BETWEEN '$start_date' AND '$end_date'
    ORDER BY created_at DESC
";
$customers = $conn->query($customers_sql);

// Quick filter ranges
$today = date('Y-m-d');
$yesterday = date('Y-m-d', strtotime('-1 day'));
$this_week_start = date('Y-m-d', strtotime('monday this week'));
$this_month_start = date('Y-m-01');
$this_month_end = date('Y-m-t');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Daily Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
.btn-dashboard { background-color: orange; color: white; }
.card { border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
.table-responsive { overflow-x: auto; }
.print-btn { float: right; }
.print-header { text-align: center; margin-bottom: 15px; }
.print-header h4 { margin: 0; font-weight: 700; font-size: 1.3rem; }
.print-header p { margin: 2px 0; font-size: 0.95rem; }
.print-divider { border-top: 1px solid #000; margin: 10px auto; width: 80%; }
@media (max-width: 768px) {
    h2 { font-size: 1.4rem; text-align: center; }
    .btn { font-size: 0.85rem; padding: 6px 8px; }
    .form-label { font-size: 0.85rem; }
}
</style>
</head>
<body class="bg-light">
<div class="container mt-4 mb-5">
    <h2 class="mb-4 text-center">📑 Daily Report</h2>

    <!-- Quick Filters -->
    <div class="d-flex flex-wrap gap-2 mb-3 justify-content-center">
        <a href="report.php?start_date=<?= $today ?>&end_date=<?= $today ?>" class="btn btn-sm btn-primary">Today</a>
        <a href="report.php?start_date=<?= $yesterday ?>&end_date=<?= $yesterday ?>" class="btn btn-sm btn-secondary">Yesterday</a>
        <a href="report.php?start_date=<?= $this_week_start ?>&end_date=<?= $today ?>" class="btn btn-sm btn-success">This Week</a>
        <a href="report.php?start_date=<?= $this_month_start ?>&end_date=<?= $this_month_end ?>" class="btn btn-sm btn-warning">This Month</a>
    </div>

    <div class="text-center">
        <a href="dashboard.php" class="btn btn-dashboard mt-3 w-100">⬅ Back to Dashboard</a>
    </div>

    <!-- Filter Form -->
    <form method="get" class="row g-2 mb-4">
        <div class="col-6 col-md-3">
            <label class="form-label">Start Date</label>
            <input type="date" name="start_date" value="<?= $start_date ?>" class="form-control">
        </div>
        <div class="col-6 col-md-3">
            <label class="form-label">End Date</label>
            <input type="date" name="end_date" value="<?= $end_date ?>" class="form-control">
        </div>
        <div class="col-12 col-md-3">
            <label class="form-label">Developer</label>
            <input type="text" name="developer" value="<?= htmlspecialchars($developer) ?>" class="form-control" placeholder="Type developer name">
        </div>
        <div class="col-12 col-md-3 d-flex align-items-end text-end mb-3">
            <button type="submit" class="btn btn-primary w-100">Generate</button>
            <button type="button" class="btn btn-outline-dark ms-2" onclick="printAll()">🖨 Print All</button>
        </div>
    </form>

    <!-- Employees Section -->
    <div class="card mb-4" id="employeesSection">
        <div class="card-header bg-dark text-white text-center">
            👥 Employees Added (<?= $start_date ?> → <?= $end_date ?>)
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('employeesSection', 'Employees Added Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-striped table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Name</th><th>Mobile</th><th>Gender</th><th>Qualification</th><th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($employees && $employees->num_rows > 0): ?>
                        <?php while($e = $employees->fetch_assoc()): ?>
                            <tr>
                                <td><?= $e['id'] ?></td>
                                <td><?= htmlspecialchars($e['first_name'].' '.$e['last_name']) ?></td>
                                <td><?= htmlspecialchars($e['mobile']) ?></td>
                                <td><?= htmlspecialchars($e['gender']) ?></td>
                                <td><?= htmlspecialchars($e['qualification']) ?></td>
                                <td><?= $e['created_at'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center">No employees found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tasks Section -->
    <div class="card mb-4" id="tasksSection">
        <div class="card-header bg-primary text-white text-center">
            📂 Tasks Added (<?= $start_date ?> → <?= $end_date ?> <?= $developer ? " | Developer: ".$developer : "" ?>)
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('tasksSection', 'Tasks Added Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Project</th><th>Task</th><th>Developer</th>
                        <th>Start</th><th>End</th><th>Status</th><th>Created</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($tasks && $tasks->num_rows > 0): ?>
                        <?php while($t = $tasks->fetch_assoc()): ?>
                            <tr>
                                <td><?= $t['id'] ?></td>
                                <td><?= htmlspecialchars($t['project_name']) ?></td>
                                <td><?= htmlspecialchars($t['project_task']) ?></td>
                                <td><?= htmlspecialchars($t['developer']) ?></td>
                                <td><?= $t['start_date'] ?></td>
                                <td><?= $t['end_date'] ?></td>
                                <td><?= htmlspecialchars($t['remark']) ?></td>
                                <td><?= $t['created_at'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="8" class="text-center">No tasks found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tickets Section -->
    <div class="card mb-4" id="ticketsSection">
        <div class="card-header bg-success text-white text-center">
            🎟 Tickets Added (<?= $start_date ?> → <?= $end_date ?>)
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('ticketsSection', 'Tickets Added Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Title</th><th>Description</th><th>Status</th><th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($tickets && $tickets->num_rows > 0): ?>
                        <?php while($tk = $tickets->fetch_assoc()): ?>
                            <tr>
                                <td><?= $tk['id'] ?></td>
                                <td><?= htmlspecialchars($tk['title']) ?></td>
                                <td><?= htmlspecialchars($tk['description']) ?></td>
                                <td><?= htmlspecialchars($tk['status']) ?></td>
                                <td><?= $tk['created_at'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="5" class="text-center">No tickets found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Customers Section -->
    <div class="card mb-4" id="customersSection">
        <div class="card-header bg-warning text-dark text-center">
            🧾 Customers Added (<?= $start_date ?> → <?= $end_date ?>)
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('customersSection', 'Customers Added Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-hover table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>ID</th><th>Name</th><th>AMC Amount</th><th>Fixed AMC</th><th>Status</th><th>Expiry Date</th><th>Created At</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($customers && $customers->num_rows > 0): ?>
                        <?php while($c = $customers->fetch_assoc()): ?>
                            <tr>
                                <td><?= $c['id'] ?></td>
                                <td><?= htmlspecialchars($c['customer_name']) ?></td>
                                <td><?= htmlspecialchars($c['amc_amount']) ?></td>
                                <td><?= htmlspecialchars($c['fixed_amc']) ?></td>
                                <td><?= htmlspecialchars($c['status']) ?></td>
                                <td><?= htmlspecialchars($c['expiry_date']) ?></td>
                                <td><?= $c['created_at'] ?></td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center">No customers found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
function companyHeader(title) {
    return `
        <div style="text-align:center; margin-bottom:15px;">
            <h2 style="margin:0; font-weight:700; font-size:1.6rem;">
                <?= htmlspecialchars($company_info['company_name'] ?? 'Company Name') ?>
            </h2>
            <p style="margin:2px 0; font-size:0.95rem;">
                <?= htmlspecialchars($company_info['address'] ?? '') ?>
            </p>
            <p style="margin:2px 0; font-size:0.95rem;">
                Email: <?= htmlspecialchars($company_info['email'] ?? '') ?> |
                Mobile: <?= htmlspecialchars($company_info['mobile'] ?? '') ?>
            </p>
            <hr style="width:60%; margin:10px auto; border-top:1px solid #000;">
            <h4 style="margin-top:10px; font-weight:600;">${title}</h4>
        </div>
    `;
}

function printSection(id, title) {
    var content = document.getElementById(id).innerHTML;
    var win = window.open('', '', 'height=800,width=1000');
    win.document.write('<html><head><title>Print</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
    win.document.write('</head><body>');
    win.document.write(companyHeader(title));
    win.document.write(content);
    win.document.write('</body></html>');
    win.document.close();
    win.print();
}

function printAll() {
    var content = document.body.innerHTML;
    var win = window.open('', '', 'height=1000,width=1200');
    win.document.write('<html><head><title>Print All Reports</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">');
    win.document.write('</head><body>');
    win.document.write(companyHeader('Complete Daily Report'));
    win.document.write(content);
    win.document.write('</body></html>');
    win.document.close();
    win.print();
}
</script>

</body>
</html>
