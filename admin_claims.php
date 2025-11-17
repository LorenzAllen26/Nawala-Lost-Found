<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];

// === CHECK ADMIN ===
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_role = $stmt->fetchColumn();

if ($user_role !== 'admin') {
    header('Location: all_reports.php'); exit;
}

// === HANDLE APPROVE ===
if (($_POST['action'] ?? '') === 'approve' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    
    $stmt = $pdo->prepare("UPDATE items SET status = 'claimed' WHERE id = ? AND claimed_by IS NOT NULL AND status = 'pending'");
    $stmt->execute([$item_id]);
    
    if ($stmt->rowCount() > 0) {
        $success = "Claim APPROVED! Status updated to CLAIMED.";
    } else {
        $error = "Failed to approve. Item may already be processed or not pending.";
    }
}

// === HANDLE REJECT ===
if (($_POST['action'] ?? '') === 'reject' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    
    $stmt = $pdo->prepare("UPDATE items SET claimed_by = NULL, claimed_at = NULL, status = 'pending' WHERE id = ? AND status = 'pending'");
    $stmt->execute([$item_id]);
    
    if ($stmt->rowCount() > 0) {
        $success = "Claim REJECTED. Item is now Unclaimed.";
    } else {
        $error = "Failed to reject. Item may not be pending.";
    }
}

// === FETCH PENDING CLAIMS ===
$stmt = $pdo->prepare("
    SELECT i.*, u.username AS reporter, c.username AS claimer
    FROM items i
    LEFT JOIN users u ON i.user_id = u.id
    LEFT JOIN users c ON i.claimed_by = c.id
    WHERE i.status = 'pending' AND i.claimed_by IS NOT NULL
    ORDER BY i.claimed_at DESC
");
$stmt->execute();
$pending_claims = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin - Manage Claims</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087; --success: #27ae60; --danger: #e74c3c; --warning: #f39c12;
            --bg: #f0f4f8; --card-bg: #fff; --text: #2c3e50; --border: #e2e8f0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; background: var(--card-bg); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: var(--primary); color: white; padding: 20px; text-align: center; }
        .header h1 { font-size: 22px; font-weight: 700; }
        .alert { padding: 12px 16px; margin: 16px 20px; border-radius: 8px; font-weight: 500; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #f1f3f5; padding: 14px; text-align: left; font-weight: 600; font-size: 14px; border-bottom: 2px solid var(--border); }
        td { padding: 14px; border-bottom: 1px solid var(--border); font-size: 14px; }
        .photo { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }
        .btn-small { padding: 6px 12px; font-size: 12px; border-radius: 8px; cursor: pointer; margin-right: 6px; font-weight: 600; }
        .btn-approve { background: var(--success); color: white; }
        .btn-reject { background: var(--danger); color: white; }
        .back { display: inline-block; margin: 20px; color: var(--primary); text-decoration: none; font-weight: 500; }
        .no-results { text-align: center; padding: 60px 20px; color: #888; }
    </style>
</head>
<body>
<div class="container">
    <div class="header">
        <h1>Manage Claims</h1>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($pending_claims): ?>
    <table>
        <thead>
            <tr>
                <th>Photo</th>
                <th>ID</th>
                <th>Type</th>
                <th>Category</th>
                <th>Description</th>
                <th>Reporter</th>
                <th>Claimer</th>
                <th>Claimed On</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($pending_claims as $item): ?>
            <tr>
                <td>
                    <?php if ($item['photo'] && file_exists($item['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($item['photo']); ?>" class="photo" alt="Item">
                    <?php else: ?>
                        <div style="width:50px;height:50px;background:#eee;border-radius:8px;display:flex;align-items:center;justify-content:center;color:#aaa;font-size:12px;">No</div>
                    <?php endif; ?>
                </td>
                <td>#<?php echo $item['id']; ?></td>
                <td><strong><?php echo ucfirst($item['type']); ?></strong></td>
                <td><?php echo ucfirst($item['category']); ?></td>
                <td><?php echo htmlspecialchars(substr($item['description'], 0, 40)) . '...'; ?></td>
                <td><?php echo htmlspecialchars($item['reporter']); ?></td>
                <td><?php echo htmlspecialchars($item['claimer']); ?></td>
                <td><?php echo date('M j, Y g:i A', strtotime($item['claimed_at'])); ?></td>
                <td>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Approve this claim?');">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <input type="hidden" name="action" value="approve">
                        <button type="submit" class="btn-small btn-approve">Approve</button>
                    </form>
                    <form method="POST" style="display:inline;" onsubmit="return confirm('Reject this claim?');">
                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                        <input type="hidden" name="action" value="reject">
                        <button type="submit" class="btn-small btn-reject">Reject</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <?php else: ?>
        <div class="no-results">
            <i class="fas fa-check-circle" style="font-size:48px; color:#ccc; margin-bottom:16px;"></i>
            <p>No pending claims.</p>
        </div>
    <?php endif; ?>

    <a href="all_reports.php" class="back">Back to Reports</a>
</div>
</body>
</html> 