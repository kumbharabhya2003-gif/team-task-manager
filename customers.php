<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// --- Fetch all referrals from referral table ---
$referrals_res = $conn->query("SELECT * FROM referrals ORDER BY name ASC");
$referrals = [];
if ($referrals_res && $referrals_res->num_rows > 0) {
    while ($row = $referrals_res->fetch_assoc()) {
        $referrals[] = $row['name'];
    }
}

// --- Handle Add Customer ---
if (isset($_POST['add_customer'])) {
    $name   = $_POST['customer_name'];
    $amount = $_POST['amc_amount'];
    $fixed  = $_POST['fixed_amc'];
    $expiry = $_POST['expiry_date'];
    $source = $_POST['project_source'];
    $status = $_POST['status'] ?? 'Unpaid';

    $stmt = $conn->prepare("INSERT INTO customers (customer_name, amc_amount, fixed_amc, expiry_date, project_source, status) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siisss", $name, $amount, $fixed, $expiry, $source, $status);
    $stmt->execute();
    $stmt->close();

    header("Location: customers.php");
    exit();
}

// --- Handle Update Customer ---
if (isset($_POST['update_customer'])) {
    $id     = $_POST['customer_id'];
    $amount = $_POST['amc_amount'];
    $fixed  = $_POST['fixed_amc'];
    $expiry = $_POST['expiry_date'];
    $source = $_POST['project_source'];
    $status = $_POST['status'];

    $stmt = $conn->prepare("UPDATE customers SET amc_amount=?, fixed_amc=?, expiry_date=?, project_source=?, status=? WHERE id=?");
    $stmt->bind_param("iisssi", $amount, $fixed, $expiry, $source, $status, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: customers.php");
    exit();
}

// --- Handle Delete Customer ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM customers WHERE id=$id");
    header("Location: customers.php");
    exit();
}

// --- Handle referral filter ---
$filter_referral = $_GET['referral'] ?? '';

