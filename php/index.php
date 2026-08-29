<?php
/**
 * CaraneWebTest 登录页
 */
require_once __DIR__ . '/config.php';

start_session();

// 已登录则跳转首页
if (is_logged_in()) {
    redirect('home.php');
}

// 读取登录错误信息
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(APP_NAME) ?> · 登录</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="auth-page">
    <div class="auth-card">
        <h1 class="auth-title"><?= e(APP_NAME) ?></h1>
        <p class="auth-subtitle">动态网页演示 · v<?= e(APP_VERSION) ?></p>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="auth-form">
            <div class="form-group">
                <label for="username">用户名</label>
                <input type="text" id="username" name="username"
                       placeholder="请输入用户名" required autofocus>
            </div>
            <div class="form-group">
                <label for="password">密码</label>
                <input type="password" id="password" name="password"
                       placeholder="请输入密码" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">登录</button>
        </form>

        <p class="auth-hint">默认账号：admin / admin123</p>
    </div>
</body>
</html>
