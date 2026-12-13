<?php

declare(strict_types=1);

function handle_post_action(Database $db, array $config): array
{
    Csrf::verify();
    $action = post_string('action');
    $database = post_string('db');
    $table = post_string('table');

    if ($action === 'export') {
        return handle_export($db, $database, $table);
    }

    if ($action === 'execute_sql' || $action === 'import_sql') {
        return handle_sql($db, $config, $action, $database);
    }
    if ($action === 'import_csv') {
        handle_csv_import($db, $config);
    }

    require_write($config);

    switch ($action) {
        case 'create_database':
            $name = post_string('name');
            $db->createDatabase($name, post_string('charset', 'utf8mb4'), post_string('collation'));
            flash('数据库 ' . $name . ' 已创建。');
            redirect(['route' => 'database', 'db' => $name]);

        case 'drop_database':
            require_confirmation();
            $db->dropDatabase($database);
            flash('数据库 ' . $database . ' 已删除。');
            redirect(['route' => 'dashboard']);

        case 'create_table':
            $fields = $_POST['fields'] ?? [];
            if (!is_array($fields)) {
                throw new InvalidArgumentException('字段定义格式无效。');
            }
            $name = post_string('name');
            $db->createTable($database, $name, $fields, post_string('engine', 'InnoDB'), post_string('comment'));
            flash('数据表 ' . $name . ' 已创建。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $name]);

        case 'rename_table':
            $newName = post_string('new_name');
            $db->renameTable($database, $table, $newName);
            flash('数据表已重命名为 ' . $newName . '。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $newName]);

        case 'drop_table':
            require_confirmation();
            $db->dropTable($database, $table);
            flash('数据表 ' . $table . ' 已删除。');
            redirect(['route' => 'database', 'db' => $database]);

        case 'truncate_table':
            require_confirmation();
            $db->truncateTable($database, $table);
            flash('数据表 ' . $table . ' 已清空，自增计数已重置。');
            redirect(['route' => 'browse', 'db' => $database, 'table' => $table]);

        case 'add_column':
            $field = $_POST['field'] ?? [];
            if (!is_array($field)) {
                throw new InvalidArgumentException('字段定义格式无效。');
            }
            $db->addColumn($database, $table, $field, post_string('position'), post_string('after'));
            flash('字段已添加。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $table]);

        case 'update_column':
            $field = $_POST['field'] ?? [];
            if (!is_array($field)) {
                throw new InvalidArgumentException('字段定义格式无效。');
            }
            $original = post_string('original_column');
            $db->updateColumn($database, $table, $original, $field, post_string('position'), post_string('after'));
            flash('字段定义已更新。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $table]);

        case 'drop_column':
            require_confirmation();
            $column = post_string('column');
            $db->dropColumn($database, $table, $column);
            flash('字段 ' . $column . ' 已删除。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $table]);

        case 'add_index':
            $columns = $_POST['columns'] ?? [];
            if (!is_array($columns)) {
                throw new InvalidArgumentException('索引字段格式无效。');
            }
            $db->addIndex($database, $table, post_string('name'), $columns, post_string('index_type', 'INDEX'));
            flash('索引已创建。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $table]);

        case 'drop_index':
            require_confirmation();
            $index = post_string('index');
            $db->dropIndex($database, $table, $index);
            flash('索引 ' . $index . ' 已删除。');
            redirect(['route' => 'structure', 'db' => $database, 'table' => $table]);

        case 'save_row':
            $identifier = post_string('row_id');
            $isNew = $identifier === '';
            $affected = $db->saveRow($database, $table, $_POST, $isNew ? null : $identifier);
            flash($isNew ? '记录已插入。' : ($affected > 0 ? '记录已更新。' : '记录内容没有变化。'));
            redirect(['route' => 'browse', 'db' => $database, 'table' => $table]);

        case 'delete_rows':
            require_confirmation();
            if (post_string('delete_one') !== '') {
                $identifiers = [post_string('delete_one')];
            } else {
                $identifiers = $_POST['row_ids'] ?? [];
            }
            if (!is_array($identifiers) || !$identifiers) {
                throw new InvalidArgumentException('请先选择要删除的记录。');
            }
            $deleted = $db->deleteRows($database, $table, $identifiers);
            flash('已删除 ' . $deleted . ' 条记录。');
            redirect(['route' => 'browse', 'db' => $database, 'table' => $table]);

        default:
            throw new InvalidArgumentException('不支持的操作：' . $action);
    }
}

function handle_sql(Database $db, array $config, string $action, string $database): array
{
    $isImport = $action === 'import_sql';
    if ($isImport) {
        require_write($config);
        list($path) = validated_upload('sql_file', (int) $config['max_import_bytes'], ['sql']);
        $sql = file_get_contents($path);
        if ($sql === false || trim($sql) === '') {
            throw new InvalidArgumentException('SQL 文件为空或无法读取。');
        }
    } else {
        $sql = post_string('sql');
        if (trim($sql) === '') {
            throw new InvalidArgumentException('请输入至少一条 SQL 语句。');
        }
    }

    $statements = SqlParser::split($sql);
    if (!$statements) {
        throw new InvalidArgumentException('没有解析到可执行的 SQL 语句。');
    }
    if (count($statements) > $config['max_import_statements']) {
        throw new RuntimeException('语句数量超过单次执行限制：' . $config['max_import_statements']);
    }
    if ($config['read_only'] && !SqlParser::isReadOnly($statements)) {
        throw new RuntimeException('只读模式下仅允许 SELECT、SHOW、DESC 和 EXPLAIN。');
    }
    if (SqlParser::hasDangerous($statements)) {
        require_confirmation();
    }

    $results = $db->runSql($statements, 200, $isImport ? '' : $database);
    $errors = count(array_filter($results, static function ($result) {
        return isset($result['error']);
    }));
    return [
        'sqlResults' => $results,
        'sqlText' => $isImport ? '' : $sql,
        'sqlNotice' => $errors === 0
            ? '已成功执行 ' . count($results) . ' 条语句。'
            : '执行在第 ' . count($results) . ' 条语句处停止，请检查错误详情。',
    ];
}

function handle_export(Database $db, string $database, string $table): array
{
    if ($database === '' || !$db->databaseExists($database)) {
        throw new InvalidArgumentException('请选择要导出的数据库。');
    }
    $format = post_string('format', 'sql');
    if (!in_array($format, ['sql', 'csv'], true)) {
        throw new InvalidArgumentException('导出格式仅支持 SQL 或 CSV。');
    }
    $scope = post_string('scope', $table !== '' ? 'table' : 'database');
    $onlyTable = $scope === 'table' ? $table : null;
    if ($onlyTable !== null && !$db->tableExists($database, $onlyTable)) {
        throw new InvalidArgumentException('要导出的数据表不存在。');
    }
    if ($format === 'csv' && $onlyTable === null) {
        throw new InvalidArgumentException('CSV 导出需要选择一张数据表。');
    }
    if ($format === 'sql' && !bool_post('structure') && !bool_post('data')) {
        throw new InvalidArgumentException('SQL 导出至少需要包含结构或数据中的一项。');
    }
    $delimiter = isset($_POST['delimiter']) && is_string($_POST['delimiter']) ? $_POST['delimiter'] : ',';
    $safeName = preg_replace('/[^A-Za-z0-9_\-]+/', '_', $database . ($onlyTable ? '_' . $onlyTable : ''));
    $filename = $safeName . '_' . date('Ymd_His') . '.' . ($format === 'csv' ? 'csv' : 'sql');

    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    header('Content-Type: ' . ($format === 'csv' ? 'text/csv; charset=UTF-8' : 'application/sql; charset=UTF-8'));
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');

    if ($format === 'csv') {
        $db->exportCsv($database, $onlyTable, $delimiter);
    } else {
        $db->exportSql($database, $onlyTable, bool_post('structure'), bool_post('data'));
    }
    exit;
}

function validated_upload(string $key, int $maxBytes, array $extensions): array
{
    $file = $_FILES[$key] ?? null;
    if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        throw new InvalidArgumentException('请选择要上传的文件。');
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('文件上传失败，错误码：' . $file['error'] . '。请检查 PHP 上传大小限制。');
    }
    $size = (int) ($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        throw new RuntimeException('文件大小无效或超过限制 ' . format_bytes($maxBytes) . '。');
    }
    $extension = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
    if (!in_array($extension, $extensions, true) || !is_uploaded_file((string) $file['tmp_name'])) {
        throw new InvalidArgumentException('文件类型无效，仅允许：' . implode(', ', $extensions));
    }
    return [(string) $file['tmp_name'], (string) $file['name'], $size];
}

function handle_csv_import(Database $db, array $config)
{
    require_write($config);
    list($path) = validated_upload('csv_file', (int) $config['max_import_bytes'], ['csv', 'txt']);
    $database = post_string('db');
    $table = post_string('table');
    $delimiter = isset($_POST['delimiter']) && is_string($_POST['delimiter']) ? $_POST['delimiter'] : ',';
    $count = $db->importCsv($database, $table, $path, bool_post('has_header'), $delimiter);
    flash('CSV 导入完成，共插入 ' . $count . ' 条记录。');
    redirect(['route' => 'browse', 'db' => $database, 'table' => $table]);
}
