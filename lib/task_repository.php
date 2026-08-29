<?php
/**
 * UnifiedTask 统一任务仓库
 *
 * 提供任务的 CRUD、树形结构构建、完成/重新激活、删除等操作。
 * 所有方法均基于预处理语句，防止 SQL 注入。
 * 依赖 config.php 中的 db() 函数。
 */

/**
 * 获取用户的全部任务（未删除）
 */
function get_all_tasks(int $userId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM unified_tasks WHERE user_id = ? ORDER BY completed ASC, sort_order ASC, id ASC'
    );
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/**
 * 获取单个任务
 */
function get_task(int $id, int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM unified_tasks WHERE id = ? AND user_id = ? LIMIT 1');
    $stmt->execute([$id, $userId]);
    $task = $stmt->fetch();
    return $task ?: null;
}

/**
 * 构建任务树形结构
 *
 * @return array 树形数组，每个节点含 children 数组
 */
function get_task_tree(int $userId): array
{
    $tasks = get_all_tasks($userId);
    return build_tree($tasks);
}

/**
 * 将扁平任务列表构建为树形结构
 */
function build_tree(array $tasks): array
{
    $map = [];
    $roots = [];

    // 第一遍：建立 id → task 映射
    foreach ($tasks as $task) {
        $task['children'] = [];
        $map[$task['id']] = $task;
    }

    // 第二遍：组装父子关系
    foreach ($map as $id => &$task) {
        if ($task['parent_id'] !== null && isset($map[$task['parent_id']])) {
            $map[$task['parent_id']]['children'][] = &$task;
        } else {
            $roots[] = &$task;
        }
    }

    return $roots;
}

/**
 * 创建任务
 *
 * @param array $data 任务数据（title / task_type / priority / parent_id / start_date / due_date）
 * @return int 新建任务 ID
 */
function create_task(int $userId, array $data): int
{
    $title     = trim($data['title'] ?? '');
    $taskType  = $data['task_type'] ?? 'NORMAL';
    $priority  = $data['priority'] ?? 'NONE';
    $parentId  = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;
    $startDate = !empty($data['start_date']) ? $data['start_date'] : null;
    $dueDate   = !empty($data['due_date']) ? $data['due_date'] : null;

    // 父任务归属校验：确保 parent_id 属于当前用户
    if ($parentId !== null) {
        $parent = get_task($parentId, $userId);
        if (!$parent) {
            throw new InvalidArgumentException('父任务不存在或无权访问');
        }
    }

    // 计算排序序号（追加到同级末尾）
    $sortOrder = get_next_sort_order($userId, $parentId);

    $stmt = db()->prepare(
        'INSERT INTO unified_tasks (user_id, title, task_type, priority, parent_id, start_date, due_date, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $userId, $title, $taskType, $priority, $parentId, $startDate, $dueDate, $sortOrder
    ]);

    return (int) db()->lastInsertId();
}

/**
 * 更新任务
 */
function update_task(int $id, int $userId, array $data): void
{
    $task = get_task($id, $userId);
    if (!$task) {
        throw new InvalidArgumentException('任务不存在或无权访问');
    }

    $title     = trim($data['title'] ?? $task['title']);
    $taskType  = $data['task_type'] ?? $task['task_type'];
    $priority  = $data['priority'] ?? $task['priority'];
    $startDate = !empty($data['start_date']) ? $data['start_date'] : null;
    $dueDate   = !empty($data['due_date']) ? $data['due_date'] : null;

    // parent_id 变更需校验
    $parentId = $task['parent_id'];
    if (array_key_exists('parent_id', $data)) {
        $newParentId = !empty($data['parent_id']) ? (int) $data['parent_id'] : null;
        // 环路检测：不能将任务移动到自身或其后代下
        if ($newParentId !== null) {
            if ($newParentId === $id) {
                throw new InvalidArgumentException('不能将任务设为自身的子任务');
            }
            if (is_descendant($id, $newParentId, $userId)) {
                throw new InvalidArgumentException('不能将任务移动到其子任务下（会造成循环引用）');
            }
        }
        $parentId = $newParentId;
    }

    $stmt = db()->prepare(
        'UPDATE unified_tasks SET title = ?, task_type = ?, priority = ?, parent_id = ?, start_date = ?, due_date = ?
         WHERE id = ? AND user_id = ?'
    );
    $stmt->execute([$title, $taskType, $priority, $parentId, $startDate, $dueDate, $id, $userId]);
}

