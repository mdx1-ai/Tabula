# Changelog

本项目的所有重要变更都将记录在此文件中。格式遵循 [Keep a Changelog](https://keepachangelog.com/zh-CN/1.1.0/)，版本号遵循 [语义化版本](https://semver.org/lang/zh-CN/)。

## [Unreleased]

### Added
- 类 phpMyAdmin 的 MySQL / MariaDB 数据库管理面板初版
- 服务器概览：版本、字符集、账号信息、运行时长、进程列表
- 数据库与数据表管理：建库/删库、建表/删表/重命名/清空
- 表结构管理：字段增改删、索引/外键查看与维护、可视化建表
- 数据浏览与编辑：分页、搜索、排序、记录增删改、批量删除、无主键表按全列定位
- SQL 控制台：多语句执行、存储过程 DELIMITER、行号编辑器、快捷片段、结果预览与 TSV 复制
- 导入导出：SQL 脚本导入、带表头 CSV 导入（事务回滚）、SQL/CSV 流式导出
- 明暗主题跟随系统 + 手动切换，移动端响应式布局
- 安全：PDO 参数化、标识符转义、CSRF、会话加固、登录限流、危险操作二次确认

### Changed
- 兼容 PHP 7.0+：移除全部 PHP 7.1+/8.x 语法，新增兼容垫片
