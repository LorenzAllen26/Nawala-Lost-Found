<?php
session_start();
include 'db_connect.php';

// === SECURITY: Only admin, driver, conductor ===
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['admin', 'driver', 'conductor'])) {
    header('Location: index.php');
    exit;
}

$role = $_SESSION['role'];

// === HANDLE APPROVE / REJECT ===
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'], $_POST['claim_id'])) {
    $claim_id = (int)$_POST['claim_id'];
    $action   = $_POST['action']; // 'approve' or 'reject'
    $note     = trim($_POST['admin_note'] ?? '');

    try {
        if ($action === 'approve') {
            // 1. Get claim
            $c = $pdo->prepare("SELECT * FROM claims WHERE id = ? AND status = 'pending'");
            $c->execute([$claim_id]);
            $claim = $c->fetch();

            if ($claim) {
                // 2. Mark items as claimed
                $upd = $pdo->prepare("
                    UPDATE items 
                    SET status = 'claimed', claimed_by = ?, claimed_at = NOW() 
                    WHERE id IN (?, ?)
                ");
                $upd->execute([$claim['passenger_id'], $claim['lost_item_id'], $claim['found_item_id']]);

                // 3. Approve claim
                $upc = $pdo->prepare("UPDATE claims SET status = 'approved', admin_note = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
                $upc->execute([$note, $_SESSION['user_id'], $claim_id]);
            }
        } else {
            // Reject
            $upc = $pdo->prepare("UPDATE claims SET status = 'rejected', admin_note = ?, approved_by = ?, approved_at = NOW() WHERE id = ?");
            $upc->execute([$note, $_SESSION['user_id'], $claim_id]);
        }

        $msg = $action === 'approve' ? 'Claim approved!' : 'Claim rejected.';
    } catch (Exception $e) {
        $msg = "Error: " . $e->getMessage();
    }

    header('Location: manage_claims.php?msg=' . urlencode($msg));
    exit;
}

// === FETCH ALL CLAIMS ===
$stmt = $pdo->prepare("
    SELECT 
        c.*, 
        l.description AS lost_desc, l.category AS lost_cat, l.image AS lost_img,
        f.description AS found_desc, f.category AS found_cat, f.image AS found_img,
        u.username AS passenger_name, u.profile_pic
    FROM claims c
    JOIN items l ON c.lost_item_id = l.id
    JOIN items f ON c.found_item_id = f.id
    JOIN users u ON c.passenger_id = u.id
    ORDER BY c.requested_at DESC
");
$stmt->execute();
$claims = $stmt->fetchAll();

$msg = $_GET['msg'] ?? '';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Manage Claims - Batrasco Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087;
            --primary-light: #005EB8;
            --success: #27ae60;
            --danger: #e74c3c;
            --warning: #f39c12;
            --light: #f8f9fc;
            --gray: #ddd;
            --dark: #2c3e50;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: var(--light);
            min-height: 100vh;
            color: var(--dark);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            flex-wrap: wrap;
            gap: 15px;
        }
        .header h1 {
            color: var(--primary);
            font-size: 26px;
            font-weight: 700;
        }
        .nav-links a {
            color: var(--primary);
            text-decoration: none;
            font-weight: 500;
            margin-left: 20px;
            transition: 0.3s;
        }
        .nav-links a:hover {
            color: var(--primary-light);
            text-decoration: underline;
        }

        .msg {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-weight: 600;
            font-size: 15px;
            text-align: center;
        }
        .msg.success { background: #d5f5e3; color: var(--success); border: 1px solid var(--success); }
        .msg.error   { background: #fadbd8; color: var(--danger); border: 1px solid var(--danger); }

        .claims-grid {
            display: grid;
            gap: 25px;
            grid-template-columns: repeat(auto-fill, minmax(600px, 1fr));
        }
        .claim-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        .claim-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }
        .claim-header {
            background: var(--primary);
            color: white;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .claim-id { font-weight: 700; font-size: 18px; }
        .status {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: 600;
        }
        .status-pending   { background: #fdf5e6; color: var(--warning); }
        .status-approved  { background: #d5f5e3; color: var(--success); }
        .status-rejected  { background: #fadbd8; color: var(--danger); }

        .claim-body {
            padding: 20px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        .item {
            background: #f9f9f9;
            border-radius: 14px;
            padding: 16px;
            border: 1px solid #eee;
        }
        .item img {
            width: 100%;
            height: 130px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 12px;
            background: #eee;
        }
        .item h4 {
            color: var(--primary);
            margin-bottom: 6px;
            font-size: 15px;
            font-weight: 600;
        }
        .item p {
            font-size: 14px;
            color: #555;
            margin-bottom: 6px;
            line-height: 1.5;
        }
        .item small {
            color: #888;
            font-size: 12px;
        }

        .passenger {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            padding: 12px;
            background: #eef5ff;
            border-radius: 12px;
        }
        .passenger img {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 3px solid var(--primary);
            object-fit: cover;
        }
        .passenger div strong {
            color: var(--primary);
            display: block;
            font-size: 15px;
        }
        .passenger div small {
            color: #666;
            font-size: 13px;
        }

        .claim-footer {
            padding: 16px 20px;
            background: #f0f4ff;
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-top: 1px solid #e0e7ff;
            flex-wrap: wrap;
            gap: 12px;
        }
        .requested {
            font-size: 14px;
            color: #666;
        }
        .action-form {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }
        .action-form textarea {
            width: 180px;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 13px;
            resize: none;
        }
        .btn {
            padding: 10px 18px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            transition: 0.3s;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-approve {
            background: var(--success);
            color: white;
        }
        .btn-approve:hover {
            background: #219653;
            transform: translateY(-2px);
        }
        .btn-reject {
            background: var(--danger);
            color: white;
        }
        .btn-reject:hover {
            background: #c0392b;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #777;
        }
        .empty-state i {
            font-size: 48px;
            color: #ccc;
            margin-bottom: 16px;
        }

        @media (max-width: 768px) {
            .claims-grid { grid-template-columns: 1fr; }
            .claim-body { grid-template-columns: 1fr; }
            .claim-footer { flex-direction: column; text-align: center; }
            .action-form { justify-content: center; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- HEADER -->
    <div class="header">
        <h1>Manage Claims</h1>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <?php if ($msg): ?>
        <div class="msg <?php echo strpos($msg, 'Error') === false ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($msg); ?>
        </div>
    <?php endif; ?>

    <?php if (empty($claims)): ?>
        <!-- EMPTY STATE -->
        <div class="empty-state">
            <i class="fas fa-clipboard-check"></i>
            <h3>No Claims to Review</h3>
            <p>All claims are processed or none submitted yet.</p>
        </div>
    <?php else: ?>
        <!-- CLAIMS GRID -->
        <div class="claims-grid">
            <?php foreach ($claims as $c): ?>
                <div class="claim-card">
                    <!-- HEADER: ID + Status -->
                    <div class="claim-header">
                        <span class="claim-id">Claim #<?php echo $c['id']; ?></span>
                        <span class="status status-<?php echo $c['status']; ?>">
                            <?php echo ucfirst($c['status']); ?>
                        </span>
                    </div>

                    <!-- BODY: Passenger + Items -->
                    <div class="claim-body">
                        <!-- PASSENGER -->
                        <div class="passenger">
                            <img src="<?php echo htmlspecialchars($c['profile_pic'] ?? 'uploads/profiles/default.jpg'); ?>" alt="Passenger">
                            <div>
                                <strong><?php echo htmlspecialchars($c['passenger_name']); ?></strong>
                                <small>Claimed on <?php echo date('M j, Y', strtotime($c['requested_at'])); ?></small>
                            </div>
                        </div>

                        <!-- LOST ITEM -->
                        <div class="item">
                            <img src="<?php echo htmlspecialchars($c['lost_img'] ?? 'uploads/items/default.jpg'); ?>" alt="Lost">
                            <h4>Lost Item</h4>
                            <p><?php echo htmlspecialchars($c['lost_desc']); ?></p>
                            <p><strong>Category:</strong> <?php echo ucfirst($c['lost_cat']); ?></p>
                        </div>

                        <!-- FOUND ITEM -->
                        <div class="item">
                            <img src="<?php echo htmlspecialchars($c['found_img'] ?? 'uploads/items/default.jpg'); ?>" alt="Found">
                            <h4>Found Item</h4>
                            <p><?php echo htmlspecialchars($c['found_desc']); ?></p>
                            <p><strong>Category:</strong> <?php echo ucfirst($c['found_cat']); ?></p>
                        </div>
                    </div>

                    <!-- FOOTER: Actions -->
                    <div class="claim-footer">
                        <div class="requested">
                            Requested: <?php echo date('M j, Y g:i A', strtotime($c['requested_at'])); ?>
                        </div>

                        <?php if ($c['status'] === 'pending'): ?>
                            <form method="POST" class="action-form">
                                <input type="hidden" name="claim_id" value="<?php echo $c['id']; ?>">
                                <textarea name="admin_note" placeholder="Note (optional)" rows="1"></textarea>
                                <button type="submit" name="action" value="approve" class="btn btn-approve">
                                    Approve
                                </button>
                                <button type="submit" name="action" value="reject" class="btn btn-reject">
                                    Reject
                                </button>
                            </form>
                        <?php else: ?>
                            <em>Processed</em>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

</body>
</html>