<?php
include 'db.php';
if (!isset($_GET['id'])) {
    die("No customer selected.");
}
$id = intval($_GET['id']);
$result = $conn->query("SELECT * FROM customers WHERE id=$id LIMIT 1");
if (!$result || $result->num_rows == 0) {
    die("Customer not found.");
}
$row = $result->fetch_assoc();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Payment Receipt</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { font-family: 'Poppins', sans-serif; background: #fff; }
.receipt { max-width: 600px; margin: 40px auto; padding: 30px; border: 2px solid #000; border-radius: 10px; }
h2 { text-align: center; font-weight: 700; margin-bottom: 20px; }
.details { margin-bottom: 30px; }
.details td { padding: 8px; }
.btn-print { display: block; margin: 20px auto; }
@media print {
    .btn-print { display: none; }
}
</style>
</head>
<body>
<div class="receipt">
    <h2>🧾 Payment Receipt</h2>
    <table class="table table-borderless details">
        <tr><td><strong>Customer Name:</strong></td><td><?= htmlspecialchars($row['customer_name']) ?></td></tr>
        <tr><td><strong>AMC Amount:</strong></td><td>₹<?= number_format($row['amc_amount'], 2) ?></td></tr>
        <tr><td><strong>Fixed Cost:</strong></td><td>₹<?= number_format($row['fixed_amc'], 2) ?></td></tr>
        <tr><td><strong>Status:</strong></td><td><?= htmlspecialchars($row['status']) ?></td></tr>
        <tr><td><strong>Expiry Date:</strong></td><td><?= htmlspecialchars($row['expiry_date']) ?></td></tr>
        <tr><td><strong>Date of Payment:</strong></td><td><?= date('Y-m-d') ?></td></tr>
    </table>
    <p style="text-align:center;">Thank you for your payment!</p>
    <button class="btn btn-primary btn-print" onclick="window.print()">🖨️ Print Receipt</button>
</div>
</body>
</html>
