<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// ✅ Fetch company info (for print header)
$company_info = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

// Fetch all customers
$customers = $conn->query("SELECT id, customer_name FROM customers ORDER BY customer_name ASC");

// Initialize results array
$customers_list = [];
$showResults = false;
$selected_customer = "";

if (isset($_POST['show'])) {
    $customer_id = $_POST['customer_id'];
    $from_date   = !empty($_POST['from_date']) ? $_POST['from_date'] : null;
    $to_date     = !empty($_POST['to_date']) ? $_POST['to_date'] : null;

    // Get customer name for print header
    $cust_stmt = $conn->prepare("SELECT customer_name FROM customers WHERE id = ?");
    $cust_stmt->bind_param("i", $customer_id);
    $cust_stmt->execute();
    $cust_result = $cust_stmt->get_result()->fetch_assoc();
    $selected_customer = $cust_result['customer_name'] ?? "";

    if ($from_date && $to_date) {
        $stmt = $conn->prepare("
            SELECT customer_name, amc_amount, expiry_date, status
            FROM customers
            WHERE id = ? AND expiry_date BETWEEN ? AND ?
            ORDER BY expiry_date ASC
        ");
        $stmt->bind_param("iss", $customer_id, $from_date, $to_date);
    } else {
        $stmt = $conn->prepare("
            SELECT customer_name, amc_amount, expiry_date, status
            FROM customers
            WHERE id = ?
            ORDER BY expiry_date ASC
        ");
        $stmt->bind_param("i", $customer_id);
    }

    $stmt->execute();
    $customers_list = $stmt->get_result();
    $showResults = true;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Customer AMC Report</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #f0f4f7; padding: 20px; }
.card { margin: auto; padding: 25px; max-width: 950px; border-radius: 12px; background: #fff; box-shadow: 0 10px 25px rgba(0,0,0,0.1); }
.card h3 { font-size: 1.8rem; font-weight: 600; }
.action-buttons { display: flex; gap: 10px; flex-wrap: wrap; margin-top: 10px; }
.action-buttons .btn { flex: 1; }
.table-responsive { margin-top: 25px; }
.table th, .table td { vertical-align: middle; text-align: center; }
.amc-active { color: green; font-weight: 500; }
.amc-expired { color: red; font-weight: 500; }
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
            <h5>Customer: <?= htmlspecialchars($selected_customer) ?></h5>
            <div class='report-title'>Customer AMC Report</div>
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
    <h3 class="mb-4 text-center">📋 Customer AMC Report</h3>

    <form method="POST" class="row g-3">
        <div class="col-md-6 col-12">
            <label>Customer</label>
            <select name="customer_id" class="form-select" required>
                <option value="">Select Customer</option>
                <?php while($c = $customers->fetch_assoc()): ?>
                    <option value="<?= $c['id'] ?>" <?= (isset($_POST['customer_id']) && $_POST['customer_id']==$c['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['customer_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>
        <div class="col-md-3 col-6">
            <label>From Expiry Date</label>
            <input type="date" name="from_date" class="form-control" value="<?= $_POST['from_date'] ?? '' ?>">
        </div>
        <div class="col-md-3 col-6">
            <label>To Expiry Date</label>
            <input type="date" name="to_date" class="form-control" value="<?= $_POST['to_date'] ?? '' ?>">
        </div>
        <div class="col-12 action-buttons">
            <button type="submit" name="show" class="btn btn-success">Show</button>
            <a href="customer_report.php" class="btn btn-warning">Cancel</a>
            <a href="dashboard.php" class="btn" style="background-color:orange;color:white;">Dashboard</a>
            <?php if($showResults && !empty($customers_list) && $customers_list->num_rows > 0): ?>
                <button type="button" class="btn btn-secondary" onclick="printReport()">Print</button>
            <?php endif; ?>
        </div>
        <small class="text-muted mt-1">Leave expiry dates empty to see all AMC records for this customer.</small>
    </form>

    <?php if($showResults && !empty($customers_list) && $customers_list->num_rows > 0): ?>
    <div class="table-responsive" id="reportTable">
        <table class="table table-bordered table-hover mt-3">
            <thead class="table-light">
                <tr>
                    <th>Sr. No.</th>
                    <th>Customer Name</th>
                    <th>AMC Amount</th>
                    <th>Expiry Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php $sr=1; while($row = $customers_list->fetch_assoc()):
                    $isExpired = (strtotime($row['expiry_date']) < strtotime(date('Y-m-d'))); ?>
                <tr class="<?= $isExpired ? 'amc-expired' : 'amc-active' ?>">
                    <td><?= $sr++ ?></td>
                    <td><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td>₹<?= number_format($row['amc_amount'], 2) ?></td>
                    <td><?= $row['expiry_date'] ?></td>
                    <td><?= ucfirst($row['status']) ?></td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
    <?php elseif($showResults): ?>
        <p class="text-center text-muted mt-3">No customers found for selected criteria.</p>
    <?php endif; ?>
</div>
</body>
</html>
