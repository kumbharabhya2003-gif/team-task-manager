<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$id = $_GET['id'];
$type = $_GET['type'] ?? 'member'; // default to member

$table = ($type === 'developer') ? 'developers' : 'members';

// Fetch record
$sql = "SELECT * FROM $table WHERE id=?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();

if (!$record) {
    die("Record not found");
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $mobile = $_POST['mobile'];

    if ($type === 'developer') {
        $qualification = $_POST['qualification'];
        $update_sql = "UPDATE developers SET first_name=?, last_name=?, mobile=?, qualification=? WHERE id=?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("ssssi", $first_name, $last_name, $mobile, $qualification, $id);
    } else {
        $age = $_POST['age'];
        $gender = $_POST['gender'];
        $update_sql = "UPDATE members SET first_name=?, last_name=?, mobile=?, age=?, gender=? WHERE id=?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("sssisi", $first_name, $last_name, $mobile, $age, $gender, $id);
    }

    if ($stmt->execute()) {
        header("Location: " . ($type==='developer' ? 'developers.php' : 'members.php'));
        exit();
    } else {
        $error = "Error updating record: " . $conn->error;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Edit <?= ucfirst($type) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: #f0f2f5;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
}
.edit-card {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 450px;
}
.edit-card h2 {
    text-align: center;
    margin-bottom: 25px;
    font-weight: 600;
    color: #1cc88a;
}
.btn-group-vertical a {
    margin-top: 10px;
}
</style>
</head>
<body>

<div class="edit-card">
    <h2>Edit <?= ucfirst($type) ?></h2>
    <?php if(isset($error)) echo "<div class='alert alert-danger'>$error</div>"; ?>
    <form method="POST">
        <div class="mb-3">
            <label class="form-label">First Name</label>
            <input type="text" name="first_name" value="<?= htmlspecialchars($record['first_name']) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Last Name</label>
            <input type="text" name="last_name" value="<?= htmlspecialchars($record['last_name']) ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Mobile</label>
            <input type="text" name="mobile" value="<?= htmlspecialchars($record['mobile']) ?>" class="form-control" required>
        </div>

        <?php if($type === 'developer'): ?>
        <div class="mb-3">
            <label class="form-label">Qualification</label>
            <input type="text" name="qualification" value="<?= htmlspecialchars($record['qualification']) ?>" class="form-control" required>
        </div>
        <?php else: ?>
        <div class="mb-3">
            <label class="form-label">Age</label>
            <input type="number" name="age" value="<?= $record['age'] ?>" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Gender</label><br>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="gender" value="Male" <?= $record['gender']=="Male"?"checked":"" ?>>
                <label class="form-check-label">Male</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="gender" value="Female" <?= $record['gender']=="Female"?"checked":"" ?>>
                <label class="form-check-label">Female</label>
            </div>
        </div>
        <?php endif; ?>

        <button type="submit" class="btn btn-success w-100">Update <?= ucfirst($type) ?></button>
        <div class="btn-group-vertical">
            <a href="<?= $type==='developer'?'developers.php':'members.php' ?>" class="btn btn-secondary w-100 mt-2">Cancel</a>
            <a href="dashboard.php" class="btn btn-outline-secondary w-100 mt-2">⬅ Back to Dashboard</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
