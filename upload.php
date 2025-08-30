<?php
require_once 'config.php';
require_once 'auth.php';

// 检查用户是否已登录
if (!isLoggedIn()) {
    header('Location: index.php');
    exit;
}

$currentUser = getCurrentUser();
$categories = ['娱乐', '教育', '音乐', '游戏', '体育', '科技', '生活', '其他'];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>上传视频 - <?php echo SITE_NAME; ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.7.2/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        .upload-area {
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            padding: 40px;
            text-align: center;
            transition: all 0.3s;
            cursor: pointer;
        }
        .upload-area:hover {
            border-color: #007bff;
            background-color: #f8f9fa;
        }
        .upload-area.dragover {
            border-color: #007bff;
            background-color: #e3f2fd;
        }
        .file-info {
            display: none;
            margin-top: 20px;
        }
        .progress {
            display: none;
            margin-top: 20px;
        }
        .preview-video {
            max-width: 100%;
            max-height: 300px;
            margin-top: 20px;
        }
        .form-container {
            max-width: 800px;
            margin: 0 auto;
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
                    <i class="bi bi-house-door me-1"></i>返回首页
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <div class="form-container">
            <div class="row">
                <div class="col-md-8 mx-auto">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="mb-0">
                                <i class="bi bi-upload me-2"></i>上传视频
                            </h4>
                        </div>
                        <div class="card-body">
                            <form id="uploadForm" enctype="multipart/form-data">
                                <!-- 视频文件上传 -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">选择视频文件</label>
                                    <div class="upload-area" id="uploadArea">
                                        <i class="bi bi-cloud-upload display-4 text-muted"></i>
                                        <p class="mt-3 mb-2">拖拽视频文件到这里，或点击选择文件</p>
                                        <p class="text-muted small">支持格式：MP4, AVI, MOV, WMV, FLV, WEBM | 最大文件大小：500MB</p>
                                        <input type="file" id="videoFile" name="video" accept="video/*" class="d-none" required>
                                        <button type="button" class="btn btn-outline-primary" onclick="document.getElementById('videoFile').click()">
                                            <i class="bi bi-folder2-open me-2"></i>选择文件
                                        </button>
                                    </div>
                                    
                                    <div class="file-info" id="fileInfo">
                                        <div class="alert alert-info">
                                            <div class="d-flex align-items-center">
                                                <i class="bi bi-file-earmark-play me-2"></i>
                                                <div class="flex-grow-1">
                                                    <strong id="fileName"></strong>
                                                    <br>
                                                    <small class="text-muted" id="fileSize"></small>
                                                </div>
                                                <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeFile()">
                                                    <i class="bi bi-x"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="progress" id="progressBar">
                                        <div class="progress-bar" role="progressbar" style="width: 0%"></div>
                                    </div>
                                    
                                    <video id="videoPreview" class="preview-video" controls style="display: none;"></video>
                                </div>

                                <!-- 视频信息表单 -->
                                <div class="row">
                                    <div class="col-md-8">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">视频标题 <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control" name="title" required 
                                                   placeholder="请输入视频标题" maxlength="255">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="mb-3">
                                            <label class="form-label fw-bold">分类</label>
                                            <select class="form-select" name="category">
                                                <?php foreach ($categories as $cat): ?>
                                                    <option value="<?php echo $cat; ?>"><?php echo $cat; ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label fw-bold">视频描述</label>
                                    <textarea class="form-control" name="description" rows="4" 
                                              placeholder="请输入视频描述（可选）"></textarea>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label fw-bold">标签</label>
                                    <input type="text" class="form-control" name="tags" 
                                           placeholder="请输入标签，用逗号分隔（可选）">
                                    <div class="form-text">标签可以帮助其他用户更容易找到你的视频</div>
                                </div>

                                <div class="d-grid gap-2">
                                    <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                        <i class="bi bi-upload me-2"></i>开始上传
                                    </button>
                                    <a href="index.php" class="btn btn-outline-secondary">
                                        <i class="bi bi-arrow-left me-2"></i>取消
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const uploadArea = document.getElementById('uploadArea');
        const videoFile = document.getElementById('videoFile');
        const fileInfo = document.getElementById('fileInfo');
        const fileName = document.getElementById('fileName');
        const fileSize = document.getElementById('fileSize');
        const progressBar = document.getElementById('progressBar');
        const progressBarInner = progressBar.querySelector('.progress-bar');
        const videoPreview = document.getElementById('videoPreview');
        const submitBtn = document.getElementById('submitBtn');
        const uploadForm = document.getElementById('uploadForm');

        // 拖拽上传
        uploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            uploadArea.classList.add('dragover');
        });

        uploadArea.addEventListener('dragleave', () => {
            uploadArea.classList.remove('dragover');
        });

        uploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            uploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                handleFile(files[0]);
            }
        });

        // 点击上传
        uploadArea.addEventListener('click', () => {
            videoFile.click();
        });

        // 文件选择处理
        videoFile.addEventListener('change', (e) => {
            if (e.target.files.length > 0) {
                handleFile(e.target.files[0]);
            }
        });

        // 处理选择的文件
        function handleFile(file) {
            // 检查文件类型
            if (!file.type.startsWith('video/')) {
                alert('请选择视频文件');
                return;
            }

            // 检查文件大小（500MB）
            if (file.size > 500 * 1024 * 1024) {
                alert('文件大小不能超过500MB');
                return;
            }

            // 显示文件信息
            fileName.textContent = file.name;
            fileSize.textContent = formatFileSize(file.size);
            fileInfo.style.display = 'block';

            // 预览视频
            const url = URL.createObjectURL(file);
            videoPreview.src = url;
            videoPreview.style.display = 'block';

            // 启用提交按钮
            submitBtn.disabled = false;
        }

        // 移除文件
        function removeFile() {
            videoFile.value = '';
            fileInfo.style.display = 'none';
            videoPreview.style.display = 'none';
            submitBtn.disabled = true;
            progressBar.style.display = 'none';
            progressBarInner.style.width = '0%';
        }

        // 格式化文件大小
        function formatFileSize(bytes) {
            if (bytes === 0) return '0 Bytes';
            const k = 1024;
            const sizes = ['Bytes', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // 表单提交
        uploadForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            if (!videoFile.files[0]) {
                alert('请选择视频文件');
                return;
            }

            const formData = new FormData(uploadForm);
            formData.append('action', 'upload');

            // 显示进度条
            progressBar.style.display = 'block';
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="bi bi-hourglass-split me-2"></i>上传中...';

            try {
                const response = await fetch('video.php', {
                    method: 'POST',
                    body: formData
                });

                const result = await response.json();

                if (result.success) {
                    alert('视频上传成功！');
                    window.location.href = 'watch.php?id=' + result.video_id;
                } else {
                    alert('上传失败：' + result.message);
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="bi bi-upload me-2"></i>开始上传';
                }
            } catch (error) {
                alert('上传失败，请重试');
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-upload me-2"></i>开始上传';
            }
        });

        // 初始化时禁用提交按钮
        submitBtn.disabled = true;
    </script>
</body>
</html>
