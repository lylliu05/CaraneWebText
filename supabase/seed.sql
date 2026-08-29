-- CaraneWeb · 本地开发种子数据
--
-- 职责：为本地 Supabase 实例填充演示任务，方便空库状态下验证列表/完成/删除等交互。
-- 说明：seed 以 postgres 角色执行，不受 RLS 限制；无用户时下面的语句是空操作，不会报错。
-- 作者：Carane
-- 日期：2026-08-29

insert into public.unified_tasks (user_id, title, task_type, priority, start_date, sort_order)
select u.id, '示例：读一章书',   'NORMAL',       'MEDIUM', current_date, 0 from auth.users u order by u.created_at limit 1;

insert into public.unified_tasks (user_id, title, task_type, priority, start_date, sort_order)
select u.id, '示例：整理周计划', 'PROJECT_TASK', 'HIGH',   current_date, 1 from auth.users u order by u.created_at limit 1;

insert into public.unified_tasks (user_id, title, task_type, priority, start_date, sort_order)
select u.id, '示例：早睡打卡',   'HABIT_TRACKER','LOW',    current_date, 2 from auth.users u order by u.created_at limit 1;
