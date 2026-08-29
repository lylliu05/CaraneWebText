# CaraneWebTest · 静态版（GitHub Pages）

本目录是 CaraneWebTest 的**纯静态版本**：不依赖 PHP 与数据库，所有数据存放在浏览器 `localStorage`，可直接部署到 GitHub Pages。

在线地址：<https://lylliu05.github.io/CaraneWebText/>

## 页面

| 页面                | 说明                                             |
| ----------------- | ---------------------------------------------- |
| `index.html`      | 登录页（默认账号 `admin` / `admin123`）                |
| `home.html`       | 首页概览：任务统计、功能清单、数据管理、运行环境                      |
| `taskflow.html`   | 任务管理：树形展示、折叠/展开、完成切换、添加子任务、删除（含子任务）           |
| `task-form.html`  | 任务表单：新建 / 编辑 / 创建子任务（支持改父任务，带循环引用校验）          |
| `404.html`        | 站点 404 页                                       |
| `assets/app.js`   | 核心逻辑：`Store` / `Auth` / `Tasks` / `UI` 四个模块   |
| `assets/style.css`| 样式表（沿用 PHP 版视觉风格，另加静态版组件）                     |

## 数据存储

| Key                    | 内容                     |
| ---------------------- | ---------------------- |
| `caraneweb.users.v1`   | 本地账号（密码为 SHA-256 摘要）  |
| `caraneweb.session.v1` | 当前登录会话                |
| `caraneweb.tasks.v1`   | 全部任务数据                |

> 数据仅保存在当前浏览器，不会上传服务器。更换设备或清理缓存前，请在首页「数据管理」中导出 JSON 备份。

## 本地预览

由于使用 `crypto.subtle`（SHA-256），需通过 HTTP 访问，直接双击打开 HTML 文件会降级为弱哈希：

```bash
cd docs
python -m http.server 8000
# 浏览器打开 http://localhost:8000/
```

## 部署

仓库已配置 `.github/workflows/deploy-pages.yml`：推送到 `main` 分支且 `docs/**` 有变更时，自动打包 `docs` 目录并发布到 GitHub Pages。

首次使用需在仓库 **Settings → Pages → Build and deployment → Source** 选择 **GitHub Actions**。
