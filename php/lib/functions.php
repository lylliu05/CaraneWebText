<?php
/**
 * CaraneWebTest 公共辅助函数库
 *
 * 提供页面布局、日期处理、优先级/类型标签等通用辅助函数。
 * 依赖 config.php 中的基础函数（e / redirect / current_user_id 等）。
 */

/**
 * 渲染 HTML 头部（含顶栏与底部导航）
 *
 * @param string $title       页面标题
 * @param string $activeNav   当前激活的导航项：home / taskflow / mindmap / gantt / dashboard
 */
function render_header(string $title, string $activeNav = 'home'): void
{
    $appName = APP_NAME;
    $version = APP_VERSION;
    $username = current_username();
    $nav = $activeNav;

    // 底部导航项
    $navItems = [
        'home'     => ['label' => '首页', 'href' => 'home.php', 'icon' => '🏠'],
        'taskflow' => ['label' => '任务', 'href' => 'taskflow.php', 'icon' => '📋'],
        'mindmap'  => ['label' => '导图', 'href' => '#', 'icon' => '🌳'],
        'gantt'    => ['label' => '甘特', 'href' => '#', 'icon' => '📊'],
        'dashboard'=> ['label' => '数据', 'href' => '#', 'icon' => '📈'],
    ];

    echo <<<HTML
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$title} · {$appName}</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="app-page">
    <header class="topbar">
        <span class="topbar-brand">{$appName}</span>
        <div class="topbar-right">
            <span class="topbar-user">👤 {$username}</span>
            <a href="logout.php" class="btn btn-sm">退出</a>
        </div>
    </header>
HTML;

    echo '<nav class="bottom-nav"><div class="bottom-nav-inner">';
    foreach ($navItems as $key => $item) {
        $cls = $key === $nav ? 'nav-item active' : 'nav-item';
        $href = $item['href'];
        $icon = $item['icon'];
        $label = $item['label'];
        echo "<a href=\"{$href}\" class=\"{$cls}\"><span class=\"nav-icon\">{$icon}</span><span class=\"nav-label\">{$label}</span></a>";
    }
    echo '</div></nav>';
}

/**
 * 渲染页面底部
 */
function render_footer(): void
{
    $appName = APP_NAME;
    $version = APP_VERSION;
    echo <<<HTML
    <footer class="footer">
        {$appName} {$version} · Powered by wsweb
    </footer>
</body>
</html>
HTML;
}

/**
 * 优先级转中文标签
 */
function priority_label(string $priority): string
{
    $map = [
        'NONE'   => '无',
        'LOW'    => '低',
        'MEDIUM' => '中',
        'HIGH'   => '高',
    ];
    return $map[$priority] ?? $priority;
}

/**
 * 优先级转 CSS 类名
 */
function priority_class(string $priority): string
{
    $map = [
        'NONE'   => 'pri-none',
        'LOW'    => 'pri-low',
        'MEDIUM' => 'pri-medium',
        'HIGH'   => 'pri-high',
    ];
    return $map[$priority] ?? 'pri-none';
}

/**
 * 任务类型转中文标签
 */
function task_type_label(string $type): string
{
    $map = [
        'NORMAL'        => '普通任务',
        'PROJECT_TASK'  => '项目任务',
        'HABIT_TRACKER' => '习惯养成',
    ];
    return $map[$type] ?? $type;
}

/**
 * 格式化日期显示（yyyy-MM-dd → MM月dd日）
 */
function format_date(?string $date): string
{
    if (!$date || $date === '0000-00-00') {
        return '';
    }
    $ts = strtotime($date);
    return $ts ? date('n月j日', $ts) : '';
}

/**
 * 获取今天的日期字符串（yyyy-MM-dd）
 */
function today_str(): string
{
    return date('Y-m-d');
}

/**
 * 生成 CSRF Token 并存入会话
 */
function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * 校验 CSRF Token
 */
function verify_csrf(string $token): bool
{
    start_session();
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * 渲染 CSRF 隐藏字段
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * 缩进生成器（用于树形渲染）
 */
function indent(int $depth): string
{
    return str_repeat('    ', $depth);
}
