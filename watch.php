<?php
require_once 'config.php';
require_once 'auth.php';
require_once 'video.php';

// 获取视频ID
$videoId = intval($_GET['id'] ?? 0);
if (!$videoId) {
    header('Location: index.php');
    exit;
}

// 获取视频信息
$video = getVideo($videoId);
if (!$video) {
    header('Location: index.php');
    exit;
}

// 获取视频评论
$comments = getComments($videoId);

// 获取相关视频推荐
$pdo = getDB();
$stmt = $pdo->prepare("
    SELECT v.*, u.username, u.avatar,
           (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'like') as likes_count,
           (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'dislike') as dislikes_count,
           (SELECT COUNT(*) FROM comments WHERE video_id = v.id) as comments_count
    FROM videos v
    LEFT JOIN users u ON v.user_id = u.id
    WHERE v.id != ? AND (v.category = ? OR v.user_id = ?)
    ORDER BY v.views DESC, v.created_at DESC
    LIMIT 6
");
$stmt->execute([$videoId, $video['category'], $video['user_id']]);
$relatedVideos = $stmt->fetchAll(PDO::FETCH_ASSOC);

$currentUser = getCurrentUser();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($video['title']); ?> - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://vjs.zencdn.net/7.20.3/video-js.css" rel="stylesheet">
    <style>
        .video-container {
            position: relative;
            width: 100%;
            background: #000;
            border-radius: 8px;
            overflow: hidden;
        }
        .video-js {
            width: 100%;
            height: auto;
            aspect-ratio: 16/9;
        }
        .video-info {
            background: #f8f9fa;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
        }
        .video-stats {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 5px;
            color: #6c757d;
        }
        .action-buttons {
            display: flex;
            gap: 10px;
            margin: 15px 0;
            flex-wrap: wrap;
        }
        .btn-action {
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 8px 16px;
            border-radius: 20px;
        }
        .btn-action.active {
            background-color: #007bff;
            color: white;
            border-color: #007bff;
        }
        .comment-section {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .comment-form {
            margin-bottom: 30px;
        }
        .comment-item {
            border-bottom: 1px solid #e9ecef;
            padding: 15px 0;
        }
        .comment-item:last-child {
            border-bottom: none;
        }
        .comment-header {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
        }
        .comment-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
        .comment-meta {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .comment-time {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .comment-content {
            margin-left: 42px;
            line-height: 1.5;
        }
        .comment-actions {
            margin-left: 42px;
            margin-top: 8px;
        }
        .comment-actions button {
            background: none;
            border: none;
            color: #6c757d;
            font-size: 0.9rem;
            cursor: pointer;
            padding: 0;
            margin-right: 15px;
        }
        .comment-actions button:hover {
            color: #007bff;
        }
        .reply-form {
            margin-left: 42px;
            margin-top: 10px;
            display: none;
        }
        .related-videos {
            background: white;
            border-radius: 8px;
            padding: 20px;
            margin-top: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .related-video-item {
            display: flex;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .related-video-item:last-child {
            border-bottom: none;
        }
        .related-video-thumbnail {
            width: 120px;
            height: 68px;
            object-fit: cover;
            border-radius: 4px;
        }
        .related-video-info {
            flex: 1;
        }
        .related-video-title {
            font-weight: 500;
            margin-bottom: 5px;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .related-video-meta {
            color: #6c757d;
            font-size: 0.9rem;
        }
        .user-avatar {
            width: 32px;
            height: 32px;
            border-radius: 50%;
            object-fit: cover;
        }
        .tags-container {
            margin: 15px 0;
        }
        .tag {
            display: inline-block;
            background: #e9ecef;
            color: #495057;
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 0.9rem;
            margin-right: 8px;
            margin-bottom: 5px;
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
                <?php if (isLoggedIn()): ?>
                    <a class="nav-link" href="upload.php">
                        <i class="bi bi-upload me-1"></i>上传
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="row">
            <!-- 主视频区域 -->
            <div class="col-lg-8">
                <!-- 视频播放器 -->
                <div class="video-container">
                    <video id="videoPlayer" class="video-js vjs-default-skin" controls preload="auto" data-setup="{}">
                        <source src="uploads/<?php echo $video['filename']; ?>" type="video/mp4">
                        <p class="vjs-no-js">您的浏览器不支持HTML5视频播放</p>
                    </video>
                </div>

                <!-- 视频信息 -->
                <div class="video-info">
                    <h1 class="h4 mb-3"><?php echo htmlspecialchars($video['title']); ?></h1>
                    
                    <div class="video-stats">
                        <div class="stat-item">
                            <i class="bi bi-eye"></i>
                            <span><?php echo number_format($video['views']); ?> 次观看</span>
                        </div>
                        <div class="stat-item">
                            <i class="bi bi-calendar3"></i>
                            <span><?php echo date('Y年m月d日', strtotime($video['created_at'])); ?></span>
                        </div>
                        <div class="stat-item">
                            <i class="bi bi-tag"></i>
                            <span><?php echo htmlspecialchars($video['category']); ?></span>
                        </div>
                    </div>

                    <?php if ($video['tags']): ?>
                        <div class="tags-container">
                            <?php foreach (explode(',', $video['tags']) as $tag): ?>
                                <span class="tag"><?php echo htmlspecialchars(trim($tag)); ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($video['description']): ?>
                        <div class="mt-3">
                            <h6>视频描述：</h6>
                            <p class="mb-0"><?php echo nl2br(htmlspecialchars($video['description'])); ?></p>
                        </div>
                    <?php endif; ?>

                    <!-- 操作按钮 -->
                    <div class="action-buttons">
                        <button class="btn btn-outline-primary btn-action" id="likeBtn" onclick="toggleLike('like')">
                            <i class="bi bi-hand-thumbs-up"></i>
                            <span id="likeCount"><?php echo $video['likes_count']; ?></span>
                        </button>
                        <button class="btn btn-outline-primary btn-action" id="dislikeBtn" onclick="toggleLike('dislike')">
                            <i class="bi bi-hand-thumbs-down"></i>
                            <span id="dislikeCount"><?php echo $video['dislikes_count']; ?></span>
                        </button>
                        <button class="btn btn-outline-primary btn-action" id="favoriteBtn" onclick="toggleFavorite()">
                            <i class="bi bi-heart"></i>
                            收藏
                        </button>
                        <button class="btn btn-outline-primary btn-action" onclick="shareVideo()">
                            <i class="bi bi-share"></i>
                            分享
                        </button>
                    </div>

                    <!-- 上传者信息 -->
                    <div class="d-flex align-items-center mt-3">
                        <img src="assets/avatars/<?php echo $video['avatar']; ?>" 
                             class="user-avatar me-3" alt="用户头像">
                        <div>
                            <h6 class="mb-1"><?php echo htmlspecialchars($video['username']); ?></h6>
                            <small class="text-muted">上传于 <?php echo date('Y年m月d日', strtotime($video['created_at'])); ?></small>
                        </div>
                    </div>
                </div>

                <!-- 评论区域 -->
                <div class="comment-section">
                    <h5 class="mb-4">
                        <i class="bi bi-chat-dots me-2"></i>
                        评论 (<?php echo count($comments); ?>)
                    </h5>

                    <?php if (isLoggedIn()): ?>
                        <div class="comment-form">
                            <form id="commentForm">
                                <div class="mb-3">
                                    <textarea class="form-control" id="commentContent" rows="3" 
                                              placeholder="写下你的评论..." required></textarea>
                                </div>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-send me-2"></i>发表评论
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle me-2"></i>
                            请<a href="#" data-bs-toggle="modal" data-bs-target="#loginModal">登录</a>后发表评论
                        </div>
                    <?php endif; ?>

                    <!-- 评论列表 -->
                    <div id="commentsList">
                        <?php if (empty($comments)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-chat display-6"></i>
                                <p class="mt-3">还没有评论，快来抢沙发吧！</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment-item" data-comment-id="<?php echo $comment['id']; ?>">
                                    <div class="comment-header">
                                        <img src="assets/avatars/<?php echo $comment['avatar']; ?>" 
                                             class="comment-avatar" alt="用户头像">
                                        <div class="flex-grow-1">
                                            <div class="comment-meta">
                                                <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                                <span class="comment-time"><?php echo date('m月d日 H:i', strtotime($comment['created_at'])); ?></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="comment-content">
                                        <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                                    </div>
                                    <?php if (isLoggedIn()): ?>
                                        <div class="comment-actions">
                                            <button type="button" onclick="showReplyForm(<?php echo $comment['id']; ?>)">
                                                回复
                                            </button>
                                        </div>
                                        <div class="reply-form" id="replyForm<?php echo $comment['id']; ?>">
                                            <form class="reply-form-inner">
                                                <div class="input-group">
                                                    <input type="text" class="form-control" 
                                                           placeholder="回复 @<?php echo htmlspecialchars($comment['username']); ?>" 
                                                           id="replyContent<?php echo $comment['id']; ?>" required>
                                                    <button class="btn btn-outline-primary" type="button" 
                                                            onclick="submitReply(<?php echo $comment['id']; ?>)">
                                                        回复
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php endif; ?>

                                    <!-- 回复列表 -->
                                    <?php if (!empty($comment['replies'])): ?>
                                        <div class="ms-4 mt-3">
                                            <?php foreach ($comment['replies'] as $reply): ?>
                                                <div class="comment-item">
                                                    <div class="comment-header">
                                                        <img src="assets/avatars/<?php echo $reply['avatar']; ?>" 
                                                             class="comment-avatar" alt="用户头像">
                                                        <div class="flex-grow-1">
                                                            <div class="comment-meta">
                                                                <strong><?php echo htmlspecialchars($reply['username']); ?></strong>
                                                                <span class="comment-time"><?php echo date('m月d日 H:i', strtotime($reply['created_at'])); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="comment-content">
                                                        <?php echo nl2br(htmlspecialchars($reply['content'])); ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- 侧边栏 -->
            <div class="col-lg-4">
                <!-- 相关视频 -->
                <div class="related-videos">
                    <h5 class="mb-3">
                        <i class="bi bi-collection-play me-2"></i>相关视频
                    </h5>
                    
                    <?php if (empty($relatedVideos)): ?>
                        <p class="text-muted">暂无相关视频</p>
                    <?php else: ?>
                        <?php foreach ($relatedVideos as $related): ?>
                            <a href="watch.php?id=<?php echo $related['id']; ?>" class="text-decoration-none">
                                <div class="related-video-item">
                                    <img src="assets/thumbnails/<?php echo $related['thumbnail'] ?: 'default.jpg'; ?>" 
                                         class="related-video-thumbnail" alt="视频缩略图">
                                    <div class="related-video-info">
                                        <div class="related-video-title text-dark">
                                            <?php echo htmlspecialchars($related['title']); ?>
                                        </div>
                                        <div class="related-video-meta">
                                            <div><?php echo htmlspecialchars($related['username']); ?></div>
                                            <div><?php echo number_format($related['views']); ?> 次观看</div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://vjs.zencdn.net/7.20.3/video.min.js"></script>
    <script>
        // 初始化视频播放器
        const player = videojs('videoPlayer', {
            fluid: true,
            responsive: true
        });

        // 点赞/点踩功能
        function toggleLike(type) {
            <?php if (!isLoggedIn()): ?>
                alert('请先登录');
                return;
            <?php endif; ?>

            const formData = new FormData();
            formData.append('action', 'like');
            formData.append('video_id', <?php echo $videoId; ?>);
            formData.append('type', type);

            fetch('video.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // 更新按钮状态和计数
                    const likeBtn = document.getElementById('likeBtn');
                    const dislikeBtn = document.getElementById('dislikeBtn');
                    const likeCount = document.getElementById('likeCount');
                    const dislikeCount = document.getElementById('dislikeCount');

                    if (type === 'like') {
                        likeBtn.classList.toggle('active');
                        likeCount.textContent = parseInt(likeCount.textContent) + (likeBtn.classList.contains('active') ? 1 : -1);
                    } else {
                        dislikeBtn.classList.toggle('active');
                        dislikeCount.textContent = parseInt(dislikeCount.textContent) + (dislikeBtn.classList.contains('active') ? 1 : -1);
                    }

                    // 如果点击了不同类型的按钮，取消另一个
                    if (type === 'like' && dislikeBtn.classList.contains('active')) {
                        dislikeBtn.classList.remove('active');
                        dislikeCount.textContent = parseInt(dislikeCount.textContent) - 1;
                    } else if (type === 'dislike' && likeBtn.classList.contains('active')) {
                        likeBtn.classList.remove('active');
                        likeCount.textContent = parseInt(likeCount.textContent) - 1;
                    }
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('操作失败，请重试');
            });
        }

        // 收藏功能
        function toggleFavorite() {
            <?php if (!isLoggedIn()): ?>
                alert('请先登录');
                return;
            <?php endif; ?>

            const formData = new FormData();
            formData.append('action', 'favorite');
            formData.append('video_id', <?php echo $videoId; ?>);

            fetch('video.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const favoriteBtn = document.getElementById('favoriteBtn');
                    favoriteBtn.classList.toggle('active');
                    favoriteBtn.innerHTML = favoriteBtn.classList.contains('active') ? 
                        '<i class="bi bi-heart-fill"></i> 已收藏' : 
                        '<i class="bi bi-heart"></i> 收藏';
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('操作失败，请重试');
            });
        }

        // 分享功能
        function shareVideo() {
            const url = window.location.href;
            const title = '<?php echo addslashes($video['title']); ?>';
            
            if (navigator.share) {
                navigator.share({
                    title: title,
                    url: url
                });
            } else {
                // 复制链接到剪贴板
                navigator.clipboard.writeText(url).then(() => {
                    alert('链接已复制到剪贴板');
                }).catch(() => {
                    // 降级方案
                    const textArea = document.createElement('textarea');
                    textArea.value = url;
                    document.body.appendChild(textArea);
                    textArea.select();
                    document.execCommand('copy');
                    document.body.removeChild(textArea);
                    alert('链接已复制到剪贴板');
                });
            }
        }

        // 评论功能
        <?php if (isLoggedIn()): ?>
        document.getElementById('commentForm').addEventListener('submit', function(e) {
            e.preventDefault();
            
            const content = document.getElementById('commentContent').value.trim();
            if (!content) {
                alert('请输入评论内容');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'comment');
            formData.append('video_id', <?php echo $videoId; ?>);
            formData.append('content', content);

            fetch('video.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // 刷新页面显示新评论
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('评论发表失败，请重试');
            });
        });

        // 显示回复表单
        function showReplyForm(commentId) {
            const replyForm = document.getElementById('replyForm' + commentId);
            replyForm.style.display = replyForm.style.display === 'block' ? 'none' : 'block';
        }

        // 提交回复
        function submitReply(commentId) {
            const content = document.getElementById('replyContent' + commentId).value.trim();
            if (!content) {
                alert('请输入回复内容');
                return;
            }

            const formData = new FormData();
            formData.append('action', 'comment');
            formData.append('video_id', <?php echo $videoId; ?>);
            formData.append('content', content);
            formData.append('parent_id', commentId);

            fetch('video.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload(); // 刷新页面显示新回复
                } else {
                    alert(data.message);
                }
            })
            .catch(error => {
                alert('回复发表失败，请重试');
            });
        }
        <?php endif; ?>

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
    </script>
</body>
</html>