/**
 * 切换任务完成状态
 */
function toggle_complete(int $id, int $userId): void
{
    $task = get_task($id, $userId);
    if (!$task) {
        throw new InvalidArgumentException('任务不存在或无权访问');
    }
    $newState = $task['completed'] ? 0 : 1;
    $stmt = db()->prepare('UPDATE unified_tasks SET completed = ? WHERE id = ? AND user_id = ?');
    $stmt->execute([$newState, $id, $userId]);
}

/**
 * 删除任务（含子任务，由外键 CASCADE 自动级联）
 */
function delete_task(int $id, int $userId): void
{
    $task = get_task($id, $userId);
    if (!$task) {
        throw new InvalidArgumentException('任务不存在或无权访问');
    }
    $stmt = db()->prepare('DELETE FROM unified_tasks WHERE id = ? AND user_id = ?');
    $stmt->execute([$id, $userId]);
}

/**
 * 获取子任务列表
 */
function get_child_tasks(int $parentId, int $userId): array
{
    $stmt = db()->prepare(
        'SELECT * FROM unified_tasks WHERE parent_id = ? AND user_id = ? ORDER BY sort_order ASC, id ASC'
    );
    $stmt->execute([$parentId, $userId]);
    return $stmt->fetchAll();
}

/**
 * 判断是否有子任务
 */
function has_children(int $parentId, int $userId): bool
{
    $stmt = db()->prepare('SELECT COUNT(*) FROM unified_tasks WHERE parent_id = ? AND user_id = ?');
    $stmt->execute([$parentId, $userId]);
    return (int) $stmt->fetchColumn() > 0;
}

/**
 * 获取同级下一个排序序号
 */
function get_next_sort_order(int $userId, ?int $parentId): int
{
    if ($parentId === null) {
        $stmt = db()->prepare(
            'SELECT COALESCE(MAX(sort_order), -1) + 1 FROM unified_tasks WHERE user_id = ? AND parent_id IS NULL'
        );
        $stmt->execute([$userId]);
    } else {
        $stmt = db()->prepare(
            'SELECT COALESCE(MAX(sort_order), -1) + 1 FROM unified_tasks WHERE user_id = ? AND parent_id = ?'
        );
        $stmt->execute([$userId, $parentId]);
    }
    return (int) $stmt->fetchColumn();
}

/**
 * 环路检测：判断 targetId 是否是 taskId 的后代
 *
 * @param int $taskId   被移动的任务 ID
 * @param int $targetId 潜在的新父任务 ID
 */
function is_descendant(int $taskId, int $targetId, int $userId): bool
{
    // 从 targetId 向上追溯祖先链，如果遇到 taskId 则说明 targetId 是 taskId 的后代
    $current = $targetId;
    $visited = [];
    while ($current !== null && !in_array($current, $visited, true)) {
        $visited[] = $current;
        if ($current === $taskId) {
            return true;
        }
        $task = get_task($current, $userId);
        if (!$task) {
            break;
        }
        $current = $task['parent_id'];
    }
    return false;
}

/**
 * 统计任务数
 */
function count_tasks(int $userId, bool $completedOnly = false): int
{
    if ($completedOnly) {
        $stmt = db()->prepare('SELECT COUNT(*) FROM unified_tasks WHERE user_id = ? AND completed = 1');
    } else {
        $stmt = db()->prepare('SELECT COUNT(*) FROM unified_tasks WHERE user_id = ?');
    }
    $stmt->execute([$userId]);
    return (int) $stmt->fetchColumn();
}
