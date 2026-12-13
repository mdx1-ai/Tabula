# 贡献指南

感谢你有意参与 Tabula 的开发！以下是一些帮助你顺利提交贡献的说明。

## 开始之前

- 请先查看现有 [Issues](https://github.com/<your-username>/tabula/issues) 和 [Pull Requests](https://github.com/<your-username>/tabula/pulls)，避免重复工作。
- 大的功能改动建议先开 Issue 讨论设计思路，再动手实现。
- 报告 bug 时请附上：PHP 版本、MySQL/MariaDB 版本、复现步骤与报错信息。

## 开发环境

```bash
git clone https://github.com/<your-username>/tabula.git
cd tabula
php -S 127.0.0.1:8080 -t public
```

## 兼容性约定

- **目标 PHP 版本：7.0+**。请勿使用 PHP 7.1+ / 8.x 的语法，包括但不限于：
  - 箭头函数 `fn() =>`
  - `match` 表达式
  - 构造器属性提升、`readonly`
  - `void` / `never` / `mixed` / 联合类型 / 可空类型（`?array` 等）
  - `str_contains` / `str_starts_with` / `str_ends_with`（请用 `helpers.php` 中的垫片）
  - `JSON_THROW_ON_ERROR`
  - CSV 函数的 `$escape` 参数（请用 `tabula_fgetcsv` / `tabula_fputcsv` / `tabula_str_getcsv`）
  - `[$a, $b] =` 数组解构（请用 `list()`）
  - `session_set_cookie_params()` 的数组参数形式
- 新增数据库查询必须使用 PDO 参数化，标识符走 `Database::id()` / `Database::qualified()` 转义。

## 提交规范

- 提交信息使用简洁的英文或中文，清晰描述「做了什么」和「为什么」。
- 一个提交专注一件事，避免混入无关改动。
- 涉及功能变更时，请同步更新 `CHANGELOG.md`。

## 检查清单

提交 PR 前，请确认：

```bash
# 语法检查
for file in config.php src/*.php public/*.php; do php -l "$file" || exit 1; done

# 前端脚本检查（如有改动）
node --check public/assets/app.js
```

- [ ] 代码符合 PHP 7.0+ 兼容约定
- [ ] 数据库操作已参数化 / 标识符已转义
- [ ] 危险操作保留了二次确认
- [ ] 文档（README / CHANGELOG）已同步

感谢你的贡献！🎉
