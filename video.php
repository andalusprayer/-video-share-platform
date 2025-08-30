<?php
require_once 'config.php';
require_once 'auth.php';

// 上传视频
function uploadVideo($title, $description, $category, $tags, $videoFile) {
    if (!isLoggedIn()) {
        return ['success' => false, 'message' => '请先登录'];
    }
    
    // 检查文件类型
    $fileExtension = strtolower(pathinfo($videoFile['name'], PATHINFO_EXTENSION));
    if (!in_array($fileExtension, ALLOWED_VIDEO_TYPES)) {
        return ['success' => false, 'message' => '不支持的视频格式'];
    }
    
    // 检查文件大小
    if ($videoFile['size'] > MAX_FILE_SIZE) {
        return ['success' => false, 'message' => '文件大小超过限制'];
    }
    
    // 创建上传目录
    if (!is_dir(UPLOAD_PATH)) {
        mkdir(UPLOAD_PATH, 0755, true);
    }
    
    // 生成唯一文件名
    $filename = uniqid() . '.' . $fileExtension;
    $filepath = UPLOAD_PATH . $filename;
    
    if (move_uploaded_file($videoFile['tmp_name'], $filepath)) {
        $pdo = getDB();
        
        try {
            $stmt = $pdo->prepare("INSERT INTO videos (title, description, filename, category, tags, user_id) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $description, $filename, $category, $tags, $_SESSION['user_id']]);
            
            return ['success' => true, 'message' => '视频上传成功', 'video_id' => $pdo->lastInsertId()];
        } catch (Exception $e) {
            unlink($filepath); // 删除已上传的文件
            return ['success' => false, 'message' => '数据库错误: ' . $e->getMessage()];
        }
    }
    
    return ['success' => false, 'message' => '文件上传失败'];
}

// 获取视频列表
function getVideos($page = 1, $limit = 12, $category = null, $search = null) {
    $pdo = getDB();
    
    $offset = ($page - 1) * $limit;
    $whereClause = "WHERE 1=1";
    $params = [];
    
    if ($category) {
        $whereClause .= " AND category = ?";
        $params[] = $category;
    }
    
    if ($search) {
        $whereClause .= " AND (title LIKE ? OR description LIKE ? OR tags LIKE ?)";
        $searchTerm = "%$search%";
        $params[] = $searchTerm;
        $params[] = $searchTerm;
        $params[] = $searchTerm;
    }
    
    // 获取总数
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM videos $whereClause");
    $countStmt->execute($params);
    $total = $countStmt->fetchColumn();
    
    // 获取视频列表
    $stmt = $pdo->prepare("
        SELECT v.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'like') as likes_count,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'dislike') as dislikes_count,
               (SELECT COUNT(*) FROM comments WHERE video_id = v.id) as comments_count
        FROM videos v
        LEFT JOIN users u ON v.user_id = u.id
        $whereClause
        ORDER BY v.created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $params[] = $limit;
    $params[] = $offset;
    $stmt->execute($params);
    $videos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    return [
        'videos' => $videos,
        'total' => $total,
        'pages' => ceil($total / $limit),
        'current_page' => $page
    ];
}

// 获取单个视频详情
function getVideo($id) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT v.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'like') as likes_count,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'dislike') as dislikes_count,
               (SELECT COUNT(*) FROM comments WHERE video_id = v.id) as comments_count
        FROM videos v
        LEFT JOIN users u ON v.user_id = u.id
        WHERE v.id = ?
    ");
    $stmt->execute([$id]);
    $video = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($video) {
        // 增加观看次数
        $updateStmt = $pdo->prepare("UPDATE videos SET views = views + 1 WHERE id = ?");
        $updateStmt->execute([$id]);
    }
    
    return $video;
}

// 添加评论
function addComment($videoId, $content, $parentId = null) {
    if (!isLoggedIn()) {
        return ['success' => false, 'message' => '请先登录'];
    }
    
    if (empty($content)) {
        return ['success' => false, 'message' => '评论内容不能为空'];
    }
    
    $pdo = getDB();
    
    try {
        $stmt = $pdo->prepare("INSERT INTO comments (content, user_id, video_id, parent_id) VALUES (?, ?, ?, ?)");
        $stmt->execute([$content, $_SESSION['user_id'], $videoId, $parentId]);
        
        return ['success' => true, 'message' => '评论发表成功'];
    } catch (Exception $e) {
        return ['success' => false, 'message' => '评论发表失败: ' . $e->getMessage()];
    }
}

