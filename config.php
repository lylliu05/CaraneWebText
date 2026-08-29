<?php
/**
 * CaraneWebTest 数据库配置
 * 适配 wsweb（MariaDB）环境
 */

// 数据库连接参数（wsweb 默认值，按需修改）
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'caraneweb');
define('DB_USER', 'root');
define('DB_PASS', '');

// 会话密钥
define('SESSION_NAME', 'caraneweb_sid');

// 项目信息
define('APP_NAME', 'CaraneWebTest');
define('APP_VERSION', 'v0.2.0');

/**
 * 获取 PDO 连接（单例）
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    }
    return $pdo;
}

/**
 * 启动会话
 */
function start_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_start();
    }
}

/**
 * 判断是否已登录
 */
function is_logged_in(): bool
{
    start_session();
    return !empty($_SESSION['user_id']);
}

/**
 * 重定向
 */
function redirect(string $path): void
{
    header('Location: ' . $path);
    exit;
}

/**
 * 转义输出
 */
function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}
