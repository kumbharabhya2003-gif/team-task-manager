<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    header("Location: loginnew.php");
    exit();
}

// Only process POST requests
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title       = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description']);
    $priority    = $conn->real_escape_string($_POST['priority']);
    $created_by  = $_SESSION['username'];
    $created_at  = date('Y-m-d H:i:s');
    $image_path  = null; // default null if no image uploaded

    // Handle image upload
    if (isset($_FILES['ticket_image']) && $_FILES['ticket_image']['error'] === 0) {
        $target_dir = "uploads/";

        // Create folder if it doesn't exist
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $file_tmp  = $_FILES['ticket_image']['tmp_name'];
        $file_name = time() . '_' . basename($_FILES['ticket_image']['name']);
        $target_file = $target_dir . $file_name;

        if (move_uploaded_file($file_tmp, $target_file)) {
            $image_path = $conn->real_escape_string($target_file);
        } else {
            echo "❌ Failed to upload image!";
            exit();
        }
    }

    // Insert ticket into database with image
    $sql = "INSERT INTO tickets (title, description, priority, created_by, created_at, image) 
            VALUES ('$title', '$description', '$priority', '$created_by', '$created_at', " . ($image_path ? "'$image_path'" : "NULL") . ")";

    if ($conn->query($sql)) {
        // Redirect to view tickets page after successful insertion
        header("Location: view_tickets.php?success=1");
        exit();
    } else {
        echo "❌ Error adding ticket: " . $conn->error;
    }
} else {
    header("Location: add_ticket.php");
    exit();
}
?>