// 获取视频评论
function getComments($videoId) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("
        SELECT c.*, u.username, u.avatar
        FROM comments c
        LEFT JOIN users u ON c.user_id = u.id
        WHERE c.video_id = ?
        ORDER BY c.created_at ASC
    ");
    $stmt->execute([$videoId]);
    
    $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 构建评论树结构
    $commentTree = [];
    $commentMap = [];
    
    foreach ($comments as $comment) {
        $comment['replies'] = [];
        $commentMap[$comment['id']] = $comment;
    }
    
    foreach ($comments as $comment) {
        if ($comment['parent_id']) {
            if (isset($commentMap[$comment['parent_id']])) {
                $commentMap[$comment['parent_id']]['replies'][] = $comment;
            }
        } else {
            $commentTree[] = $comment;
        }
    }
    
    return $commentTree;
}

// 点赞/点踩
function toggleLike($videoId, $type) {
    if (!isLoggedIn()) {
        return ['success' => false, 'message' => '请先登录'];
    }
    
    if (!in_array($type, ['like', 'dislike'])) {
        return ['success' => false, 'message' => '无效的操作类型'];
    }
    
    $pdo = getDB();
    
    try {
        // 检查是否已经点赞/点踩
        $stmt = $pdo->prepare("SELECT * FROM likes WHERE user_id = ? AND video_id = ?");
        $stmt->execute([$_SESSION['user_id'], $videoId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            if ($existing['type'] === $type) {
                // 取消点赞/点踩
                $stmt = $pdo->prepare("DELETE FROM likes WHERE user_id = ? AND video_id = ?");
                $stmt->execute([$_SESSION['user_id'], $videoId]);
                $message = '已取消' . ($type === 'like' ? '点赞' : '点踩');
            } else {
                // 改变类型
                $stmt = $pdo->prepare("UPDATE likes SET type = ? WHERE user_id = ? AND video_id = ?");
                $stmt->execute([$type, $_SESSION['user_id'], $videoId]);
                $message = '已' . ($type === 'like' ? '点赞' : '点踩');
            }
        } else {
            // 新增点赞/点踩
            $stmt = $pdo->prepare("INSERT INTO likes (user_id, video_id, type) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $videoId, $type]);
            $message = '已' . ($type === 'like' ? '点赞' : '点踩');
        }
        
        return ['success' => true, 'message' => $message];
    } catch (Exception $e) {
        return ['success' => false, 'message' => '操作失败: ' . $e->getMessage()];
    }
}

// 收藏/取消收藏
function toggleFavorite($videoId) {
    if (!isLoggedIn()) {
        return ['success' => false, 'message' => '请先登录'];
    }
    
    $pdo = getDB();
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM favorites WHERE user_id = ? AND video_id = ?");
        $stmt->execute([$_SESSION['user_id'], $videoId]);
        
        if ($stmt->fetch()) {
            // 取消收藏
            $stmt = $pdo->prepare("DELETE FROM favorites WHERE user_id = ? AND video_id = ?");
            $stmt->execute([$_SESSION['user_id'], $videoId]);
            return ['success' => true, 'message' => '已取消收藏'];
        } else {
            // 添加收藏
            $stmt = $pdo->prepare("INSERT INTO favorites (user_id, video_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $videoId]);
            return ['success' => true, 'message' => '已添加到收藏'];
        }
    } catch (Exception $e) {
        return ['success' => false, 'message' => '操作失败: ' . $e->getMessage()];
    }
}

// 获取用户收藏
function getUserFavorites($userId, $page = 1, $limit = 12) {
    $pdo = getDB();
    
    $offset = ($page - 1) * $limit;
    
    $stmt = $pdo->prepare("
        SELECT v.*, u.username, u.avatar,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'like') as likes_count,
               (SELECT COUNT(*) FROM likes WHERE video_id = v.id AND type = 'dislike') as dislikes_count,
               (SELECT COUNT(*) FROM comments WHERE video_id = v.id) as comments_count
        FROM favorites f
        LEFT JOIN videos v ON f.video_id = v.id
        LEFT JOIN users u ON v.user_id = u.id
        WHERE f.user_id = ?
        ORDER BY f.created_at DESC
        LIMIT ? OFFSET ?
    ");
    
    $stmt->execute([$userId, $limit, $offset]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 获取分类列表
function getCategories() {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("SELECT DISTINCT category, COUNT(*) as count FROM videos GROUP BY category ORDER BY count DESC");
    $stmt->execute();
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// 处理AJAX请求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    switch ($action) {
        case 'upload':
            $result = uploadVideo(
                $_POST['title'],
                $_POST['description'],
                $_POST['category'],
                $_POST['tags'],
                $_FILES['video']
            );
            echo json_encode($result);
            break;
            
        case 'comment':
            $result = addComment(
                $_POST['video_id'],
                $_POST['content'],
                $_POST['parent_id'] ?? null
            );
            echo json_encode($result);
            break;
            
        case 'like':
            $result = toggleLike($_POST['video_id'], $_POST['type']);
            echo json_encode($result);
            break;
            
        case 'favorite':
            $result = toggleFavorite($_POST['video_id']);
            echo json_encode($result);
            break;
    }
    exit;
}
?>
