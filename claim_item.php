<?php
session_start();
include 'db_connect.php';

// ==== SECURITY: Only passengers can claim ====
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'passenger') {
    header('Location: index.php');
    exit;
}

$passenger_id = $_SESSION['user_id'];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $found_item_id = (int)$_POST['found_item_id'];

    // ---- Find a LOST item of this passenger (any reported one) ----
    $stmt = $pdo->prepare("SELECT id FROM items WHERE user_id = ? AND type = 'lost' AND status = 'reported' LIMIT 1");
    $stmt->execute([$passenger_id]);
    $lost = $stmt->fetch();

    if (!$lost) {
        $msg = "You have no active LOST report to claim against.";
    } else {
        // ---- Prevent duplicate claims ----
        $check = $pdo->prepare("SELECT id FROM claims WHERE found_item_id = ? AND passenger_id = ?");
        $check->execute([$found_item_id, $passenger_id]);
        if ($check->rowCount() > 0) {
            $msg = "You have already claimed this item.";
        } else {
            // ---- Insert claim request ----
            $ins = $pdo->prepare("INSERT INTO claims (lost_item_id, found_item_id, passenger_id) VALUES (?,?,?)");
            $ins->execute([$lost['id'], $found_item_id, $passenger_id]);
            $msg = "Claim request sent! Admin will review it shortly.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Claim Item - Nawala</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .success { color: #27ae60; font-weight: bold; }
        .error   { color: #c0392b; font-weight: bold; }
        .btn-back {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #2980b9;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }
        .btn-back:hover { background: #1a6391; }
    </style>
</head>
<body>
<div class="container">
    <h1>Claim Request</h1>

    <?php if ($msg): ?>
        <p class="<?php echo strpos($msg, 'sent') !== false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($msg); ?>
        </p>
        <a href="my_reports.php" class="btn-back">Back to My Reports</a>
        <a href="view_reports.php" class="btn-back" style="margin-left:10px;">View All Reports</a>
    <?php else: ?>
        <!-- This shouldn't happen (POST only), but safe fallback -->
        <p>Something went wrong. <a href="view_reports.php">Try again</a></p>
    <?php endif; ?>
</div>
</body>
</html>