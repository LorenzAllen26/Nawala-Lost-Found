<?php
session_start();
include 'db_connect.php';

// === SECURITY ===
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$role = $_SESSION['role'];

// Define authorized roles for viewing ALL reports and actions
$authorized_roles = ['driver', 'conductor', 'fleet_manager', 'fleet_staff'];

// Only allow authorized roles to view all reports
if (!in_array($role, $authorized_roles) && $role !== 'admin') {
    echo "<h2>Access Denied</h2><p>Only Driver, Conductor, Fleet Manager, and Fleet Staff can view this page.</p>";
    exit;
}

// === SEARCH & FILTER ===
$search = trim($_GET['search'] ?? '');
$category_filter = $_GET['category'] ?? '';
$type_filter = $_GET['type'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "
    SELECT i.*, u.username, c.username AS claimed_by_name
    FROM items i 
    LEFT JOIN users u ON i.user_id = u.id 
    LEFT JOIN users c ON i.claimed_by = c.id 
    WHERE 1=1
";
$params = [];

if ($search) {
    $sql .= " AND (i.description LIKE ? OR i.route LIKE ? OR i.location LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($category_filter) { $sql .= " AND i.category = ?"; $params[] = $category_filter; }
if ($type_filter) { $sql .= " AND i.type = ?"; $params[] = $type_filter; }
if ($status_filter) { $sql .= " AND i.status = ?"; $params[] = $status_filter; }

$sql .= " ORDER BY i.report_time DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>All Reports - Nawala</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .photo-thumb { width: 80px; height: 80px; object-fit: cover; border-radius: 8px; cursor: pointer; }
        .photo-thumb:hover { opacity: 0.8; }
        .status-reported { color: orange; }
        .status-claimed { color: green; }
        .claim-btn { background: #e67e22; color: white; padding: 6px 10px; font-size: 14px; border: none; border-radius: 4px; cursor: pointer; }
        .claim-btn:hover { background: #d35400; }
        .edit-btn { background: #f39c12; color: white; padding: 5px 8px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; margin: 2px; }
        .edit-btn:hover { background: #e67e22; }
        .delete-btn { background: #c0392b; color: white; padding: 5px 8px; font-size: 12px; border: none; border-radius: 4px; cursor: pointer; margin: 2px; }
        .delete-btn:hover { background: #e74c3c; }
        .filter-bar { background: #f8f9fa; padding: 15px; border-radius: 8px; margin-bottom: 20px; display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
        .filter-bar input, .filter-bar select { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .filter-bar button { background: #3498db; color: white; border: none; padding: 8px 15px; border-radius: 4px; cursor: pointer; }
        .pdf-btn { background: #e74c3c; color: white; padding: 8px 15px; border-radius: 4px; text-decoration: none; font-weight: bold; }
        .pdf-btn:hover { background: #c0392b; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); justify-content: center; align-items: center; }
        .modal img { max-width: 90%; max-height: 90%; border-radius: 8px; }
        .close { position: absolute; top: 20px; right: 30px; color: white; font-size: 30px; cursor: pointer; }
    </style>
</head>
<body>
<div class="container">
    <h1>All Lost & Found Reports</h1>
    <p><a href="dashboard.php">Back to Dashboard</a> | <a href="logout.php">Logout</a></p>

    <!-- SEARCH & FILTER + PDF BUTTON -->
    <div class="filter-bar">
        <form method="GET" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin:0;">
            <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
            <select name="category">
                <option value="">All Categories</option>
                <option value="wallet" <?php echo $category_filter === 'wallet' ? 'selected' : ''; ?>>Wallet</option>
                <option value="gadget" <?php echo $category_filter === 'gadget' ? 'selected' : ''; ?>>Gadget</option>
                <option value="bag" <?php echo $category_filter === 'bag' ? 'selected' : ''; ?>>Bag</option>
                <option value="document" <?php echo $category_filter === 'document' ? 'selected' : ''; ?>>Document</option>
                <option value="clothing" <?php echo $category_filter === 'clothing' ? 'selected' : ''; ?>>Clothing</option>
                <option value="other" <?php echo $category_filter === 'other' ? 'selected' : ''; ?>>Other</option>
            </select>
            <select name="type">
                <option value="">All Types</option>
                <option value="lost" <?php echo $type_filter === 'lost' ? 'selected' : ''; ?>>Lost</option>
                <option value="found" <?php echo $type_filter === 'found' ? 'selected' : ''; ?>>Found</option>
            </select>
            <select name="status">
                <option value="">All Status</option>
                <option value="reported" <?php echo $status_filter === 'reported' ? 'selected' : ''; ?>>Reported</option>
                <option value="claimed" <?php echo $status_filter === 'claimed' ? 'selected' : ''; ?>>Claimed</option>
            </select>
            <button type="submit">Filter</button>
            <a href="view_reports.php" style="color:#3498db; text-decoration:none;">Clear</a>
        </form>

        <!-- DOWNLOAD PDF BUTTON -->
        <a href="generate_report.php?<?php echo http_build_query($_GET); ?>"
           target="_blank"
           class="pdf-btn">
           Download PDF
        </a>
    </div>

    <?php if (empty($items)): ?>
        <p>No reports match your filter.</p>
    <?php else: ?>
        <table>
            <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Category</th>
                <th>Description</th>
                <th>Photo</th>
                <th>Route</th>
                <th>Location</th>
                <th>Time</th>
                <th>Reporter</th>
                <th>Status</th>
                <th>Claimed By</th>
                <th>Action</th>
            </tr>
            <?php foreach ($items as $item): ?>
            <tr>
                <td><?php echo $item['id']; ?></td>
                <td><strong><?php echo ucfirst($item['type']); ?></strong></td>
                <td><?php echo ucfirst($item['category']); ?></td>
                <td><?php echo htmlspecialchars($item['description']); ?></td>

                <!-- PHOTO: Click to enlarge -->
                <td>
                    <?php if ($item['photo'] && file_exists($item['photo'])): ?>
                        <img src="<?php echo htmlspecialchars($item['photo']); ?>" 
                             class="photo-thumb" 
                             onclick="openModal('<?php echo htmlspecialchars($item['photo']); ?>')" 
                             alt="Click to view">
                    <?php else: ?>
                        <small>No photo</small>
                    <?php endif; ?>
                </td>

                <td><?php echo $item['route'] ?: '-'; ?></td>
                <td><?php echo $item['location'] ?: '-'; ?></td>
                <td><?php echo date('M j, Y g:i A', strtotime($item['report_time'])); ?></td>
                <td><?php echo $item['username']; ?></td>
                <td class="status-<?php echo $item['status']; ?>">
                    <?php echo ucfirst($item['status']); ?>
                </td>
                <td><?php echo $item['claimed_by_name'] ? htmlspecialchars($item['claimed_by_name']) : '-'; ?></td>

                <!-- ACTION: Only for authorized roles -->
                <td>
                    <!-- PASSENGER: Only Claim Button -->
                    <?php if ($role === 'passenger' && $item['type'] === 'found' && $item['status'] !== 'claimed'): ?>
                        <form action="claim_item.php" method="POST" style="display:inline;">
                            <input type="hidden" name="found_item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="claim-btn">Claim</button>
                        </form>
                    <?php endif; ?>

                    <!-- AUTHORIZED ROLES: Edit + Delete -->
                    <?php if (in_array($role, $authorized_roles) || $role === 'admin'): ?>
                        <a href="edit_item_status.php?id=<?php echo $item['id']; ?>">
                            <button class="edit-btn">Edit</button>
                        </a>
                        <form action="delete_item.php" method="POST" style="display:inline;" 
                              onsubmit="return confirm('Delete this item permanently?');">
                            <input type="hidden" name="item_id" value="<?php echo $item['id']; ?>">
                            <button type="submit" class="delete-btn">Delete</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>

<!-- FULL PHOTO MODAL -->
<div id="photoModal" class="modal" onclick="closeModal()">
    <span class="close" onclick="closeModal()">×</span>
    <img id="modalImage" src="" alt="Full size">
</div>

<script>
function openModal(src) {
    document.getElementById('photoModal').style.display = 'flex';
    document.getElementById('modalImage').src = src;
}
function closeModal() {
    document.getElementById('photoModal').style.display = 'none';
}
</script>
</body>
</html>