<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

if (!isset($_GET['id'])) {
    die("Developer ID not specified.");
}

$developer_id = (int)$_GET['id'];

// Check if developer has any assigned tasks
$sql = "SELECT COUNT(*) AS task_count FROM tasks WHERE developer_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $developer_id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if ($row['task_count'] > 0) {
    // Developer has tasks, cannot delete
    echo "<script>
            alert('❌ This developer has assigned tasks. You cannot delete them.');
            window.location.href='members.php'; // Redirect back to developer list
          </script>";
    exit;
}

// Developer has no tasks, safe to delete
$del_sql = "DELETE FROM developers WHERE id = ?";
$stmt = $conn->prepare($del_sql);
$stmt->bind_param("i", $developer_id);
if ($stmt->execute()) {
    echo "<script>
            alert('✅ Developer deleted successfully!');
            window.location.href='members.php';
          </script>";
} else {
    echo "<script>
            alert('❌ Error deleting developer: " . $stmt->error . "');
            window.location.href='members.php';
          </script>";
}
$stmt->close();
$conn->close();
?>
