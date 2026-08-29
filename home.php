<?php
/**
 * CaraneWebTest 主界面入口（首页 / 数据概览）
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/task_repository.php';

start_session();
require_login();

$userId = current_user_id();

// 统计数据
$totalTasks     = count_tasks($userId, false);
$completedTasks = count_tasks($userId, true);
$uncompleted     = $totalTasks - $completedTasks;

render_header('首页', 'home');
?>
<main class="container">
    <section class="hero">
        <h2><?= e(APP_NAME) ?></h2>
        <p class="hero-desc">
            Web 版 Kairos · 计时与任务管理应用 · <?= e(APP_VERSION) ?>
        </p>
    </section>

    <section class="stats-grid">
        <a href="taskflow.php" class="stat-card">
            <span class="stat-num"><?= $totalTasks ?></span>
            <span class="stat-label">总任务</span>
        </a>
        <a href="taskflow.php" class="stat-card stat-completed">
            <span class="stat-num"><?= $completedTasks ?></span>
            <span class="stat-label">已完成</span>
        </a>
        <a href="taskflow.php" class="stat-card stat-pending">
            <span class="stat-num"><?= $uncompleted ?></span>
            <span class="stat-label">待完成</span>
        </a>
    </section>

    <section class="card">
        <h3>已实现功能</h3>
        <ul class="feature-list">
            <li>✅ 用户登录 / 登出（PHP 会话 + bcrypt）</li>
            <li>✅ 数据库初始化脚本（install.php 一键安装）</li>
            <li>✅ 统一任务管理（CRUD + 树形结构）</li>
            <li>✅ 任务完成 / 重新激活</li>
            <li>✅ 优先级与任务类型</li>
            <li>✅ CSRF 防护</li>
        </ul>
    </section>

    <section class="card">
        <h3>快速入口</h3>
        <div class="quick-actions">
            <a href="taskflow.php" class="btn btn-primary">📋 任务管理</a>
            <a href="task_form.php" class="btn">＋ 新建任务</a>
        </div>
    </section>

    <section class="card">
        <h3>规划中模块</h3>
        <ul class="feature-list">
            <li>📝 计时器（倒计时 / 正计时）</li>
            <li>📝 思维导图（D3.js 树形可视化）</li>
            <li>📝 甘特图（任务排期可视化）</li>
            <li>📝 数据看板（热力色带 + 今日推荐）</li>
            <li>📝 备忘录（块编辑器）</li>
        </ul>
    </section>

    <section class="card">
        <h3>服务器信息</h3>
        <table class="info-table">
            <tr><th>PHP 版本</th><td><?= e(PHP_VERSION) ?></td></tr>
            <tr><th>服务器软件</th><td><?= e($_SERVER['SERVER_SOFTWARE'] ?? '未知') ?></td></tr>
            <tr><th>当前时间</th><td><?= e(date('Y-m-d H:i:s')) ?></td></tr>
        </table>
    </section>
</main>
<?php
render_footer();
