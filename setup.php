<?php
include 'db_connect.php';
echo "<pre>";

// 1. Create claims table
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS claims (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lost_item_id INT NOT NULL,
        found_item_id INT NOT NULL,
        passenger_id INT NOT NULL,
        requested_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        status ENUM('pending','approved','rejected') DEFAULT 'pending',
        admin_note TEXT NULL,
        FOREIGN KEY (lost_item_id) REFERENCES items(id) ON DELETE CASCADE,
        FOREIGN KEY (found_item_id) REFERENCES items(id) ON DELETE CASCADE,
        FOREIGN KEY (passenger_id) REFERENCES users(id) ON DELETE CASCADE
    )");
    echo "claims table: OK\n";
} catch (Exception $e) {
    echo "claims table: FAILED - " . $e->getMessage() . "\n";
}

// 2. Add columns to items
try {
    $pdo->exec("ALTER TABLE items 
        ADD COLUMN IF NOT EXISTS claimed_by INT NULL AFTER status,
        ADD COLUMN IF NOT EXISTS claimed_at DATETIME NULL AFTER claimed_by");
    echo "items columns: OK\n";
} catch (Exception $e) {
    echo "items columns: FAILED - " . $e->getMessage() . "\n";
}

// 3. Add foreign key safely
try {
    $check = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS 
        WHERE CONSTRAINT_SCHEMA = DATABASE() 
          AND TABLE_NAME = 'items' 
          AND CONSTRAINT_NAME = 'fk_claimed_by'")->fetchColumn();
    
    if ($check == 0) {
        $pdo->exec("ALTER TABLE items ADD CONSTRAINT fk_claimed_by 
            FOREIGN KEY (claimed_by) REFERENCES users(id) ON DELETE SET NULL");
        echo "foreign key: ADDED\n";
    } else {
        echo "foreign key: ALREADY EXISTS\n";
    }
} catch (Exception $e) {
    echo "foreign key: SKIPPED - " . $e->getMessage() . "\n";
}

echo "\n<a href='manage_claims.php'>Go to Manage Claims</a>";
?>