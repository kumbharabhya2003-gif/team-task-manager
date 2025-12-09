<?php
session_start();
include 'db.php';

// ✅ Fetch company info
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// ✅ Fetch all referrals
$referrals_res = $conn->query("SELECT * FROM referrals ORDER BY name ASC");

// ✅ Handle selected referral and paid/unpaid filter
$selected_referral = $_GET['referral'] ?? "";
$filter_paid = isset($_GET['paid']) ? 1 : 0;
$filter_unpaid = isset($_GET['unpaid']) ? 1 : 0;

// ✅ Fetch AMC data for selected referral
$amc_data = [];
$total_amc = 0;
$total_cost = 0;

if ($selected_referral !== "") {
    $query = "SELECT customer_name, amc_amount, fixed_amc, expiry_date, status, project_source 
              FROM customers WHERE project_source=?";

    $types = "s";
    $params = [$selected_referral];

    // Add Paid/Unpaid filter
    if($filter_paid && !$filter_unpaid){
        $query .= " AND status='Paid'";
    } elseif(!$filter_paid && $filter_unpaid){
        $query .= " AND status='Unpaid'";
    } // if both selected or none selected, show all

    $query .= " ORDER BY expiry_date ASC";

    $stmt = $conn->prepare($query);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $amc_data[] = $row;
        $total_amc += $row['amc_amount'];
        $total_cost += $row['fixed_amc'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Referral AMC Report</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
.card { border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
.table th, .table td { text-align: center; vertical-align: middle; }
h2 { text-align: center; font-weight: 700; margin-bottom: 25px; }
.print-btn { float: right; }

/* Mobile table improvements */
@media(max-width:768px){
    .table thead { display:none; }
    .table, .table tbody, .table tr, .table td { display:block; width:100%; }
    .table tr { background:#fff; margin-bottom:15px; border-radius:10px; padding:10px; box-shadow:0 4px 10px rgba(0,0,0,0.1);}
    .table td { text-align:left; border:none; padding:10px 15px; position:relative;}
    .table td::before { content: attr(data-label); font-weight:600; color:#555; display:block; margin-bottom:5px;}
}

/* Circle checkboxes */
.checkbox-circle input[type="checkbox"] {
    position: absolute;
    opacity: 0;
}
.checkbox-circle label {
    position: relative;
    padding-left: 30px;
    cursor: pointer;
    user-select: none;
}
.checkbox-circle label::before {
    content: "";
    position: absolute;
    left: 0;
    top: 0;
    width: 20px;
    height: 20px;
    border: 2px solid #007bff;
    border-radius: 50%;
    background: #fff;
}
.checkbox-circle input[type="checkbox"]:checked + label::after {
    content: "";
    position: absolute;
    left: 5px;
    top: 5px;
    width: 10px;
    height: 10px;
    background: #007bff;
    border-radius: 50%;
}
.btn-dashboard { background-color: orange; color: white; }
</style>
</head>
<body>

<div class="container mt-4 mb-5">
    <h2>🧾 Referral AMC Report</h2>
    <a href="dashboard.php" class="btn btn-dashboard w-100 mb-3">⬅ Back to Dashboard</a>

    <!-- Referral Selection + Paid/Unpaid -->
    <form method="get" class="card p-3 mb-4 shadow-sm">
        <div class="row g-3 align-items-end">
            <div class="col-md-6 col-12">
                <label class="form-label">Select Referral</label>
                <select name="referral" class="form-select" required>
                    <option value="">-- Choose Referral --</option>
                    <?php while($r = $referrals_res->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($r['name']) ?>" <?= ($selected_referral==$r['name'])?'selected':'' ?>>
                            <?= htmlspecialchars($r['name']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="col-md-3 col-12 d-flex align-items-center">
                <div class="checkbox-circle me-3">
                    <input type="checkbox" name="paid" id="paid" value="1" <?= $filter_paid?'checked':'' ?>>
                    <label for="paid">Paid</label>
                </div>
                <div class="checkbox-circle">
                    <input type="checkbox" name="unpaid" id="unpaid" value="1" <?= $filter_unpaid?'checked':'' ?>>
                    <label for="unpaid">Unpaid</label>
                </div>
            </div>
            <div class="col-md-3 col-12">
                <button type="submit" class="btn btn-primary w-100">Show</button>
            </div>
        </div>
    </form>

    <?php if($selected_referral !== ""): ?>
    <div class="card" id="referralAMCSection">
        <div class="card-header bg-info text-white text-center">
            📋 AMC Report — <?= htmlspecialchars($selected_referral) ?>
            <button class="btn btn-sm btn-light print-btn" onclick="printSection('referralAMCSection','AMC Report — <?= htmlspecialchars($selected_referral) ?>')">🖨 Print</button>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover table-sm align-middle text-center">
                <thead class="table-light">
                    <tr>
                        <th>Sr No.</th>
                        <th>Customer Name</th>
                        <th>AMC Amount</th>
                        <th>Cost</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                        <th>Project Source</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(count($amc_data)>0):
                        $sr=1;
                        foreach($amc_data as $row): ?>
                            <tr>
                                <td><?= $sr++ ?></td>
                                <td><?= htmlspecialchars($row['customer_name']) ?></td>
                                <td><?= number_format($row['amc_amount'],2) ?></td>
                                <td><?= number_format($row['fixed_amc'],2) ?></td>
                                <td><?= $row['expiry_date'] ?></td>
                                <td><?= htmlspecialchars($row['status']) ?></td>
                                <td><?= htmlspecialchars($row['project_source']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="table-light fw-bold">
                            <td colspan="2">Total</td>
                            <td><?= number_format($total_amc,2) ?></td>
                            <td><?= number_format($total_cost,2) ?></td>
                            <td colspan="3"></td>
                        </tr>
                    <?php else: ?>
                        <tr><td colspan="7" class="text-center text-muted">No AMC records found for this referral</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<script>
function companyHeader(title){
    return `
        <div style="text-align:center; margin-bottom:20px;">
            <h2 style="margin:0; font-weight:700;"><?= htmlspecialchars($company_info['company_name'] ?? 'Company Name') ?></h2>
            <p style="margin:2px 0; font-size:0.95rem;"><?= htmlspecialchars($company_info['address'] ?? '') ?></p>
            <p style="margin:2px 0; font-size:0.95rem;">Email: <?= htmlspecialchars($company_info['email'] ?? '') ?> | Mobile: <?= htmlspecialchars($company_info['mobile'] ?? '') ?></p>
            <hr style="width:60%; margin:10px auto; border-top:1px solid #000;">
            <h4 style="margin-top:10px;">${title}</h4>
        </div>
    `;
}

function printSection(id,title){
    var content = document.getElementById(id).innerHTML;
    var win = window.open('','_blank','height=900,width=1000');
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
