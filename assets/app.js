/**
 * CaraneWebTest 静态版 · 前端核心逻辑
 *
 * 无后端依赖，数据持久化到浏览器 localStorage，可直接部署到 GitHub Pages。
 * 模块划分：
 *   Store  — localStorage 读写封装
 *   Auth   — 本地账号与会话（演示级鉴权）
 *   Tasks  — UnifiedTask 仓库（CRUD / 树形 / 统计 / 导入导出）
 *   UI     — 页面外壳（顶栏 + 底部导航）、Toast、Flash 消息
 */
(function () {
    'use strict';

    /* ==================== 常量 ==================== */

    var APP_NAME = 'CaraneWebTest';
    var APP_VERSION = 'v0.3.0-static';

    var KEY_USERS = 'caraneweb.users.v1';
    var KEY_SESSION = 'caraneweb.session.v1';
    var KEY_TASKS = 'caraneweb.tasks.v1';
    var KEY_TIMER = 'caraneweb.timer.v1';
    var KEY_HISTORY = 'caraneweb.history.v1';
    var KEY_FLASH = 'caraneweb.flash';

    var PRIORITY_LABEL = { NONE: '无', LOW: '低', MEDIUM: '中', HIGH: '高' };
    var PRIORITY_CLASS = { NONE: 'pri-none', LOW: 'pri-low', MEDIUM: 'pri-medium', HIGH: 'pri-high' };
    var TASK_TYPE_LABEL = { NORMAL: '普通任务', PROJECT_TASK: '项目任务', HABIT_TRACKER: '习惯养成' };

    var NAV_ITEMS = [
        { key: 'taskflow', label: '任务', href: 'taskflow.html', icon: '📋' },
        { key: 'timer', label: '计时', href: 'timer.html', icon: '⏱' },
        { key: 'mindmap', label: '导图', href: 'mindmap.html', icon: '🌳' },
        { key: 'gantt', label: '甘特', href: 'gantt.html', icon: '📊' },
        { key: 'dashboard', label: '数据', href: 'dashboard.html', icon: '📈' }
    ];

    /* ==================== 基础工具 ==================== */

    function $(selector, root) {
        return (root || document).querySelector(selector);
    }

    /**
     * 创建 DOM 元素
     * @param {string} tag 标签名
     * @param {Object} attrs 属性（class / text / href / on 开头的事件 / 其余为 HTML 属性）
     * @param {Array} children 子节点
     */
    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        attrs = attrs || {};
        Object.keys(attrs).forEach(function (key) {
            var value = attrs[key];
            if (value === null || value === undefined || value === false) return;
            if (key === 'class') node.className = value;
            else if (key === 'text') node.textContent = value;
            else if (key.indexOf('on') === 0 && typeof value === 'function') {
                node.addEventListener(key.slice(2).toLowerCase(), value);
            } else if (key === 'dataset') {
                Object.keys(value).forEach(function (d) { node.dataset[d] = value[d]; });
            } else if (value === true) node.setAttribute(key, '');
            else node.setAttribute(key, value);
        });
        (children || []).forEach(function (child) {
            if (child === null || child === undefined) return;
            node.appendChild(typeof child === 'string' ? document.createTextNode(child) : child);
        });
        return node;
    }

    /**
     * 日期格式化：yyyy-MM-dd → M月D日
     */
    function formatDate(value) {
        if (!value || value === '0000-00-00') return '';
        var parts = String(value).split('-');
        if (parts.length !== 3) return value;
        return Number(parts[1]) + '月' + Number(parts[2]) + '日';
    }

    function todayStr() {
        var d = new Date();
        var m = ('0' + (d.getMonth() + 1)).slice(-2);
        var day = ('0' + d.getDate()).slice(-2);
        return d.getFullYear() + '-' + m + '-' + day;
    }

    function nowStr() {
        var d = new Date();
        function pad(n) { return ('0' + n).slice(-2); }
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()) +
            ' ' + pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    }

    /** 毫秒 → mm:ss 或 h:mm:ss */
    function formatClock(ms) {
        var total = Math.max(0, Math.round(ms / 1000));
        var h = Math.floor(total / 3600);
        var m = Math.floor((total % 3600) / 60);
        var s = total % 60;
        function pad(n) { return ('0' + n).slice(-2); }
        return h > 0 ? h + ':' + pad(m) + ':' + pad(s) : pad(m) + ':' + pad(s);
    }

    /** 秒数 → 「x 小时 y 分」或「x 分」 */
    function formatDuration(seconds) {
        var total = Math.max(0, Math.round(Number(seconds) || 0));
        if (total < 60) return total + ' 秒';
        var m = Math.round(total / 60);
        if (m < 60) return m + ' 分';
        return Math.floor(m / 60) + ' 小时 ' + (m % 60) + ' 分';
    }

    /** 日期字符串（yyyy-MM-dd）→ Date（本地零点） */
    function parseDay(value) {
        var parts = String(value || '').split('-');
        if (parts.length !== 3) return null;
        return new Date(Number(parts[0]), Number(parts[1]) - 1, Number(parts[2]));
    }

    /** Date → yyyy-MM-dd */
    function toDay(date) {
        function pad(n) { return ('0' + n).slice(-2); }
        return date.getFullYear() + '-' + pad(date.getMonth() + 1) + '-' + pad(date.getDate());
    }

    /** 在给定日期上加减天数 */
    function addDays(date, amount) {
        var next = new Date(date.getTime());
        next.setDate(next.getDate() + amount);
        return next;
    }

    /**
     * 密码摘要：优先使用 SubtleCrypto SHA-256，不可用时降级为 DJB2
     *
     * 注意：纯前端不存在可信服务端，此处的哈希只用于避免明文存储，
     * 不具备真正的安全强度，请勿用于生产环境的敏感数据。
     */
    function hashPassword(password) {
        var input = 'caraneweb::' + password;
        if (window.crypto && window.crypto.subtle && window.TextEncoder) {
            try {
                return window.crypto.subtle
                    .digest('SHA-256', new TextEncoder().encode(input))
                    .then(toHex);
            } catch (e) { /* 降级 */ }
        }
        return Promise.resolve('djb2:' + djb2(input));
    }

    function toHex(buffer) {
        return Array.prototype.map.call(new Uint8Array(buffer), function (byte) {
            return ('0' + byte.toString(16)).slice(-2);
        }).join('');
    }

    function djb2(str) {
        var hash = 5381;
        for (var i = 0; i < str.length; i++) {
            hash = ((hash << 5) + hash + str.charCodeAt(i)) >>> 0;
        }
        return hash.toString(16);
    }

    /* ==================== 存储层 ==================== */

    var Store = {
        read: function (key, fallback) {
            try {
                var raw = window.localStorage.getItem(key);
                return raw === null ? fallback : JSON.parse(raw);
            } catch (e) {
                return fallback;
            }
        },
        write: function (key, value) {
            try {
                window.localStorage.setItem(key, JSON.stringify(value));
                return true;
            } catch (e) {
                UI.toast('本地存储写入失败：' + e.message);
                return false;
            }
        },
        remove: function (key) {
            try { window.localStorage.removeItem(key); } catch (e) { /* 忽略 */ }
        }
    };

    /* ==================== 认证 ==================== */

    var Auth = {
        _ready: null,

        /** 确保默认账号已写入本地库（幂等） */
        ready: function () {
            if (!Auth._ready) {
                var users = Store.read(KEY_USERS, null);
                if (Array.isArray(users) && users.length) {
                    Auth._ready = Promise.resolve();
                } else {
                    Auth._ready = hashPassword('admin123').then(function (hash) {
                        Store.write(KEY_USERS, [{
                            username: 'admin',
                            password: hash,
                            createdAt: new Date().toISOString()
                        }]);
                    });
                }
            }
            return Auth._ready;
        },

        login: function (username, password) {
            return Auth.ready().then(function () {
                return hashPassword(password);
            }).then(function (hash) {
                var users = Store.read(KEY_USERS, []);
                var user = users.filter(function (u) { return u.username === username; })[0];
                if (!user || user.password !== hash) {
                    throw new Error('用户名或密码错误');
                }
                Store.write(KEY_SESSION, { username: user.username, loginAt: Date.now() });
                return user.username;
            });
        },

        logout: function () { Store.remove(KEY_SESSION); },

        user: function () { return Store.read(KEY_SESSION, null); },

        /** 未登录则跳回登录页，返回是否已登录 */
        guard: function () {
            if (!Auth.user()) {
                window.location.replace('index.html');
                return false;
            }
            return true;
        }
    };

    /* ==================== 任务仓库 ==================== */

    var Tasks = {
        all: function () {
            var list = Store.read(KEY_TASKS, []);
            if (!Array.isArray(list)) return [];
            return list.slice().sort(function (a, b) {
                return (Number(a.completed) - Number(b.completed)) ||
                    (a.sort_order - b.sort_order) ||
                    (a.id - b.id);
            });
        },

        save: function (list) { return Store.write(KEY_TASKS, list); },

        get: function (id) {
            return Tasks.all().filter(function (t) { return t.id === Number(id); })[0] || null;
        },

        /** 扁平列表 → 树形结构（parent_id 失效时降级为根节点） */
        tree: function () {
            var list = Tasks.all();
            var map = {};
            var roots = [];
            list.forEach(function (task) {
                map[task.id] = Object.assign({}, task, { children: [] });
            });
            Object.keys(map).forEach(function (id) {
                var node = map[id];
                var parent = node.parent_id ? map[node.parent_id] : null;
                if (parent && parent !== node) parent.children.push(node);
                else roots.push(node);
            });
            return roots;
        },

        nextId: function () {
            var list = Tasks.all();
            var max = list.reduce(function (acc, t) { return Math.max(acc, Number(t.id) || 0); }, 0);
            return max + 1;
        },

        nextSortOrder: function (parentId) {
            var siblings = Tasks.all().filter(function (t) {
                return (t.parent_id || null) === (parentId || null);
            });
            return siblings.reduce(function (acc, t) { return Math.max(acc, t.sort_order || 0); }, -1) + 1;
        },

        /** targetId 是否为 taskId 的后代（用于环路检测） */
        isDescendant: function (taskId, targetId) {
            var map = {};
            Tasks.all().forEach(function (t) { map[t.id] = t; });
            var current = targetId;
            var guard = 0;
            while (current && guard++ < 1000) {
                if (Number(current) === Number(taskId)) return true;
                var node = map[current];
                if (!node || !node.parent_id) break;
                current = node.parent_id;
            }
            return false;
        },

        create: function (data) {
            var title = String(data.title || '').trim();
            if (!title) throw new Error('任务标题不能为空');

            var parentId = data.parent_id ? Number(data.parent_id) : null;
            if (parentId !== null && !Tasks.get(parentId)) {
                throw new Error('父任务不存在');
            }

            var list = Tasks.all();
            var task = {
                id: Tasks.nextId(),
                title: title,
                task_type: data.task_type || 'NORMAL',
                priority: data.priority || 'NONE',
                parent_id: parentId,
                start_date: data.start_date || null,
                due_date: data.due_date || null,
                timer_type: data.timer_type || null,
                duration_seconds: Number(data.duration_seconds) || 0,
                completed: 0,
                sort_order: Tasks.nextSortOrder(parentId),
                created_at: new Date().toISOString(),
                updated_at: new Date().toISOString()
            };
            list.push(task);
            Tasks.save(list);
            return task;
        },

        update: function (id, data) {
            var list = Tasks.all();
            var task = list.filter(function (t) { return t.id === Number(id); })[0];
            if (!task) throw new Error('任务不存在');

            if ('title' in data) {
                var title = String(data.title || '').trim();
                if (!title) throw new Error('任务标题不能为空');
                task.title = title;
            }
            if ('task_type' in data) task.task_type = data.task_type;
            if ('priority' in data) task.priority = data.priority;
            if ('start_date' in data) task.start_date = data.start_date || null;
            if ('due_date' in data) task.due_date = data.due_date || null;
            if ('timer_type' in data) task.timer_type = data.timer_type || null;
            if ('duration_seconds' in data) task.duration_seconds = Number(data.duration_seconds) || 0;

            if ('parent_id' in data) {
                var parentId = data.parent_id ? Number(data.parent_id) : null;
                if (parentId !== null) {
                    if (parentId === Number(id)) throw new Error('不能将任务设为自身的子任务');
                    if (!Tasks.get(parentId)) throw new Error('父任务不存在');
                    if (Tasks.isDescendant(id, parentId)) {
                        throw new Error('不能将任务移动到其子任务下（会造成循环引用）');
                    }
                }
                task.parent_id = parentId;
            }

            task.updated_at = new Date().toISOString();
            Tasks.save(list);
            return task;
        },

        toggle: function (id) {
            var list = Tasks.all();
            var task = list.filter(function (t) { return t.id === Number(id); })[0];
            if (!task) throw new Error('任务不存在');
            task.completed = task.completed ? 0 : 1;
            task.updated_at = new Date().toISOString();
            Tasks.save(list);
            return task;
        },

        /** 删除任务及其全部后代 */
        remove: function (id) {
            var list = Tasks.all();
            var pending = [Number(id)];
            var removing = [];
            while (pending.length) {
                var current = pending.pop();
                removing.push(current);
                list.forEach(function (t) {
                    if (t.parent_id && Number(t.parent_id) === current) pending.push(t.id);
                });
            }
            var next = list.filter(function (t) { return removing.indexOf(t.id) === -1; });
            Tasks.save(next);
            return removing.length;
        },

        count: function (completedOnly) {
            var list = Tasks.all();
            return completedOnly
                ? list.filter(function (t) { return t.completed; }).length
                : list.length;
        },

        childrenOf: function (id) {
            return Tasks.all().filter(function (t) {
                return t.parent_id && Number(t.parent_id) === Number(id);
            });
        },

        /** 导出全部任务（含版本号，便于后续迁移） */
        exportJSON: function () {
            return JSON.stringify({
                app: APP_NAME,
                version: APP_VERSION,
                exported_at: new Date().toISOString(),
                tasks: Tasks.all()
            }, null, 2);
        },

        /** 导入任务：mode = merge（追加）| replace（覆盖） */
        importJSON: function (text, mode) {
            var payload = JSON.parse(text);
            var incoming = Array.isArray(payload) ? payload : payload.tasks;
            if (!Array.isArray(incoming)) throw new Error('文件格式不正确');

            if (mode === 'replace') {
                Tasks.save(normalizeTasks(incoming));
                return incoming.length;
            }

            var list = Tasks.all();
            var maxId = list.reduce(function (acc, t) { return Math.max(acc, Number(t.id) || 0); }, 0);
            var idMap = {};
            incoming.forEach(function (task) {
                if (!task || !task.title) return;
                maxId += 1;
                idMap[task.id] = maxId;
                list.push({
                    id: maxId,
                    title: String(task.title),
                    task_type: task.task_type || 'NORMAL',
                    priority: task.priority || 'NONE',
                    parent_id: task.parent_id ? (idMap[task.parent_id] || null) : null,
                    start_date: task.start_date || null,
                    due_date: task.due_date || null,
                    completed: task.completed ? 1 : 0,
                    sort_order: typeof task.sort_order === 'number' ? task.sort_order : maxId,
                    created_at: task.created_at || new Date().toISOString(),
                    updated_at: new Date().toISOString()
                });
            });
            Tasks.save(list);
            return incoming.length;
        },

        clear: function () { Tasks.save([]); }
    };

    function normalizeTasks(list) {
        var maxId = 0;
        return list.filter(function (t) { return t && t.title; }).map(function (t) {
            maxId += 1;
            return {
                id: typeof t.id === 'number' ? t.id : maxId,
                title: String(t.title),
                task_type: t.task_type || 'NORMAL',
                priority: t.priority || 'NONE',
                parent_id: t.parent_id ? Number(t.parent_id) : null,
                start_date: t.start_date || null,
                due_date: t.due_date || null,
                completed: t.completed ? 1 : 0,
                sort_order: typeof t.sort_order === 'number' ? t.sort_order : maxId,
                created_at: t.created_at || new Date().toISOString(),
                updated_at: new Date().toISOString()
            };
        });
    }

    /* ==================== 计时器 ==================== */

    /**
     * 计时会话与历史
     *
     * 会话只记录绝对时间戳（startedAt / pausedMs / pausedAt），
     * 页面刷新或关闭后按当前时间重算已用时长，实现恢复。
     */
    var Timer = {
        session: function () { return Store.read(KEY_TIMER, null); },

        /** 基于绝对时间戳推导当前状态 */
        state: function () {
            var session = Timer.session();
            if (!session) return null;

            var now = Date.now();
            var elapsed = session.status === 'paused'
                ? session.pausedAt - session.startedAt - session.pausedMs
                : now - session.startedAt - session.pausedMs;
            if (elapsed < 0) elapsed = 0;

            var isCountdown = session.mode === 'COUNTDOWN';
            return {
                taskId: session.taskId,
                title: session.title,
                mode: session.mode,
                status: session.status,
                durationMs: session.durationMs,
                elapsedMs: elapsed,
                remainingMs: isCountdown ? Math.max(0, session.durationMs - elapsed) : 0,
                finished: isCountdown && elapsed >= session.durationMs
            };
        },

        /** 开始计时：mode = COUNTDOWN | STOPWATCH，minutes 为倒计时计划分钟数 */
        start: function (task, mode, minutes) {
            var isCountdown = mode === 'COUNTDOWN';
            var planMs = isCountdown
                ? Math.max(1, Number(minutes) || (task.duration_seconds ? Math.round(task.duration_seconds / 60) : 25)) * 60000
                : 0;
            Store.write(KEY_TIMER, {
                taskId: task.id,
                title: task.title,
                mode: isCountdown ? 'COUNTDOWN' : 'STOPWATCH',
                durationMs: planMs,
                startedAt: Date.now(),
                pausedMs: 0,
                pausedAt: null,
                status: 'running'
            });
        },

        pause: function () {
            var session = Timer.session();
            if (!session || session.status !== 'running') return;
            session.status = 'paused';
            session.pausedAt = Date.now();
            Store.write(KEY_TIMER, session);
        },

        resume: function () {
            var session = Timer.session();
            if (!session || session.status !== 'paused') return;
            session.pausedMs += Date.now() - session.pausedAt;
            session.pausedAt = null;
            session.status = 'running';
            Store.write(KEY_TIMER, session);
        },

        /** 结束计时并写入历史，返回本次秒数；aborted 标记为提前终止 */
        stop: function (aborted) {
            var state = Timer.state();
            if (!state) return 0;
            var seconds = Math.round(state.elapsedMs / 1000);
            if (seconds > 0) {
                var history = Store.read(KEY_HISTORY, []);
                history.push({
                    taskId: state.taskId,
                    title: state.title,
                    seconds: seconds,
                    mode: state.mode,
                    date: todayStr(),
                    finishedAt: new Date().toISOString(),
                    aborted: aborted ? 1 : 0
                });
                Store.write(KEY_HISTORY, history);
            }
            Store.remove(KEY_TIMER);
            return seconds;
        },

        history: function () {
            var list = Store.read(KEY_HISTORY, []);
            return Array.isArray(list) ? list : [];
        },

        /** 指定日期的累计计时秒数 */
        secondsOn: function (day) {
            return Timer.history().filter(function (item) { return item.date === day; })
                .reduce(function (acc, item) { return acc + item.seconds; }, 0);
        },

        /** 任务累计计时秒数 */
        secondsOf: function (taskId) {
            return Timer.history().filter(function (item) { return item.taskId === taskId; })
                .reduce(function (acc, item) { return acc + item.seconds; }, 0);
        }
    };

    /* ==================== UI 外壳 ==================== */

    var UI = {
        /** 渲染顶栏与底部导航，未登录自动跳转 */
        renderShell: function (activeNav) {
            if (!Auth.guard()) return false;

            var user = Auth.user() || { username: 'guest' };
            var headerHost = $('#app-header');
            var navHost = $('#app-nav');

            if (headerHost) {
                headerHost.appendChild(el('header', { class: 'topbar' }, [
                    el('span', { class: 'topbar-brand', text: APP_NAME }),
                    el('div', { class: 'topbar-right' }, [
                        el('span', { class: 'topbar-user', text: '👤 ' + user.username }),
                        el('a', {
                            class: 'btn btn-sm', href: '#',
                            onclick: function (event) {
                                event.preventDefault();
                                Auth.logout();
                                window.location.replace('index.html');
                            },
                            text: '退出'
                        })
                    ])
                ]));
            }

            if (navHost) {
                var inner = el('div', { class: 'bottom-nav-inner' });
                NAV_ITEMS.forEach(function (item) {
                    var enabled = Boolean(item.href);
                    inner.appendChild(el('a', {
                        class: 'nav-item' + (item.key === activeNav ? ' active' : '') + (enabled ? '' : ' disabled'),
                        href: item.href || '#',
                        onclick: enabled ? null : function (event) {
                            event.preventDefault();
                            UI.toast(item.label + '模块规划中');
                        }
                    }, [
                        el('span', { class: 'nav-icon', text: item.icon }),
                        el('span', { class: 'nav-label', text: item.label })
                    ]));
                });
                navHost.appendChild(el('nav', { class: 'bottom-nav' }, [inner]));
            }
            return true;
        },

        renderFooter: function () {
            var host = $('#app-footer');
            if (!host) return;
            host.appendChild(el('footer', {
                class: 'footer',
                text: APP_NAME + ' ' + APP_VERSION + ' · 静态版（localStorage）'
            }));
        },

        toast: function (message) {
            var node = el('div', { class: 'toast', text: message });
            document.body.appendChild(node);
            requestAnimationFrame(function () { node.classList.add('show'); });
            window.setTimeout(function () {
                node.classList.remove('show');
                window.setTimeout(function () { node.remove(); }, 260);
            }, 1800);
        },

        flash: function (message, type) {
            try {
                window.sessionStorage.setItem(KEY_FLASH, JSON.stringify({ message: message, type: type || 'success' }));
            } catch (e) { /* 忽略 */ }
        },

        /** 读取并消费一次性提示消息 */
        consumeFlash: function () {
            var host = $('#flash-host');
            var raw = null;
            try {
                raw = window.sessionStorage.getItem(KEY_FLASH);
                window.sessionStorage.removeItem(KEY_FLASH);
            } catch (e) { /* 忽略 */ }
            if (!raw || !host) return;
            var data = JSON.parse(raw);
            host.appendChild(el('div', { class: 'alert alert-' + data.type, text: data.message }));
        }
    };

    /* ==================== 对外接口 ==================== */

    window.App = {
        APP_NAME: APP_NAME,
        APP_VERSION: APP_VERSION,
        PRIORITY_LABEL: PRIORITY_LABEL,
        PRIORITY_CLASS: PRIORITY_CLASS,
        TASK_TYPE_LABEL: TASK_TYPE_LABEL,
        Store: Store,
        Auth: Auth,
        Tasks: Tasks,
        Timer: Timer,
        UI: UI,
        el: el,
        $: $,
        formatDate: formatDate,
        formatClock: formatClock,
        formatDuration: formatDuration,
        parseDay: parseDay,
        toDay: toDay,
        addDays: addDays,
        todayStr: todayStr,
        nowStr: nowStr
    };
})();
