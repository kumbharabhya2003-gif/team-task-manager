<?php
include 'db.php';

// Check if 'id' is provided and numeric
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = (int)$_GET['id'];

    // --- Delete from both tables safely ---
    $conn->begin_transaction();

    try {
        // Delete from login users table
        $stmt1 = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt1->bind_param("i", $id);
        $stmt1->execute();

        // Delete from view_users table
        $stmt2 = $conn->prepare("DELETE FROM view_users WHERE id = ?");
        $stmt2->bind_param("i", $id);
        $stmt2->execute();

        // Commit changes
        $conn->commit();

        // Redirect with success message
        header("Location: view_users.php?msg=User+deleted+successfully");
        exit();
    } catch (Exception $e) {
        // Rollback if anything fails
        $conn->rollback();
        header("Location: view_users.php?msg=Error+deleting+user");
        exit();
    }
} else {
    // Invalid ID
    header("Location: view_users.php?msg=Invalid+user+ID");
    exit();
}
?>
