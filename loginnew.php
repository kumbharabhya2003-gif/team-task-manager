<?php
session_start();
include 'db.php';

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    // Manager credentials (Admin Login)
    $manager_username = "Nivas";
    $manager_password = "Nivas@123";

    if ($username === $manager_username && $password === $manager_password) {
        $_SESSION['username'] = $username;
        $_SESSION['user_id'] = 0; // Manager ID placeholder
        $_SESSION['role'] = 'manager';
        $_SESSION['can_add_task']       = 1;
        $_SESSION['can_view_task']      = 1;
        $_SESSION['can_add_member']     = 1;
        $_SESSION['can_view_member']    = 1;
        $_SESSION['can_add_ticket']     = 1;
        $_SESSION['can_view_ticket']    = 1;
        $_SESSION['can_manage_users']   = 1;
        $_SESSION['can_manage_tickets'] = 1;

        header("Location: dashboard.php");
        exit();
    }

    // Regular user login
    $sql = "SELECT * FROM view_users WHERE username=? LIMIT 1";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows === 1) {
        $user = $result->fetch_assoc();

        // Simple password check (use hashing for production)
        if ($password === $user['password']) {

            // Store user info in session
            $_SESSION['user_id'] = $user['id']; // 👈 Needed to show only their tasks
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = 'user';

            // Store all permissions
            $_SESSION['can_add_task']       = $user['can_add_task'];
            $_SESSION['can_view_task']      = $user['can_view_task'];
            $_SESSION['can_add_member']     = $user['can_add_member'];
            $_SESSION['can_view_member']    = $user['can_view_member'];
            $_SESSION['can_add_ticket']     = $user['can_add_ticket'];
            $_SESSION['can_view_ticket']    = $user['can_view_ticket'];

            // Optional: for debugging, you can temporarily print this
            // echo "<pre>"; print_r($_SESSION); exit;

            header("Location: dashboard.php");
            exit();
        } else {
            $message = "❌ Invalid password!";
        }
    } else {
        $message = "❌ Username not found!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: linear-gradient(135deg, #8295e9ff, #9164beff);
    display: flex;
    justify-content: center;
    align-items: center;
    height: 100vh;
    margin: 0;
}
.container {
    width: 100%;
    max-width: 420px;
    padding: 40px;
    background: #fff;
    border-radius: 12px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    box-sizing: border-box;
    text-align: center;
}
h2 {
    margin-bottom: 30px;
    font-weight: 700;
    color: #333;
}
input {
    width: 100%;
    padding: 14px;
    margin: 12px 0;
    border-radius: 8px;
    border: 1px solid #ccc;
    box-sizing: border-box;
    font-size: 15px;
}
button {
    width: 100%;
    padding: 14px;
    border: none;
    border-radius: 8px;
    background: #7385d5ff;
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    transition: 0.3s;
}
button:hover {
    background: #5a67d8;
}
.msg {
    color: red;
    margin-bottom: 10px;
}
@media(max-width:480px){
    .container {
        padding: 30px 20px;
    }
    input, button {
        padding: 12px;
        font-size: 14px;
    }
}
</style>
</head>
<body>
<div class="container">
    <h2>Login</h2>
    <?php if($message) echo "<p class='msg'>$message</p>"; ?>
    <form method="POST">
        <input type="text" name="username" placeholder="Username" required>
        <input type="password" name="password" placeholder="Password" required>
        <button type="submit">Login</button>
    </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
