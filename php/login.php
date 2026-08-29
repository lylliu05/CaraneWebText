<?php
/**
 * CaraneWebTest 登录处理
 */
require_once __DIR__ . '/config.php';

start_session();

// 仅处理 POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('index.php');
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = '用户名和密码不能为空';
    redirect('index.php');
}

try {
    $stmt = db()->prepare('SELECT id, username, password FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
} catch (PDOException $ex) {
    $_SESSION['login_error'] = '数据库连接失败：' . $ex->getMessage();
    redirect('index.php');
}

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = '用户名或密码错误';
    redirect('index.php');
}

// 登录成功，写入会话
session_regenerate_id(true);
$_SESSION['user_id']   = $user['id'];
$_SESSION['username']  = $user['username'];

redirect('home.php');
