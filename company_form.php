<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

// Fetch existing data
$company = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();

if (isset($_POST['save'])) {
    $name = $_POST['company_name'];
    $address = $_POST['address'];
    $email = $_POST['email'];
    $mobile = $_POST['mobile'];

    if ($company) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE company_info SET company_name=?, address=?, email=?, mobile=? WHERE id=?");
        $stmt->bind_param("ssssi", $name, $address, $email, $mobile, $company['id']);
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO company_info (company_name, address, email, mobile) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("ssss", $name, $address, $email, $mobile);
    }

    if ($stmt->execute()) {
        $msg = "✅ Company information saved successfully!";
    } else {
        $msg = "❌ Error saving company info.";
    }

    $company = $conn->query("SELECT * FROM company_info LIMIT 1")->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Company Info</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f0f4f7; font-family: 'Poppins', sans-serif; padding: 20px; }
.card { max-width: 700px; margin: auto; padding: 25px; border-radius: 12px; background: #fff; box-shadow: 0 8px 20px rgba(0,0,0,0.1); }
</style>
</head>
<body>
<div class="card">
    <h3 class="mb-4 text-center">🏢 Company Information</h3>
    <?php if(isset($msg)): ?>
        <div class="alert alert-info"><?= $msg ?></div>
    <?php endif; ?>

    <form method="POST">
        <div class="mb-3">
            <label>Company Name</label>
            <input type="text" name="company_name" class="form-control" value="<?= htmlspecialchars($company['company_name'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Address</label>
            <textarea name="address" class="form-control" rows="2" required><?= htmlspecialchars($company['address'] ?? '') ?></textarea>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($company['email'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Mobile No.</label>
            <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($company['mobile'] ?? '') ?>" required>
        </div>
        <div class="d-flex gap-2">
            <button type="submit" name="save" class="btn btn-success flex-fill">💾 Save</button>
            <a href="dashboard.php" class="btn btn-warning flex-fill">⬅ Back</a>
        </div>
    </form>
</div>
</body>
</html>
