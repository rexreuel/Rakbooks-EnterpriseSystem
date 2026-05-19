<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once __DIR__ . '/../includes/db_central.php';

echo "<h2>Testing Admin Account</h2>";

$username = 'admin';
$password = 'admin123';

// Get admin from database
$stmt = $centralConn->prepare("SELECT user_id, username, password, role, status FROM users WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "❌ <strong>Admin user does not exist in database!</strong><br>";
    echo "Run the SQL insert to create it.<br>";
} else {
    $user = $result->fetch_assoc();
    
    echo "✅ Admin user found<br>";
    echo "User ID: " . $user['user_id'] . "<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Status: " . $user['status'] . "<br>";
    echo "Password hash: " . substr($user['password'], 0, 50) . "...<br><br>";
    
    // Test password verification
    if (password_verify($password, $user['password'])) {
        echo "✅ <strong>Password 'admin123' is CORRECT!</strong><br>";
        echo "Login should work. If it doesn't, there's an issue with the login function.<br>";
    } else {
        echo "❌ <strong>Password 'admin123' is WRONG!</strong><br>";
        echo "The password hash in the database doesn't match 'admin123'.<br>";
        echo "<br><strong>Fix:</strong> Run this SQL:<br>";
        $new_hash = password_hash($password, PASSWORD_BCRYPT);
        echo "<pre>UPDATE users SET password = '$new_hash' WHERE username = 'admin';</pre>";
    }
}
?>