<?php
// 数据库配置示例文件
// 请复制此文件为 config.php 并填入您的实际数据库信息

// 数据库连接配置
define('DB_HOST', 'localhost');        // 数据库主机地址
define('DB_NAME', 'your_database_name');    // 您的数据库名称
define('DB_USER', 'your_username'); // 您的数据库用户名
define('DB_PORT', '3306');            // 数据库端口，通常是3306
define('DB_PASS', 'your_password');        // 您的数据库密码

// 网站配置
define('SITE_NAME', '视频分享平台');
define('SITE_URL', 'http://' . $_SERVER['HTTP_HOST']);
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB
define('ALLOWED_VIDEO_TYPES', ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm']);

// 调试模式 - 设置为true可以看到详细错误信息
define('DEBUG_MODE', true);

// 会话配置
session_start();

// 数据库连接函数
function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        
        if (DEBUG_MODE) {
            error_log("尝试连接数据库: " . $dsn);
        }
        
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        
        if (DEBUG_MODE) {
            error_log("数据库连接成功");
        }
        
        return $pdo;
    } catch(PDOException $e) {
        $error_msg = "数据库连接失败: " . $e->getMessage();
        
        if (DEBUG_MODE) {
            error_log($error_msg);
            error_log("错误代码: " . $e->getCode());
            error_log("连接参数: host=" . DB_HOST . ", port=" . DB_PORT . ", dbname=" . DB_NAME . ", user=" . DB_USER);
        }
        
        // 在开发环境中显示详细错误信息
        if (DEBUG_MODE) {
            die($error_msg . "<br>请检查您的数据库配置信息");
        } else {
            die("数据库连接失败，请联系管理员");
        }
    }
}

// 测试数据库连接
function testDatabaseConnection() {
    try {
        $pdo = getDB();
        return ["success" => true, "message" => "数据库连接成功"];
    } catch (Exception $e) {
        return ["success" => false, "message" => $e->getMessage()];
    }
}

// 创建数据库表
function createTables() {
    try {
        $pdo = getDB();
        
        // 用户表
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            email VARCHAR(100) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            avatar VARCHAR(255) DEFAULT 'default.jpg',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            role ENUM('user', 'moderator', 'admin') DEFAULT 'user'
        )");
        
        // 视频表
        $pdo->exec("CREATE TABLE IF NOT EXISTS videos (
            id INT AUTO_INCREMENT PRIMARY KEY,
            title VARCHAR(255) NOT NULL,
            description TEXT,
            filename VARCHAR(255) NOT NULL,
            thumbnail VARCHAR(255),
            duration INT DEFAULT 0,
            views INT DEFAULT 0,
            user_id INT,
            category VARCHAR(50) DEFAULT '其他',
            tags TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        )");
        
        // 评论表
        $pdo->exec("CREATE TABLE IF NOT EXISTS comments (
            id INT AUTO_INCREMENT PRIMARY KEY,
            content TEXT NOT NULL,
            user_id INT,
            video_id INT,
            parent_id INT DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
            FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
        )");
        
        // 点赞表
        $pdo->exec("CREATE TABLE IF NOT EXISTS likes (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            video_id INT,
            type ENUM('like', 'dislike') DEFAULT 'like',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_like (user_id, video_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
        )");
        
        // 用户收藏表
        $pdo->exec("CREATE TABLE IF NOT EXISTS favorites (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT,
            video_id INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY unique_favorite (user_id, video_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
        )");
        
        if (DEBUG_MODE) {
            error_log("数据库表创建成功");
        }
        
        return true;
    } catch (Exception $e) {
        if (DEBUG_MODE) {
            error_log("创建数据库表失败: " . $e->getMessage());
        }
        return false;
    }
}

// 只在非安装模式下初始化数据库
if (!file_exists('install.lock')) {
    // 如果数据库连接成功，尝试创建表
    $test_result = testDatabaseConnection();
    if ($test_result['success']) {
        createTables();
    }
}
?>
