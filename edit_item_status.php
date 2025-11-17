<?php
session_start();
include 'db_connect.php';

// === SECURITY: Only admin, driver, conductor ===
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'driver', 'conductor'])) {
    header('Location: index.php');
    exit;
}

$msg = '';

// ---------- HANDLE UPDATE ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $new_status = $_POST['status']; // reported / claimed
    $claimed_by = $new_status === 'claimed' ? $_SESSION['user_id'] : null;

    $stmt = $pdo->prepare("
        UPDATE items 
        SET status = ?, 
            claimed_by = ?, 
            claimed_at = CASE WHEN ? = 'claimed' THEN NOW() ELSE NULL END
        WHERE id = ?
    ");
    $stmt->execute([$new_status, $claimed_by, $new_status, $item_id]);

    $msg = "Status updated to <strong>" . ucfirst($new_status) . "</strong>.";
}

// ---------- FETCH ITEM ----------
$item_id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT i.*, u.username 
    FROM items i 
    LEFT JOIN users u ON i.user_id = u.id 
    WHERE i.id = ?
");
$stmt->execute([$item_id]);
$item = $stmt->fetch();

if (!$item) {
    die("Item not found.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Item Status - Nawala</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .container { max-width: 600px; margin: 40px auto; padding: 20px; }
        .msg { padding: 12px; margin: 15px 0; border-radius: 6px; font-weight: bold; }
        .success { background: #d5f5e3; color: #27ae60; }
        .form-group { margin: 15px 0; }
        label { display: block; margin-bottom: 8px; font-weight: bold; }
        select, button { padding: 10px; font-size: 16px; }
        button { background: #2980b9; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #1a6391; }
        .back { margin-top: 20px; display: inline-block; }
    </style>
</head>
<body>
<div class="container">
    <h1>Edit Item Status</h1>
    <p><a href="view_reports.php" class="back">Back to All Reports</a></p>

    <?php if ($msg): ?>
        <div class="msg success"><?php echo $msg; ?></div>
    <?php endif; ?>

    <div class="form-group">
        <strong>ID:</strong> <?php echo $item['id']; ?>
    </div>
    <div class="form-group">
        <strong>Type:</strong> <?php echo ucfirst($item['type']); ?>
    </div>
    <div class="form-group">
        <strong>Description:</strong> <?php echo htmlspecialchars($item['description']); ?>
    </div>
    <div class="form-group">
        <strong>Current Status:</strong> 
        <span style="color: <?php echo $item['status'] === 'claimed' ? 'green' : 'orange'; ?>">
            <?php echo ucfirst($item['status']); ?>
        </span>
    </div>

    <form method="POST">
        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
        <div class="form-group">
            <label for="status">Change Status To:</label>
            <select name="status" id="status" required>
                <option value="reported" <?php echo $item['status'] === 'reported' ? 'selected' : ''; ?>>Reported (Unclaimed)</option>
                <option value="claimed" <?php echo $item['status'] === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
            </select>
        </div>
        <button type="submit">Update Status</button>
    </form>
</div>
</body>
</html>