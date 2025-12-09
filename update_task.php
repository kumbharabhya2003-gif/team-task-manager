<?php
include 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['task_id']);
    $remark = $_POST['remark'];

    if ($remark === 'Complete') {
        $sql = "UPDATE tasks SET remark='Complete', completed_at=NOW() WHERE id=?";
    } else {
        $sql = "UPDATE tasks SET remark='Incomplete', completed_at=NULL WHERE id=?";
    }

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: tasks_master.php?msg=Task updated");
        exit();
    } else {
        echo "Error updating task: " . $stmt->error;
    }
}
