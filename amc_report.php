<?php
session_start();
include 'db.php';

// Fetch company info
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// Today's date
$today = date('Y-m-d');

// Fetch expired AMCs
$amc_result = $conn->query("
    SELECT 
        id,
        customer_name,
        amc_amount,
        project_source,
        status,
        expiry_date
    FROM customers
    WHERE expiry_date <= '$today'
    ORDER BY expiry_date DESC
");

$total_amc_count = $amc_result ? $amc_result->num_rows : 0;

// Calculate total AMC cost
$total_amc_amount = 0;
if ($amc_result && $amc_result->num_rows > 0) {
    while ($row = $amc_result->fetch_assoc()) {
        $total_amc_amount += $row['amc_amount'];
        $rows[] = $row; // store row for later display
    }
} else {
    $rows = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>AMC Expiry Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); margin-bottom: 20px; }
.table th, .table td { text-align: center; vertical-align: middle; }
.print-btn { float: right; margin-top: -5px; }
h2 { text-align: center; font-weight: 700; margin-bottom: 25px; }
@media (max-width: 768px) { h2 { font-size: 1.4rem; } }
</style>
</head>
<body class="bg-light">

<div class="container mt-4 mb-5">
    <h2>🧾 AMC Expiry Report</h2>

    <div class="text-center mb-3">
        <a href="dashboard.php" class="btn btn-warning w-100">⬅ Back to Dashboard</a>
    </div>

    <div class="card" id="amcReportSection">
        <div class="card-header bg-danger text-white text-center">
            Expired AMC List (Total: <?= $total_amc_count ?>)
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('amcReportSection','AMC Expiry Report')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Sr No.</th>
                        <th>Customer Name</th>
                        <th>AMC Cost</th>
                        <th>Project Source</th>
                        <th>Status</th>
                        <th>Expiry Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(!empty($rows)): $sr=1; ?>
                        <?php foreach($rows as $row): ?>
                            <tr>
                                <td><?= $sr++ ?></td>
                                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                                <td>₹<?= number_format($row['amc_amount'],2) ?></td>
                                <td><?= htmlspecialchars($row['project_source']) ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>
                                <td><?= $row['expiry_date'] ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td colspan="2" class="text-end">Total AMC Cost:</td>
                            <td colspan="4">₹<?= number_format($total_amc_amount,2) ?></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center text-muted">No expired AMCs found</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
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
