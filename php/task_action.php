<?php
/**
 * 任务操作处理 — 创建 / 更新 / 删除 / 切换完成状态
 *
 * 所有操作通过 POST 提交（除 toggle/delete 可用 GET 快捷操作）。
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/functions.php';
require_once __DIR__ . '/lib/task_repository.php';

start_session();
require_login();

$userId = current_user_id();

// 设置消息并重定向的辅助函数
function flash_and_redirect(string $message, string $type = 'success'): void
{
    $_SESSION['task_message'] = $message;
    $_SESSION['task_message_type'] = $type;
    redirect('taskflow.php');
}

// 获取操作类型
$action = $_REQUEST['action'] ?? '';
$allowedActions = ['create', 'update', 'delete', 'toggle'];

if (!in_array($action, $allowedActions, true)) {
    flash_and_redirect('未知操作', 'error');
}

try {
    switch ($action) {
        // 创建任务
        case 'create':
            // CSRF 校验
            if (!verify_csrf($_POST['csrf_token'] ?? '')) {
                flash_and_redirect('安全校验失败，请重试', 'error');
            }
            $title = trim($_POST['title'] ?? '');
            if ($title === '') {
                flash_and_redirect('任务标题不能为空', 'error');
            }
            $id = create_task($userId, [
                'title'      => $title,
                'task_type'  => $_POST['task_type'] ?? 'NORMAL',
                'priority'   => $_POST['priority'] ?? 'NONE',
                'parent_id'  => $_POST['parent_id'] ?? null,
                'start_date' => $_POST['start_date'] ?? null,
                'due_date'   => $_POST['due_date'] ?? null,
            ]);
            flash_and_redirect('任务创建成功');
            break;

        // 更新任务
        case 'update':
            if (!verify_csrf($_POST['csrf_token'] ?? '')) {
                flash_and_redirect('安全校验失败，请重试', 'error');
            }
            $taskId = (int) ($_POST['id'] ?? 0);
            if ($taskId <= 0) {
                flash_and_redirect('任务 ID 无效', 'error');
            }
            $title = trim($_POST['title'] ?? '');
            if ($title === '') {
                flash_and_redirect('任务标题不能为空', 'error');
            }
            update_task($taskId, $userId, [
                'title'      => $title,
                'task_type'  => $_POST['task_type'] ?? 'NORMAL',
                'priority'   => $_POST['priority'] ?? 'NONE',
                'start_date' => $_POST['start_date'] ?? null,
                'due_date'   => $_POST['due_date'] ?? null,
            ]);
            flash_and_redirect('任务更新成功');
            break;

        // 切换完成状态
        case 'toggle':
            $taskId = (int) ($_GET['id'] ?? 0);
            if ($taskId <= 0) {
                flash_and_redirect('任务 ID 无效', 'error');
            }
            toggle_complete($taskId, $userId);
            flash_and_redirect('任务状态已更新');
            break;

        // 删除任务
        case 'delete':
            $taskId = (int) ($_GET['id'] ?? 0);
            if ($taskId <= 0) {
                flash_and_redirect('任务 ID 无效', 'error');
            }
            delete_task($taskId, $userId);
            flash_and_redirect('任务已删除');
            break;
    }
} catch (InvalidArgumentException $ex) {
    flash_and_redirect($ex->getMessage(), 'error');
} catch (PDOException $ex) {
    flash_and_redirect('数据库错误：' . $ex->getMessage(), 'error');
}
