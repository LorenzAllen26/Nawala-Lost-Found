-- Remove CREATE DATABASE and USE lines
DROP TABLE IF EXISTS matches;
DROP TABLE IF EXISTS items;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('passenger', 'driver', 'conductor', 'admin') NOT NULL,
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    type ENUM('lost', 'found') NOT NULL,
    category ENUM('wallet', 'gadget', 'bag', 'document', 'clothing', 'other') NOT NULL,
    description TEXT NOT NULL,
    photo VARCHAR(255),
    route VARCHAR(100),
    location VARCHAR(255),
    report_time DATETIME NOT NULL,
    status ENUM('reported', 'matched', 'claimed', 'closed') DEFAULT 'reported',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE matches (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lost_item_id INT NOT NULL,
    found_item_id INT NOT NULL,
    match_score INT DEFAULT 0,
    status ENUM('suggested', 'verified', 'rejected') DEFAULT 'suggested',
    FOREIGN KEY (lost_item_id) REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES items(id) ON DELETE CASCADE
);

INSERT INTO users (username, password, role, email) VALUES
('admin', MD5('admin123'), 'admin', 'admin@nawala.com'),
('driver1', MD5('driver123'), 'driver', 'driver@nawala.com');