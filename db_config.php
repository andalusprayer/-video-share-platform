<?php
// 数据库配置向导 - 帮助您配置Serv00虚拟主机的数据库连接
session_start();

// 如果已经配置完成，重定向到主页
if (file_exists('config.php') && !isset($_GET['force'])) {
    header('Location: index.php');
    exit;
}

$message = '';
$error = '';

if ($_POST) {
    $db_host = trim($_POST['db_host']);
    $db_name = trim($_POST['db_name']);
    $db_user = trim($_POST['db_user']);
    $db_pass = $_POST['db_pass'];
    $db_port = trim($_POST['db_port']);
    
    // 验证输入
    if (empty($db_host) || empty($db_name) || empty($db_user)) {
        $error = '请填写所有必需的数据库信息';
    } else {
        // 测试数据库连接
        try {
            $dsn = "mysql:host={$db_host};port={$db_port};dbname={$db_name};charset=utf8mb4";
            $pdo = new PDO($dsn, $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_TIMEOUT => 10
            ]);
            
            // 连接成功，创建配置文件
            $config_content = '<?php
// 数据库配置 - 由配置向导生成
define(\'DB_HOST\', \'' . addslashes($db_host) . '\');
define(\'DB_NAME\', \'' . addslashes($db_name) . '\');
define(\'DB_USER\', \'' . addslashes($db_user) . '\');
define(\'DB_PASS\', \'' . addslashes($db_pass) . '\');
define(\'DB_PORT\', \'' . addslashes($db_port) . '\');

// 网站配置
define(\'SITE_NAME\', \'视频分享平台\');
define(\'SITE_URL\', \'http://\' . $_SERVER[\'HTTP_HOST\']);
define(\'UPLOAD_PATH\', \'uploads/\');
define(\'MAX_FILE_SIZE\', 500 * 1024 * 1024); // 500MB
define(\'ALLOWED_VIDEO_TYPES\', [\'mp4\', \'avi\', \'mov\', \'wmv\', \'flv\', \'webm\']);

// 调试模式
define(\'DEBUG_MODE\', false);

// 会话配置
session_start();

// 数据库连接函数
function getDB() {
    try {
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
        return $pdo;
    } catch(PDOException $e) {
        die("数据库连接失败: " . $e->getMessage());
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
            avatar VARCHAR(255) DEFAULT \'default.jpg\',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            role ENUM(\'user\', \'moderator\', \'admin\') DEFAULT \'user\'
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
            category VARCHAR(50) DEFAULT \'其他\',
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
            type ENUM(\'like\', \'dislike\') DEFAULT \'like\',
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
        
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// 初始化数据库
if (!file_exists(\'install.lock\')) {
    createTables();
}
?>';
            
            if (file_put_contents('config.php', $config_content)) {
                // 创建安装锁定文件
                file_put_contents('install.lock', date('Y-m-d H:i:s'));
                
                $message = '数据库配置成功！正在重定向到主页...';
                header('Refresh: 2; URL=index.php');
            } else {
                $error = '无法创建配置文件，请检查文件权限';
            }
            
        } catch (PDOException $e) {
            $error = '数据库连接失败: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库配置向导 - 视频分享平台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .config-card { max-width: 600px; margin: 50px auto; }
        .step-indicator { margin-bottom: 30px; }
        .step { display: inline-block; width: 40px; height: 40px; line-height: 40px; text-align: center; border-radius: 50%; background: #dee2e6; color: #6c757d; margin: 0 10px; }
        .step.active { background: #007bff; color: white; }
        .step.completed { background: #28a745; color: white; }
    </style>
</head>
<body>
    <div class="container">
        <div class="config-card">
            <div class="card shadow">
                <div class="card-header bg-primary text-white text-center">
                    <h4><i class="bi bi-database"></i> 数据库配置向导</h4>
                    <p class="mb-0">配置您的Serv00虚拟主机数据库连接</p>
                </div>
                <div class="card-body">
                    <div class="step-indicator text-center">
                        <span class="step active">1</span>
                        <span class="step">2</span>
                        <span class="step">3</span>
                    </div>
                    
                    <?php if ($message): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle"></i> <?php echo $message; ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
                        </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-3">
                            <label for="db_host" class="form-label">数据库主机地址</label>
                            <input type="text" class="form-control" id="db_host" name="db_host" 
                                   value="<?php echo isset($_POST['db_host']) ? htmlspecialchars($_POST['db_host']) : 'localhost'; ?>" 
                                   placeholder="通常是 localhost 或您的数据库服务器地址" required>
                            <div class="form-text">Serv00虚拟主机通常使用 localhost</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="db_port" class="form-label">数据库端口</label>
                            <input type="text" class="form-control" id="db_port" name="db_port" 
                                   value="<?php echo isset($_POST['db_port']) ? htmlspecialchars($_POST['db_port']) : '3306'; ?>" 
                                   placeholder="通常是 3306" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="db_name" class="form-label">数据库名称</label>
                            <input type="text" class="form-control" id="db_name" name="db_name" 
                                   value="<?php echo isset($_POST['db_name']) ? htmlspecialchars($_POST['db_name']) : ''; ?>" 
                                   placeholder="您在Serv00控制面板中创建的数据库名称" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="db_user" class="form-label">数据库用户名</label>
                            <input type="text" class="form-control" id="db_user" name="db_user" 
                                   value="<?php echo isset($_POST['db_user']) ? htmlspecialchars($_POST['db_user']) : ''; ?>" 
                                   placeholder="您在Serv00控制面板中创建的数据库用户名" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="db_pass" class="form-label">数据库密码</label>
                            <input type="password" class="form-control" id="db_pass" name="db_pass" 
                                   placeholder="您的数据库密码" required>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-check-circle"></i> 测试连接并保存配置
                            </button>
                        </div>
                    </form>
                    
                    <hr class="my-4">
                    
                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle"></i> 如何获取数据库信息？</h6>
                        <ol class="mb-0">
                            <li>登录您的Serv00控制面板</li>
                            <li>找到"数据库管理"或"MySQL数据库"选项</li>
                            <li>创建一个新的数据库</li>
                            <li>记录数据库名称、用户名和密码</li>
                            <li>确保数据库用户有足够的权限（SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, DROP）</li>
                        </ol>
                    </div>
                    
                    <div class="alert alert-warning">
                        <h6><i class="bi bi-exclamation-triangle"></i> 常见问题解决：</h6>
                        <ul class="mb-0">
                            <li><strong>权限被拒绝</strong>：检查数据库用户名和密码是否正确</li>
                            <li><strong>连接超时</strong>：检查数据库主机地址和端口</li>
                            <li><strong>数据库不存在</strong>：确保数据库名称拼写正确</li>
                            <li><strong>用户权限不足</strong>：联系Serv00客服增加数据库用户权限</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
