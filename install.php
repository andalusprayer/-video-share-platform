<?php
/**
 * 视频分享平台自动安装脚本
 * 运行此脚本可以自动配置数据库和创建必要的目录
 */

// 检查是否已经安装
if (file_exists('install.lock')) {
    die('网站已经安装完成！如需重新安装，请删除 install.lock 文件。');
}

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// 处理表单提交
if ($_POST) {
    switch ($step) {
        case 1:
            // 检查环境要求
            $requirements = checkRequirements();
            if (empty($requirements['errors'])) {
                $step = 2;
            } else {
                $error = '环境检查未通过，请解决以下问题：<br>' . implode('<br>', $requirements['errors']);
            }
            break;
            
        case 2:
            // 配置数据库
            $dbConfig = $_POST['db'];
            if (testDatabaseConnection($dbConfig)) {
                // 保存配置
                saveConfig($dbConfig);
                $step = 3;
            } else {
                $error = '数据库连接失败，请检查配置信息。';
            }
            break;
            
        case 3:
            // 创建数据表
            if (createTables()) {
                $step = 4;
            } else {
                $error = '数据表创建失败，请检查数据库权限。';
            }
            break;
            
        case 4:
            // 创建目录
            if (createDirectories()) {
                // 创建安装锁定文件
                file_put_contents('install.lock', date('Y-m-d H:i:s'));
                $success = '安装完成！正在跳转到首页...';
                header('Refresh: 3; URL=index.php');
            } else {
                $error = '目录创建失败，请检查文件权限。';
            }
            break;
    }
}

// 检查环境要求
function checkRequirements() {
    $errors = [];
    $warnings = [];
    
    // 检查PHP版本
    if (version_compare(PHP_VERSION, '7.4.0', '<')) {
        $errors[] = 'PHP版本必须 >= 7.4.0，当前版本：' . PHP_VERSION;
    }
    
    // 检查必要的PHP扩展
    $required_extensions = ['pdo', 'pdo_mysql', 'mbstring', 'json'];
    foreach ($required_extensions as $ext) {
        if (!extension_loaded($ext)) {
            $errors[] = "缺少必要的PHP扩展：{$ext}";
        }
    }
    
    // 检查可选扩展
    $optional_extensions = ['gd', 'curl', 'zip'];
    foreach ($optional_extensions as $ext) {
        if (!extension_loaded($ext)) {
            $warnings[] = "建议安装PHP扩展：{$ext}（用于图片处理等功能）";
        }
    }
    
    // 检查文件权限
    $writable_dirs = ['uploads', 'assets/avatars', 'assets/thumbnails'];
    foreach ($writable_dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!is_writable($dir)) {
            $errors[] = "目录 {$dir} 不可写，请设置正确的权限";
        }
    }
    
    return ['errors' => $errors, 'warnings' => $warnings];
}

