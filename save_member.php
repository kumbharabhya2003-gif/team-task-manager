<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}
include 'db.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $first_name = $_POST['first_name'];
    $last_name = $_POST['last_name'];
    $mobile = $_POST['mobile'];
    $age = $_POST['age'];
    $gender = $_POST['gender'];

    $stmt = $conn->prepare("INSERT INTO members (first_name, last_name, mobile, age, gender) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("sssis", $first_name, $last_name, $mobile, $age, $gender);

    if ($stmt->execute()) {
        header("Location: members.php");
    } else {
        echo "Error: " . $conn->error;
    }
}
?>
