<?php
/**
 * 任务模块（TaskFlow）— 任务列表页
 *
 * 树形展示所有任务，支持创建、编辑、完成/重新激活、删除。
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/task_repository.php';

start_session();
require_login();

$userId = current_user_id();

// 读取操作结果消息
$message = $_SESSION['task_message'] ?? '';
$messageType = $_SESSION['task_message_type'] ?? '';
unset($_SESSION['task_message'], $_SESSION['task_message_type']);

// 获取任务树
$tree = get_task_tree($userId);
$totalCount = count_tasks($userId, false);
$completedCount = count_tasks($userId, true);
$uncompletedCount = $totalCount - $completedCount;

render_header('任务', 'taskflow');
?>
<main class="container">
    <?php if ($message): ?>
        <div class="alert alert-<?= e($messageType) ?>"><?= e($message) ?></div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <h2 class="page-title">任务管理</h2>
            <p class="page-subtitle">共 <?= $totalCount ?> 项 · 已完成 <?= $completedCount ?> · 待完成 <?= $uncompletedCount ?></p>
        </div>
        <a href="task_form.php" class="btn btn-primary">+ 新建任务</a>
    </div>

    <?php if (empty($tree)): ?>
        <div class="empty-state">
            <p class="empty-icon">📋</p>
            <p class="empty-text">暂无任务</p>
            <p class="empty-hint">点击右上角"新建任务"开始创建</p>
        </div>
    <?php else: ?>
        <div class="task-tree">
            <?php render_task_nodes($tree, 0); ?>
        </div>
    <?php endif; ?>
</main>
<?php
render_footer();

/**
 * 递归渲染任务树节点
 */
function render_task_nodes(array $nodes, int $depth): void
{
    foreach ($nodes as $node) {
        $completedCls = $node['completed'] ? 'task-item completed' : 'task-item';
        $priCls = priority_class($node['priority']);
        $indent = $depth * 24;

        $editHref = 'task_form.php?id=' . $node['id'];
        $toggleHref = 'task_action.php?action=toggle&id=' . $node['id'];
        $deleteHref = 'task_action.php?action=delete&id=' . $node['id'];
        $addChildHref = 'task_form.php?parent_id=' . $node['id'];

        echo '<div class="' . $completedCls . '" style="margin-left:' . $indent . 'px">';
        echo '  <div class="task-main">';
        echo '    <a href="' . $toggleHref . '" class="task-check ' . ($node['completed'] ? 'checked' : '') . '" title="切换完成状态">' . ($node['completed'] ? '✓' : '') . '</a>';
        echo '    <span class="task-priority ' . $priCls . '">' . e(priority_label($node['priority'])) . '</span>';
        echo '    <span class="task-title">' . e($node['title']) . '</span>';
        if ($node['start_date']):
            echo '    <span class="task-date">' . e(format_date($node['start_date'])) . '</span>';
        endif;
        if ($node['due_date']):
            echo '    <span class="task-date task-due">' . e(format_date($node['due_date'])) . '</span>';
        endif;
        echo '    <span class="task-type-tag">' . e(task_type_label($node['task_type'])) . '</span>';
        echo '  </div>';
        echo '  <div class="task-actions">';
        echo '    <a href="' . $addChildHref . '" class="btn-icon" title="添加子任务">＋</a>';
        echo '    <a href="' . $editHref . '" class="btn-icon" title="编辑">✏️</a>';
        echo '    <a href="' . $deleteHref . '" class="btn-icon btn-danger-icon" title="删除" onclick="return confirm(\'确定删除此任务及其子任务？\')">🗑</a>';
        echo '  </div>';
        echo '</div>';

        if (!empty($node['children'])) {
            render_task_nodes($node['children'], $depth + 1);
        }
    }
}
