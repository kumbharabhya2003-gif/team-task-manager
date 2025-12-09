<?php
session_start();
include 'db.php';

if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Not logged in']);
    exit();
}

if(isset($_POST['id']) && is_numeric($_POST['id'])) {
    $id = intval($_POST['id']);
    $stmt = $conn->prepare("DELETE FROM developers WHERE id=?");
    $stmt->bind_param("i", $id);
    if($stmt->execute()) {
        echo json_encode(['status'=>'success']);
    } else {
        echo json_encode(['status'=>'error','msg'=>$conn->error]);
    }
} else {
    echo json_encode(['status'=>'error','msg'=>'Invalid ID']);
}
?>
