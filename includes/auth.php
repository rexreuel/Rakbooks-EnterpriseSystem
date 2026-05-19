<?php
// Authentication functions for RakBooks
require_once __DIR__ . '/db_central.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Register a new user
 */
function registerUser($username, $email, $password, $full_name, $role = 'customer', $supplier_name = null) {
    global $centralConn;
    
    // Validate inputs
    if (empty($username) || empty($email) || empty($password)) {
        return ['success' => false, 'message' => 'All fields are required'];
    }
    
    // Check if username or email already exists
    $stmt = $centralConn->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $email);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        return ['success' => false, 'message' => 'Username or email already exists'];
    }
    $stmt->close();
    
    // Hash password
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);
    
    // Insert user
    $stmt = $centralConn->prepare("INSERT INTO users (username, email, password, full_name, role, supplier_name) VALUES (?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssss", $username, $email, $hashed_password, $full_name, $role, $supplier_name);
    
    if ($stmt->execute()) {
        return ['success' => true, 'message' => 'Registration successful', 'user_id' => $stmt->insert_id];
    } else {
        return ['success' => false, 'message' => 'Registration failed: ' . $stmt->error];
    }
}

/**
 * Login user
 */
function loginUser($username, $password) {
    global $centralConn;
    
    $stmt = $centralConn->prepare("SELECT user_id, username, email, password, full_name, role, supplier_name, status FROM users WHERE username = ? OR email = ?");
    $stmt->bind_param("ss", $username, $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    $user = $result->fetch_assoc();
    
    // Check if account is blocked
    if ($user['status'] === 'blocked') {
        return ['success' => false, 'message' => 'Account is blocked. Contact admin.'];
    }
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        return ['success' => false, 'message' => 'Invalid credentials'];
    }
    
    // Create session
    $_SESSION['user_id'] = $user['user_id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    $_SESSION['full_name'] = $user['full_name'];
    $_SESSION['role'] = $user['role'];
    $_SESSION['supplier_name'] = $user['supplier_name'];
    $_SESSION['logged_in'] = true;
    
    // Update last login
    $updateStmt = $centralConn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
    $updateStmt->bind_param("i", $user['user_id']);
    $updateStmt->execute();
    
    return ['success' => true, 'message' => 'Login successful', 'user' => $user];
}

/**
 * Logout user
 */
function logoutUser() {
    session_destroy();
    return ['success' => true, 'message' => 'Logged out successfully'];
}

/**
 * Check if user is logged in
 */
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

/**
 * Get current user
 */
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'email' => $_SESSION['email'],
        'full_name' => $_SESSION['full_name'],
        'role' => $_SESSION['role'],
        'supplier_name' => $_SESSION['supplier_name']
    ];
}

/**
 * Require login - redirect if not logged in
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: /RAKBooks/public/login.php");
        exit;
    }
}

/**
 * Require specific role
 */
function requireRole($role) {
    requireLogin();
    
    if ($_SESSION['role'] !== $role) {
        header("Location: /RAKBooks/public/index.php");
        exit;
    }
}

/**
 * Check if user has role
 */
function hasRole($role) {
    return isLoggedIn() && $_SESSION['role'] === $role;
}
?>