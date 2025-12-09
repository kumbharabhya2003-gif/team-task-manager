<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

// Get developer ID from URL
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Fetch developer info
$sql = "SELECT * FROM developers WHERE id=$id";
$result = $conn->query($sql);
if (!$result || $result->num_rows == 0) {
    die("Developer not found.");
}
$developer = $result->fetch_assoc();

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name    = $conn->real_escape_string($_POST['first_name']);
    $last_name     = $conn->real_escape_string($_POST['last_name']);
    $mobile        = $conn->real_escape_string($_POST['mobile']);
    $gender        = $conn->real_escape_string($_POST['gender']);
    $qualification = $conn->real_escape_string($_POST['qualification']);

    $update = "UPDATE developers SET 
                first_name='$first_name', 
                last_name='$last_name', 
                mobile='$mobile', 
                gender='$gender',
                qualification='$qualification'
               WHERE id=$id";

    if ($conn->query($update)) {
        header("Location: members.php"); // Back to Developer List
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
<title>Edit Developer</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    background: #f0f2f5;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    display: flex;
    justify-content: center;
    align-items: center;
    min-height: 100vh;
    margin:0;
}

.edit-card {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.1);
    width: 100%;
    max-width: 500px;
}

.edit-card h2 {
    text-align: center;
    margin-bottom: 25px;
}

.btn-group {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}
</style>
</head>
<body>

<div class="edit-card">
    <h2>Edit Developer</h2>
    <?php if(isset($error)) echo "<p class='text-danger'>$error</p>"; ?>
    <form method="POST">
        <div class="mb-3">
            <label>First Name</label>
            <input type="text" name="first_name" class="form-control" value="<?= htmlspecialchars($developer['first_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Last Name</label>
            <input type="text" name="last_name" class="form-control" value="<?= htmlspecialchars($developer['last_name']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Mobile</label>
            <input type="text" name="mobile" class="form-control" value="<?= htmlspecialchars($developer['mobile']) ?>" required>
        </div>
        <div class="mb-3">
            <label>Gender</label><br>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="gender" value="Male" <?= $developer['gender']=="Male" ? "checked" : "" ?>>
                <label class="form-check-label">Male</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="gender" value="Female" <?= $developer['gender']=="Female" ? "checked" : "" ?>>
                <label class="form-check-label">Female</label>
            </div>
        </div>
        <div class="mb-3">
            <label>Qualification</label>
            <input type="text" name="qualification" class="form-control" value="<?= htmlspecialchars($developer['qualification']) ?>" required>
        </div>

        <div class="btn-group">
            <button type="submit" class="btn btn-success flex-fill">Update</button>
            <a href="members.php" class="btn btn-secondary flex-fill">Cancel</a>
            <a href="dashboard.php" class="btn btn-secondary flex-fill">⬅ Dashboard</a>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
