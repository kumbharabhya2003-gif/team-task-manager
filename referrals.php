<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username']) || $_SESSION['role'] !== 'manager') {
    header("Location: loginnew.php");
    exit();
}

// --- Add new referral ---
if (isset($_POST['add_referral'])) {
    $name = trim($_POST['referral_name']);
    if ($name !== '') {
        $stmt = $conn->prepare("INSERT INTO referrals (name) VALUES (?)");
        $stmt->bind_param("s", $name);
        $stmt->execute();
        $stmt->close();
        header("Location: referrals.php");
        exit();
    }
}

// --- Delete referral ---
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $conn->query("DELETE FROM referrals WHERE id=$id");
    header("Location: referrals.php");
    exit();
}

// --- Fetch all referrals ---
$referrals = $conn->query("SELECT * FROM referrals ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Referrals</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background-color: #f8f9fa; font-family: 'Poppins', sans-serif; }
h2 { text-align: center; margin-bottom: 20px; color: #333; }
.card { border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
.btn-dashboard { background-color: orange; color: white; border: none; transition: 0.3s; }
.btn-dashboard:hover { background-color: #e69500; }
.table th, .table td { text-align: center; vertical-align: middle; }
@media(max-width:768px){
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
    <h2>👥 Manage Referrals</h2>
    <a href="dashboard.php" class="btn btn-dashboard w-100 mb-3">⬅ Back to Dashboard</a>

    <!-- Add Referral -->
    <div class="card mb-4">
        <div class="card-header bg-primary text-white">➕ Add New Referral</div>
        <div class="card-body">
            <form method="post" class="row g-3">
                <div class="col-md-10 col-8">
                    <input type="text" name="referral_name" class="form-control" placeholder="Referral Name" required>
                </div>
                <div class="col-md-2 col-4">
                    <button type="submit" name="add_referral" class="btn btn-success w-100">Add</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Referral Table -->
    <div class="card">
        <div class="card-header bg-dark text-white">📋 Existing Referrals</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if ($referrals && $referrals->num_rows > 0): ?>
                    <?php while ($row = $referrals->fetch_assoc()): ?>
                        <tr>
                            <td data-label="ID"><?= $row['id'] ?></td>
                            <td data-label="Name"><?= htmlspecialchars($row['name']) ?></td>
                            <td data-label="Action">
                                <a href="referrals.php?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this referral?')">Delete</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="3" class="text-center text-muted">No referrals found</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
