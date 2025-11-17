<?php
session_start();
include 'db_connect.php';
$item_id = (int)$_GET['item_id'];
$user_id = $_SESSION['user_id'];

$stmt = $pdo->prepare("SELECT c.*, u.username FROM claim_chats c JOIN users u ON c.sender_id = u.id WHERE c.item_id = ? ORDER BY c.sent_at");
$stmt->execute([$item_id]);
$msgs = $stmt->fetchAll();

foreach ($msgs as $m) {
    $align = $m['sender_id'] == $user_id ? 'right' : 'left';
    $bg = $m['sender_id'] == $user_id ? '#d4edda' : '#f0f0f0';
    echo "<div style='margin:8px 0; text-align:$align;'>
            <div style='display:inline-block; max-width:80%; background:$bg; padding:8px 12px; border-radius:12px;'>
                <strong>{$m['username']}</strong><br>
                " . nl2br(htmlspecialchars($m['message'])) . "
                <div style='font-size:11px; color:#666; margin-top:4px;'>" . date('g:i A', strtotime($m['sent_at'])) . "</div>
            </div>
          </div>";
}
?>