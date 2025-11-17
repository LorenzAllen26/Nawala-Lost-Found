<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];

// === GET USER ROLE & PROFILE (SAFE) ===
$stmt = $pdo->prepare("SELECT role, username FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

$user_role = $user['role'] ?? 'user';
$current_username = $user['username'] ?? 'User';

$current_contact = $current_address = '';
try {
    $has_contact = $pdo->query("SHOW COLUMNS FROM users LIKE 'contact'")->rowCount();
    $has_address = $pdo->query("SHOW COLUMNS FROM users LIKE 'address'")->rowCount();

    if ($has_contact || $has_address) {
        $sql = "SELECT ";
        if ($has_contact) $sql .= "contact, ";
        if ($has_address) $sql .= "address, ";
        $sql = rtrim($sql, ', ') . " FROM users WHERE id = ?";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$user_id]);
        $extra = $stmt->fetch();

        $current_contact = $extra['contact'] ?? '';
        $current_address = $extra['address'] ?? '';
    }
} catch (Exception $e) {}

// === HANDLE CLAIM REQUEST ===
if (($_POST['action'] ?? '') === 'claim' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $pdo->prepare("UPDATE items SET claimed_by = ?, claimed_at = NOW() WHERE id = ? AND status = 'pending' AND claimed_by IS NULL");
    $stmt->execute([$user_id, $item_id]);
    if ($stmt->rowCount() > 0) {
        $success = "Claim request sent! Waiting for admin approval.";
    } else {
        $error = "Item already claimed or not available.";
    }
}

