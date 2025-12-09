<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name    = $_POST['first_name'];
    $last_name     = $_POST['last_name'];
    $mobile        = $_POST['mobile'];
    $gender        = $_POST['gender'];
    $qualification = $_POST['qualification'];
    $role          = $_POST['role']; // New field for developer/tester/other

    // Insert into developers table
    $sql = "INSERT INTO developers (first_name, last_name, mobile, gender, qualification, role)
            VALUES ('$first_name', '$last_name', '$mobile', '$gender', '$qualification', '$role')";

    if ($conn->query($sql) === TRUE) {
        $message = "✅ Employee added successfully!";
    } else {
        $message = '❌ Error: ' . $conn->error;
    }
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
<meta charset='UTF-8'>
<meta name='viewport' content='width=device-width, initial-scale=1.0'>
<title>Add Employee</title>
<link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css' rel='stylesheet'>
<style>
body {
    background: linear-gradient(135deg, #71b7e6, #9b59b6);
    font-family: 'Arial', sans-serif;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 15px;
}
.form-card {
    background: #fff;
    padding: 30px;
    border-radius: 15px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.2);
    width: 100%;
    max-width: 450px;
}
h3 { text-align: center; margin-bottom: 25px; color: #333; }
.radio-group { display: flex; gap: 20px; margin-top: 5px; }
input, select, button { border-radius: 8px; }
.message { text-align: center; margin-bottom: 15px; font-weight: bold; }
</style>
</head>
<body>

<div class='form-card'>
    <h3>Add Employee</h3>
    <?php if ($message) echo "<p class='message'>$message</p>"; ?>

    <form method='POST'>
        <div class='mb-3'>
            <label>First Name</label>
            <input type='text' name='first_name' class='form-control' required>
        </div>
        <div class='mb-3'>
            <label>Last Name</label>
            <input type='text' name='last_name' class='form-control' required>
        </div>
        <div class='mb-3'>
            <label>Mobile No.</label>
            <input type='text' name='mobile' class='form-control' required>
        </div>
        <div class='mb-3'>
            <label>Qualification</label>
            <select name='qualification' class='form-select' required>
                <option value=''>Select Qualification</option>
                <option value='B.Tech'>B.Tech</option>
                <option value='M.Tech'>M.Tech</option>
                <option value='B.Sc'>B.Sc</option>
                <option value='MCA'>MCA</option>
                <option value='Other'>Other</option>
            </select>
        </div>
        <div class='mb-3'>
            <label>Role</label>
            <select name='role' class='form-select' required>
                <option value=''>Select Role</option>
                <option value='Developer'>Developer</option>
                <option value='Tester'>Tester</option>
                <option value='Manager'>Manager</option>
                <option value='Other'>Other</option>
            </select>
        </div>
        <div class='mb-3'>
            <label>Gender</label>
            <div class='radio-group'>
                <label><input type='radio' name='gender' value='Male' required> Male</label>
                <label><input type='radio' name='gender' value='Female'> Female</label>
            </div>
        </div>

        <button type='submit' class='btn btn-primary w-100'>Submit</button>
        <a href="dashboard.php" class='btn btn-warning w-100 mt-2'>⬅ Back to Dashboard</a>
    </form>
</div>

</body>
</html>
