<?php
/**
 * 任务表单页 — 创建 / 编辑任务
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/task_repository.php';

start_session();
require_login();

$userId = current_user_id();

// 判断是编辑还是新建
$taskId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$parentId = isset($_GET['parent_id']) ? (int) $_GET['parent_id'] : 0;
$isEdit = $taskId > 0;

$task = null;
if ($isEdit) {
    $task = get_task($taskId, $userId);
    if (!$task) {
        $_SESSION['task_message'] = '任务不存在';
        $_SESSION['task_message_type'] = 'error';
        redirect('taskflow.php');
    }
}

// 获取父任务信息（用于显示面包屑）
$parentTask = null;
if ($parentId > 0) {
    $parentTask = get_task($parentId, $userId);
    if (!$parentTask) {
        $_SESSION['task_message'] = '父任务不存在';
        $_SESSION['task_message_type'] = 'error';
        redirect('taskflow.php');
    }
} elseif ($task && $task['parent_id']) {
    $parentTask = get_task($task['parent_id'], $userId);
}

// 表单字段默认值
$formTitle    = $task['title'] ?? '';
$formTaskType = $task['task_type'] ?? 'NORMAL';
$formPriority = $task['priority'] ?? 'NONE';
$formStartDate = $task['start_date'] ?? '';
$formDueDate  = $task['due_date'] ?? '';
$formParentId = $task['parent_id'] ?? ($parentId > 0 ? $parentId : '');

render_header($isEdit ? '编辑任务' : '新建任务', 'taskflow');
?>
<main class="container container-narrow">
    <div class="page-header">
        <h2 class="page-title"><?= $isEdit ? '编辑任务' : '新建任务' ?></h2>
        <a href="taskflow.php" class="btn btn-sm">← 返回列表</a>
    </div>

    <?php if ($parentTask): ?>
        <div class="breadcrumb">
            <span>父任务：</span>
            <a href="task_form.php?id=<?= $parentTask['id'] ?>" class="breadcrumb-link">
                <?= e($parentTask['title']) ?>
            </a>
        </div>
    <?php endif; ?>

    <form method="post" action="task_action.php" class="task-form card">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="<?= $isEdit ? 'update' : 'create' ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="id" value="<?= $taskId ?>">
        <?php endif; ?>
        <?php if ($formParentId): ?>
            <input type="hidden" name="parent_id" value="<?= $formParentId ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="title">任务标题 <span class="required">*</span></label>
            <input type="text" id="title" name="title" value="<?= e($formTitle) ?>"
                   placeholder="请输入任务标题" required autofocus maxlength="255">
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="task_type">任务类型</label>
                <select id="task_type" name="task_type">
                    <?php
                    $types = ['NORMAL' => '普通任务', 'PROJECT_TASK' => '项目任务', 'HABIT_TRACKER' => '习惯养成'];
                    foreach ($types as $value => $label):
                        $sel = $formTaskType === $value ? 'selected' : '';
                        echo "<option value=\"$value\" $sel>$label</option>";
                    endforeach;
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label for="priority">优先级</label>
                <select id="priority" name="priority">
                    <?php
                    $pris = ['NONE' => '无', 'LOW' => '低', 'MEDIUM' => '中', 'HIGH' => '高'];
                    foreach ($pris as $value => $label):
                        $sel = $formPriority === $value ? 'selected' : '';
                        echo "<option value=\"$value\" $sel>$label</option>";
                    endforeach;
                    ?>
                </select>
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="start_date">开始日期</label>
                <input type="date" id="start_date" name="start_date" value="<?= e($formStartDate) ?>">
            </div>
            <div class="form-group">
                <label for="due_date">截止日期</label>
                <input type="date" id="due_date" name="due_date" value="<?= e($formDueDate) ?>">
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?= $isEdit ? '保存修改' : '创建任务' ?></button>
            <a href="taskflow.php" class="btn">取消</a>
        </div>
    </form>
</main>
<?php
render_footer();
