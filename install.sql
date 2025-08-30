-- 视频分享平台数据库初始化脚本
-- 适用于MySQL 5.7+版本

-- 创建数据库（如果不存在）
CREATE DATABASE IF NOT EXISTS `video_share` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 使用数据库
USE `video_share`;

-- 用户表
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) UNIQUE NOT NULL COMMENT '用户名',
    `email` VARCHAR(100) UNIQUE NOT NULL COMMENT '邮箱',
    `password` VARCHAR(255) NOT NULL COMMENT '密码哈希',
    `avatar` VARCHAR(255) DEFAULT 'default.jpg' COMMENT '头像文件名',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '注册时间',
    `role` ENUM('user', 'moderator', 'admin') DEFAULT 'user' COMMENT '用户角色',
    INDEX `idx_username` (`username`),
    INDEX `idx_email` (`email`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户表';

-- 视频表
CREATE TABLE IF NOT EXISTS `videos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL COMMENT '视频标题',
    `description` TEXT COMMENT '视频描述',
    `filename` VARCHAR(255) NOT NULL COMMENT '视频文件名',
    `thumbnail` VARCHAR(255) COMMENT '缩略图文件名',
    `duration` INT DEFAULT 0 COMMENT '视频时长（秒）',
    `views` INT DEFAULT 0 COMMENT '观看次数',
    `user_id` INT NOT NULL COMMENT '上传用户ID',
    `category` VARCHAR(50) DEFAULT '其他' COMMENT '视频分类',
    `tags` TEXT COMMENT '视频标签',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '上传时间',
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT '更新时间',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    INDEX `idx_title` (`title`),
    INDEX `idx_category` (`category`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_views` (`views`),
    FULLTEXT `idx_search` (`title`, `description`, `tags`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='视频表';

-- 评论表
CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `content` TEXT NOT NULL COMMENT '评论内容',
    `user_id` INT NOT NULL COMMENT '评论用户ID',
    `video_id` INT NOT NULL COMMENT '视频ID',
    `parent_id` INT DEFAULT NULL COMMENT '父评论ID（用于回复）',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '评论时间',
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`video_id`) REFERENCES `videos`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`parent_id`) REFERENCES `comments`(`id`) ON DELETE CASCADE,
    INDEX `idx_video_id` (`video_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_parent_id` (`parent_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='评论表';

-- 点赞表
CREATE TABLE IF NOT EXISTS `likes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL COMMENT '用户ID',
    `video_id` INT NOT NULL COMMENT '视频ID',
    `type` ENUM('like', 'dislike') DEFAULT 'like' COMMENT '点赞类型',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '点赞时间',
    UNIQUE KEY `unique_like` (`user_id`, `video_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`video_id`) REFERENCES `videos`(`id`) ON DELETE CASCADE,
    INDEX `idx_video_id` (`video_id`),
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_type` (`type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='点赞表';

-- 用户收藏表
CREATE TABLE IF NOT EXISTS `favorites` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL COMMENT '用户ID',
    `video_id` INT NOT NULL COMMENT '视频ID',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP COMMENT '收藏时间',
    UNIQUE KEY `unique_favorite` (`user_id`, `video_id`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`video_id`) REFERENCES `videos`(`id`) ON DELETE CASCADE,
    INDEX `idx_user_id` (`user_id`),
    INDEX `idx_video_id` (`video_id`),
    INDEX `idx_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='用户收藏表';

-- 插入默认管理员用户（密码：admin123）
INSERT INTO `users` (`username`, `email`, `password`, `role`) VALUES 
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin')
ON DUPLICATE KEY UPDATE `username` = `username`;

-- 插入示例分类数据
INSERT INTO `videos` (`title`, `description`, `filename`, `category`, `tags`, `user_id`) VALUES 
('欢迎使用视频分享平台', '这是一个示例视频，展示了平台的基本功能。', 'sample.mp4', '其他', '示例,欢迎,介绍', 1)
ON DUPLICATE KEY UPDATE `title` = `title`;

-- 创建视图：视频统计信息
CREATE OR REPLACE VIEW `video_stats` AS
SELECT 
    v.id,
    v.title,
    v.views,
    v.category,
    v.created_at,
    u.username as uploader,
    COUNT(DISTINCT c.id) as comment_count,
    COUNT(DISTINCT CASE WHEN l.type = 'like' THEN l.id END) as like_count,
    COUNT(DISTINCT CASE WHEN l.type = 'dislike' THEN l.id END) as dislike_count,
    COUNT(DISTINCT f.id) as favorite_count
FROM `videos` v
LEFT JOIN `users` u ON v.user_id = u.id
LEFT JOIN `comments` c ON v.id = c.video_id
LEFT JOIN `likes` l ON v.id = l.video_id
LEFT JOIN `favorites` f ON v.id = f.video_id
GROUP BY v.id;

-- 显示创建结果
SHOW TABLES;
SELECT '数据库初始化完成！' as message;
