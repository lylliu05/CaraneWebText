# CaraneWebTest · Web 版 Kairos 应用框架

> 版本：v0.1.0 | 日期：2026-08-18
>
> Kairos 计时与任务管理应用的 Web 版实现，采用 PHP + MariaDB 原生技术栈，可部署于 wsweb（安卓建站软件）运行。

> **静态版（GitHub Pages）**：仓库根目录为纯静态实现，任务数据存于浏览器 localStorage，无需 PHP / 数据库；PHP + MariaDB 版源码已整理到 `php/` 目录。
> 在线地址：<https://lylliu05.github.io/CaraneWebText/> · 说明见第 13 节「静态版（GitHub Pages）」

***

## 目录

1. [项目概述](#1-项目概述)
2. [安装指南](#2-安装指南)
3. [使用说明](#3-使用说明)
4. [核心功能](#4-核心功能)
5. [配置方法](#5-配置方法)
6. [常见问题 FAQ](#6-常见问题-faq)
7. [技术选型](#7-技术选型)
8. [架构设计](#8-架构设计)
9. [完整项目结构](#9-完整项目结构)
10. [关键实现细节](#10-关键实现细节)
11. [后续扩展路线](#11-后续扩展路线)
12. [附录：注释规范](#12-附录注释规范)

***

## 1. 项目概述

CaraneWebTest 是 Kairos（原生 Android 计时与任务管理应用）的 **Web 版实现**，目标是把 Kairos 的核心能力（统一任务管理、计时、思维导图、甘特图、数据看板、备忘录）迁移到浏览器环境运行。技术实现上采用 Web 原生生态：

- **UI 层**：HTML5 + CSS3 + 原生 JavaScript（服务端渲染为主，关键交互页用 JS 增强）
- **数据层**：MariaDB 关系型数据库
- **后端**：PHP（运行于 wsweb 内置的 Nginx + PHP-FPM）
- **状态管理**：PHP Session + Cookie
- **密码存储**：`password_hash` / `password_verify`（bcrypt）
- **图表渲染**：Chart.js / ECharts（规划中）
- **关系可视化**：D3.js / Mermaid（规划中，思维导图与甘特图）

应用以 **UnifiedTask 统一任务模型**为核心（与 Kairos 对齐）：所有任务既可计时（timerType + durationSeconds），又可进行层级管理（taskType + priority + 树形结构）。与 Kairos 的关键差异在于：Kairos 依赖 Room Flow 实现跨视图自动同步，Web 版通过 PHP 请求-响应模型 + 服务端渲染保证数据一致性，每次页面加载从 MariaDB 读取最新状态。

### 1.1 与 Kairos 的技术映射

| Kairos（Android）           | CaraneWebTest（Web）              | 说明                          |
| ------------------------- | -------------------------------- | --------------------------- |
| Kotlin 2.0.21            | PHP 7.4+                         | 后端主语言                       |
| Jetpack Compose           | HTML5 + CSS3 + 原生 JS            | 视图层                          |
| Room 2.6.1                | MariaDB 10.x                     | 数据持久层                       |
| SQLCipher 全库加密          | MariaDB 用户权限控制                  | 数据安全（Web 版暂不加密文件）            |
| Hilt 依赖注入                | PHP require / include            | 模块组装                        |
| ViewModel + StateFlow     | PHP Session + 服务端渲染（SSR）        | 状态管理                        |
| Coroutines                | PHP 同步执行                         | 并发模型                        |
| Retrofit + OkHttp         | cURL / file_get_contents          | HTTP 客户端                     |
| DataStore                 | $_SESSION / Cookie               | 偏好存储                        |
| Navigation Compose        | PHP 文件路由（index.php / home.php） | 导航                          |
| AlarmManager + 前台 Service | Web Notification API + setInterval | 后台计时（Web 受限）                 |
| Jsoup                     | PHP DOMDocument / 正则              | HTML 解析                      |
| Vico 折线图                 | Chart.js / ECharts（规划中）          | 图表                          |
| Glance 桌面小组件             | PWA（规划中）                        | 快捷入口                        |

***

## 2. 安装指南

### 2.1 前置依赖

| 工具       | 版本要求     | 用途                        |
| -------- | -------- | ------------------------- |
| wsweb    | v2.0+    | 安卓建站软件，提供 Nginx + PHP + MariaDB |
| PHP      | 7.4+     | 后端运行时（wsweb 内置）           |
| MariaDB  | 10.x     | 数据库（wsweb 内置）             |
| 浏览器      | 现代浏览器    | Chrome / Edge / Firefox    |

### 2.2 部署项目

```bash
# 1. 将项目目录复制到 wsweb 网站根目录
#    wsweb 默认根目录通常为 /sdcard/ksweb/www/ 或自定义路径
#    确保 CaraneWebTest/ 下所有文件就位

# 2. 启动 wsweb 的 Nginx + PHP + MariaDB 服务
#    在 wsweb 中开启三个服务开关
```

### 2.3 初始化数据库

**方式 A（推荐）**：浏览器访问 `http://localhost:8080/install.php`，一键建库建表并生成默认用户（密码哈希由 PHP `password_hash` 实时生成，确保可验证）。安装完成后**删除 `install.php`**。

**方式 B**：打开 wsweb 内的 phpMyAdmin 或 Adminer，导入 `database/init.sql`（仅建库建表，不含默认用户，需另行通过 SQL 或脚本创建）。

### 2.4 修改数据库配置

编辑 `config.php`，按 wsweb 实际情况调整连接参数：

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'caraneweb');
define('DB_USER', 'root');
define('DB_PASS', '');   // wsweb 默认空密码，按需修改
```

### 2.5 访问应用

浏览器打开 `http://localhost:8080/`，进入登录页。

***

## 3. 使用说明

### 3.1 端到端使用流程

```
访问首页
   │
   ▼
登录页（index.php）
   ├── 输入用户名 + 密码
   ├── 提交 → login.php 校验
   │     ├── 失败：返回登录页，显示错误
   │     └── 成功：写入会话 → 跳转 home.php
   │
   ▼
首页 / 数据页（home.php）【当前】
   ├── 展示项目说明
   ├── 展示已实现功能
   └── 展示服务器信息
   │
   ▼ 【规划中】主界面（底部导航：计时 / 任务 / 导图 / 甘特 / 数据）
   │
   ├── 计时模块（Timer）【规划中】
   │     ├── 查看当天可计时任务（按 startDate 过滤，按 mode 过滤）
   │     ├── 启动计时（倒计时 / 正计时，支持循环）
   │     ├── 暂停 / 恢复 / 停止 / 终止（终止累加 elapsedSeconds）
   │     ├── 前端 JS setInterval 驱动 UI 每秒刷新
   │     ├── 到点触发：Web Notification API 弹窗 + 音频提示
   │     └── 查看已完成历史
   │
   ├── 任务模块（TaskFlow）【规划中】
   │     ├── 创建任务（标题、类型、优先级、起止日期、嵌套子任务、模式、重复）
   │     ├── 合并展示项目任务 / 习惯养成 / 普通任务 / 重复任务 / 艾宾浩斯复习
   │     ├── 模式切换（休闲 / 计划 / 工作 / 生活，全局过滤）
   │     ├── 排序、折叠/展开、完成统计
   │     └── 设置（排序规则、显示已完成任务开关）
   │
   ├── 思维导图模块（MindMap）【规划中】
   │     ├── 水平树形可视化（D3.js / Mermaid 渲染）
   │     ├── 节点折叠/展开（与任务页共享状态）
   │     ├── 长按/右键节点：添加子任务 / 添加父任务 / 编辑 / 删除
   │     └── 节点状态色（已完成 / 进行中 / 待开始）
   │
   ├── 甘特图模块（Gantt）【规划中】
   │     ├── 本周任务排期可视化（ECharts Gantt / 自绘）
   │     ├── 任务条按起止日期横向排布
   │     └── 点击任务条查看详情
   │
   └── 数据模块（Dashboard）【规划中】
         ├── 周报卡片（今日推荐：完成 X/Y 任务 · 计时 X/Y 分钟）
         ├── 月份切换器 + 两条热力色带（任务完成 + 计时时长）
         ├── 任务分类区域（项目任务 / 习惯养成 / 目标设定，可折叠，快速完成）
         └── 入口卡片：未完成 / 归档 / 回收站
   │
   ▼ 【规划中】二级页面
   │   ├── 未完成（Uncompleted）：未完成任务树形列表
   │   ├── 归档（Completed）：已完成任务列表与重新激活
   │   ├── 回收站（Trash）：软删除任务恢复 / 永久删除
   │   └── 历史报告（HistoryReport）：周报详情与历史趋势
```

### 3.2 默认账号

| 用户名  | 密码       |
| ---- | -------- |
| admin | admin123 |

### 3.3 Web 环境与原生 App 的差异说明

| 场景         | Kairos（Android）                   | CaraneWebTest（Web）                    |
| ---------- | --------------------------------- | ------------------------------------- |
| 后台计时       | 前台 Service 持续运行，通知栏显示剩余时间           | 浏览器标签页需保持打开；关闭后由服务端按绝对时间戳恢复           |
| 进程被杀恢复     | Room 持久化 + `computeRecovery` 逆推恢复  | MariaDB 持久化 + 服务端按时间戳重算（规划中）         |
| 到点提醒       | AlarmManager 精确闹钟 + 震动 + 蜂鸣         | Web Notification API + 音频播放（需用户授权通知权限） |
| 跨视图同步      | Room Flow 自动发射，多视图自动刷新             | 服务端渲染，每次请求读取最新数据；前端可轮询 / WebSocket（规划中） |

***

## 4. 核心功能

### 4.1 已实现功能模块

| 模块     | 实现文件                          | 功能说明                                            |
| ------ | ----------------------------- | ----------------------------------------------- |
| 用户认证   | `config.php`、`index.php`、`login.php`、`logout.php` | 登录/登出，bcrypt 哈希（`password_hash` / `password_verify`），PHP Session 会话保持 |
| 数据库初始化 | `install.php`、`database/init.sql` | 一键建库建表 + 默认用户；密码哈希由 PHP 实时生成保证可验证                |
| 服务器信息  | `home.php`                    | 登录后展示 PHP 版本、服务器软件、当前时间、访问路径                    |
| 响应式布局  | `assets/style.css`            | 登录页渐变背景卡片、首页顶栏 + 卡片布局，移动端适配                      |

### 4.2 规划中模块（对齐 Kairos）

| 模块          | 规划说明                                                              | 优先级 |
| ----------- | ----------------------------------------------------------------- | --- |
| 统一任务管理      | UnifiedTask 模型，CRUD、批量排序、完成/重新激活、树形结构、折叠状态、统计、导入导出；合并计时与任务 | 高   |
| 计时器         | 倒计时/正计时状态机，前端 JS 驱动，循环支持，终止累加 elapsedSeconds                      | 高   |
| 计时会话持久化     | MariaDB 单例表存储运行中状态，页面刷新/关闭后基于绝对时间戳逆推恢复                            | 高   |
| 计时历史        | 多行表持久化每次计时完成记录，支撑数据页热力色带按日分组统计                                    | 高   |
| 计时完成提醒      | Web Notification API 弹窗 + 音频循环提示，用户可停止                            | 中   |
| 软删除与回收站     | deleted + deletedAt 软删除标记，回收站恢复 / 永久删除 / 清空                       | 中   |
| 模式切换        | 休闲/计划/工作/生活四模式切换，全局过滤所有页面任务，持久化到 MariaDB + Session                | 中   |
| 重复任务        | 完成时滚动生成下一周期（天/周/月/年/自定义）                                          | 中   |
| 艾宾浩斯复习      | 按 0/1/2/4/7/15/30/60 天间隔生成 8 个复习任务实例                             | 低   |
| 父子时间约束      | 子任务 startDate 须 >= 所有祖先 startDate；父任务时间变更后递归级联调整                  | 低   |
| 思维导图        | D3.js / Mermaid 水平树形可视化、展开/折叠、长按添加父/子任务、状态色                       | 中   |
| 甘特图         | ECharts / 自绘本周任务排期可视化、任务条点击查看详情、空态引导                              | 中   |
| 数据页（Dashboard） | 周报卡片、月份切换器、双热力色带、任务分类区域、入口卡片、数据管理（导出/导入/清空）                       | 中   |
| 备忘录         | 块编辑器（段落/标题/列表/待办/图片/链接）、Markdown 双向转换、自动保存、回收站                   | 低   |
| 数据管理        | 任务数据导出（JSON）/ 导入 / 清空                                             | 中   |
| 今日推荐算法      | 基于过去 30 天历史，按工作日/周末分类 + 指数衰减加权平均                                  | 低   |

***

## 5. 配置方法

### 5.1 数据库连接配置

`config.php` 中定义数据库连接参数，启动时由 `db()` 函数创建 PDO 单例：

```php
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'caraneweb');
define('DB_USER', 'root');
define('DB_PASS', '');
```

### 5.2 会话配置

```php
define('SESSION_NAME', 'caraneweb_sid');  // Cookie 名称
```

会话通过 `start_session()` 统一启动，登录成功后调用 `session_regenerate_id(true)` 防止会话固定攻击。

### 5.3 应用信息

```php
define('APP_NAME', 'CaraneWebTest');
define('APP_VERSION', 'v0.1.0');
```

### 5.4 配置项总览

| 常量           | 默认值          | 说明                  |
| -------------- | --------------- | --------------------- |
| DB_HOST        | 127.0.0.1       | 数据库主机            |
| DB_PORT        | 3306            | 数据库端口            |
| DB_NAME        | caraneweb       | 数据库名              |
| DB_USER        | root            | 数据库用户名          |
| DB_PASS        | (空)            | 数据库密码            |
| SESSION_NAME   | caraneweb_sid   | 会话 Cookie 名称      |
| APP_NAME       | CaraneWebTest   | 应用名称              |
| APP_VERSION    | v0.1.0          | 应用版本              |

***

## 6. 常见问题 FAQ

**Q1：访问页面报数据库连接失败？**
A：检查 wsweb 的 MariaDB 是否已启动；检查 `config.php` 中 `DB_HOST` / `DB_PORT` / `DB_USER` / `DB_PASS` 是否与 wsweb 实际配置一致。

**Q2：登录提示"用户名或密码错误"，但确认账号正确？**
A：默认用户的密码哈希必须由 PHP `password_hash` 实时生成。若直接在 SQL 中写入硬编码哈希，`password_verify` 可能无法匹配。请使用 `install.php` 创建用户。

**Q3：install.php 执行后仍提示失败？**
A：确认 wsweb 的 MariaDB 已启动且 root 密码为空（或已在 `config.php` 中修改 `DB_PASS`）。

**Q4：页面样式丢失（无 CSS）？**
A：确认 `assets/style.css` 相对路径正确；wsweb 的 Nginx 需允许访问 `.css` 静态文件（默认允许）。

**Q5：生产环境部署注意事项？**
A：① 修改默认 admin 密码；② 删除 `install.php`；③ 为 MariaDB root 用户设置密码并同步到 `config.php`；④ 配置 HTTPS。

***

## 7. 技术选型

### 7.1 核心技术栈

| 类别     | 技术              | 版本      | 选型理由                               |
| ------ | --------------- | ------- | ---------------------------------- |
| 后端语言   | PHP             | 7.4+    | wsweb 内置，服务端渲染，部署简单               |
| 数据库    | MariaDB         | 10.x    | wsweb 内置，兼容 MySQL，关系型存储            |
| 数据库访问  | PDO              | 内置      | 预处理语句防 SQL 注入，多驱动支持                |
| 会话管理   | PHP Session      | 内置      | 登录态保持，`session_regenerate_id` 防固定攻击 |
| 密码哈希   | password_hash    | 内置      | bcrypt 算法，自动加盐，`PASSWORD_DEFAULT` 自动升级 |
| UI 框架  | HTML5 + CSS3     | -       | 语义化标签 + Flexbox/Grid 布局，无构建步骤       |
| 交互增强   | 原生 JavaScript   | ES6+    | 计时器驱动、表单校验、DOM 操作（规划中）             |
| 图表（规划） | Chart.js / ECharts | 4.x     | 热力色带、折线图、甘特图渲染                     |
| 关系可视化（规划） | D3.js / Mermaid | 7.x     | 思维导图水平树形布局与连线                      |
| HTML 解析 | PHP DOMDocument | 内置      | 链接标题抓取（规划中）                        |
| 运行环境   | wsweb            | v2.0+   | 安卓建站软件，Nginx + PHP-FPM + MariaDB    |

> CaraneWebTest 不引入前端构建工具与框架（如 Webpack / React），保持与 wsweb 轻量环境一致，所有前端资源为原生 HTML/CSS/JS。

***

## 8. 架构设计

### 8.1 架构模式：服务端渲染 + 请求-响应

采用 Web 原生的 **请求-响应模型 + 服务端渲染（SSR）**，PHP 在每次请求时读取 MariaDB 最新数据并渲染 HTML 返回浏览器：

```
┌──────────────────────────────────────────────────────────────┐
│                    表现层 (presentation)                       │
│   HTML 页面 + CSS + JavaScript ←→ 浏览器                       │
└──────────────────────┬───────────────────────────────────────┘
                       │ HTTP 请求 / 响应
┌──────────────────────▼───────────────────────────────────────┐
│                 业务逻辑层 (lib / 页面入口)                      │
│   config.php（公共函数）+ 各页面 PHP（login/home/...）          │
└──────────────────────┬───────────────────────────────────────┘
                       │ PDO 查询
┌──────────────────────▼───────────────────────────────────────┐
│                  数据层 (data)                                │
│   MariaDB（users / unified_tasks / timer_session / ...）     │
└──────────────────────────────────────────────────────────────┘
```

### 8.2 分层职责

| 层            | 目录 / 文件                | 职责                            | 依赖方向                |
| ------------ | ------------------------ | ----------------------------- | ------------------- |
| presentation | `*.php`（页面）、`assets/`   | HTML 渲染、CSS 样式、JS 交互         | → lib               |
| 业务逻辑      | `config.php`、`lib/`（规划） | 公共函数、数据库连接、会话管理、输入校验        | → data（PDO）         |
| data         | `database/init.sql`、MariaDB | 数据表定义、数据持久化                 | 无外部依赖               |

### 8.3 数据流向（请求-响应）

```
用户操作（点击/提交） → HTTP 请求到对应 PHP 页面
        → PHP 调用 db() 获取 PDO 连接
        → PDO 执行预处理语句查询 MariaDB
        → PHP 渲染 HTML（含最新数据）返回浏览器
        → 浏览器解析渲染
```

### 8.4 跨视图数据一致性（规划中）

与 Kairos 依赖 Room Flow 自动同步不同，Web 版采用 **请求时读取最新数据** 策略保证一致性：每次页面加载从 MariaDB 查询最新状态，任一视图修改任务后，其他视图下次加载自然反映最新数据。

对于计时器等需要实时更新的场景，规划用前端 JS 定时轮询或 WebSocket（规划中）推送变更。

***

## 9. 完整项目结构

### 9.1 当前结构

```
CaraneWebTest/                           # 项目根目录
├── README.md                            # 本文档
├── config.php                           # 数据库配置与公共函数
├── install.php                          # 安装脚本（一键建库建表 + 默认用户）
├── index.php                            # 登录页
├── login.php                            # 登录处理（校验密码，写会话）
├── logout.php                           # 登出处理（清空会话）
├── home.php                             # 登录后首页（项目说明 + 服务器信息）
├── assets/
│   └── style.css                        # 全局样式表
└── database/
    └── init.sql                         # 数据库初始化脚本（建库建表）
```

### 9.2 规划结构（随功能逐步实现）

```
CaraneWebTest/                           # 项目根目录
├── README.md                            # 本文档
├── config.php                           # 数据库配置与公共函数
├── install.php                          # 安装脚本
├── index.php                            # 登录页
├── login.php                            # 登录处理
├── logout.php                           # 登出处理
├── home.php                             # 主界面入口（含底部导航）
│
├── lib/                                 # 业务逻辑库【规划中】
│   ├── functions.php                    # 公共辅助函数
│   ├── auth.php                         # 认证逻辑（注册/登录/会话守卫）
│   ├── task_repository.php              # UnifiedTask 仓库（CRUD/树形/统计）
│   ├── timer_session.php                # 计时会话管理（恢复算法）
│   ├── timer_history.php                # 计时历史记录
│   ├── recurrence.php                   # 重复任务生成器
│   ├── recommendation.php              # 今日推荐算法
│   └── validator.php                    # 输入校验
│
├── pages/                               # 功能页面【规划中】
│   ├── timer.php                        # 计时模块
│   ├── taskflow.php                     # 任务模块
│   ├── mindmap.php                      # 思维导图模块
│   ├── gantt.php                        # 甘特图模块
│   ├── dashboard.php                    # 数据模块
│   ├── completed.php                    # 已完成（归档）
│   ├── uncompleted.php                  # 未完成
│   ├── trash.php                        # 回收站
│   ├── project_task.php                 # 项目任务
│   ├── habit_task.php                   # 习惯养成
│   ├── history_report.php               # 历史报告
│   └── memo.php                         # 备忘录
│
├── assets/
│   ├── style.css                        # 全局样式表
│   ├── timer.js                         # 计时器前端逻辑【规划中】
│   ├── mindmap.js                       # 思维导图渲染（D3.js）【规划中】
│   ├── gantt.js                         # 甘特图渲染（ECharts）【规划中】
│   └── dashboard.js                     # 数据页图表【规划中】
│
├── database/
│   └── init.sql                         # 数据库初始化脚本
│
└── .htaccess                            # 访问保护规则【规划中】
```

***

## 10. 关键实现细节

### 10.1 密码哈希（bcrypt + 自动升级）

文件：`config.php`（`db()`）、`login.php`

- 算法：`password_hash($password, PASSWORD_DEFAULT)`（PHP 默认 bcrypt）
- 校验：`password_verify($password, $user['password'])`
- 自动升级：登录成功后可用 `password_needs_rehash()` 检测并重新哈希（规划中）

> 与 Kairos 的 PBKDF2 120K 迭代不同，Web 版采用 PHP 原生 bcrypt，由 PHP 运行时自动管理盐与参数，`PASSWORD_DEFAULT` 保证未来算法升级时自动适配。

### 10.2 数据库初始化与迁移

文件：`database/init.sql`、`install.php`

当前数据库版本 **v2**，包含 2 张表：

| 表                | 说明                                                |
| ----------------- | ------------------------------------------------- |
| `users`           | 用户表（id / username / password / created_at）       |
| `unified_tasks`   | 统一任务表（v2 新增，含 parent_id 自引用外键级联删除）            |

**版本演进规划**：

| 版本   | 内容                                                   | 状态   |
| ---- | ---------------------------------------------------- | ---- |
| v1   | `users` 表                                              | ✅ 已完成 |
| v2   | `unified_tasks` 统一任务表（含 parent_id 自引用外键 CASCADE）       | ✅ 已完成 |
| v3【规划】 | `timer_session` 计时会话单例表                              | 待开发  |
| v4【规划】 | `timer_history` 计时历史多行表                              | 待开发  |
| v5【规划】 | `unified_tasks` 新增软删除字段（deleted / deletedAt）         | 待开发  |
| v6【规划】 | `unified_tasks` 新增模式字段（mode）                         | 待开发  |
| v7【规划】 | `unified_tasks` 新增计时累加字段（elapsedSeconds）             | 待开发  |
| v8【规划】 | `unified_tasks` 新增重复任务字段（isRecurring / groupId / frequency） | 待开发  |

> Web 版采用 SQL 脚本管理迁移（无 Room 编译期校验），每次结构变更需提供增量 SQL 并在 `install.php` 中执行。

### 10.3 会话管理与登录守卫

文件：`config.php`（`start_session` / `is_logged_in` / `redirect`）、各页面入口

| 环节     | 实现                                                        |
| ------ | --------------------------------------------------------- |
| 会话启动   | `start_session()` 统一调用 `session_name` + `session_start` |
| 登录成功   | `session_regenerate_id(true)` 重新生成会话 ID 防固定攻击，写入 `user_id` / `username` |
| 登录守卫   | 各受保护页面入口调用 `is_logged_in()`，未登录则 `redirect('index.php')`  |
| 登出     | `logout.php` 清空 `$_SESSION` + `session_destroy()`        |

### 10.4 UnifiedTask 统一模型

对齐 Kairos 的 `UnifiedTask` 领域模型，合并计时（timerType + durationSeconds）与任务管理（taskType + priority + 树形结构）为单一模型。

**已实现字段（v0.2）**：

| 字段                  | 说明                                                |
| ------------------- | ------------------------------------------------- |
| id                  | 主键                                                |
| user_id             | 所属用户（外键 → users.id，CASCADE）                       |
| title               | 任务标题                                              |
| task_type           | 任务类型（NORMAL / PROJECT_TASK / HABIT_TRACKER）      |
| priority            | 优先级（NONE / LOW / MEDIUM / HIGH）                  |
| parent_id           | 父任务 ID（自引用外键，CASCADE 级联删除子任务）                     |
| start_date          | 开始日期（yyyy-MM-dd，计时视图按此过滤当天任务）                    |
| due_date            | 截止日期（yyyy-MM-dd）                                  |
| completed           | 完成状态（0 未完成 / 1 已完成）                              |
| sort_order          | 排序序号                                              |
| created_at          | 创建时间                                              |
| updated_at          | 更新时间（ON UPDATE CURRENT_TIMESTAMP）                |

**规划字段（后续版本）**：

| 字段                  | 版本    | 说明                                                |
| ------------------- | ----- | ------------------------------------------------- |
| timer_type          | v0.3  | 计时类型（COUNTDOWN / STOPWATCH / NULL）                |
| duration_seconds    | v0.3  | 计时时长（秒）                                           |
| elapsed_seconds     | v0.4  | 已计时累计秒数（终止时累加，完成时清零）                              |
| mode                | v0.7  | 任务模式（LEISURE / PLAN / WORK / LIFE）                |
| deleted / deleted_at | v0.6  | 软删除标记与时间戳                                         |
| is_recurring        | v0.8  | 是否重复任务                                            |
| group_id            | v0.8  | 重复任务关联组 ID                                        |
| recurrence_frequency | v0.8  | 重复频率（daily / weekly / monthly / yearly / custom）  |
| recurrence_interval | v0.8  | 自定义重复间隔天数                                         |

### 10.5 计时会话恢复算法（规划中）

对齐 Kairos 的 `computeRecovery`，Web 版在页面加载时基于 MariaDB 中持久化的绝对时间戳逆推计时状态：

- 运行中：`elapsedMs = now - startedAt - accumulatedPausedMs`
- 暂停中：`elapsedMs = pausedAt - startedAt - accumulatedPausedMs`（冻结在 pausedAt 瞬间）

> Web 版无需前台 Service，计时状态由服务端时间戳保证；前端 JS 仅负责每秒 UI 刷新，关闭页面不影响服务端记录的准确性。

### 10.6 计时完成提醒（规划中）

| 阶段   | 时间  | 动作                                           |
| ---- | --- | -------------------------------------------- |
| T+0s | 到点 | `Notification API` 弹出通知 + 页面高亮提示              |
| T+0s | 到点 | `<audio>` 循环播放提示音                             |
| 用户停止 | 任意  | 点击"停止"按钮 → 停止音频 + 关闭通知                       |

> Web Notification API 需用户授权；移动端浏览器对后台音频有限制，需规划降级方案（页面内闪烁 + 震动 API）。

### 10.7 思维导图模块（规划中）

| 维度   | 实现策略                                                     |
| ---- | -------------------------------------------------------- |
| 布局算法 | D3.js hierarchy + tree 布局，根节点在左，子节点向右展开                  |
| 连线绘制 | SVG path 三次贝塞尔曲线（d3.linkHorizontal）                       |
| 手势交互 | 鼠标拖拽平移 + 滚轮缩放（d3.zoom）                                   |
| 节点交互 | 单击折叠/展开；右键菜单（添加子任务 / 添加父任务 / 编辑 / 删除）                    |
| 状态色  | 已完成 → 绿色，进行中 → 蓝色，待开始 → 灰色                               |
| 数据同步 | 与任务页共享 `unified_tasks` 表，任一端修改另一端下次加载反映最新                |

### 10.8 甘特图模块（规划中）

| 维度   | 实现策略                                                     |
| ---- | -------------------------------------------------------- |
| 数据来源 | 按日期范围查询 `unified_tasks` 本周任务                              |
| 图表渲染 | ECharts 自定义甘特图或自绘 div 任务条                                |
| 详情查看 | 点击任务条弹出详情弹窗                                              |
| 空态   | 无任务时显示引导文案                                                |

### 10.9 数据页 Dashboard（规划中）

| 区域       | 组件         | 说明                              |
| -------- | ---------- | ------------------------------- |
| 周报卡片     | 卡片         | 今日推荐：完成 X/Y 任务 · 计时 X/Y 分钟      |
| 月份切换器    | 按钮 + 文本    | ‹ 2026年7月 ›，左右切换月份              |
| 任务完成热力色带 | 色带         | 按日分组统计已完成任务数，连续色带渐变             |
| 计时时长热力色带 | 色带         | 按日分组统计计时秒数，连续色带渐变               |
| 任务分类区域   | 可折叠卡片      | 项目任务 / 习惯养成 / 目标设定              |
| 入口卡片     | 卡片行        | 未完成 / 归档 / 回收站                  |

**热力色带算法**（规划，对齐 Kairos）：

| 策略     | 说明                              |
| ------ | ------------------------------- |
| 百分位数截断 | p95 作为 maxValue，忽略最高 5% 异常值      |
| 对数压缩   | `ln(value+1)/ln(p95+1)`，指数差距压缩为线性 |
| 滚动平均   | 3 日窗口平均，平滑日间波动                  |

**今日推荐算法**（规划，对齐 Kairos）：

| 步骤 | 说明                              |
| -- | ------------------------------- |
| 1  | 聚合过去最多 30 天的每日统计               |
| 2  | 按工作日/周末筛选同类历史                  |
| 3  | 指数衰减加权平均（衰减系数 λ=0.2，越近权重越高）     |
| 4  | 数据不足 3 个时返回默认推荐值（任务 3 个、计时 90 分钟） |

***

## 11. 后续扩展路线

### 11.1 版本规划

| 版本    | 内容                                        | 状态   |
| ----- | ----------------------------------------- | ---- |
| v0.1  | 用户认证（登录/登出）、数据库初始化、服务器信息展示、响应式布局          | ✅ 已完成 |
| v0.2【规划】 | 统一任务管理（UnifiedTask CRUD、树形结构、完成/重新激活）     | 待开发  |
| v0.3【规划】 | 计时器（倒计时/正计时、JS 驱动、循环、终止累加）                | 待开发  |
| v0.4【规划】 | 计时会话持久化与恢复算法、计时历史记录                       | 待开发  |
| v0.5【规划】 | 计时完成提醒（Web Notification + 音频）             | 待开发  |
| v0.6【规划】 | 软删除与回收站                                   | 待开发  |
| v0.7【规划】 | 模式切换（休闲/计划/工作/生活）                         | 待开发  |
| v0.8【规划】 | 重复任务与艾宾浩斯复习                               | 待开发  |
| v0.9【规划】 | 思维导图（D3.js 水平树形可视化）                       | 待开发  |
| v0.10【规划】 | 甘特图（本周任务排期可视化）                            | 待开发  |
| v0.11【规划】 | 数据页 Dashboard（热力色带、今日推荐、任务分类）              | 待开发  |
| v0.12【规划】 | 数据管理（导出/导入/清空）                            | 待开发  |
| v0.13【规划】 | 备忘录（块编辑器、Markdown 双向转换）                   | 待开发  |
| v0.14【规划】 | 历史报告与预测图表                                 | 待开发  |

### 11.2 未来扩展

| 优先级 | 模块     | 说明                              |
| ---- | ------ | ------------------------------- |
| 高    | 用户注册   | 注册页面 + 表单校验 + 重复用户名检测           |
| 高    | 任务搜索   | 按标题/描述关键词搜索                     |
| 中    | PWA    | Service Worker 离线缓存 + 添加到主屏幕    |
| 中    | 主题系统   | 浅色/深色/跟随系统                      |
| 中    | 国际化    | 多语言支持                           |
| 低    | WebSocket | 实时数据推送，取代轮询                     |

***

## 12. 附录：注释规范

本规范是项目所有 PHP 文件的注释基线。

### 12.1 PHPDoc 格式

```php
/**
 * 首句：一句话概括职责，陈述句式。
 *
 * 详述段：复杂逻辑用要点列表，强调"为什么这样设计"。
 *
 * @param string $username 用户名
 * @return array|null 用户记录，未找到返回 null
 */
```

### 12.2 三级注释要求

| 层级   | 要求                                          |
| ---- | ------------------------------------------- |
| 文件级  | 必加：文件职责 + 作者 + 日期（文件头部块注释）                  |
| 函数级  | public 函数必加；私有函数仅当逻辑非平凡时加。说明输入约定、返回语义、副作用   |
| 行内级  | 仅当逻辑不明显时加（如状态标记、算法边界）                        |

### 12.3 行内注释使用时机

- **应使用**（解释"为什么"）：`// 幂等检查：防止重复提交导致重复插入`
- **不应使用**（复述字面语义）：`$id = $row['id'];  // 获取 id`

### 12.4 中英文策略

- **中文为主**：所有注释正文使用中文
- **专有名词保留英文**：PHP、MariaDB、PDO、Session、bcrypt、D3.js 等
- **代码标识符用英文**：函数名、变量名均为英文，注释引用时直接使用

### 12.5 禁止事项

- 注释掉的代码块（dead code）—— 应直接删除
- 解释显而易见代码的废话注释 —— 删除
- 与代码实现不一致的注释 —— 修改代码时同步更新
- `TODO`/`FIXME` 不带说明 —— 应改为带说明或直接实现

***

## 13. 静态版（GitHub Pages）

为便于在无 PHP 环境中展示，项目同时提供**纯静态版本**：不依赖后端与数据库，任务数据存放在浏览器 `localStorage`。

在线地址：<https://lylliu05.github.io/CaraneWebText/>

### 13.1 页面

| 文件                | 说明                                              |
| ----------------- | ----------------------------------------------- |
| `index.html`      | 登录页（默认账号 `admin` / `admin123`），登录后直达任务页       |
| `taskflow.html`   | 任务管理：树形展示、折叠/展开、完成切换、子任务、级联删除、一键开始计时          |
| `task-form.html`  | 任务表单：新建 / 编辑 / 创建子任务、计时模式与计划时长、父任务调整（带循环引用校验） |
| `timer.html`      | 计时器：倒计时 / 正计时、暂停恢复、到点声音与系统通知、计时历史               |
| `mindmap.html`    | 思维导图：自绘 SVG 水平树、展开折叠、拖拽平移与滚轮缩放、双击节点编辑          |
| `gantt.html`      | 甘特图：按周 / 月排期、今天高亮、优先级配色、点击任务条编辑                |
| `dashboard.html`  | 数据看板：统计、今日推荐、双热力色带、任务分布、数据导出 / 导入 / 清空          |
| `404.html`        | 站点 404 页                                        |
| `assets/app.js`   | 核心逻辑：`Store` / `Auth` / `Tasks` / `Timer` / `UI` 五个模块 |
| `assets/style.css`| 样式表                                             |

底部导航为：任务 / 计时 / 导图 / 甘特 / 数据，登录后不再有独立首页。

### 13.2 数据存储

| Key                    | 内容                     |
| ---------------------- | ---------------------- |
| `caraneweb.users.v1`   | 本地账号（密码为 SHA-256 摘要）  |
| `caraneweb.session.v1` | 当前登录会话                |
| `caraneweb.tasks.v1`   | 全部任务数据                |
| `caraneweb.timer.v1`   | 当前计时会话（绝对时间戳，可恢复）   |
| `caraneweb.history.v1` | 计时历史记录                |

> 数据仅保存在当前浏览器，不会上传服务器。更换设备或清理缓存前，请在首页「数据管理」中导出 JSON 备份。
>
> 登录校验为纯前端演示级实现，无服务端参与，不能用于真实鉴权场景。

### 13.3 本地预览

由于使用 `crypto.subtle`（SHA-256），需通过 HTTP 访问：

```bash
python -m http.server 8000
# 浏览器打开 http://localhost:8000/
```

### 13.4 部署

`.github/workflows/deploy-pages.yml` 在每次推送到 `main` 时将根目录的静态文件打包为 `_site` 并发布，后端源码 `php/` 不会被发布。

首次使用需在仓库 **Settings → Pages → Build and deployment → Source** 选择 **GitHub Actions**。

### 13.5 当前仓库结构

```
CaraneWebTest/
├── index.html  taskflow.html  task-form.html
├── timer.html  mindmap.html  gantt.html  dashboard.html  404.html
├── assets/            # 静态版样式与脚本
├── .nojekyll          # 禁用 Jekyll
├── php/               # PHP + MariaDB 版（原根目录内容）
│   ├── config.php  index.php  login.php  logout.php  home.php
│   ├── install.php  task_action.php  task_form.php  taskflow.php
│   ├── lib/  assets/  database/
├── .github/workflows/deploy-pages.yml
└── README.md / README1.md
```
