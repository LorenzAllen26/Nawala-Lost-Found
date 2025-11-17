<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'driver', 'conductor'])) {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];

    // Optional: Delete photo file
    $stmt = $pdo->prepare("SELECT photo FROM items WHERE id = ?");
    $stmt->execute([$item_id]);
    $photo = $stmt->fetchColumn();
    if ($photo && file_exists($photo)) {
        unlink($photo);
    }

    // Delete item
    $stmt = $pdo->prepare("DELETE FROM items WHERE id = ?");
    $stmt->execute([$item_id]);

    $_SESSION['msg'] = "Item deleted successfully.";
    header('Location: view_reports.php');
    exit;
}
?>