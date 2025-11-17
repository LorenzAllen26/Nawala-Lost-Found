<?php
session_start();
include 'db_connect.php';
if (!isset($_SESSION['user_id'])) header('Location: index.php');

$results = [];
$query = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $query = trim($_POST['query']);
    $stmt = $pdo->prepare("
        SELECT i.*, u.username 
        FROM items i 
        LEFT JOIN users u ON i.user_id = u.id 
        WHERE i.description LIKE ? 
           OR i.category LIKE ? 
           OR i.route LIKE ? 
           OR i.location LIKE ?
    ");
    $like = "%$query%";
    $stmt->execute([$like, $like, $like, $like]);
    $results = $stmt->fetchAll();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search Items - Batrasco Nawala</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Poppins', sans-serif;
            background: #f8f9fa;
            color: #333;
            min-height: 100vh;
        }
        .header {
            background: #003087;
            color: white;
            padding: 15px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .header h1 {
            font-size: 20px;
            font-weight: 600;
        }
        .header a {
            color: #FFD700;
            text-decoration: none;
            font-weight: 500;
        }
        .header a:hover { text-decoration: underline; }

        .container {
            max-width: 1000px;
            margin: 30px auto;
            padding: 0 20px;
        }
        .search-card {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 8px 25px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .search-card h2 {
            color: #003087;
            margin-bottom: 20px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .search-form {
            display: flex;
            gap: 12px;
            margin-bottom: 20px;
        }
        .search-input {
            flex: 1;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s;
        }
        .search-input:focus {
            outline: none;
            border-color: #005EB8;
            box-shadow: 0 0 0 4px rgba(0, 94, 184, 0.1);
        }
        .search-btn {
            background: #003087;
            color: white;
            border: none;
            padding: 14px 24px;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .search-btn:hover {
            background: #005EB8;
            transform: translateY(-2px);
        }

        .results-count {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        th {
            background: #003087;
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
        }
        td {
            padding: 14px;
            border-bottom: 1px solid #eee;
        }
        tr:hover {
            background: #f8fbff;
        }
        .photo-thumb {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
            border: 2px solid #eee;
        }
        .status-reported { color: #e67e22; font-weight: 500; }
        .status-claimed { color: #27ae60; font-weight: 500; }
        .no-results {
            text-align: center;
            padding: 40px;
            color: #777;
            font-size: 16px;
        }
        .back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            color: #005EB8;
            text-decoration: none;
            font-weight: 500;
        }
        .back-link:hover { text-decoration: underline; }

        @media (max-width: 768px) {
            .search-form { flex-direction: column; }
            .search-btn { width: 100%; justify-content: center; }
            table, thead, tbody, th, td, tr { display: block; }
            thead tr { position: absolute; top: -9999px; left: -9999px; }
            tr { border: 1px solid #eee; border-radius: 10px; margin-bottom: 151px; padding: 10px; }
            td { border: none; position: relative; padding-left: 50%; }
            td:before {
                content: attr(data-label);
                position: absolute;
                left: 15px;
                width: 45%;
                font-weight: bold;
                color: #003087;
            }
        }
    </style>
</head>
<body>

<div class="header">
    <h1>Batrasco Nawala</h1>
    <a href="dashboard.php">Back to Dashboard</a>
</div>

<div class="container">
    <div class="search-card">
        <h2>Search Lost & Found Items</h2>

        <form method="POST" class="search-form">
            <input type="text" name="query" class="search-input" 
                   placeholder="Search by description, category, route, or location..." 
                   value="<?php echo htmlspecialchars($query); ?>" required>
            <button type="submit" class="search-btn">
                Search
            </button>
        </form>

        <?php if ($_SERVER['REQUEST_METHOD'] == 'POST'): ?>
            <div class="results-count">
                Found <strong><?php echo count($results); ?></strong> item(s) for "<em><?php echo htmlspecialchars($query); ?></em>"
            </div>

            <?php if (!empty($results)): ?>
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Description</th>
                            <th>Photo</th>
                            <th>Status</th>
                            <th>Reporter</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($results as $item): ?>
                            <tr>
                                <td data-label="ID"><?php echo $item['id']; ?></td>
                                <td data-label="Type"><strong><?php echo ucfirst($item['type']); ?></strong></td>
                                <td data-label="Category"><?php echo ucfirst($item['category']); ?></td>
                                <td data-label="Description"><?php echo htmlspecialchars($item['description']); ?></td>
                                <td data-label="Photo">
                                    <?php if ($item['photo'] && file_exists($item['photo'])): ?>
                                        <img src="<?php echo htmlspecialchars($item['photo']); ?>" class="photo-thumb" alt="Item">
                                    <?php else: ?>
                                        <small>No photo</small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status" class="status-<?php echo $item['status']; ?>">
                                    <?php echo ucfirst($item['status']); ?>
                                </td>
                                <td data-label="Reporter"><?php echo htmlspecialchars($item['username'] ?? 'Unknown'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div class="no-results">
                    <p>No items found matching your search.</p>
                    <p>Try different keywords or check spelling.</p>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <a href="dashboard.php" class="back-link">Back to Dashboard</a>
</div>

</body>
</html>