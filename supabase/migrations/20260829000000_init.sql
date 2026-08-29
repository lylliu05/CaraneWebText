-- CaraneWeb · 初始 schema
--
-- 职责：建立 profiles 与 unified_tasks 两张表，开启 RLS 并配置按用户隔离的访问策略。
-- 对应关系：等价于原 PHP 版 database/init.sql（MariaDB v2）的 Postgres 实现，
--           并把用户名/密码从本地表迁移到 Supabase Auth（auth.users）。
-- 作者：Carane
-- 日期：2026-08-29

create extension if not exists pgcrypto;

-- 用户资料表：与 auth.users 一对一，只存 auth 之外的展示信息
create table if not exists public.profiles (
    id         uuid primary key references auth.users (id) on delete cascade,
    username   text unique,
    created_at timestamptz not null default now()
);

comment on table public.profiles is '用户资料，与 Supabase Auth 的 auth.users 一一对应';

-- 统一任务表：与原 PHP 版 unified_tasks 字段一一对应
create table if not exists public.unified_tasks (
    id         uuid primary key default gen_random_uuid(),
    user_id    uuid not null references auth.users (id) on delete cascade,
    title      text not null,
    task_type  text not null default 'NORMAL'
                check (task_type in ('NORMAL', 'PROJECT_TASK', 'HABIT_TRACKER')),
    priority   text not null default 'NONE'
                check (priority in ('NONE', 'LOW', 'MEDIUM', 'HIGH')),
    parent_id  uuid references public.unified_tasks (id) on delete cascade,
    start_date date,
    due_date   date,
    completed  boolean not null default false,
    sort_order integer not null default 0,
    created_at timestamptz not null default now(),
    updated_at timestamptz not null default now()
);

comment on table public.unified_tasks is '统一任务表，合并计时与任务管理，支持自引用树形结构';

create index if not exists idx_tasks_user       on public.unified_tasks (user_id);
create index if not exists idx_tasks_parent     on public.unified_tasks (parent_id);
create index if not exists idx_tasks_user_start on public.unified_tasks (user_id, start_date);

-- updated_at 由数据库维护，避免依赖客户端时间
create or replace function public.set_updated_at()
returns trigger
language plpgsql
as $$
begin
    new.updated_at = now();
    return new;
end;
$$;

drop trigger if exists trg_tasks_updated_at on public.unified_tasks;
create trigger trg_tasks_updated_at
    before update on public.unified_tasks
    for each row execute function public.set_updated_at();

-- 注册后自动补一条 profiles 记录，username 取自注册时传入的 metadata
create or replace function public.handle_new_user()
returns trigger
language plpgsql
security definer
set search_path = public
as $$
begin
    insert into public.profiles (id, username)
    values (new.id, new.raw_user_meta_data ->> 'username')
    on conflict (id) do nothing;
    return new;
end;
$$;

drop trigger if exists on_auth_user_created on auth.users;
create trigger on_auth_user_created
    after insert on auth.users
    for each row execute function public.handle_new_user();

-- RLS：所有表的读写都限定在本人数据范围内
alter table public.profiles      enable row level security;
alter table public.unified_tasks enable row level security;

drop policy if exists profiles_select_self on public.profiles;
create policy profiles_select_self on public.profiles
    for select using (auth.uid() = id);

drop policy if exists profiles_update_self on public.profiles;
create policy profiles_update_self on public.profiles
    for update using (auth.uid() = id) with check (auth.uid() = id);

drop policy if exists tasks_select_self on public.unified_tasks;
create policy tasks_select_self on public.unified_tasks
    for select using (auth.uid() = user_id);

drop policy if exists tasks_insert_self on public.unified_tasks;
create policy tasks_insert_self on public.unified_tasks
    for insert with check (auth.uid() = user_id);

drop policy if exists tasks_update_self on public.unified_tasks;
create policy tasks_update_self on public.unified_tasks
    for update using (auth.uid() = user_id) with check (auth.uid() = user_id);

drop policy if exists tasks_delete_self on public.unified_tasks;
create policy tasks_delete_self on public.unified_tasks
    for delete using (auth.uid() = user_id);
