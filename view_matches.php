<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['driver', 'conductor', 'admin'])) {
    header('Location: index.php'); 
    exit;
}

// === AUTO-FIX: Add missing columns if not exist ===
$fixes = [
    "ALTER TABLE items ADD COLUMN IF NOT EXISTS image VARCHAR(255) DEFAULT 'uploads/items/default.jpg'",
    "ALTER TABLE items ADD COLUMN IF NOT EXISTS reported_at DATETIME DEFAULT CURRENT_TIMESTAMP"
];

foreach ($fixes as $sql) {
    try {
        $pdo->query("EXPLAIN items"); // Test table access
        $pdo->exec($sql);
    } catch (Exception $e) {
        // Ignore if already exists
    }
}

// === BUILD SAFE SQL ===
$image_select = ", lost.image AS lost_img, found.image AS found_img";
$date_select  = ", lost.reported_at AS lost_date, found.reported_at AS found_date";

try {
    $test = $pdo->query("SELECT image, reported_at FROM items LIMIT 1");
} catch (Exception $e) {
    $image_select = ", 'uploads/items/default.jpg' AS lost_img, 'uploads/items/default.jpg' AS found_img";
    $date_select  = ", NOW() AS lost_date, NOW() AS found_date";
}

$stmt = $pdo->query("
    SELECT m.*, 
           lost.description AS lost_desc,
           lost.category AS lost_cat,
           found.description AS found_desc,
           found.category AS found_cat
           $image_select
           $date_select
    FROM matches m
    JOIN items lost ON m.lost_item_id = lost.id
    JOIN items found ON m.found_item_id = found.id
    WHERE m.status = 'suggested'
    ORDER BY m.match_score DESC
");
$matches = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Suggested Matches - Batrasco Nawala</title>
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
            max-width: 1100px;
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

        .matches-grid {
            display: grid;
            gap: 25px;
            grid-template-columns: repeat(auto-fill, minmax(500px, 1fr));
        }
        .match-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            transition: transform 0.3s ease;
        }
        .match-card:hover {
            transform: translateY(-6px);
            box-shadow: 0 12px 30px rgba(0,0,0,0.12);
        }
        .match-header {
            background: var(--primary);
            color: white;
            padding: 16px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .match-score {
            font-weight: 700;
            font-size: 18px;
        }
        .score-high { color: #d5f5e3; }
        .score-medium { color: #fdf5e6; }
        .score-low { color: #fadbd8; }

        .match-body {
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
            height: 140px;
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
            margin-bottom: 8px;
            line-height: 1.5;
        }
        .item small {
            color: #888;
            font-size: 12px;
        }

        .match-footer {
            padding: 16px 20px;
            background: #f0f4ff;
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            border-top: 1px solid #e0e7ff;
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
        .btn-verify {
            background: var(--success);
            color: white;
        }
        .btn-verify:hover {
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
            .matches-grid { grid-template-columns: 1fr; }
            .match-body { grid-template-columns: 1fr; }
            .header { flex-direction: column; text-align: center; }
            .nav-links { margin-top: 10px; }
        }
    </style>
</head>
<body>

<div class="container">

    <!-- HEADER -->
    <div class="header">
        <h1>Suggested Matches</h1>
        <div class="nav-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="logout.php">Logout</a>
        </div>
    </div>

    <?php if (empty($matches)): ?>
        <!-- EMPTY STATE -->
        <div class="empty-state">
            <i class="fas fa-search"></i>
            <h3>No Suggested Matches Yet</h3>
            <p>The AI is analyzing lost & found items. Check back soon!</p>
        </div>
    <?php else: ?>
        <!-- MATCHES GRID -->
        <div class="matches-grid">
            <?php foreach ($matches as $m): 
                $scoreClass = $m['match_score'] > 80 ? 'score-high' : 
                             ($m['match_score'] > 50 ? 'score-medium' : 'score-low');
            ?>
                <div class="match-card">
                    <!-- HEADER: Score -->
                    <div class="match-header">
                        <span>Match Confidence</span>
                        <span class="match-score <?php echo $scoreClass; ?>">
                            <?php echo $m['match_score']; ?>%
                        </span>
                    </div>

                    <!-- BODY: Lost vs Found -->
                    <div class="match-body">
                        <!-- LOST ITEM -->
                        <div class="item">
                            <img src="<?php echo htmlspecialchars($m['lost_img'] ?? 'uploads/items/default.jpg'); ?>" 
                                 alt="Lost Item">
                            <h4>Lost Item</h4>
                            <p><?php echo htmlspecialchars($m['lost_desc']); ?></p>
                            <p><strong>Category:</strong> <?php echo ucfirst($m['lost_cat']); ?></p>
                            <small>Reported: <?php echo date('M j, Y', strtotime($m['lost_date'] ?? 'now')); ?></small>
                        </div>

                        <!-- FOUND ITEM -->
                        <div class="item">
                            <img src="<?php echo htmlspecialchars($m['found_img'] ?? 'uploads/items/default.jpg'); ?>" 
                                 alt="Found Item">
                            <h4>Found Item</h4>
                            <p><?php echo htmlspecialchars($m['found_desc']); ?></p>
                            <p><strong>Category:</strong> <?php echo ucfirst($m['found_cat']); ?></p>
                            <small>Reported: <?php echo date('M j, Y', strtotime($m['found_date'] ?? 'now')); ?></small>
                        </div>
                    </div>

                    <!-- FOOTER: Actions -->
                    <div class="match-footer">
                        <a href="verify_match.php?id=<?php echo $m['id']; ?>&action=verify" class="btn btn-verify">
                            Verify Match
                        </a>
                        <a href="verify_match.php?id=<?php echo $m['id']; ?>&action=reject" class="btn btn-reject">
                            Reject
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>

</body>
</html>