// === MARK AS RETURNED + EMAIL + UPDATE STATUS ===
if (($_POST['action'] ?? '') === 'returned' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $pdo->prepare("SELECT i.*, c.email AS claimer_email, c.username AS claimer_name
                           FROM items i
                           LEFT JOIN users c ON i.claimed_by = c.id
                           WHERE i.id = ? AND i.user_id = ? AND i.status = 'claimed'");
    $stmt->execute([$item_id, $user_id]);
    $item = $stmt->fetch();

    if ($item && $item['claimer_email']) {
        try {
            $update = $pdo->prepare("UPDATE items SET returned = 1, status = 'returned' WHERE id = ?");
            $update->execute([$item_id]);

            $subject = "Your claimed item has been RETURNED!";
            $body = "Hi {$item['claimer_name']},\n\n" .
                    "Great news! The reporter has marked your item as RETURNED.\n\n" .
                    "Item: " . ucfirst($item['category']) . "\n" .
                    "Description: {$item['description']}\n" .
                    "Route: " . ($item['route'] ?: 'Not specified') . "\n\n" .
                    "Thank you for using Nawala!\n" .
                    "— The Nawala Team";

            $headers = "From: no-reply@nawala.com\r\nContent-Type: text/plain; charset=UTF-8";
            mail($item['claimer_email'], $subject, $body, $headers);

            $success = "Item marked as returned! Status updated to RETURNED.";
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = "Could not mark as returned. Item not found or not claimed.";
    }
}

// === ADMIN: APPROVE CLAIM ===
if ($user_role === 'admin' && ($_POST['action'] ?? '') === 'approve_claim' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $pdo->prepare("UPDATE items SET status = 'claimed' WHERE id = ? AND claimed_by IS NOT NULL AND status = 'pending'");
    $stmt->execute([$item_id]);
    if ($stmt->rowCount() > 0) {
        $success = "Claim approved! Status updated to CLAIMED.";
    } else {
        $error = "Could not approve. Item not pending or not claimed.";
    }
}

// === ADMIN: REJECT CLAIM (NEW!) ===
if ($user_role === 'admin' && ($_POST['action'] ?? '') === 'reject_claim' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $pdo->prepare("UPDATE items SET claimed_by = NULL, claimed_at = NULL WHERE id = ? AND status = 'pending' AND claimed_by IS NOT NULL");
    $stmt->execute([$item_id]);
    if ($stmt->rowCount() > 0) {
        $success = "Claim rejected! Item is now unclaimed.";
    } else {
        $error = "Could not reject. Item not in pending state.";
    }
}

// === ADMIN: MARK AS RETURNED ===
if ($user_role === 'admin' && ($_POST['action'] ?? '') === 'mark_returned' && isset($_POST['item_id'])) {
    $item_id = (int)$_POST['item_id'];
    $stmt = $pdo->prepare("SELECT i.*, c.email AS claimer_email, c.username AS claimer_name
                           FROM items i
                           LEFT JOIN users c ON i.claimed_by = c.id
                           WHERE i.id = ? AND i.status = 'claimed'");
    $stmt->execute([$item_id]);
    $item = $stmt->fetch();

    if ($item && $item['claimer_email']) {
        $update = $pdo->prepare("UPDATE items SET returned = 1, status = 'returned' WHERE id = ?");
        $update->execute([$item_id]);

        $subject = "Your claimed item has been RETURNED!";
        $body = "Hi {$item['claimer_name']},\n\n" .
                "Great news! The item has been marked as RETURNED.\n\n" .
                "Item: " . ucfirst($item['category']) . "\n" .
                "Description: {$item['description']}\n" .
                "Route: " . ($item['route'] ?: 'Not specified') . "\n\n" .
                "Thank you for using Nawala!\n" .
                "— The Nawala Team";

        $headers = "From: no-reply@nawala.com\r\nContent-Type: text/plain; charset=UTF-8";
        mail($item['claimer_email'], $subject, $body, $headers);

        $success = "Item marked as returned by Admin!";
    } else {
        $error = "Could not mark as returned.";
    }
}

// === PROFILE UPDATE FEEDBACK ===
$update_success = $_GET['success'] ?? '';
$update_error = $_GET['error'] ?? '';

// === FILTERS ===
$search = $_GET['search'] ?? '';
$type = $_GET['type'] ?? '';
$category = $_GET['category'] ?? '';
$claimed_filter = $_GET['claimed_filter'] ?? '';
$sort = $_GET['sort'] ?? 'newest';

// === PAGINATION ===
$per_page = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// === BUILD QUERY ===
$has_returned = $pdo->query("SHOW COLUMNS FROM items LIKE 'returned'")->rowCount();
$returned_select = $has_returned ? ', i.returned' : ', 0 AS returned';

$sql = "SELECT i.*, i.user_id AS item_user_id $returned_select, 
               u.username AS reporter, c.username AS claimed_by_name, c.id AS claimed_by_id
        FROM items i
        LEFT JOIN users u ON i.user_id = u.id
        LEFT JOIN users c ON i.claimed_by = c.id
        WHERE 1=1";
$params = [];
$types = '';

if ($search) {
    $sql .= " AND (i.description LIKE ? OR i.route LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
    $types .= 'ss';
}
if ($type) { $sql .= " AND i.type = ?"; $params[] = $type; $types .= 's'; }
if ($category) { $sql .= " AND i.category = ?"; $params[] = $category; $types .= 's'; }
if ($claimed_filter === 'unclaimed') {
    $sql .= " AND i.claimed_by IS NULL";
} elseif ($claimed_filter === 'claimed') {
    $sql .= " AND i.claimed_by IS NOT NULL";
}

// Count total
$count_sql = str_replace("i.*, i.user_id AS item_user_id $returned_select, u.username AS reporter, c.username AS claimed_by_name, c.id AS claimed_by_id", 'COUNT(*)', $sql);
$count_stmt = $pdo->prepare($count_sql);
for ($i = 0; $i < count($params); $i++) {
    $count_stmt->bindValue($i + 1, $params[$i], $types[$i] === 'i' ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$count_stmt->execute();
$total_items = $count_stmt->fetchColumn();
$total_pages = ceil($total_items / $per_page);

// Sort
switch ($sort) {
    case 'oldest': $sort_sql = 'ORDER BY i.report_time ASC'; break;
    case 'type': $sort_sql = 'ORDER BY i.type DESC, i.report_time DESC'; break;
    case 'status': $sort_sql = 'ORDER BY FIELD(i.status, "returned", "claimed", "pending"), i.claimed_by DESC, i.report_time DESC'; break;
    default: $sort_sql = 'ORDER BY i.report_time DESC'; break;
}

$sql .= " $sort_sql LIMIT ? OFFSET ?";
$params[] = $per_page; $params[] = $offset;
$types .= 'ii';

$stmt = $pdo->prepare($sql);
for ($i = 0; $i < count($params); $i++) {
    $stmt->bindValue($i + 1, $params[$i], $types[$i] === 'i' ? PDO::PARAM_INT : PDO::PARAM_STR);
}
$stmt->execute();
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>All Reports - Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        :root {
            --primary: #003087; --success: #27ae60; --danger: #e74c3c; --warning: #f39c12;
            --gray: #f8f9fa; --dark: #2c3e50; --light: #ffffff; --bg: #f0f4f8; --card-bg: #ffffff;
            --text: #2c3e50; --border: #e2e8f0; --returned: #8e44ad;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: var(--text); min-height: 100vh; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: var(--card-bg); border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); overflow: hidden; }
        .header { background: var(--primary); color: white; padding: 24px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; }
        .header h1 { font-size: 24px; font-weight: 700; margin: 0; }
        .header-right { display: flex; align-items: center; gap: 12px; flex-wrap: wrap; }
        .admin-link { color: white; text-decoration: none; font-weight: 600; font-size: 14px; }
        .admin-link:hover { text-decoration: underline; }
        .icon-btn {
            background: none; border: none; color: white; font-size: 18px; cursor: pointer;
            padding: 8px; border-radius: 50%; transition: 0.2s;
        }
        .icon-btn:hover { background: rgba(255,255,255,0.2); }

        .filters { padding: 24px; background: var(--light); border-bottom: 1px solid var(--border); display: flex; flex-wrap: wrap; gap: 16px; align-items: center; }
        .search-box { flex: 1; min-width: 200px; position: relative; }
        .search-box input { width: 100%; padding: 12px 40px 12px 16px; border: 1px solid var(--border); border-radius: 12px; font-size: 15px; }
        .search-box i { position: absolute; right: 12px; top: 14px; color: #888; }
        select, .btn { padding: 12px 16px; border: 1px solid var(--border); border-radius: 12px; background: white; font-size: 14px; }
        .btn { background: var(--primary); color: white; cursor: pointer; font-weight: 600; }
        .btn:hover { background: #005eb8; }
        .btn-success { background: var(--success); }
        .btn-success:hover { background: #1e8449; }
        .btn-danger { background: var(--danger); }
        .btn-danger:hover { background: #c0392b; }
        .btn-returned { background: var(--returned); color: white; }
        .btn-returned:hover { background: #6f2c91; }
        .export-btn { background: var(--success); margin-left: auto; }
        .export-btn:hover { background: #1e8449; }

        table { width: 100%; border-collapse: collapse; }
        th { background: var(--gray); padding: 16px; text-align: left; font-weight: 600; font-size: 14px; color: var(--dark); border-bottom: 2px solid var(--border); }
        td { padding: 16px; border-bottom: 1px solid var(--border); font-size: 14px; }
        .photo { width: 50px; height: 50px; object-fit: cover; border-radius: 8px; }

        .status {
            padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600;
            text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px;
            min-width: 100px; justify-content: center;
        }
        .status i { font-size: 12px; }
        .status.unclaimed { background: #fffbcd; color: #856404; }
        .status.unclaimed i { color: #856404; }
        .status.pending-approval { background: #fff3cd; color: #d68910; }
        .status.pending-approval i { color: #d68910; }
        .status.claimed { background: #d4edda; color: #155724; }
        .status.claimed i { color: #155724; }
        .status.returned { background: #e1d5e7; color: #6f2c91; }
        .status.returned i { color: #8e44ad; }

        .pagination { padding: 20px; text-align: center; display: flex; justify-content: center; gap: 8px; flex-wrap: wrap; }
        .pagination a { padding: 10px 14px; border: 1px solid var(--border); border-radius: 8px; text-decoration: none; color: var(--text); font-size: 14px; }
        .pagination a.active, .pagination a:hover { background: var(--primary); color: white; border-color: var(--primary); }
        .no-results { text-align: center; padding: 60px 20px; color: #888; }
        .back { display: inline-block; margin: 20px; color: var(--primary); text-decoration: none; font-weight: 500; }
        .alert { padding: 12px 16px; margin: 16px 24px; border-radius: 8px; font-size: 14px; font-weight: 500; }
        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }

        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 1000; }
        .modal-content { background: var(--card-bg); padding: 24px; border-radius: 16px; width: 90%; max-width: 400px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); }
        .modal-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
        .modal-header h3 { margin: 0; font-size: 18px; color: var(--text); }
        .close { background: none; border: none; font-size: 20px; cursor: pointer; color: #888; }
        .modal-body p { margin: 0 0 16px; color: var(--text); }
        .modal-actions { display: flex; gap: 12px; justify-content: flex-end; }
        .btn-small { padding: 6px 10px; font-size: 11px; border-radius: 8px; margin: 0; }
        .btn-cancel { background: #ddd; color: #333; }

        .form-group { margin-bottom: 16px; }
        .form-group label { display: block; margin-bottom: 6px; font-weight: 600; font-size: 14px; }
        .form-group input, .form-group textarea {
            width: 100%; padding: 10px; border: 1px solid var(--border); border-radius: 8px;
            font-size: 14px; background: var(--light); color: var(--text);
        }
        .form-group textarea { height: 80px; resize: vertical; }

        /* DARK MODE */
        .dark-mode {
            --bg: #1a1a1a; --card-bg: #2d2d2d; --text: #e0e0e0; --border: #444;
            --light: #3a3a3a; --gray: #333; --primary: #4a90e2;
        }
        .dark-mode .container { background: var(--card-bg); color: var(--text); }
        .dark-mode .filters, .dark-mode th { background: var(--light); }
        .dark-mode .alert-success { background: #2d6a4f; color: #d4edda; border-color: #3a8a6f; }
        .dark-mode .alert-error { background: #a83232; color: #f8d7da; border-color: #c94e4e; }
        .dark-mode .status.unclaimed { background: #5d4a1f; color: #ffeb99; }
        .dark-mode .status.pending-approval { background: #5d4a1f; color: #ffe8a3; }
        .dark-mode .status.claimed { background: #2d6a4f; color: #a8e6cf; }
        .dark-mode .status.returned { background: #4a2d6a; color: #e6c3ff; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>All Reports</h1>
        <div class="header-right">
            <p style="margin:0;"><?php echo $total_items; ?> total items</p>
            <?php if ($user_role === 'admin'): ?>
                <a href="admin_users.php" class="admin-link">Manage Users</a>
            <?php endif; ?>
            <button class="icon-btn" onclick="openProfileModal()" title="Edit Profile">
                <i class="fas fa-user-circle"></i>
            </button>
            <button class="icon-btn" id="darkModeToggle" title="Toggle Dark Mode">
                <i class="fas fa-moon"></i>
            </button>
        </div>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    <?php if ($update_success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($update_success); ?></div>
    <?php endif; ?>
    <?php if ($update_error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($update_error); ?></div>
    <?php endif; ?>

    <div class="filters">
        <form method="GET" style="width:100%; display:flex; gap:16px; flex-wrap:wrap; align-items:center;">
            <div class="search-box">
                <input type="text" name="search" placeholder="Search description or route..." value="<?php echo htmlspecialchars($search); ?>">
                <i class="fas fa-search"></i>
            </div>
            <select name="type">
                <option value="">All Types</option>
                <option value="lost" <?php echo $type==='lost'?'selected':''; ?>>Lost</option>
                <option value="found" <?php echo $type==='found'?'selected':''; ?>>Found</option>
            </select>
            <select name="category">
                <option value="">All Categories</option>
                <option value="wallet" <?php echo $category==='wallet'?'selected':''; ?>>Wallet</option>
                <option value="phone" <?php echo $category==='phone'?'selected':''; ?>>Phone</option>
                <option value="bag" <?php echo $category==='bag'?'selected':''; ?>>Bag</option>
                <option value="keys" <?php echo $category==='keys'?'selected':''; ?>>Keys</option>
                <option value="other" <?php echo $category==='other'?'selected':''; ?>>Other</option>
            </select>
            <select name="claimed_filter">
                <option value="">All Items</option>
                <option value="unclaimed" <?php echo $claimed_filter==='unclaimed'?'selected':''; ?>>Unclaimed</option>
                <option value="claimed" <?php echo $claimed_filter==='claimed'?'selected':''; ?>>Claimed</option>
            </select>
            <select name="sort">
                <option value="newest" <?php echo $sort==='newest'?'selected':''; ?>>Newest First</option>
                <option value="oldest" <?php echo $sort==='oldest'?'selected':''; ?>>Oldest First</option>
                <option value="type" <?php echo $sort==='type'?'selected':''; ?>>By Type</option>
                <option value="status" <?php echo $sort==='status'?'selected':''; ?>>By Status</option>
            </select>
            <button type="submit" class="btn">Filter</button>
            <a href="generate_report.php?<?php echo http_build_query($_GET); ?>" class="btn export-btn">Export PDF</a>
        </form>
    </div>

    <?php if ($items): ?>
    <table>
        <thead>
            <tr>
                <th>Photo</th>
                <th>ID</th>
                <th>Type</th>
                <th>Category</th>
                <th>Description</th>
                <th>Route</th>
                <th>Reporter</th>
                <th>Status</th>
                <th>Claimed By</th>
                <th>Time</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): 
                $status = $item['status'] ?? 'pending';
                $claimed_by = !empty($item['claimed_by']);
                $returned = !empty($item['returned']);
                $is_reporter = $item['item_user_id'] == $user_id;
                $is_lost_item = $item['type'] === 'lost';
                $is_unclaimed = $status === 'pending' && !$claimed_by;
                $is_pending_approval = $status === 'pending' && $claimed_by;
                $is_claimed = $status === 'claimed';
                $is_returned = $returned;
                $is_my_request = $is_pending_approval && $item['claimed_by_id'] == $user_id;
            ?>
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
                <td><?php echo htmlspecialchars(substr($item['description'], 0, 50)) . (strlen($item['description']) > 50 ? '...' : ''); ?></td>
                <td><?php echo $item['route'] ?: '—'; ?></td>
                <td><?php echo htmlspecialchars($item['reporter']); ?></td>
                <td>
                    <?php
                    if ($is_returned) {
                        echo '<span class="status returned">Returned</span>';
                    } elseif ($is_claimed) {
                        echo '<span class="status claimed">Claimed</span>';
                    } elseif ($is_pending_approval) {
                        echo '<span class="status pending-approval">Pending Approval</span>';
                    } else {
                        echo '<span class="status unclaimed">Unclaimed</span>';
                    }
                    ?>
                </td>
                <td><?php echo $item['claimed_by_name'] ? htmlspecialchars($item['claimed_by_name']) : '—'; ?></td>
                <td>
                    <?php echo date('M j, Y', strtotime($item['report_time'])); ?><br>
                    <small style="color:#777;"><?php echo date('g:i A', strtotime($item['report_time'])); ?></small>
                    <?php if (!empty($item['claimed_at'])): ?>
                        <br><small style="color:#27ae60;">Claimed on: <?php echo date('M j, Y g:i A', strtotime($item['claimed_at'])); ?></small>
                    <?php endif; ?>
                </td>
                <td>
                    <?php if ($user_role === 'admin'): ?>
                        <div style="display:flex; flex-direction:column; gap:4px; font-size:11px;">
                            <?php if ($is_pending_approval): ?>
                                <div style="display:flex; gap:4px;">
                                    <form method="POST" style="margin:0;" onsubmit="return confirm('Approve this claim?');">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <input type="hidden" name="action" value="approve_claim">
                                        <button type="submit" class="btn btn-success btn-small" style="padding:4px 8px; font-size:10px;">
                                            Approve
                                        </button>
                                    </form>
                                    <form method="POST" style="margin:0;" onsubmit="return confirm('Reject this claim?');">
                                        <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                        <input type="hidden" name="action" value="reject_claim">
                                        <button type="submit" class="btn btn-danger btn-small" style="padding:4px 8px; font-size:10px;">
                                            Reject
                                        </button>
                                    </form>
                                </div>
                            <?php endif; ?>

                            <?php if ($is_claimed && !$is_returned): ?>
                                <form method="POST" style="margin:0;" onsubmit="return confirm('Mark as RETURNED?');">
                                    <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                    <input type="hidden" name="action" value="mark_returned">
                                    <button type="submit" class="btn btn-returned btn-small" style="padding:4px 8px;">
                                        Mark Returned
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($is_returned): ?>
                                <span style="color:#8e44ad; font-weight:600;">Returned</span>
                            <?php endif; ?>

                            <?php if (!$is_pending_approval && !$is_claimed && !$is_returned): ?>
                                <span style="color:#aaa;">—</span>
                            <?php endif; ?>
                        </div>

                    <?php else: ?>
                        <?php if ($is_lost_item && $is_unclaimed): ?>
                            <button 
                                class="btn btn-success btn-small" 
                                onclick="openClaimModal(<?php echo $item['id']; ?>, '<?php echo addslashes($item['category']); ?>', '<?php echo addslashes(substr($item['description'], 0, 30)); ?>')"
                                style="cursor:pointer; padding:6px 10px; font-size:11px;">
                                Request Claim
                            </button>
                        <?php elseif ($is_my_request): ?>
                            <small style="color:#d68910; font-weight:600;">Pending Approval</small>
                        <?php elseif ($is_pending_approval): ?>
                            <small style="color:#777;">Claim Requested</small>
                        <?php elseif ($is_reporter && $is_claimed && !$is_returned): ?>
                            <form method="POST" style="margin:0;" onsubmit="return confirm('Mark as returned? Email will be sent.');">
                                <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                                <input type="hidden" name="action" value="returned">
                                <button type="submit" class="btn btn-returned btn-small" style="padding:4px 8px;">
                                    Mark as Returned
                                </button>
                            </form>
                        <?php elseif ($is_returned): ?>
                            <span style="color:#8e44ad; font-weight:600;">Returned</span>
                        <?php else: ?>
                            <span style="color:#aaa;">—</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <div class="pagination">
        <?php
        $link = '?search=' . urlencode($search) . "&type=$type&category=$category&claimed_filter=$claimed_filter&sort=$sort&page=";
        for ($i = 1; $i <= $total_pages; $i++):
        ?>
            <a href="<?php echo $link . $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
        <?php endfor; ?>
    </div>
    <?php else: ?>
        <div class="no-results">
            <p>No reports found.</p>
        </div>
    <?php endif; ?>

    <a href="dashboard.php" class="back">Back to Dashboard</a>
</div>

<!-- CLAIM MODAL -->
<div class="modal" id="claimModal">
    <div class="modal-content">
        <div class="modal-header">
            <h3>Request to Claim</h3>
            <button class="close" onclick="closeClaimModal()">×</button>
        </div>
        <div class="modal-body">
            <p>Are you sure you want to claim this <strong><span id="itemCategory"></span></strong>?</p>
            <p><em>"<span id="itemDesc"></span>..."</em></p>
            <p><strong>This will send a request to admin for approval.</strong></p>
        </div>
        <div class="modal-actions">
            <form method="POST" style="display:inline;">
                <input type="hidden" name="item_id" id="claimItemId">
                <input type="hidden" name="action" value="claim">
                <button type="submit" class="btn btn-success btn-small">Yes, Request</button>
            </form>
            <button type="button" class="btn btn-cancel btn-small" onclick="closeClaimModal()">Cancel</button>
        </div>
    </div>
</div>

<!-- PROFILE MODAL -->
<div class="modal" id="profileModal">
    <div class="modal-content" style="text-align:center; max-width: 360px;">
        <div style="margin-bottom: 16px; position: relative; display: inline-block;">
            <img src="https://ui-avatars.com/api/?name=<?php echo urlencode($current_username); ?>&background=003087&color=fff&size=120&bold=true&rounded=true" 
                 alt="Profile" style="width:120px; height:120px; border-radius:50%; border:4px solid #fff; box-shadow:0 4px 12px rgba(0,0,0,0.2);">
            <button class="icon-btn" style="position:absolute; bottom:8px; right:8px; background:var(--primary); width:32px; height:32px; font-size:14px;" title="Change Photo">
                <i class="fas fa-camera"></i>
            </button>
        </div>

        <h2 style="margin:12px 0 8px; font-size:22px; font-weight:700; color:var(--text);">
            Hi, <?php echo strtoupper(htmlspecialchars($current_username)); ?>!
        </h2>

        <?php
        $email = '';
        try {
            $stmt = $pdo->prepare("SELECT email FROM users WHERE id = ?");
            $stmt->execute([$user_id]);
            $email = $stmt->fetchColumn() ?: 'your.email@example.com';
        } catch (Exception $e) {}
        ?>
        <p style="color:#888; font-size:14px; margin-bottom:16px;">
            <?php echo htmlspecialchars($email); ?><br>
            <small style="color:#aaa;">Managed by dsl.edu.ph</small>
        </p>

        <div style="border-top:1px solid var(--border); padding-top:16px;">
            <form method="POST" action="update_profile.php">
                <input type="hidden" name="user_id" value="<?php echo $user_id; ?>">

                <div class="form-group">
                    <label style="text-align:left; display:block; font-weight:600; font-size:14px; margin-bottom:6px;">Full Name</label>
                    <input type="text" name="name" value="<?php echo htmlspecialchars($current_username); ?>" required 
                           style="text-align:center; font-size:16px; padding:12px; border-radius:12px;">
                </div>

                <div class="form-group">
                    <label style="text-align:left; display:block; font-weight:600; font-size:14px; margin-bottom:6px;">Contact</label>
                    <input type="text" name="contact" value="<?php echo htmlspecialchars($current_contact); ?>" 
                           placeholder="e.g. 09123456789"
                           style="text-align:center; font-size:15px; padding:12px; border-radius:12px;">
                </div>

                <div class="form-group">
                    <label style="text-align:left; display:block; font-weight:600; font-size:14px; margin-bottom:6px;">Address</label>
                    <textarea name="address" placeholder="Your home or pickup address..." 
                              style="text-align:center; min-height:70px; padding:12px; border-radius:12px; font-size:15px;"><?php echo htmlspecialchars($current_address); ?></textarea>
                </div>

                <div class="form-group">
                    <label style="text-align:left; display:block; font-weight:600; font-size:14px; margin-bottom:6px;">Role</label>
                    <div style="background:#f1f3f5; color:var(--primary); font-weight:700; padding:12px; border-radius:12px; text-transform:uppercase; font-size:13px; letter-spacing:0.5px;">
                        <?php echo htmlspecialchars($user_role); ?>
                    </div>
                </div>

                <div class="modal-actions" style="margin-top:20px;">
                    <button type="submit" class="btn btn-success" style="flex:1; padding:12px; font-size:15px; border-radius:12px;">
                        Save Changes
                    </button>
                    <button type="button" class="btn btn-cancel" onclick="closeProfileModal()" style="flex:1; padding:12px; font-size:15px; border-radius:12px; background:#ddd; color:#333;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Dark Mode
const toggle = document.getElementById('darkModeToggle');
toggle.addEventListener('click', () => {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    toggle.innerHTML = isDark ? '<i class="fas fa-sun"></i>' : '<i class="fas fa-moon"></i>';
    localStorage.setItem('darkMode', isDark);
});
if (localStorage.getItem('darkMode') === 'true') {
    document.body.classList.add('dark-mode');
    toggle.innerHTML = '<i class="fas fa-sun"></i>';
}

// Modals
function openClaimModal(id, category, desc) {
    document.getElementById('claimItemId').value = id;
    document.getElementById('itemCategory').textContent = category;
    document.getElementById('itemDesc').textContent = desc;
    document.getElementById('claimModal').style.display = 'flex';
}
function closeClaimModal() { document.getElementById('claimModal').style.display = 'none'; }

function openProfileModal() { document.getElementById('profileModal').style.display = 'flex'; }
function closeProfileModal() { document.getElementById('profileModal').style.display = 'none'; }

window.onclick = function(e) {
    const claim = document.getElementById('claimModal');
    const profile = document.getElementById('profileModal');
    if (e.target === claim) closeClaimModal();
    if (e.target === profile) closeProfileModal();
}
</script>

</body>
</html>