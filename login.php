<?php
session_start();
include 'db.php';

$message = "";

// ------------------ LOGIN ------------------
if (isset($_POST['login'])) {
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Fetch user from database
    $stmt = $conn->prepare("SELECT id, username, password FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $stmt->bind_result($id, $username, $hashedPassword);
        $stmt->fetch();

        // Verify password
        if (password_verify($password, $hashedPassword)) {
            // Successful login
            $_SESSION['user_id'] = $id;
            $_SESSION['username'] = $username;

            // Redirect to dashboard
            header("Location: dashboard.php");
            exit();
        } else {
            $message = "❌ Invalid password.";
        }
    } else {
        $message = "⚠️ No account found with this email.";
    }
    $stmt->close();
}

// ------------------ REGISTER ------------------
if (isset($_POST['register'])) {
    $username = trim($_POST['reg_username']);
    $email = trim($_POST['reg_email']);
    $password = $_POST['reg_password'];

    // Check if email already exists
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {
        $message = "⚠️ Email already registered. Please login.";
    } else {
        $stmt->close();

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $hashedPassword);

        if ($stmt->execute()) {
            $message = "✅ Registration successful! Please login.";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Login / Register</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f2f2; }
        .container { width: 400px; margin: 50px auto; background: #fff; padding: 20px; border-radius: 10px; }
        input { width: 100%; padding: 10px; margin: 8px 0; border: 1px solid #ccc; border-radius: 5px; }
        button { background: green; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; border-radius: 5px; }
        button:hover { background: darkgreen; }
        .msg { color: red; margin-bottom: 10px; font-weight: bold; }
        .toggle-link { color: blue; cursor: pointer; text-decoration: underline; }
    </style>
    <script>
        function toggleForms() {
            document.getElementById('loginForm').style.display =
                document.getElementById('loginForm').style.display === 'none' ? 'block' : 'none';
            document.getElementById('registerForm').style.display =
                document.getElementById('registerForm').style.display === 'none' ? 'block' : 'none';
        }
    </script>
</head>
<body>
<div class="container">
    <h2 id="formTitle">Login</h2>
    <?php if($message) echo "<p class='msg'>$message</p>"; ?>

    <!-- LOGIN FORM -->
    <form method="POST" id="loginForm">
        <input type="email" name="email" placeholder="Enter Email" required>
        <input type="password" name="password" placeholder="Enter Password" required>
        <button type="submit" name="login">Login</button>
        <p>Don't have an account? <span class="toggle-link" onclick="toggleForms()">Register here</span></p>
    </form>

    <!-- REGISTER FORM (hidden by default) -->
    <form method="POST" id="registerForm" style="display:none;">
        <input type="text" name="reg_username" placeholder="Enter Name" required>
        <input type="email" name="reg_email" placeholder="Enter Email" required>
        <input type="password" name="reg_password" placeholder="Enter Password" required>
        <button type="submit" name="register">Register</button>
        <p>Already have an account? <span class="toggle-link" onclick="toggleForms()">Login here</span></p>
    </form>
</div>
</body>
</html>

