<?php

declare(strict_types=1);

final class Database
{
    private const TYPES = [
        'INT', 'BIGINT', 'SMALLINT', 'TINYINT', 'MEDIUMINT', 'DECIMAL', 'NUMERIC', 'FLOAT', 'DOUBLE', 'BIT', 'BOOLEAN',
        'VARCHAR', 'CHAR', 'TEXT', 'TINYTEXT', 'MEDIUMTEXT', 'LONGTEXT', 'BINARY', 'VARBINARY', 'BLOB', 'TINYBLOB',
        'MEDIUMBLOB', 'LONGBLOB', 'ENUM', 'SET', 'DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'YEAR', 'JSON', 'GEOMETRY',
        'POINT', 'LINESTRING', 'POLYGON',
    ];
    private const ENGINES = ['InnoDB', 'MyISAM', 'MEMORY', 'ARCHIVE', 'CSV'];

    private $pdo;

    private function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public static function connect(string $host, int $port, string $username, string $password, string $charset = 'utf8mb4'): PDO
    {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('缺少 pdo_mysql 扩展，请在 PHP 环境中启用后重试。');
        }
        $dsn = "mysql:host={$host};port={$port};charset={$charset}";
        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_STRINGIFY_FETCHES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
            PDO::ATTR_TIMEOUT => 8,
        ]);
    }

    public static function fromCredentials(array $credentials): self
    {
        $pdo = self::connect(
            $credentials['host'],
            (int) $credentials['port'],
            $credentials['username'],
            $credentials['password'],
            $credentials['charset'] ?? 'utf8mb4'
        );
        return new self($pdo);
    }

    public static function id(string $identifier): string
    {
        if ($identifier === '' || strlen($identifier) > 192 || str_contains($identifier, "\0")) {
            throw new InvalidArgumentException('数据库对象名称无效。');
        }
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private static function qualified(string $database, string $table): string
    {
        return self::id($database) . '.' . self::id($table);
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }

    public function serverInfo(): array
    {
        $sql = "SELECT VERSION() AS version, @@version_comment AS distribution, @@hostname AS hostname,
            @@port AS port, @@character_set_server AS charset, @@collation_server AS collation,
            @@sql_mode AS sql_mode, CURRENT_USER() AS `current_user`, NOW() AS server_time,
            @@wait_timeout AS wait_timeout, @@max_connections AS max_connections";
        return $this->pdo->query($sql)->fetch() ?: [];
    }

    public function databases(bool $includeSystem = true): array
    {
        $sql = 'SELECT s.SCHEMA_NAME AS name, s.DEFAULT_CHARACTER_SET_NAME AS charset,
                s.DEFAULT_COLLATION_NAME AS collation, COUNT(t.TABLE_NAME) AS tables,
                COALESCE(SUM(t.DATA_LENGTH + t.INDEX_LENGTH), 0) AS size
            FROM information_schema.SCHEMATA s
            LEFT JOIN information_schema.TABLES t ON t.TABLE_SCHEMA = s.SCHEMA_NAME';
        if (!$includeSystem) {
            $sql .= " WHERE s.SCHEMA_NAME NOT IN ('information_schema', 'performance_schema', 'mysql', 'sys')";
        }
        $sql .= ' GROUP BY s.SCHEMA_NAME, s.DEFAULT_CHARACTER_SET_NAME, s.DEFAULT_COLLATION_NAME ORDER BY s.SCHEMA_NAME';
        return $this->pdo->query($sql)->fetchAll();
    }

    public function databaseExists(string $database): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM information_schema.SCHEMATA WHERE SCHEMA_NAME = ?');
        $stmt->execute([$database]);
        return (bool) $stmt->fetchColumn();
    }

    public function tables(string $database): array
    {
        $stmt = $this->pdo->prepare("SELECT TABLE_NAME AS name, TABLE_TYPE AS type, ENGINE AS engine,
                TABLE_ROWS AS estimated_rows, DATA_LENGTH AS data_size, INDEX_LENGTH AS index_size,
                TABLE_COLLATION AS collation, TABLE_COMMENT AS comment, CREATE_TIME AS created_at, UPDATE_TIME AS updated_at
            FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?
            ORDER BY TABLE_TYPE, TABLE_NAME");
        $stmt->execute([$database]);
        return $stmt->fetchAll();
    }

    public function tableExists(string $database, string $table): bool
    {
        $stmt = $this->pdo->prepare('SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $stmt->execute([$database, $table]);
        return (bool) $stmt->fetchColumn();
    }

    public function columns(string $database, string $table): array
    {
        return $this->pdo->query('SHOW FULL COLUMNS FROM ' . self::qualified($database, $table))->fetchAll();
    }

    public function indexes(string $database, string $table): array
    {
        return $this->pdo->query('SHOW INDEX FROM ' . self::qualified($database, $table))->fetchAll();
    }

    public function foreignKeys(string $database, string $table): array
    {
        $stmt = $this->pdo->prepare("SELECT k.CONSTRAINT_NAME AS name, k.COLUMN_NAME AS column_name,
                k.REFERENCED_TABLE_SCHEMA AS referenced_database, k.REFERENCED_TABLE_NAME AS referenced_table,
                k.REFERENCED_COLUMN_NAME AS referenced_column, r.UPDATE_RULE AS on_update, r.DELETE_RULE AS on_delete
            FROM information_schema.KEY_COLUMN_USAGE k
            JOIN information_schema.REFERENTIAL_CONSTRAINTS r
                ON r.CONSTRAINT_SCHEMA = k.CONSTRAINT_SCHEMA AND r.CONSTRAINT_NAME = k.CONSTRAINT_NAME
            WHERE k.TABLE_SCHEMA = ? AND k.TABLE_NAME = ? AND k.REFERENCED_TABLE_NAME IS NOT NULL
            ORDER BY k.CONSTRAINT_NAME, k.ORDINAL_POSITION");
        $stmt->execute([$database, $table]);
        return $stmt->fetchAll();
    }

    public function createDatabase(string $name, string $charset = 'utf8mb4', string $collation = '')
    {
        $this->assertToken($charset, '字符集');
        $sql = 'CREATE DATABASE ' . self::id($name) . ' DEFAULT CHARACTER SET ' . $charset;
        if ($collation !== '') {
            $this->assertToken($collation, '排序规则');
            $sql .= ' COLLATE ' . $collation;
        }
        $this->pdo->exec($sql);
    }

    public function dropDatabase(string $database)
    {
        $this->pdo->exec('DROP DATABASE ' . self::id($database));
    }

    public function createTable(string $database, string $table, array $fields, string $engine = 'InnoDB', string $comment = '')
    {
        if (!in_array($engine, self::ENGINES, true)) {
            throw new InvalidArgumentException('不支持的存储引擎。');
        }
        if (!$fields) {
            throw new InvalidArgumentException('数据表至少需要一个字段。');
        }
        $definitions = [];
        $primary = [];
        $names = [];
        foreach ($fields as $field) {
            $definition = $this->columnDefinition($field);
            $name = trim((string) ($field['name'] ?? ''));
            if (isset($names[strtolower($name)])) {
                throw new InvalidArgumentException('字段名不能重复：' . $name);
            }
            $names[strtolower($name)] = true;
            $definitions[] = $definition;
            if (!empty($field['primary'])) {
                $primary[] = self::id($name);
            }
        }
        if ($primary) {
            $definitions[] = 'PRIMARY KEY (' . implode(', ', $primary) . ')';
        }
        $sql = 'CREATE TABLE ' . self::qualified($database, $table) . ' (' . implode(', ', $definitions) . ') ENGINE=' . $engine
            . ' DEFAULT CHARSET=utf8mb4 COMMENT=' . $this->pdo->quote($comment);
        $this->pdo->exec($sql);
    }

    public function addColumn(string $database, string $table, array $field, string $position = '', string $after = '')
    {
        $sql = 'ALTER TABLE ' . self::qualified($database, $table) . ' ADD COLUMN ' . $this->columnDefinition($field);
        $sql .= $this->positionSql($position, $after);
        $this->pdo->exec($sql);
    }

    public function updateColumn(string $database, string $table, string $original, array $field, string $position = '', string $after = '')
    {
        $sql = 'ALTER TABLE ' . self::qualified($database, $table) . ' CHANGE COLUMN ' . self::id($original)
            . ' ' . $this->columnDefinition($field);
        $sql .= $this->positionSql($position, $after);
        $this->pdo->exec($sql);
    }

    public function dropColumn(string $database, string $table, string $column)
    {
        $this->pdo->exec('ALTER TABLE ' . self::qualified($database, $table) . ' DROP COLUMN ' . self::id($column));
    }

    private function positionSql(string $position, string $after): string
    {
        if ($position === 'FIRST') {
            return ' FIRST';
        }
        if ($position === 'AFTER' && $after !== '') {
            return ' AFTER ' . self::id($after);
        }
        return '';
    }

    private function columnDefinition(array $field): string
    {
        $name = trim((string) ($field['name'] ?? ''));
        $type = strtoupper(trim((string) ($field['type'] ?? 'VARCHAR')));
        if ($name === '' || !in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('请填写有效的字段名称和数据类型。');
        }

        $sql = self::id($name) . ' ' . $type;
        $length = trim((string) ($field['length'] ?? ''));
        if (in_array($type, ['ENUM', 'SET'], true)) {
            $values = array_filter(array_map('trim', tabula_str_getcsv($length, ',')), static function ($v) {
                return $v !== '';
            });
            if (!$values) {
                throw new InvalidArgumentException($type . ' 类型需要填写选项，例如：active,disabled');
            }
            $pdo = $this->pdo;
            $sql .= '(' . implode(',', array_map(function ($value) use ($pdo) {
                return $pdo->quote($value);
            }, $values)) . ')';
        } elseif ($length !== '') {
            if (!preg_match('/^\d+(?:\s*,\s*\d+)?$/', $length)) {
                throw new InvalidArgumentException('字段长度只能是数字，或 DECIMAL 使用的“总位数,小数位”。');
            }
            $sql .= '(' . str_replace(' ', '', $length) . ')';
        } elseif ($type === 'VARCHAR') {
            $sql .= '(255)';
        }

        if (!empty($field['unsigned'])) {
            if (!in_array($type, ['INT', 'BIGINT', 'SMALLINT', 'TINYINT', 'MEDIUMINT', 'DECIMAL', 'NUMERIC', 'FLOAT', 'DOUBLE'], true)) {
                throw new InvalidArgumentException('只有数值类型可以设置 UNSIGNED。');
            }
            $sql .= ' UNSIGNED';
        }
        $sql .= !empty($field['null']) ? ' NULL' : ' NOT NULL';

        $defaultKind = $field['default_kind'] ?? 'none';
        $default = (string) ($field['default'] ?? '');
        if ($defaultKind === 'null') {
            if (empty($field['null'])) {
                throw new InvalidArgumentException('字段必须允许 NULL，才能将默认值设为 NULL。');
            }
            $sql .= ' DEFAULT NULL';
        } elseif ($defaultKind === 'value') {
            $sql .= ' DEFAULT ' . $this->pdo->quote($default);
        } elseif ($defaultKind === 'expression') {
            $allowed = ['CURRENT_TIMESTAMP', 'CURRENT_TIMESTAMP()', 'NOW()', 'CURRENT_DATE', 'CURRENT_DATE()'];
            $expression = strtoupper($default);
            if (!in_array($expression, $allowed, true)) {
                throw new InvalidArgumentException('默认表达式仅支持 CURRENT_TIMESTAMP、NOW() 和 CURRENT_DATE。');
            }
            $sql .= ' DEFAULT ' . $expression;
        }

        if (!empty($field['auto_increment'])) {
            if (!in_array($type, ['INT', 'BIGINT', 'SMALLINT', 'TINYINT', 'MEDIUMINT'], true)) {
                throw new InvalidArgumentException('只有整数类型可以自动递增。');
            }
            $sql .= ' AUTO_INCREMENT';
        }
        if (!empty($field['comment'])) {
            $sql .= ' COMMENT ' . $this->pdo->quote((string) $field['comment']);
        }
        return $sql;
    }

    public function renameTable(string $database, string $table, string $newName)
    {
        $this->pdo->exec('RENAME TABLE ' . self::qualified($database, $table) . ' TO ' . self::qualified($database, $newName));
    }

    public function dropTable(string $database, string $table)
    {
        $stmt = $this->pdo->prepare('SELECT TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
        $stmt->execute([$database, $table]);
        $type = (string) $stmt->fetchColumn();
        $keyword = str_contains($type, 'VIEW') ? 'VIEW' : 'TABLE';
        $this->pdo->exec("DROP {$keyword} " . self::qualified($database, $table));
    }

    public function truncateTable(string $database, string $table)
    {
        $this->pdo->exec('TRUNCATE TABLE ' . self::qualified($database, $table));
    }

    public function addIndex(string $database, string $table, string $name, array $columns, string $type = 'INDEX')
    {
        $type = strtoupper($type);
        if (!in_array($type, ['INDEX', 'UNIQUE', 'FULLTEXT'], true) || !$columns) {
            throw new InvalidArgumentException('索引类型或字段无效。');
        }
        $available = array_column($this->columns($database, $table), 'Field');
        foreach ($columns as $column) {
            if (!in_array($column, $available, true)) {
                throw new InvalidArgumentException('索引包含不存在的字段。');
            }
        }
        $keyword = $type === 'INDEX' ? 'INDEX' : $type . ' INDEX';
        $sql = 'ALTER TABLE ' . self::qualified($database, $table) . ' ADD ' . $keyword . ' ' . self::id($name)
            . ' (' . implode(', ', array_map([self::class, 'id'], $columns)) . ')';
        $this->pdo->exec($sql);
    }

    public function dropIndex(string $database, string $table, string $index)
    {
        if (strtoupper($index) === 'PRIMARY') {
            $this->pdo->exec('ALTER TABLE ' . self::qualified($database, $table) . ' DROP PRIMARY KEY');
            return;
        }
        $this->pdo->exec('ALTER TABLE ' . self::qualified($database, $table) . ' DROP INDEX ' . self::id($index));
    }

    public function browse(string $database, string $table, int $page, int $limit, string $sort = '', string $direction = 'ASC', string $search = ''): array
    {
        $columns = $this->columns($database, $table);
        $names = array_column($columns, 'Field');
        if ($sort === '' || !in_array($sort, $names, true)) {
            $primary = array_values(array_filter($columns, static function ($column) {
                return $column['Key'] === 'PRI';
            }));
            $sort = $primary[0]['Field'] ?? $names[0] ?? '';
        }
        $direction = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';
        $limit = max(1, min(500, $limit));
        $page = max(1, $page);
        $where = '';
        $params = [];
        if ($search !== '') {
            $parts = [];
            foreach ($names as $index => $name) {
                $param = ':search_' . $index;
                $parts[] = 'CAST(' . self::id($name) . ' AS CHAR) LIKE ' . $param;
                $params[$param] = '%' . $search . '%';
            }
            $where = ' WHERE (' . implode(' OR ', $parts) . ')';
        }

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM ' . self::qualified($database, $table) . $where);
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();
        $lastPage = max(1, (int) ceil($total / $limit));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $limit;
        $order = $sort !== '' ? ' ORDER BY ' . self::id($sort) . ' ' . $direction : '';
        $sql = 'SELECT * FROM ' . self::qualified($database, $table) . $where . $order . " LIMIT {$offset}, {$limit}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return [
            'columns' => $columns,
            'rows' => $rows,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'last_page' => $lastPage,
            'sort' => $sort,
            'direction' => $direction,
            'search' => $search,
        ];
    }

    public function rowIdentifier(array $row, array $columns): string
    {
        return row_identifier($row, $columns);
    }

    public function findRow(string $database, string $table, string $identifier)
    {
        $columns = $this->columns($database, $table);
        list($where, $params) = $this->identifierWhere($identifier, $columns);
        $stmt = $this->pdo->prepare('SELECT * FROM ' . self::qualified($database, $table) . $where . ' LIMIT 1');
        $this->bindAndExecute($stmt, $params);
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function saveRow(string $database, string $table, array $input, $identifier = null): int
    {
        $columns = $this->columns($database, $table);
        list($values, $rawDefaults) = $this->prepareRowValues($columns, $input, $identifier === null);
        $qualified = self::qualified($database, $table);

        if ($identifier === null) {
            if (!$values) {
                $this->pdo->exec('INSERT INTO ' . $qualified . ' () VALUES ()');
                return 1;
            }
            $assignments = [];
            $params = [];
            foreach ($values as $column => $value) {
                $param = ':value_' . count($params);
                $assignments[] = self::id($column) . ' = ' . $param;
                $params[$param] = $value;
            }
            $stmt = $this->pdo->prepare('INSERT INTO ' . $qualified . ' SET ' . implode(', ', $assignments));
            $this->bindAndExecute($stmt, $params);
            return $stmt->rowCount();
        }

        if (!$values && !$rawDefaults) {
            throw new InvalidArgumentException('没有可更新的字段。');
        }
        $assignments = [];
        $params = [];
        foreach ($values as $column => $value) {
            $param = ':value_' . count($params);
            $assignments[] = self::id($column) . ' = ' . $param;
            $params[$param] = $value;
        }
        foreach ($rawDefaults as $column) {
            $assignments[] = self::id($column) . ' = DEFAULT';
        }
        list($where, $whereParams) = $this->identifierWhere($identifier, $columns);
        $stmt = $this->pdo->prepare('UPDATE ' . $qualified . ' SET ' . implode(', ', $assignments) . $where . ' LIMIT 1');
        $this->bindAndExecute($stmt, array_merge($params, $whereParams));
        return $stmt->rowCount();
    }

    private function prepareRowValues(array $columns, array $input, bool $insert): array
    {
        $posted = isset($input['row']) && is_array($input['row']) ? $input['row'] : [];
        $modes = isset($input['modes']) && is_array($input['modes']) ? $input['modes'] : [];
        $values = [];
        $defaults = [];
        foreach ($columns as $column) {
            $name = $column['Field'];
            $token = base64url_encode($name);
            $mode = isset($modes[$token]) && is_string($modes[$token]) ? $modes[$token] : 'value';
            if (!in_array($mode, ['value', 'null', 'default', 'hex'], true)) {
                throw new InvalidArgumentException('字段 ' . $name . ' 的赋值方式无效。');
            }
            if ($mode === 'default') {
                if ($insert) {
                    continue;
                }
                $defaults[] = $name;
                continue;
            }
            if ($mode === 'null') {
                if (strtoupper($column['Null']) !== 'YES') {
                    throw new InvalidArgumentException('字段 ' . $name . ' 不允许 NULL。');
                }
                $values[$name] = null;
                continue;
            }
            if (!array_key_exists($token, $posted) || !is_string($posted[$token])) {
                continue;
            }
            $value = $posted[$token];
            if ($mode === 'hex') {
                $normalized = preg_replace('/\s+/', '', $value) ?? '';
                if (strlen($normalized) % 2 !== 0 || ($normalized !== '' && !ctype_xdigit($normalized))) {
                    throw new InvalidArgumentException('字段 ' . $name . ' 的 HEX 值无效，请输入偶数长度的十六进制字符。');
                }
                $binary = hex2bin($normalized);
                if ($binary === false) {
                    throw new InvalidArgumentException('字段 ' . $name . ' 的 HEX 值无法解码。');
                }
                $value = $binary;
            }
            if ($insert && $value === '' && str_contains(strtolower($column['Extra']), 'auto_increment')) {
                continue;
            }
            $values[$name] = $value;
        }
        return [$values, $defaults];
    }

    public function deleteRows(string $database, string $table, array $identifiers): int
    {
        $columns = $this->columns($database, $table);
        $deleted = 0;
        $this->pdo->beginTransaction();
        try {
            foreach (array_slice($identifiers, 0, 100) as $identifier) {
                if (!is_string($identifier) || $identifier === '') {
                    continue;
                }
                list($where, $params) = $this->identifierWhere($identifier, $columns);
                $stmt = $this->pdo->prepare('DELETE FROM ' . self::qualified($database, $table) . $where . ' LIMIT 1');
                $this->bindAndExecute($stmt, $params);
                $deleted += $stmt->rowCount();
            }
            $this->pdo->commit();
            return $deleted;
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    private function identifierWhere(string $identifier, array $columns): array
    {
        $identity = decode_row_identifier($identifier);
        $available = array_column($columns, 'Field');
        $parts = [];
        $params = [];
        $index = 0;
        foreach ($identity as $column => $value) {
            if (!in_array($column, $available, true) || (is_array($value) || is_object($value))) {
                throw new InvalidArgumentException('记录标识包含未知字段。');
            }
            $param = ':where_' . $index++;
            $parts[] = self::id($column) . ' <=> ' . $param;
            $params[$param] = $value;
        }
        return [' WHERE ' . implode(' AND ', $parts), $params];
    }

    private function bindAndExecute(PDOStatement $stmt, array $params)
    {
        foreach ($params as $param => $value) {
            $type = $value === null ? PDO::PARAM_NULL : PDO::PARAM_STR;
            $stmt->bindValue($param, $value, $type);
        }
        $stmt->execute();
    }

    public function runSql(array $statements, int $maxRows = 200, $database = null): array
    {
        if ($database !== null && $database !== '') {
            if (!$this->databaseExists($database)) {
                throw new InvalidArgumentException('所选数据库不存在：' . $database);
            }
            $this->pdo->exec('USE ' . self::id($database));
        }
        $results = [];
        foreach ($statements as $index => $sql) {
            $started = microtime(true);
            try {
                $stmt = $this->pdo->query($sql);
                $hasResult = $stmt->columnCount() > 0;
                $rows = [];
                if ($hasResult) {
                    while (count($rows) < $maxRows && ($row = $stmt->fetch()) !== false) {
                        $rows[] = $row;
                    }
                    $truncated = $stmt->fetch() !== false;
                } else {
                    $truncated = false;
                }
                $results[] = [
                    'index' => $index + 1,
                    'sql' => $sql,
                    'query' => $hasResult,
                    'rows' => $rows,
                    'columns' => $hasResult && $rows ? array_keys($rows[0]) : [],
                    'affected' => $hasResult ? count($rows) : $stmt->rowCount(),
                    'truncated' => $truncated,
                    'time' => round((microtime(true) - $started) * 1000, 2),
                ];
            } catch (PDOException $e) {
                $results[] = [
                    'index' => $index + 1,
                    'sql' => $sql,
                    'error' => $e->getMessage(),
                    'time' => round((microtime(true) - $started) * 1000, 2),
                ];
                break;
            }
        }
        return $results;
    }

    public function importCsv(string $database, string $table, string $path, bool $hasHeader, string $delimiter = ','): int
    {
        if (strlen($delimiter) !== 1) {
            throw new InvalidArgumentException('CSV 分隔符必须是单个字符。');
        }
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            throw new RuntimeException('无法读取上传的 CSV 文件。');
        }
        $columns = array_column($this->columns($database, $table), 'Field');
        $headers = $hasHeader ? tabula_fgetcsv($handle, $delimiter) : $columns;
        if (!$headers) {
            fclose($handle);
            throw new InvalidArgumentException('CSV 文件没有可读取的表头或数据。');
        }
        $headers = array_map(static function ($name) {
            return trim((string) $name);
        }, $headers);
        if (isset($headers[0])) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];
        }
        foreach ($headers as $header) {
            if (!in_array($header, $columns, true)) {
                fclose($handle);
                throw new InvalidArgumentException('CSV 表头包含不存在的字段：' . $header);
            }
        }
        if (count(array_unique($headers)) !== count($headers)) {
            fclose($handle);
            throw new InvalidArgumentException('CSV 表头存在重复字段。');
        }
        $quoted = implode(', ', array_map([self::class, 'id'], $headers));
        $placeholders = implode(', ', array_fill(0, count($headers), '?'));
        $stmt = $this->pdo->prepare('INSERT INTO ' . self::qualified($database, $table) . " ({$quoted}) VALUES ({$placeholders})");
        $count = 0;
        $this->pdo->beginTransaction();
        try {
            while (($row = tabula_fgetcsv($handle, $delimiter)) !== false) {
                if ($row === [null] || $row === []) {
                    continue;
                }
                if (count($row) !== count($headers)) {
                    throw new RuntimeException('第 ' . ($count + ($hasHeader ? 2 : 1)) . ' 行的字段数与表头不一致。');
                }
                $stmt->execute(array_map(static function ($value) {
                    return $value === null ? null : (string) $value;
                }, $row));
                $count++;
                if ($count > 100000) {
                    throw new RuntimeException('单次 CSV 导入最多支持 100,000 行。');
                }
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        } finally {
            fclose($handle);
        }
        return $count;
    }

    public function exportSql(string $database, $onlyTable, bool $structure, bool $data)
    {
        $out = fopen('php://output', 'wb');
        fwrite($out, "-- Tabula SQL Export\n-- Generated: " . date('c') . "\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        if ($onlyTable === null) {
            fwrite($out, 'CREATE DATABASE IF NOT EXISTS ' . self::id($database) . " DEFAULT CHARACTER SET utf8mb4;\nUSE " . self::id($database) . ";\n\n");
        }
        $tables = $this->tables($database);
        foreach ($tables as $table) {
            $name = $table['name'];
            if ($onlyTable !== null && $name !== $onlyTable) {
                continue;
            }
            $isView = str_contains((string) $table['type'], 'VIEW');
            fwrite($out, "-- --------------------------------------------------------\n-- {$name}\n");
            if ($structure) {
                fwrite($out, 'DROP ' . ($isView ? 'VIEW' : 'TABLE') . ' IF EXISTS ' . self::id($name) . ";\n");
                $result = $this->pdo->query('SHOW CREATE ' . ($isView ? 'VIEW' : 'TABLE') . ' ' . self::qualified($database, $name))->fetch();
                $create = $result['Create View'] ?? $result['Create Table'] ?? null;
                if ($create === null) {
                    throw new RuntimeException('无法读取对象定义：' . $name);
                }
                fwrite($out, $create . ";\n\n");
            }
            if ($data && !$isView) {
                $offset = 0;
                do {
                    $stmt = $this->pdo->query('SELECT * FROM ' . self::qualified($database, $name) . " LIMIT {$offset}, 500");
                    $rows = $stmt->fetchAll();
                    foreach ($rows as $row) {
                        $values = array_map(function ($value) {
                            return $value === null ? 'NULL' : $this->pdo->quote((string) $value);
                        }, array_values($row));
                        fwrite($out, 'INSERT INTO ' . self::id($name) . ' (' . implode(', ', array_map([self::class, 'id'], array_keys($row))) . ') VALUES (' . implode(', ', $values) . ");\n");
                    }
                    $offset += count($rows);
                } while (count($rows) === 500);
                if ($offset > 0) {
                    fwrite($out, "\n");
                }
            }
        }
        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
    }

    public function exportCsv(string $database, string $table, string $delimiter = ',')
    {
        if (strlen($delimiter) !== 1) {
            throw new InvalidArgumentException('CSV 分隔符必须是单个字符。');
        }
        $out = fopen('php://output', 'wb');
        fwrite($out, "\xEF\xBB\xBF");
        $offset = 0;
        $headerWritten = false;
        do {
            $stmt = $this->pdo->query('SELECT * FROM ' . self::qualified($database, $table) . " LIMIT {$offset}, 1000");
            $rows = $stmt->fetchAll();
            if ($rows && !$headerWritten) {
                tabula_fputcsv($out, array_keys($rows[0]), $delimiter);
                $headerWritten = true;
            }
            foreach ($rows as $row) {
                tabula_fputcsv($out, array_values($row), $delimiter);
            }
            $offset += count($rows);
        } while (count($rows) === 1000);
        fclose($out);
    }

    public function processList(): array
    {
        return $this->pdo->query('SHOW FULL PROCESSLIST')->fetchAll();
    }

    public function status(): array
    {
        $wanted = ['Uptime', 'Threads_connected', 'Threads_running', 'Questions', 'Slow_queries', 'Connections', 'Bytes_received', 'Bytes_sent', 'Innodb_buffer_pool_reads', 'Innodb_buffer_pool_read_requests'];
        $rows = $this->pdo->query("SHOW GLOBAL STATUS WHERE Variable_name IN ('" . implode("','", $wanted) . "')")->fetchAll();
        $status = [];
        foreach ($rows as $row) {
            $status[$row['Variable_name']] = $row['Value'];
        }
        return $status;
    }

    private function assertToken(string $value, string $label)
    {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $value)) {
            throw new InvalidArgumentException($label . '格式无效。');
        }
    }
}
