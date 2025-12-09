<?php
session_start();
if (!isset($_SESSION['username'])) {
    header("Location: login.php");
    exit();
}

include 'db.php';

if(isset($_GET['id'])){
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM members WHERE id=$id");
}

header("Location: members.php");
exit();
?>
