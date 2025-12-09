<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';
$message = "";

// Check return page
$returnPage = isset($_GET['return']) ? $_GET['return'] : 'task_form.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = password_hash(trim($_POST['password']), PASSWORD_DEFAULT); // optional password
    $role     = 'developer'; // set role if needed

    if (empty($username)) {
        $message = '❌ Please enter username!';
    } else {
        $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $password, $role);

        if ($stmt->execute()) {
            echo "<script>
                    alert('✅ Developer added successfully!');
                    window.location.href='$returnPage';
                  </script>";
            exit();
        } else {
            $message = '❌ Error: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Developer</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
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
input, button { border-radius: 8px; }
.message { text-align: center; margin-bottom: 15px; font-weight: bold; }
</style>
</head>
<body>

<div class='form-card'>
    <h3>Add Developer</h3>
    <?php if ($message) echo "<p class='message'>$message</p>"; ?>

    <form method='POST'>
        <div class='mb-3'>
            <label>Developer Name</label>
            <input type='text' name='username' class='form-control' required>
        </div>
        <div class='mb-3'>
            <label>Password</label>
            <input type='password' name='password' class='form-control' required>
        </div>

        <button type='submit' class='btn btn-primary w-100'>Submit</button>
        <a href='<?= $returnPage ?>' class='btn btn-warning w-100 mt-2'>⬅ Back</a>
    </form>
</div>

</body>
</html>
