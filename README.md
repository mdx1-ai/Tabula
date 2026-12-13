# Tabula

> 一个轻量、美观、开箱即用的 MySQL / MariaDB 数据库管理面板，用原生 PHP 编写，无需任何框架或构建工具。

Tabula 是一个类似 phpMyAdmin 的 Web 数据库管理工具。它使用单个 MySQL 账号直接鉴权，界面简约精致，默认跟随系统外观（浅色 / 深色），功能覆盖日常的数据库与数据表管理、记录编辑、SQL 执行与导入导出。

> ⚠️ **安全提示**：Tabula 持有你 MySQL 账号的全部权限，SQL 写操作不可逆。请勿将其暴露在公网，或务必配合 HTTPS 与访问白名单使用。

---

## ✨ 功能特性

- **服务器概览**：版本、字符集、账号信息、运行时长、连接指标与 `SHOW FULL PROCESSLIST` 进程列表
- **数据库管理**：全景统计、新建 / 删除数据库、数据表列表（引擎 / 大小 / 估算行数）
- **表结构管理**：可视化建表（字段动态增删）、字段增改删、索引 / 外键查看与维护、重命名 / 清空 / 删除表
- **数据浏览与编辑**：分页 + 搜索 + 排序，记录新增 / 编辑 / 批量删除，支持 `NULL` / 默认值 / `HEX` 二进制三种赋值方式，支持无主键表按全列定位
- **SQL 控制台**：多语句执行、存储过程 `DELIMITER`、行号编辑器、`Ctrl+Enter` 执行、快捷片段、结果集预览与 TSV 复制
- **导入导出**：`.sql` 脚本导入、带表头 CSV 导入（事务回滚）、SQL / CSV 导出（分批流式，不占内存）
- **明暗主题**：默认跟随系统，顶栏可手动循环切换「系统 → 浅色 → 深色」，移动端侧栏抽屉 + 宽表横向滚动

## 🔒 安全设计

- 登录直接验证 MySQL 账号，凭据仅存服务端会话，`HttpOnly` + `SameSite`，空闲超时
- 全量 PDO 参数化查询，标识符（库名 / 表名 / 字段名）反引号转义
- CSRF 防护、登录失败限流
- 删库 / 清空表 / 批量删除 / 高风险 SQL 二次确认
- 安全响应头（CSP、`X-Frame-Options`、`nosniff` 等）
- `config.php` 可设 `read_only` 只读模式与 `allowed_hosts` 主机白名单

## 🧰 环境要求

- PHP **7.0+**（已在 7.0–8.x 语法层面保持兼容）
- `pdo_mysql` 扩展（必需）
- MySQL 5.7+ / MariaDB 10.x
- Apache 或 Nginx（也可用 PHP 内置服务器）

## 🚀 快速开始

### 1. 获取代码

```bash
git clone https://github.com/<your-username>/tabula.git
cd tabula
```

### 2. 配置

编辑根目录的 `config.php`，按需调整默认主机、端口、字符集与安全项：

```php
return [
    'app_name'       => 'Tabula',
    'default_host'   => '127.0.0.1',   // 默认数据库主机
    'default_port'   => 3306,
    'default_charset'=> 'utf8mb4',
    'allowed_hosts'  => ['127.0.0.1', 'localhost'], // 可连接的数据库主机白名单
    'read_only'      => false,          // 设为 true 时仅允许只读查询
];
```

MySQL 的账号密码**不需要**写进配置——登录时由登录表单提交，并保存在服务端会话中。

### 3. 运行

**开发 / 本地预览（PHP 内置服务器）：**

```bash
php -S 127.0.0.1:8080 -t public
```

访问 `http://127.0.0.1:8080`，用你的 MySQL 账号登录。

**Apache：** 将站点根目录指向 `public/`（项目自带 `.htaccess` 已处理路由与目录保护）。

**Nginx：** 将 `root` 指向 `public/`，并把 `.php` 请求交给 `php-fpm` 处理。

> **重要**：无论哪种方式，都必须以 `public/` 作为 Web 根目录，`src/`、`config.php` 与 `storage/` 不应被直接访问。项目已附带多层 `.htaccess` 防护。

---

## 📁 目录结构

```
tabula/
├── public/            # Web 根目录（站点根指向这里）
│   ├── index.php      # 入口与统一路由
│   └── assets/        # app.css / app.js
├── src/               # 后端类与视图（不可直接访问）
│   ├── Database.php   # PDO 数据层
│   ├── SqlParser.php  # SQL 分割器与危险语句识别
│   ├── Auth.php       # 鉴权与会话
│   ├── Csrf.php       # CSRF 防护
│   ├── actions.php    # 动作处理
│   ├── views.php      # 布局渲染
│   ├── pages_*.php    # 各页面视图
│   ├── helpers.php    # 工具函数与 PHP 7.0 兼容垫片
│   └── bootstrap.php  # 启动引导
├── config.php         # 配置文件
└── storage/           # 预留（受 .htaccess 保护）
```

## 📄 文档

- [安全说明](SECURITY.md) — 安全策略与漏洞报告流程
- [贡献指南](CONTRIBUTING.md) — 如何参与贡献
- [变更日志](CHANGELOG.md) — 版本历史

## 🤝 贡献

欢迎任何形式的贡献：提交 issue、修复 bug、改进文档或提出新功能。请先阅读 [CONTRIBUTING.md](CONTRIBUTING.md)。

## 📜 许可证

本项目采用 [MIT License](LICENSE) 开源。

> 注意：MIT 许可证意味着软件按「现状」提供，作者不对使用本工具对数据库造成的任何数据损失承担责任。请务必在生产环境操作前做好备份。
