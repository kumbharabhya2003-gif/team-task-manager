<?php
include 'db.php'; // include database connection

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $sql_check = "SELECT * FROM users WHERE email='$email'";
$res = $conn->query($sql_check);
if($res->num_rows > 0){
    $error = "Email already registered!";
} else {
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $sql_insert = "INSERT INTO users (username,email,password) VALUES ('$username','$email','$hashed')";
    $conn->query($sql_insert);
}
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT); // secure password

    // Check if email already exists
    $checkEmail = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $checkEmail->store_result();

    if ($checkEmail->num_rows > 0) {
        $message = "⚠️ Email already registered. Please login.";
    } else {
        // Insert new user
        $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->bind_param("sss", $username, $email, $password);

        if ($stmt->execute()) {
            $message = "✅ Registration successful! You can now login.";
        } else {
            $message = "❌ Error: " . $stmt->error;
        }
        $stmt->close();
    }
    $checkEmail->close();
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Register</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f2f2f2; }
        .container { width: 400px; margin: 80px auto; background: #fff; padding: 20px; border-radius: 10px; }
        input { width: 100%; padding: 10px; margin: 8px 0; }
        button { background: blue; color: white; padding: 10px; border: none; cursor: pointer; width: 100%; }
        button:hover { background: darkblue; }
        .msg { color: red; margin-bottom: 10px; }
    </style>
</head>
<body>
<div class="container">
    <h2>Register</h2>
    <p class="msg"><?php echo $message; ?></p>
    <form method="POST" action="">
        <input type="text" name="username" placeholder="Enter Username" required>
        <input type="email" name="email" placeholder="Enter Email" required>
        <input type="password" name="password" placeholder="Enter Password" required>
        <button type="submit">Register</button>
    </form>
    <p>Already registered? <a href="login.php">Login here</a></p>
</div>
</body>
</html>
