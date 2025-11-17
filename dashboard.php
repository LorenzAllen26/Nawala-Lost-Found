<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php'); exit;
}

$user_id = $_SESSION['user_id'];
$role = $_SESSION['role'];

// === FETCH STATS ===
$stmt = $pdo->query("
    SELECT 
        SUM(CASE WHEN type = 'lost' AND status != 'claimed' THEN 1 ELSE 0 END) AS unclaimed_lost,
        SUM(CASE WHEN type = 'found' AND status != 'claimed' THEN 1 ELSE 0 END) AS unclaimed_found,
        COUNT(*) AS total
    FROM items
");
$stats = $stmt->fetch();

// === USER STATS ===
$stmt = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN type = 'lost' THEN 1 ELSE 0 END) AS my_lost,
        SUM(CASE WHEN type = 'found' THEN 1 ELSE 0 END) AS my_found
    FROM items WHERE user_id = ?
");
$stmt->execute([$user_id]);
$user_stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #003087;
            --primary-light: #005eb8;
            --success: #27ae60;
            --danger: #e74c3c;
            --gray: #f8f9fa;
            --dark: #2c3e50;
            --light: #ffffff;
            --bg: #f0f4f8;
            --card-bg: #ffffff;
            --text: #2c3e50;
            --border: #e2e8f0;
            --shadow: 0 10px 30px rgba(0,0,0,0.08);
        }
        [data-theme="dark"] {
            --primary: #4a90e2;
            --primary-light: #5ba3f5;
            --success: #50c878;
            --danger: #ff6b6b;
            --gray: #2d3748;
            --dark: #f7fafc;
            --light: #1a202c;
            --bg: #0f172a;
            --card-bg: #1e293b;
            --text: #e2e8f0;
            --border: #334155;
            --shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            background: var(--bg);
            color: var(--text);
            min-height: 100vh;
            display: flex;
            transition: background 0.5s ease;
        }
        .sidebar {
            width: 380px;
            background: var(--card-bg);
            padding: 32px 24px;
            box-shadow: var(--shadow);
            border-right: 1px solid var(--border);
            position: sticky;
            top: 0;
            height: 100vh;
            overflow-y: auto;
        }
        .logo {
            text-align: center;
            margin-bottom: 32px;
        }
        .logo h1 {
            color: var(--primary);
            font-size: 28px;
            font-weight: 700;
        }
        .logo p {
            color: #64748b;
            font-size: 14px;
        }
        .cards {
            display: grid;
            gap: 16px;
        }
        .card {
            background: var(--light);
            padding: 20px;
            border-radius: 16px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            transition: all 0.3s;
            border: 1px solid var(--border);
        }
        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0,0,0,0.1);
        }
        .card i {
            font-size: 32px;
            color: var(--primary);
            margin-bottom: 12px;
            display: block;
        }
        .card h3 {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 6px;
            color: var(--text);
        }
        .card p {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 12px;
        }
        .card .btn {
            background: var(--primary);
            color: white;
            padding: 8px 16px;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            display: inline-block;
            transition: 0.3s;
        }
        .card .btn:hover {
            background: var(--primary-light);
            transform: translateY(-1px);
        }
        .main {
            flex: 1;
            padding: 32px;
            overflow-y: auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }
        .header h2 {
            font-size: 24px;
            font-weight: 700;
            color: var(--text);
        }
        .theme-toggle {
            background: var(--gray);
            border: none;
            width: 48px;
            height: 48px;
            border-radius: 50%;
            color: var(--dark);
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .theme-toggle:hover {
            background: #cbd5e1;
            transform: scale(1.1);
        }
        [data-theme="dark"] .theme-toggle {
            background: #334155;
            color: #e2e8f0;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 32px;
        }
        .stat-card {
            background: var(--card-bg);
            padding: 20px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        .stat-card h3 {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 8px;
        }
        .stat-card .value {
            font-size: 28px;
            font-weight: 700;
            color: var(--primary);
        }
        .graph-container {
            background: var(--card-bg);
            padding: 24px;
            border-radius: 16px;
            box-shadow: var(--shadow);
            border: 1px solid var(--border);
        }
        .graph-container h3 {
            margin-bottom: 16px;
            font-size: 18px;
            font-weight: 600;
            color: var(--text);
            display: flex;
            align-items: center;
            gap: 8px;
        }
        canvas {
            max-height: 300px;
        }
        .logout {
            margin-top: 32px;
            text-align: center;
        }
        .logout a {
            color: var(--danger);
            text-decoration: none;
            font-weight: 500;
            font-size: 14px;
        }
        .logout a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>

<!-- LEFT SIDEBAR -->
<div class="sidebar">
    <div class="logo">
        <h1>Nawala</h1>
        <p>Lost & Found System</p>
    </div>

    <div class="cards">
        <div class="card">
            <i class="fas fa-exclamation-triangle"></i>
            <h3>Report Item</h3>
            <p>Lost or found something?</p>
            <a href="report.php" class="btn">Report Now</a>
        </div>

        <div class="card">
            <i class="fas fa-search"></i>
            <h3>Search Items</h3>
            <p>Find lost belongings</p>
            <a href="search.php" class="btn">Search</a>
        </div>

        <!-- EDIT PROFILE CARD REMOVED -->

        <div class="card">
            <i class="fas fa-list-ul"></i>
            <h3>All Reports</h3>
            <p>View all submissions</p>
            <a href="all_reports.php" class="btn">View Reports</a>
        </div>

        <div class="card">
            <i class="fas fa-link"></i>
            <h3>View Matches</h3>
            <p>AI-suggested matches</p>
            <a href="matches.php" class="btn">Check Matches</a>
        </div>

        <div class="card">
            <i class="fas fa-check-circle"></i>
            <h3>Manage Claims</h3>
            <p>Approve or reject claims</p>
            <a href="manage_claims.php" class="btn">Manage</a>
        </div>
    </div>

    <div class="logout">
        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
    </div>
</div>

<!-- MAIN CONTENT -->
<div class="main">
    <div class="header">
        <h2>Dashboard Overview</h2>
        <button class="theme-toggle" id="theme-toggle">
            <i class="fas fa-moon"></i>
        </button>
    </div>

    <!-- STATS -->
    <div class="stats-grid">
        <div class="stat-card">
            <h3>Unclaimed Lost Items</h3>
            <div class="value"><?php echo $stats['unclaimed_lost']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Unclaimed Found Items</h3>
            <div class="value"><?php echo $stats['unclaimed_found']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Total Reports</h3>
            <div class="value"><?php echo $stats['total']; ?></div>
        </div>
        <div class="stat-card">
            <h3>Your Reports</h3>
            <div class="value"><?php echo ($user_stats['my_lost'] + $user_stats['my_found']); ?></div>
        </div>
    </div>

    <!-- REAL-TIME GRAPH -->
    <div class="graph-container">
        <h3><i class="fas fa-chart-pie"></i> Unclaimed Items (Live)</h3>
        <canvas id="unclaimedChart"></canvas>
    </div>
</div>

<script>
    // Theme Toggle
    const toggle = document.getElementById('theme-toggle');
    const body = document.body;
    const icon = toggle.querySelector('i');

    const savedTheme = localStorage.getItem('theme') || 'light';
    body.setAttribute('data-theme', savedTheme);
    updateIcon(savedTheme);

    toggle.addEventListener('click', () => {
        const current = body.getAttribute('data-theme');
        const newTheme = current === 'dark' ? 'light' : 'dark';
        body.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateIcon(newTheme);
    });

    function updateIcon(theme) {
        icon.className = theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon';
    }

    // Real-Time Chart
    const ctx = document.getElementById('unclaimedChart').getContext('2d');
    const chart = new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Unclaimed Lost', 'Unclaimed Found'],
            datasets: [{
                data: [<?php echo $stats['unclaimed_lost']; ?>, <?php echo $stats['unclaimed_found']; ?>],
                backgroundColor: ['#e74c3c', '#27ae60'],
                borderColor: ['#c0392b', '#1e8449'],
                borderWidth: 2
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { color: getComputedStyle(document.documentElement).getPropertyValue('--text') }
                },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return context.label + ': ' + context.raw;
                        }
                    }
                }
            }
        }
    });

    // Auto-refresh every 30 seconds
    setInterval(() => {
        location.reload();
    }, 30000);
</script>

</body>
</html>