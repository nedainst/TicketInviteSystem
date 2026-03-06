<?php
// Generate password hash untuk admin123
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "Password: $password\n";
echo "Hash: $hash\n";
echo "\n";
echo "SQL Command:\n";
echo "UPDATE admin_users SET password = '$hash' WHERE username = 'admin';\n";
