<?php
session_start();
include 'db.php';

// ✅ Fetch company info
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// ✅ Fetch all unique project names
$projects = $conn->query("SELECT DISTINCT project_name FROM tasks WHERE project_name IS NOT NULL AND project_name <> '' ORDER BY project_name ASC");

// ✅ Handle selected project and filters
$selected_project = $_GET['project_name'] ?? "";
$show_complete = isset($_GET['complete']);
$show_incomplete = isset($_GET['incomplete']);

// ✅ Build query dynamically
$project_data = null;
if ($selected_project !== "") {
    $query = "
        SELECT 
            t.id, 
            t.project_name, 
            CONCAT(d.first_name, ' ', d.last_name) AS developer_name,
            t.start_date, 
            t.end_date, 
            t.remark AS status
        FROM tasks t
        LEFT JOIN developers d ON t.developer_id = d.id
        WHERE t.project_name = '" . mysqli_real_escape_string($conn, $selected_project) . "'
    ";

    // ✅ Apply status filter (fixed logic)
    if ($show_complete && !$show_incomplete) {
        $query .= " AND (LOWER(t.remark) = 'complete' OR LOWER(t.remark) LIKE 'complete%')";
    } elseif ($show_incomplete && !$show_complete) {
        $query .= " AND (LOWER(t.remark) = 'incomplete' OR LOWER(t.remark) LIKE 'incomplete%' OR t.remark IS NULL OR t.remark = '')";
    }

    $query .= " ORDER BY t.start_date DESC";
    $project_data = $conn->query($query);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Project Wise Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background-color: #f8f9fa;
    font-family: "Poppins", sans-serif;
}
.btn-dashboard {
    background-color: orange;
    color: white;
    font-weight: 500;
}
.card {
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.table-responsive { overflow-x: auto; }
.table th, .table td { text-align: center; vertical-align: middle; }
.print-btn { float: right; }
h2 {
    text-align: center;
    font-weight: 700;
    margin-bottom: 25px;
}
.status-filters {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
@media (max-width: 768px) {
    h2 { font-size: 1.4rem; }
    .btn { font-size: 0.85rem; padding: 6px 8px; }
    .form-label { font-size: 0.85rem; }
}
@media (max-width: 576px) {
    .card-header { font-size: 0.95rem; }
}
</style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <h2>🏗 Project Wise Report</h2>

    <!-- Back to Dashboard -->
    <div class="text-center mb-3">
        <a href="dashboard.php" class="btn btn-dashboard w-100">⬅ Back to Dashboard</a>
    </div>

    <!-- Project Selection Form -->
    <form method="get" class="card p-3 mb-4 shadow-sm">
        <div class="row g-3 align-items-end">
            <div class="col-md-6 col-12">
                <label class="form-label">Select Project</label>
                <select name="project_name" class="form-select" required>
                    <option value="">-- Choose Project --</option>
                    <?php while($p = $projects->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($p['project_name']) ?>" <?= $selected_project === $p['project_name'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['project_name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <!-- ✅ Status Filters -->
            <div class="col-md-4 col-12 status-filters">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="complete" id="complete" <?= $show_complete ? 'checked' : '' ?>>
                    <label class="form-check-label" for="complete">✅ Complete</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="incomplete" id="incomplete" <?= $show_incomplete ? 'checked' : '' ?>>
                    <label class="form-check-label" for="incomplete">❌ Incomplete</label>
                </div>
            </div>

            <div class="col-md-2 col-12">
                <button type="submit" class="btn btn-primary w-100">Show</button>
            </div>
        </div>
    </form>

    <?php if ($selected_project !== ""): ?>
    <div class="card" id="projectReportSection">
        <div class="card-header bg-info text-white text-center">
            🧾 Project Report — <?= htmlspecialchars($selected_project) ?>
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('projectReportSection','<?= htmlspecialchars($selected_project) ?> Project Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>Sr No.</th>
                        <th>Developer Name</th>
                        <th>Project Name</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    if ($project_data && $project_data->num_rows > 0):
                        $sr = 1;
                        while ($row = $project_data->fetch_assoc()):
                    ?>
                        <tr>
                            <td><?= $sr++ ?></td>
                            <td><?= htmlspecialchars($row['developer_name'] ?? 'N/A') ?></td>
                            <td><?= htmlspecialchars($row['project_name']) ?></td>
                            <td><?= htmlspecialchars($row['start_date']) ?></td>
                            <td><?= htmlspecialchars($row['end_date']) ?></td>
                            <td><?= htmlspecialchars(ucfirst($row['status'])) ?></td>
                        </tr>
                    <?php endwhile; else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No records found for this filter</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function companyHeader(title) {
    return `
        <div style="text-align:center; margin-bottom:20px;">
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
    var win = window.open('', '', 'height=900,width=1000');
    win.document.write('<html><head><title>Print</title>');
    win.document.write('<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">');
    win.document.write('</head><body>');
    win.document.write(companyHeader(title));
    win.document.write(content);
    win.document.write('</body></html>');
    win.document.close();
    win.print();
}
</script>

</body>
</html>
