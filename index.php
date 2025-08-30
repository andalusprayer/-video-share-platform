<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'video.php';

// 获取搜索参数
$search = $_GET['search'] ?? '';
$category = $_GET['category'] ?? '';
$page = max(1, intval($_GET['page'] ?? 1));

// 获取视频列表
$videosData = getVideos($page, 12, $category, $search);
$videos = $videosData['videos'];
$totalPages = $videosData['pages'];
$currentPage = $videosData['current_page'];

// 获取分类列表
$categories = getCategories();

// 获取当前用户信息
$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .video-card {
            transition: transform 0.2s;
            height: 100%;
        }
        .video-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .video-thumbnail {
            height: 200px;
            object-fit: cover;
            width: 100%;
        }
        .navbar-brand {
            font-weight: bold;
            font-size: 1.5rem;
        }
        .search-box {
            max-width: 400px;
        }
        .category-badge {
            cursor: pointer;
            transition: all 0.2s;
        }
        .category-badge:hover {
            transform: scale(1.05);
        }
        .pagination-wrapper {
            display: flex;
            justify-content: center;
            margin-top: 2rem;
        }
        .stats {
            font-size: 0.9rem;
            color: #6c757d;
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
    </style>
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="bi bi-play-circle-fill me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <!-- 搜索框 -->
                <form class="d-flex mx-auto search-box" method="GET">
                    <input class="form-control me-2" type="search" name="search" placeholder="搜索视频..." 
                           value="<?php echo htmlspecialchars($search); ?>">
                    <button class="btn btn-outline-light" type="submit">
                        <i class="bi bi-search"></i>
                    </button>
                </form>
                
                <!-- 导航菜单 -->
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">
                            <i class="bi bi-house-door me-1"></i>首页
                        </a>
                    </li>
                    
                    <?php if (isLoggedIn()): ?>
                        <li class="nav-item">
                            <a class="nav-link" href="upload.php">
                                <i class="bi bi-upload me-1"></i>上传
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="favorites.php">
                                <i class="bi bi-heart me-1"></i>收藏
                            </a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" 
                               data-bs-toggle="dropdown">
                                <img src="assets/avatars/<?php echo $currentUser['avatar']; ?>" 
                                     class="user-avatar me-1" alt="头像">
                                <?php echo htmlspecialchars($currentUser['username']); ?>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="profile.php">
                                    <i class="bi bi-person me-2"></i>个人资料
                                </a></li>
                                <li><a class="dropdown-item" href="my-videos.php">
                                    <i class="bi bi-collection-play me-2"></i>我的视频
                                </a></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="logout()">
                                    <i class="bi bi-box-arrow-right me-2"></i>退出登录
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#loginModal">
                                <i class="bi bi-box-arrow-in-right me-1"></i>登录
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#registerModal">
                                <i class="bi bi-person-plus me-1"></i>注册
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <!-- 分类标签 -->
        <div class="mb-4">
            <h5>分类筛选：</h5>
            <div class="d-flex flex-wrap gap-2">
                <a href="index.php<?php echo $search ? '?search=' . urlencode($search) : ''; ?>" 
                   class="btn btn-outline-primary category-badge <?php echo !$category ? 'active' : ''; ?>">
                    全部
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="index.php?category=<?php echo urlencode($cat['category']); ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>" 
                       class="btn btn-outline-primary category-badge <?php echo $category === $cat['category'] ? 'active' : ''; ?>">
                        <?php echo htmlspecialchars($cat['category']); ?>
                        <span class="badge bg-secondary ms-1"><?php echo $cat['count']; ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 搜索结果提示 -->
        <?php if ($search): ?>
            <div class="alert alert-info">
                <i class="bi bi-search me-2"></i>
                搜索 "<strong><?php echo htmlspecialchars($search); ?></strong>" 的结果：
                <strong><?php echo $videosData['total']; ?></strong> 个视频
            </div>
        <?php endif; ?>

        <!-- 视频网格 -->
        <?php if (empty($videos)): ?>
            <div class="text-center py-5">
                <i class="bi bi-inbox display-1 text-muted"></i>
                <h3 class="mt-3 text-muted">暂无视频</h3>
                <p class="text-muted"><?php echo $search ? '没有找到相关视频' : '还没有人上传视频'; ?></p>
                <?php if (isLoggedIn()): ?>
                    <a href="upload.php" class="btn btn-primary btn-lg">
                        <i class="bi bi-upload me-2"></i>上传第一个视频
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
                <?php foreach ($videos as $video): ?>
                    <div class="col">
                        <div class="card video-card h-100">
                            <a href="watch.php?id=<?php echo $video['id']; ?>" class="text-decoration-none">
                                <img src="assets/thumbnails/<?php echo $video['thumbnail'] ?: 'default.jpg'; ?>" 
                                     class="card-img-top video-thumbnail" alt="视频缩略图">
                            </a>
                            <div class="card-body d-flex flex-column">
                                <h6 class="card-title">
                                    <a href="watch.php?id=<?php echo $video['id']; ?>" class="text-decoration-none text-dark">
                                        <?php echo htmlspecialchars($video['title']); ?>
                                    </a>
                                </h6>
                                <p class="card-text text-muted small">
                                    <?php echo mb_substr(htmlspecialchars($video['description']), 0, 100); ?>
                                    <?php if (mb_strlen($video['description']) > 100): ?>...<?php endif; ?>
                                </p>
                                
                                <div class="stats mt-auto">
                                    <div class="d-flex align-items-center mb-2">
                                        <img src="assets/avatars/<?php echo $video['avatar']; ?>" 
                                             class="user-avatar me-2" alt="用户头像">
                                        <span class="small"><?php echo htmlspecialchars($video['username']); ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between text-muted">
                                        <span><i class="bi bi-eye me-1"></i><?php echo number_format($video['views']); ?></span>
                                        <span><i class="bi bi-hand-thumbs-up me-1"></i><?php echo $video['likes_count']; ?></span>
                                        <span><i class="bi bi-chat me-1"></i><?php echo $video['comments_count']; ?></span>
                                        <span class="small"><?php echo date('m-d', strtotime($video['created_at'])); ?></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- 分页 -->
            <?php if ($totalPages > 1): ?>
                <div class="pagination-wrapper">
                    <nav aria-label="视频分页">
                        <ul class="pagination">
                            <?php if ($currentPage > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $currentPage - 1; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        上一页
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $currentPage - 2); $i <= min($totalPages, $currentPage + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $currentPage ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($currentPage < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $currentPage + 1; ?><?php echo $category ? '&category=' . urlencode($category) : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>">
                                        下一页
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- 登录模态框 -->
    <div class="modal fade" id="loginModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">用户登录</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="loginForm">
                        <div class="mb-3">
                            <label class="form-label">用户名或邮箱</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">密码</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">登录</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- 注册模态框 -->
    <div class="modal fade" id="registerModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">用户注册</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="registerForm">
                        <div class="mb-3">
                            <label class="form-label">用户名</label>
                            <input type="text" class="form-control" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">邮箱</label>
                            <input type="email" class="form-control" name="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">密码</label>
                            <input type="password" class="form-control" name="password" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">确认密码</label>
                            <input type="password" class="form-control" name="confirm_password" required>
                        </div>
                        <button type="submit" class="btn btn-success w-100">注册</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 登录表单处理
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'login');
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('登录失败，请重试');
            });
        });

        // 注册表单处理
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('action', 'register');
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('注册成功，请登录');
                    bootstrap.Modal.getInstance(document.getElementById('registerModal')).hide();
                    bootstrap.Modal.getInstance(document.getElementById('loginModal')).show();
                    this.reset();
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('注册失败，请重试');
            });
        });

        // 退出登录
        function logout() {
            const formData = new FormData();
            formData.append('action', 'logout');
            
            fetch('auth.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }
    </script>
</body>
</html>
