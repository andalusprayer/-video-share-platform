<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'video.php';

// 检查用户是否已登录
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$currentUser = getCurrentUser();

// 获取分页参数
$page = max(1, intval($_GET['page'] ?? 1));
$limit = 12;

// 获取用户收藏的视频
$favorites = getUserFavorites($currentUser['id'], $page, $limit);

// 计算总页数（这里简化处理，实际应该查询总数）
$totalFavorites = count($favorites);
$totalPages = ceil($totalFavorites / $limit);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的收藏 - <?php echo SITE_NAME; ?></title>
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
        .page-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            margin-bottom: 30px;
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
        .empty-state {
            text-align: center;
            padding: 60px 20px;
        }
        .empty-state i {
            font-size: 4rem;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        .favorite-actions {
            position: absolute;
            top: 10px;
            right: 10px;
            z-index: 10;
        }
        .remove-favorite {
            background: rgba(220, 53, 69, 0.9);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
        }
        .remove-favorite:hover {
            background: rgba(220, 53, 69, 1);
            transform: scale(1.1);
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
            <div class="navbar-nav ms-auto">
                <a class="nav-link" href="index.php">
                    <i class="bi bi-house-door me-1"></i>首页
                </a>
                <a class="nav-link" href="upload.php">
                    <i class="bi bi-upload me-1"></i>上传
                </a>
                <div class="nav-item dropdown">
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
                </div>
            </div>
        </div>
    </nav>

    <!-- 页面头部 -->
    <div class="page-header">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h1 class="display-5 mb-3">
                        <i class="bi bi-heart-fill me-3"></i>我的收藏
                    </h1>
                    <p class="lead mb-0">这里收藏了你喜欢的视频内容</p>
                </div>
                <div class="col-md-4 text-md-end">
                    <div class="d-flex align-items-center justify-content-md-end">
                        <div class="text-center me-4">
                            <div class="h3 mb-0"><?php echo $totalFavorites; ?></div>
                            <small>收藏视频</small>
                        </div>
                        <div class="text-center">
                            <div class="h3 mb-0"><?php echo $currentUser['role']; ?></div>
                            <small>用户等级</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <?php if (empty($favorites)): ?>
            <div class="empty-state">
                <i class="bi bi-heart"></i>
                <h3 class="text-muted">还没有收藏任何视频</h3>
                <p class="text-muted mb-4">浏览视频时，点击心形图标即可收藏喜欢的视频</p>
                <a href="index.php" class="btn btn-primary btn-lg">
                    <i class="bi bi-search me-2"></i>去发现视频
                </a>
            </div>
        <?php else: ?>
            <!-- 收藏视频网格 -->
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 row-cols-xl-4 g-4">
                <?php foreach ($favorites as $video): ?>
                    <div class="col">
                        <div class="card video-card h-100 position-relative">
                            <!-- 移除收藏按钮 -->
                            <div class="favorite-actions">
                                <button class="remove-favorite" onclick="removeFavorite(<?php echo $video['id']; ?>, this)">
                                    <i class="bi bi-x"></i>
                                </button>
                            </div>
                            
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
                <div class="d-flex justify-content-center mt-5">
                    <nav aria-label="收藏视频分页">
                        <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>">
                                        <i class="bi bi-chevron-left"></i> 上一页
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i === $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>">
                                        下一页 <i class="bi bi-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // 移除收藏
        function removeFavorite(videoId, button) {
            if (!confirm('确定要取消收藏这个视频吗？')) {
                return;
            }

            const formData = new FormData();
            formData.append('action', 'favorite');
            formData.append('video_id', videoId);

            fetch('video.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 移除视频卡片
                    const videoCard = button.closest('.col');
                    videoCard.style.opacity = '0';
                    videoCard.style.transform = 'scale(0.8)';
                    setTimeout(() => {
                        videoCard.remove();
                        
                        // 检查是否还有视频
                        const remainingVideos = document.querySelectorAll('.video-card').length;
                        if (remainingVideos === 0) {
                            location.reload(); // 刷新页面显示空状态
                        }
                    }, 300);
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('操作失败，请重试');
            });
        }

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
                    location.href = 'index.php';
                }
            });
        }
    </script>
</body>
</html>
