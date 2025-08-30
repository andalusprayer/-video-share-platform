<?php
require_once 'config.php';

// 用户注册
function registerUser($username, $email, $password) {
    $pdo = getDB();
    
    // 检查用户名和邮箱是否已存在
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $email]);
    
    if ($stmt->rowCount() > 0) {
        return ['success' => false, 'message' => '用户名或邮箱已存在'];
    }
    
    // 密码加密
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
        $stmt->execute([$username, $email, $hashedPassword]);
        
        return ['success' => true, 'message' => '注册成功'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => '注册失败: ' . $e->getMessage()];
    }
}

// 用户登录
function loginUser($username, $password) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
    $stmt->execute([$username, $username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        return ['success' => true, 'message' => '登录成功'];
    }
    
    return ['success' => false, 'message' => '用户名或密码错误'];
}

// 用户登出
function logoutUser() {
    session_destroy();
    return ['success' => true, 'message' => '已登出'];
}

// 检查用户是否已登录
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// 获取当前用户信息
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT id, username, email, avatar, role, created_at FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// 检查用户权限
function hasPermission($requiredRole = 'user') {
    if (!isLoggedIn()) {
        return false;
    }
    
    $roleHierarchy = [
        'user' => 1,
        'moderator' => 2,
        'admin' => 3
    ];
    
    $userRole = $_SESSION['role'] ?? 'user';
    return $roleHierarchy[$userRole] >= $roleHierarchy[$requiredRole];
}

// 处理注册请求
if ($_POST['action'] === 'register') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirmPassword = $_POST['confirm_password'];
    
    if (empty($username) || empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => '请填写所有字段']);
        exit;
    }
    
    if ($password !== $confirmPassword) {
        echo json_encode(['success' => false, 'message' => '两次密码输入不一致']);
        exit;
    }
    
    if (strlen($password) < 6) {
        echo json_encode(['success' => false, 'message' => '密码长度至少6位']);
        exit;
    }
    
    $result = registerUser($username, $email, $password);
    echo json_encode($result);
    exit;
}

// 处理登录请求
if ($_POST['action'] === 'login') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (empty($username) || empty($password)) {
        echo json_encode(['success' => false, 'message' => '请填写所有字段']);
        exit;
    }
    
    $result = loginUser($username, $password);
    echo json_encode($result);
    exit;
}

// 处理登出请求
if ($_POST['action'] === 'logout') {
    $result = logoutUser();
    echo json_encode($result);
    exit;
}
?>
