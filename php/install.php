<?php
/**
 * CaraneWebTest 安装脚本
 * 一键创建数据库、数据表、默认用户（密码哈希由 PHP 实时生成）
 *
 * 使用方法：浏览器访问 http://localhost:8080/install.php
 * 安装完成后请删除本文件。
 */
require_once __DIR__ . '/config.php';

$messages = [];
$success  = true;

try {
    // 1. 连接数据库服务器（不指定库名）
    $dsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $messages[] = '✅ 数据库服务器连接成功';

    // 2. 创建数据库
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "`
                DEFAULT CHARACTER SET utf8mb4
                DEFAULT COLLATE utf8mb4_unicode_ci");
    $messages[] = '✅ 数据库 `' . DB_NAME . '` 已创建';

    // 3. 选择数据库
    $pdo->exec("USE `" . DB_NAME . "`");

    // 4. 创建 users 表
    $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
        `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `username`   VARCHAR(32)  NOT NULL,
        `password`   VARCHAR(255) NOT NULL,
        `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        UNIQUE KEY `uk_username` (`username`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = '✅ 数据表 `users` 已创建';

    // 5. 创建 unified_tasks 统一任务表（v2）
    $pdo->exec("CREATE TABLE IF NOT EXISTS `unified_tasks` (
        `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
        `user_id`     INT UNSIGNED NOT NULL COMMENT '所属用户',
        `title`       VARCHAR(255) NOT NULL COMMENT '任务标题',
        `task_type`   VARCHAR(20)  NOT NULL DEFAULT 'NORMAL' COMMENT '任务类型',
        `priority`    VARCHAR(10)  NOT NULL DEFAULT 'NONE' COMMENT '优先级',
        `parent_id`   INT UNSIGNED NULL COMMENT '父任务 ID',
        `start_date`  DATE         NULL COMMENT '开始日期',
        `due_date`    DATE         NULL COMMENT '截止日期',
        `completed`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '完成状态',
        `sort_order`  INT          NOT NULL DEFAULT 0 COMMENT '排序序号',
        `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `idx_user` (`user_id`),
        KEY `idx_parent` (`parent_id`),
        KEY `idx_user_date` (`user_id`, `start_date`),
        CONSTRAINT `fk_task_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
        CONSTRAINT `fk_task_parent` FOREIGN KEY (`parent_id`) REFERENCES `unified_tasks` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $messages[] = '✅ 数据表 `unified_tasks` 已创建（v2 统一任务表）';

    // 6. 插入默认用户 admin / admin123（哈希由 PHP password_hash 生成）
    $stmt = $pdo->prepare('SELECT COUNT(*) AS cnt FROM users WHERE username = ?');
    $stmt->execute(['admin']);
    $exists = (int) $stmt->fetchColumn();

    if ($exists === 0) {
        $hash = password_hash('admin123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT INTO users (username, password) VALUES (?, ?)');
        $stmt->execute(['admin', $hash]);
        $messages[] = '✅ 默认用户已创建（admin / admin123）';
    } else {
        $messages[] = 'ℹ️ 默认用户 admin 已存在，跳过创建';
    }

    $messages[] = '';
    $messages[] = '🎉 安装完成！请删除 install.php 文件，然后访问 index.php 登录。';
} catch (PDOException $ex) {
    $success   = false;
    $messages[] = '❌ 安装失败：' . $ex->getMessage();
    $messages[] = '请检查 config.php 中的数据库连接参数是否与 wsweb 一致。';
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> · 安装</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-card" style="max-width:520px;">
        <h1 class="auth-title"><?= e(APP_NAME) ?> 安装向导</h1>
        <p class="auth-subtitle">一键初始化数据库与默认用户</p>

        <div class="card" style="box-shadow:none;border:1px solid var(--color-border);margin-top:8px;">
            <?php foreach ($messages as $msg): ?>
                <p style="margin-bottom:6px;"><?= e($msg) ?></p>
            <?php endforeach; ?>
        </div>

        <?php if ($success): ?>
            <a href="index.php" class="btn btn-primary btn-block" style="margin-top:18px;">
                前往登录页
            </a>
        <?php else: ?>
            <a href="install.php" class="btn btn-block" style="margin-top:18px;">
                重新尝试
            </a>
        <?php endif; ?>
    </div>
</body>
</html>
