<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) exit;

$item_id = (int)$_POST['item_id'];
$message = trim($_POST['message']);
$user_id = $_SESSION['user_id'];

if ($message && $item_id) {
    $stmt = $pdo->prepare("INSERT INTO claim_chats (item_id, sender_id, message) VALUES (?, ?, ?)");
    $stmt->execute([$item_id, $user_id, $message]);
}
?>