// --- Fetch customers ---
if ($filter_referral && in_array($filter_referral, $referrals)) {
    $stmt = $conn->prepare("SELECT * FROM customers WHERE project_source=? ORDER BY expiry_date ASC");
    $stmt->bind_param("s", $filter_referral);
    $stmt->execute();
    $result = $stmt->get_result();
} else {
    $result = $conn->query("SELECT * FROM customers ORDER BY expiry_date ASC");
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Customers</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: "Poppins", sans-serif; }
h2 { font-weight: 700; margin-bottom: 20px; text-align: center; color: #333; }
.btn-dashboard { background-color: orange; color: white; border: none; transition: background 0.3s; }
.btn-dashboard:hover { background-color: #e69500; }
.card { border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.table-responsive { overflow-x: auto; border-radius: 10px; }
.table thead th { text-align: center; background-color: #343a40; color: #fff; }
.table td, .table th { vertical-align: middle; text-align: center; }
.table-danger { background-color: #f8d7da !important; }
.table-warning { background-color: #fff3cd !important; }

/* Mobile table improvements */
@media (max-width: 768px) {
    .table thead { display: none; }
    .table, .table tbody, .table tr, .table td { display: block; width: 100%; }
    .table tr { background: #fff; margin-bottom: 15px; border-radius: 10px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); padding: 10px; }
    .table td { text-align: left; padding: 10px 15px; border: none; position: relative; }
    .table td::before { content: attr(data-label); font-weight: 600; color: #555; display: block; margin-bottom: 5px; }
}
</style>
</head>
<body>

<div class="container my-4">
    <h2>👥 Customer List</h2>
    <a href="dashboard.php" class="btn btn-dashboard w-100 mt-3 mb-3">⬅ Back to Dashboard</a>


    <!-- Add Customer -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">➕ Add Customer</div>
        <div class="card-body">
            <form method="post">
                <div class="row g-3">
                    <div class="col-md-3 col-6">
                        <label class="form-label">Customer Name</label>
                        <input type="text" name="customer_name" class="form-control" required>
                    </div>
                    <div class="col-md-2 col-6">
                        <label class="form-label">AMC Amount</label>
                        <input type="number" name="amc_amount" class="form-control" required>
                    </div>
                    <div class="col-md-2 col-6">
                        <label class="form-label">Cost</label>
                        <input type="number" name="fixed_amc" class="form-control" required>
                    </div>
                    <div class="col-md-2 col-6">
                        <label class="form-label">Expiry Date</label>
                        <input type="date" name="expiry_date" class="form-control" required>
                    </div>
                    <div class="col-md-2 col-6">
                        <label class="form-label">Project Source</label>
                        <select name="project_source" class="form-select" required>
                            <?php foreach ($referrals as $ref): ?>
                                <option value="<?= htmlspecialchars($ref) ?>"><?= htmlspecialchars($ref) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-1 col-6 d-flex align-items-end">
                        <input type="hidden" name="status" value="Unpaid">
                        <button type="submit" name="add_customer" class="btn btn-success w-100">Add</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
      <!-- Referral Filter -->
    <div class="row mb-3">
        <div class="col-md-4">
            <form method="get">
                <div class="input-group">
                    <select name="referral" class="form-select">
                        <option value="">-- All Referrals --</option>
                        <?php foreach ($referrals as $ref): ?>
                            <option value="<?= htmlspecialchars($ref) ?>" <?= ($filter_referral==$ref)?"selected":"" ?>><?= htmlspecialchars($ref) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary" type="submit">Filter</button>
                </div>
            </form>
        </div>
    </div>
<!-- Customer Table -->
<div class="card">
    <div class="card-header bg-dark text-white">📋 Customers</div>
    <div class="card-body table-responsive">
        <table class="table table-bordered align-middle">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Name</th>
                    <th>AMC Amount</th>
                    <th>Cost</th>
                    <th>Expiry Date</th>
                    <th>Project Source</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result && $result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()):
                        $expiry = strtotime($row['expiry_date']);
                        $now = time();
                        $alert15 = strtotime("+15 days", $now);
                        $highlight = "";
                        if ($row['status']=="Unpaid") $highlight="table-warning";
                        elseif ($expiry < $now) $highlight="table-danger";
                        elseif ($expiry <= $alert15) $highlight="table-warning";
                    ?>
                    <tr class="<?= $highlight ?>">
                        <td data-label="ID"><?= $row['id'] ?></td>
                        <td data-label="Name"><?= htmlspecialchars($row['customer_name']) ?></td>
                        <td data-label="AMC Amount"><?= $row['amc_amount'] ?></td>
                        <td data-label="Cost"><?= $row['fixed_amc'] ?></td>
                        <td data-label="Expiry Date"><?= $row['expiry_date'] ?></td>
                        <td data-label="Project Source"><?= htmlspecialchars($row['project_source']) ?></td>
                        <td data-label="Status"><?= htmlspecialchars($row['status']) ?></td>
                        <td data-label="Action">
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>">Edit</button>
                            <a href="customers.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Are you sure?')">X</a>
                            <?php if ($row['status'] == 'Paid'): ?>
                                <a href="print_receipt.php?id=<?= $row['id'] ?>" target="_blank" class="btn btn-sm btn-info">🖨️</a>
                            <?php endif; ?>
                        </td>
                    </tr>

                    <!-- Edit Modal -->
                    <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="post">
                                    <div class="modal-header bg-warning">
                                        <h5 class="modal-title">Edit Customer</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <input type="hidden" name="customer_id" value="<?= $row['id'] ?>">
                                        <div class="mb-3">
                                            <label class="form-label">Customer Name</label>
                                            <input type="text" class="form-control" value="<?= htmlspecialchars($row['customer_name']) ?>" disabled>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">AMC Amount</label>
                                            <input type="number" name="amc_amount" class="form-control" value="<?= $row['amc_amount'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Fixed AMC</label>
                                            <input type="number" name="fixed_amc" class="form-control" value="<?= $row['fixed_amc'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Expiry Date</label>
                                            <input type="date" name="expiry_date" class="form-control" value="<?= $row['expiry_date'] ?>" required>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Project Source</label>
                                            <select name="project_source" class="form-select" required>
                                                <?php foreach ($referrals as $ref): ?>
                                                    <option value="<?= htmlspecialchars($ref) ?>" <?= ($row['project_source']==$ref)?"selected":"" ?>><?= htmlspecialchars($ref) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="mb-3">
                                            <label class="form-label">Status</label>
                                            <select name="status" class="form-select" required>
                                                <option value="Unpaid" <?= ($row['status']=="Unpaid")?"selected":"" ?>>Unpaid</option>
                                                <option value="Paid" <?= ($row['status']=="Paid")?"selected":"" ?>>Paid</option>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                        <button type="submit" name="update_customer" class="btn btn-success">Save Changes</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted">No customers found</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
                </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