// 测试数据库连接
function testDatabaseConnection($config) {
    try {
        $dsn = "mysql:host={$config['host']};port={$config['port']};charset=utf8mb4";
        $pdo = new PDO($dsn, $config['username'], $config['password']);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // 尝试创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$config['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// 保存配置文件
function saveConfig($dbConfig) {
    $configContent = "<?php
// 数据库配置
define('DB_HOST', '{$dbConfig['host']}');
define('DB_NAME', '{$dbConfig['database']}');
define('DB_USER', '{$dbConfig['username']}');
define('DB_PASS', '{$dbConfig['password']}');

// 网站配置
define('SITE_NAME', '视频分享平台');
define('SITE_URL', 'http://' . \$_SERVER['HTTP_HOST']);
define('UPLOAD_PATH', 'uploads/');
define('MAX_FILE_SIZE', 500 * 1024 * 1024); // 500MB
define('ALLOWED_VIDEO_TYPES', ['mp4', 'avi', 'mov', 'wmv', 'flv', 'webm']);

// 会话配置
session_start();

// 数据库连接函数
function getDB() {
    try {
        \$pdo = new PDO(\"mysql:host=\" . DB_HOST . \";dbname=\" . DB_NAME . \";charset=utf8mb4\", DB_USER, DB_PASS);
        \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return \$pdo;
    } catch(PDOException \$e) {
        die(\"数据库连接失败: \" . \$e->getMessage());
    }
}

// 创建数据库表
function createTables() {
    \$pdo = getDB();
    
    // 用户表
    \$pdo->exec(\"CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        avatar VARCHAR(255) DEFAULT 'default.jpg',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        role ENUM('user', 'moderator', 'admin') DEFAULT 'user'
    )\");
    
    // 视频表
    \$pdo->exec(\"CREATE TABLE IF NOT EXISTS videos (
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
    )\");
    
    // 评论表
    \$pdo->exec(\"CREATE TABLE IF NOT EXISTS comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        content TEXT NOT NULL,
        user_id INT,
        video_id INT,
        parent_id INT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE,
        FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
    )\");
    
    // 点赞表
    \$pdo->exec(\"CREATE TABLE IF NOT EXISTS likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        video_id INT,
        type ENUM('like', 'dislike') DEFAULT 'like',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_like (user_id, video_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
    )\");
    
    // 用户收藏表
    \$pdo->exec(\"CREATE TABLE IF NOT EXISTS favorites (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT,
        video_id INT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_favorite (user_id, video_id),
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (video_id) REFERENCES videos(id) ON DELETE CASCADE
    )\");
}

// 初始化数据库
createTables();
?>";
    
    return file_put_contents('config.php', $configContent);
}

// 创建数据表
function createTables() {
    try {
        require_once 'config.php';
        $pdo = getDB();
        
        // 创建表
        createTables();
        
        // 插入默认管理员用户
        $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO users (username, email, password, role) VALUES (?, ?, ?, ?)");
        $stmt->execute(['admin', 'admin@example.com', $adminPassword, 'admin']);
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// 创建必要的目录
function createDirectories() {
    $dirs = ['uploads', 'assets/avatars', 'assets/thumbnails'];
    
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0755, true)) {
                return false;
            }
        }
        
        // 创建.htaccess文件
        if ($dir === 'uploads') {
            $htaccess = "# 允许访问视频文件
<FilesMatch \"\.(mp4|avi|mov|wmv|flv|webm)$\">
    Order Allow,Deny
    Allow from all
</FilesMatch>

# 设置正确的MIME类型
AddType video/mp4 .mp4
AddType video/x-msvideo .avi
AddType video/quicktime .mov
AddType video/x-ms-wmv .wmv
AddType video/x-flv .flv
AddType video/webm .webm

# 启用视频流式传输
<IfModule mod_headers.c>
    Header set Accept-Ranges bytes
</IfModule>";
            file_put_contents($dir . '/.htaccess', $htaccess);
        }
    }
    
    return true;
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>视频分享平台 - 安装向导</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .install-container {
            max-width: 800px;
            margin: 50px auto;
        }
        .step-indicator {
            display: flex;
            justify-content: center;
            margin-bottom: 40px;
        }
        .step {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #e9ecef;
            color: #6c757d;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 10px;
            font-weight: bold;
        }
        .step.active {
            background: #007bff;
            color: white;
        }
        .step.completed {
            background: #28a745;
            color: white;
        }
        .step-line {
            width: 60px;
            height: 2px;
            background: #e9ecef;
            margin: auto 0;
        }
        .step-line.completed {
            background: #28a745;
        }
    </style>
</head>
<body class="bg-light">
    <div class="install-container">
        <div class="card shadow">
            <div class="card-header bg-primary text-white text-center">
                <h3 class="mb-0">
                    <i class="bi bi-play-circle-fill me-2"></i>视频分享平台安装向导
                </h3>
            </div>
            <div class="card-body p-4">
                <!-- 步骤指示器 -->
                <div class="step-indicator">
                    <div class="step <?php echo $step >= 1 ? 'active' : ''; ?>">1</div>
                    <div class="step-line <?php echo $step >= 2 ? 'completed' : ''; ?>"></div>
                    <div class="step <?php echo $step >= 2 ? 'active' : ''; ?>">2</div>
                    <div class="step-line <?php echo $step >= 3 ? 'completed' : ''; ?>"></div>
                    <div class="step <?php echo $step >= 3 ? 'active' : ''; ?>">3</div>
                    <div class="step-line <?php echo $step >= 4 ? 'completed' : ''; ?>"></div>
                    <div class="step <?php echo $step >= 4 ? 'active' : ''; ?>">4</div>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger">
                        <i class="bi bi-exclamation-triangle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle me-2"></i><?php echo $success; ?>
                    </div>
                <?php endif; ?>

                <?php if ($step == 1): ?>
                    <!-- 步骤1：环境检查 -->
                    <h4 class="mb-4">步骤 1：环境检查</h4>
                    <?php $requirements = checkRequirements(); ?>
                    
                    <?php if (empty($requirements['errors'])): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle me-2"></i>环境检查通过！
                        </div>
                        <form method="post">
                            <button type="submit" class="btn btn-primary">下一步</button>
                        </form>
                    <?php else: ?>
                        <div class="alert alert-danger">
                            <h5>发现以下问题：</h5>
                            <ul class="mb-0">
                                <?php foreach ($requirements['errors'] as $error): ?>
                                    <li><?php echo $error; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($requirements['warnings'])): ?>
                        <div class="alert alert-warning">
                            <h5>建议：</h5>
                            <ul class="mb-0">
                                <?php foreach ($requirements['warnings'] as $warning): ?>
                                    <li><?php echo $warning; ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                <?php elseif ($step == 2): ?>
                    <!-- 步骤2：数据库配置 -->
                    <h4 class="mb-4">步骤 2：数据库配置</h4>
                    <form method="post">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">数据库主机</label>
                                    <input type="text" class="form-control" name="db[host]" value="localhost" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">端口</label>
                                    <input type="text" class="form-control" name="db[port]" value="3306" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">数据库名</label>
                            <input type="text" class="form-control" name="db[database]" value="video_share" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">用户名</label>
                            <input type="text" class="form-control" name="db[username]" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">密码</label>
                            <input type="password" class="form-control" name="db[password]" required>
                        </div>
                        <button type="submit" class="btn btn-primary">测试连接并保存</button>
                    </form>

                <?php elseif ($step == 3): ?>
                    <!-- 步骤3：创建数据表 -->
                    <h4 class="mb-4">步骤 3：创建数据表</h4>
                    <p>正在创建数据库表...</p>
                    <form method="post">
                        <button type="submit" class="btn btn-primary">创建数据表</button>
                    </form>

                <?php elseif ($step == 4): ?>
                    <!-- 步骤4：完成安装 -->
                    <h4 class="mb-4">步骤 4：完成安装</h4>
                    <div class="text-center">
                        <i class="bi bi-check-circle display-1 text-success mb-4"></i>
                        <h3>安装完成！</h3>
                        <p class="lead">视频分享平台已经成功安装。</p>
                        <div class="alert alert-info">
                            <strong>默认管理员账户：</strong><br>
                            用户名：admin<br>
                            密码：admin123
                        </div>
                        <a href="index.php" class="btn btn-primary btn-lg">进入网站</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
