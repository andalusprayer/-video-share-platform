<?php
// 数据库连接测试页面
// 用于诊断Serv00虚拟主机的数据库连接问题

// 设置错误报告
error_reporting(E_ALL);
ini_set('display_errors', 1);

$test_results = [];
$connection_success = false;

// 测试数据库连接
function testDatabaseConnection($host, $port, $dbname, $username, $password) {
    global $test_results;
    
    try {
        // 测试连接
        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 10
        ]);
        
        // 测试基本查询
        $stmt = $pdo->query("SELECT VERSION() as version");
        $version = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // 测试用户权限
        $stmt = $pdo->query("SHOW GRANTS");
        $grants = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        return [
            'success' => true,
            'version' => $version['version'],
            'grants' => $grants,
            'message' => '数据库连接成功！'
        ];
        
    } catch (PDOException $e) {
        return [
            'success' => false,
            'error_code' => $e->getCode(),
            'error_message' => $e->getMessage(),
            'message' => '数据库连接失败'
        ];
    }
}

// 处理表单提交
if ($_POST) {
    $host = trim($_POST['host']);
    $port = trim($_POST['port']);
    $dbname = trim($_POST['dbname']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    
    if (!empty($host) && !empty($dbname) && !empty($username)) {
        $test_results = testDatabaseConnection($host, $port, $dbname, $username, $password);
        $connection_success = $test_results['success'];
    }
}

// 检查PHP扩展
$extensions = [
    'pdo' => extension_loaded('pdo'),
    'pdo_mysql' => extension_loaded('pdo_mysql'),
    'mysqli' => extension_loaded('mysqli')
];

// 检查PHP配置
$php_configs = [
    'max_execution_time' => ini_get('max_execution_time'),
    'memory_limit' => ini_get('memory_limit'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size')
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>数据库连接测试 - 视频分享平台</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f8f9fa; }
        .test-card { max-width: 800px; margin: 30px auto; }
        .status-icon { font-size: 1.2em; }
        .status-success { color: #28a745; }
        .status-error { color: #dc3545; }
        .status-warning { color: #ffc107; }
    </style>
</head>
<body>
    <div class="container">
        <div class="test-card">
            <div class="card shadow">
                <div class="card-header bg-info text-white">
                    <h4><i class="bi bi-database-check"></i> 数据库连接测试工具</h4>
                    <p class="mb-0">诊断Serv00虚拟主机的数据库连接问题</p>
                </div>
                <div class="card-body">
                    
                    <!-- 环境检查 -->
                    <div class="mb-4">
                        <h5><i class="bi bi-gear"></i> 环境检查</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <h6>PHP扩展</h6>
                                <ul class="list-unstyled">
                                    <?php foreach ($extensions as $ext => $loaded): ?>
                                        <li>
                                            <i class="bi <?php echo $loaded ? 'bi-check-circle-fill status-success' : 'bi-x-circle-fill status-error'; ?>"></i>
                                            <?php echo $ext; ?>: <?php echo $loaded ? '已安装' : '未安装'; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <div class="col-md-6">
                                <h6>PHP配置</h6>
                                <ul class="list-unstyled">
                                    <?php foreach ($php_configs as $config => $value): ?>
                                        <li>
                                            <i class="bi bi-info-circle"></i>
                                            <?php echo $config; ?>: <?php echo $value; ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    </div>
                    
                    <!-- 测试表单 -->
                    <div class="mb-4">
                        <h5><i class="bi bi-connection"></i> 数据库连接测试</h5>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="host" class="form-label">数据库主机</label>
                                        <input type="text" class="form-control" id="host" name="host" 
                                               value="<?php echo isset($_POST['host']) ? htmlspecialchars($_POST['host']) : 'localhost'; ?>" required>
                                        <div class="form-text">通常是 localhost</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="port" class="form-label">端口</label>
                                        <input type="text" class="form-control" id="port" name="port" 
                                               value="<?php echo isset($_POST['port']) ? htmlspecialchars($_POST['port']) : '3306'; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="dbname" class="form-label">数据库名称</label>
                                        <input type="text" class="form-control" id="dbname" name="dbname" 
                                               value="<?php echo isset($_POST['dbname']) ? htmlspecialchars($_POST['dbname']) : ''; ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="username" class="form-label">用户名</label>
                                        <input type="text" class="form-control" id="username" name="username" 
                                               value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>" required>
                                    </div>
                                </div>
                            </div>
                            <div class="mb-3">
                                <label for="password" class="form-label">密码</label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-play-circle"></i> 测试连接
                            </button>
                        </form>
                    </div>
                    
                    <!-- 测试结果 -->
                    <?php if (!empty($test_results)): ?>
                        <div class="mb-4">
                            <h5><i class="bi bi-clipboard-data"></i> 测试结果</h5>
                            
                            <?php if ($connection_success): ?>
                                <div class="alert alert-success">
                                    <h6><i class="bi bi-check-circle-fill"></i> 连接成功！</h6>
                                    <p class="mb-2"><?php echo $test_results['message']; ?></p>
                                    <p class="mb-1"><strong>MySQL版本:</strong> <?php echo $test_results['version']; ?></p>
                                    <p class="mb-0"><strong>用户权限:</strong></p>
                                    <ul class="mb-0">
                                        <?php foreach ($test_results['grants'] as $grant): ?>
                                            <li><code><?php echo htmlspecialchars($grant); ?></code></li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-danger">
                                    <h6><i class="bi bi-x-circle-fill"></i> 连接失败</h6>
                                    <p class="mb-2"><?php echo $test_results['message']; ?></p>
                                    <p class="mb-1"><strong>错误代码:</strong> <?php echo $test_results['error_code']; ?></p>
                                    <p class="mb-0"><strong>错误信息:</strong> <?php echo htmlspecialchars($test_results['error_message']); ?></p>
                                </div>
                                
                                <!-- 错误诊断建议 -->
                                <div class="alert alert-warning">
                                    <h6><i class="bi bi-lightbulb"></i> 诊断建议</h6>
                                    <?php
                                    $error_code = $test_results['error_code'];
                                    switch ($error_code) {
                                        case 2002:
                                            echo '<p><strong>连接被拒绝 (2002):</strong></p>';
                                            echo '<ul><li>检查数据库主机地址是否正确</li>';
                                            echo '<li>确认端口号是否正确 (通常是3306)</li>';
                                            echo '<li>检查防火墙设置</li></ul>';
                                            break;
                                        case 1045:
                                            echo '<p><strong>访问被拒绝 (1045):</strong></p>';
                                            echo '<ul><li>检查用户名和密码是否正确</li>';
                                            echo '<li>确认数据库用户是否存在</li>';
                                            echo '<li>检查用户是否有远程访问权限</li></ul>';
                                            break;
                                        case 1049:
                                            echo '<p><strong>数据库不存在 (1049):</strong></p>';
                                            echo '<ul><li>检查数据库名称拼写</li>';
                                            echo '<li>确认数据库是否已创建</li>';
                                            echo '<li>检查用户是否有访问该数据库的权限</li></ul>';
                                            break;
                                        case 1142:
                                            echo '<p><strong>权限不足 (1142):</strong></p>';
                                            echo '<ul><li>联系Serv00客服增加数据库用户权限</li>';
                                            echo '<li>确认用户是否有足够的操作权限</li></ul>';
                                            break;
                                        default:
                                            echo '<p><strong>其他错误:</strong></p>';
                                            echo '<ul><li>检查Serv00控制面板中的数据库状态</li>';
                                            echo '<li>联系Serv00客服获取技术支持</li></ul>';
                                    }
                                    ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    
                    <!-- 使用说明 -->
                    <div class="alert alert-info">
                        <h6><i class="bi bi-info-circle"></i> 使用说明</h6>
                        <ol class="mb-0">
                            <li>在Serv00控制面板中创建MySQL数据库</li>
                            <li>记录数据库名称、用户名和密码</li>
                            <li>在上方表单中填写数据库信息</li>
                            <li>点击"测试连接"按钮</li>
                            <li>根据测试结果诊断问题</li>
                        </ol>
                    </div>
                    
                    <!-- 快速链接 -->
                    <div class="text-center">
                        <a href="db_config.php" class="btn btn-success me-2">
                            <i class="bi bi-gear"></i> 数据库配置向导
                        </a>
                        <a href="index.php" class="btn btn-primary">
                            <i class="bi bi-house"></i> 返回主页
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
