<?php
session_start();
include 'db.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid request method']);
    exit();
}

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Unauthorized']);
    exit();
}

// Check if ID is provided
if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
    echo json_encode(['status' => 'error', 'msg' => 'Invalid ticket ID']);
    exit();
}

$id = (int)$_POST['id'];

// Optional: fetch ticket to delete associated image if exists
$ticket = $conn->query("SELECT image FROM tickets WHERE id = $id")->fetch_assoc();
if(!$ticket){
    echo json_encode(['status' => 'error', 'msg' => 'Ticket not found']);
    exit();
}

// Delete ticket record
if ($conn->query("DELETE FROM tickets WHERE id = $id") === TRUE) {
    // Delete image file if exists
    if(!empty($ticket['image']) && file_exists($ticket['image'])){
        unlink($ticket['image']);
    }
    echo json_encode(['status' => 'success']);
} else {
    echo json_encode(['status' => 'error', 'msg' => $conn->error]);
}
