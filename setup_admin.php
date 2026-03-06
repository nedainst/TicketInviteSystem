<?php
require_once 'config.php';

$conn = getConnection();

// Create admin_users table
$sql = "CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

if ($conn->query($sql)) {
    echo "✅ Table admin_users created successfully<br>";
} else {
    echo "❌ Error creating table: " . $conn->error . "<br>";
}

// Insert default admin user
$password_hash = password_hash('admin123', PASSWORD_DEFAULT);
$insert = "INSERT IGNORE INTO admin_users (username, password, full_name, email) 
           VALUES ('admin', '$password_hash', 'Administrator', 'admin@event.com')";

if ($conn->query($insert)) {
    echo "✅ Admin user created successfully<br>";
    echo "<br><strong>Login Credentials:</strong><br>";
    echo "Username: admin<br>";
    echo "Password: admin123<br>";
} else {
    echo "❌ Error creating admin user: " . $conn->error . "<br>";
}

$conn->close();

echo "<br><br><a href='admin_login.php'>➡️ Go to Admin Login</a>";
?>
