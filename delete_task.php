<?php
session_start();
if (!isset($_SESSION['username'])) {
    echo json_encode(['status'=>'error','msg'=>'Unauthorized']);
    exit();
}

include 'db.php';

if(isset($_POST['id'])){
    $id = intval($_POST['id']);

    $stmt = $conn->prepare("DELETE FROM tasks WHERE id=?");
    $stmt->bind_param("i", $id);

    if($stmt->execute()){
        echo json_encode(['status'=>'success']);
    } else {
        echo json_encode(['status'=>'error','msg'=>$stmt->error]);
    }
    $stmt->close();
} else {
    echo json_encode(['status'=>'error','msg'=>'ID not provided']);
}
?>
