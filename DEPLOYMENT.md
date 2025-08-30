# 🚀 部署指南

## GitHub部署步骤

### 1. 创建GitHub仓库

1. 登录 [GitHub](https://github.com)
2. 点击右上角 "+" 号，选择 "New repository"
3. 填写仓库名称（建议：`video-sharing-platform`）
4. 选择公开或私有
5. 不要勾选 "Initialize this repository with a README"
6. 点击 "Create repository"

### 2. 连接本地仓库到GitHub

```bash
# 添加远程仓库（替换 YOUR_USERNAME 和 REPO_NAME）
git remote add origin https://github.com/YOUR_USERNAME/REPO_NAME.git

# 推送到GitHub
git branch -M main
git push -u origin main
```

### 3. 后续更新

```bash
# 添加修改的文件
git add .

# 提交更改
git commit -m "更新说明"

# 推送到GitHub
git push
```

## 服务器部署步骤

### 1. 下载项目

```bash
# 从GitHub克隆项目
git clone https://github.com/YOUR_USERNAME/REPO_NAME.git

# 或者下载ZIP文件并解压
```

### 2. 配置数据库

1. 复制配置文件：
   ```bash
   cp config.example.php config.php
   ```

2. 编辑 `config.php`，填入您的数据库信息：
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'your_database_name');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   define('DB_PORT', '3306');
   ```

### 3. 设置文件权限

```bash
# 设置上传目录可写
chmod 755 uploads/
chmod 644 uploads/.htaccess

# 设置配置文件可读
chmod 644 config.php
```

### 4. 创建数据库

1. 在您的数据库管理面板中创建新数据库
2. 导入 `install.sql` 文件或使用安装向导

### 5. 访问安装向导

在浏览器中访问：`http://您的域名/install.php`

## 环境要求

- **PHP**: 7.4 或更高版本
- **MySQL**: 5.7 或更高版本
- **扩展**: PDO, PDO_MySQL, mbstring
- **服务器**: Apache 或 Nginx

## 常见问题

### 数据库连接失败
- 检查数据库配置信息
- 确认数据库服务正在运行
- 验证数据库用户权限

### 文件上传失败
- 检查 `uploads/` 目录权限
- 确认PHP上传限制设置
- 验证文件大小限制

### 页面显示错误
- 检查PHP错误日志
- 确认所有必需文件已上传
- 验证文件权限设置

## 安全建议

1. **生产环境**：
   - 设置 `DEBUG_MODE = false`
   - 使用强密码
   - 定期备份数据库

2. **文件权限**：
   - 配置文件设置为644
   - 上传目录设置为755
   - 避免设置777权限

3. **数据库安全**：
   - 使用专用数据库用户
   - 限制数据库用户权限
   - 定期更新密码

## 技术支持

如果遇到问题，请：
1. 查看错误日志
2. 检查配置文件
3. 验证环境要求
4. 在GitHub上提交Issue

---

**注意**: 部署前请确保已备份重要数据！
