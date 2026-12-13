# Security Policy

## 免责声明

Tabula 是一个数据库管理工具，持有你 MySQL 账号的全部权限。SQL 写操作（删库、清空表、批量删除、DDL 变更等）不可逆。**请勿将 Tabula 暴露在公网**，生产环境务必：

- 启用 HTTPS（`Secure` 会话 Cookie 依赖它）
- 将 `config.php` 中的 `allowed_hosts` 固定为受信任的数据库地址
- 如需只读访问，将 `read_only` 设为 `true`
- 使用最小权限的 MySQL 账号，而非 root
- 操作前备份目标数据

## 支持版本

| 版本 | 支持状态 |
| --- | --- |
| 最新发布版 | ✅ 支持 |
| 更早版本 | ❌ 不提供安全更新 |

## 报告漏洞

如果你发现安全漏洞，请通过 GitHub 的「Report a vulnerability」私密渠道提交，**不要**在公开 Issue 中披露细节。

报告请包含：

1. 受影响版本
2. 漏洞的复现步骤
3. 潜在影响评估
4. 建议的修复方案（如有）

我们将在确认后尽快修复，并在修复版本发布后公开致谢（除非你要求匿名）。

## 安全基线

本项目在设计中遵循以下安全实践：

- 全量 PDO 参数化查询，杜绝 SQL 注入
- 标识符（库名 / 表名 / 字段名）反引号转义
- CSRF 防护与登录失败限流
- 会话加固：`HttpOnly` + `SameSite` + 严格模式 + 仅 Cookie 传递
- 安全响应头：CSP、`X-Frame-Options: DENY`、`X-Content-Type-Options: nosniff` 等
- 危险操作二次确认
