-- CaraneWebTest 数据库初始化脚本
-- 适用于 wsweb（MariaDB / MySQL）环境
-- 使用方法：在 wsweb 的 phpMyAdmin 或 Adminer 中导入本文件
-- 或浏览器访问 install.php 一键初始化

-- 创建数据库（如不存在）
CREATE DATABASE IF NOT EXISTS caraneweb
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE caraneweb;

-- 用户表
CREATE TABLE IF NOT EXISTS `users` (
    `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `username`   VARCHAR(32)  NOT NULL,
    `password`   VARCHAR(255) NOT NULL COMMENT 'password_hash 生成的哈希',
    `created_at` TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 统一任务表（v2：合并计时与任务管理）
CREATE TABLE IF NOT EXISTS `unified_tasks` (
    `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`     INT UNSIGNED NOT NULL COMMENT '所属用户',
    `title`       VARCHAR(255) NOT NULL COMMENT '任务标题',
    `task_type`   VARCHAR(20)  NOT NULL DEFAULT 'NORMAL' COMMENT '任务类型：NORMAL/PROJECT_TASK/HABIT_TRACKER',
    `priority`    VARCHAR(10)  NOT NULL DEFAULT 'NONE' COMMENT '优先级：NONE/LOW/MEDIUM/HIGH',
    `parent_id`   INT UNSIGNED NULL COMMENT '父任务 ID（NULL 为根任务）',
    `start_date`  DATE         NULL COMMENT '开始日期（yyyy-MM-dd）',
    `due_date`    DATE         NULL COMMENT '截止日期（yyyy-MM-dd）',
    `completed`   TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '完成状态：0 未完成 / 1 已完成',
    `sort_order`  INT          NOT NULL DEFAULT 0 COMMENT '排序序号',
    `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_parent` (`parent_id`),
    KEY `idx_user_date` (`user_id`, `start_date`),
    CONSTRAINT `fk_task_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_task_parent` FOREIGN KEY (`parent_id`) REFERENCES `unified_tasks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 默认用户（admin / admin123）通过 install.php 创建，
-- 因密码哈希需由 PHP password_hash 实时生成以保证 password_verify 校验通过。
-- 浏览器访问 http://localhost:8080/install.php 即可一键初始化。
