<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$route = query_string('route', 'dashboard');
$allowedRoutes = ['dashboard', 'database', 'create_table', 'browse', 'structure', 'row', 'column', 'sql', 'import', 'export', 'server'];
if (!in_array($route, $allowedRoutes, true)) {
    $route = 'dashboard';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'logout') {
    Csrf::verify();
    Auth::logout();
    redirect(['route' => 'dashboard']);
}

if (!Auth::check($config)) {
    $loginError = '';
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'login') {
        try {
            Csrf::verify();
            Auth::login(
                $config,
                post_string('host', $config['default_host']),
                (int) post_string('port', (string) $config['default_port']),
                post_string('username'),
                (string) ($_POST['password'] ?? '')
            );
            redirect(['route' => 'dashboard']);
        } catch (Throwable $e) {
            $loginError = $e->getMessage();
        }
    }
    render_login($config, $cspNonce, $loginError);
    exit;
}

$database = query_string('db', post_string('db'));
$table = query_string('table', post_string('table'));
$databases = [];
$sidebarTables = [];
$server = [];
$actionData = ['sqlResults' => [], 'sqlText' => '', 'sqlNotice' => ''];

try {
    $db = Database::fromCredentials(Auth::credentials());
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = post_string('action');
        $actionData = array_merge($actionData, handle_post_action($db, $config));
        if ($action === 'execute_sql' || $action === 'import_sql') {
            $route = 'sql';
        }
    }

    $server = $db->serverInfo();
    $databases = $db->databases();
    $requiresDatabase = in_array($route, ['database', 'create_table', 'browse', 'structure', 'row', 'column', 'import', 'export'], true);
    $requiresTable = in_array($route, ['browse', 'structure', 'row', 'column'], true);
    if ($requiresDatabase && $database === '') {
        throw new InvalidArgumentException('此页面需要指定数据库，请从工作台重新选择。');
    }
    if ($database !== '' && !$db->databaseExists($database)) {
        throw new InvalidArgumentException('数据库不存在或当前账号不可见：' . $database);
    }
    if ($table !== '' && !$db->tableExists($database, $table)) {
        throw new InvalidArgumentException('数据表或视图不存在：' . $table);
    }
    if ($requiresTable && $table === '') {
        throw new InvalidArgumentException('此页面需要指定数据表。');
    }
    if ($database !== '') {
        $sidebarTables = $db->tables($database);
    }

    $pageData = [];
    $title = '工作台';
    switch ($route) {
        case 'dashboard':
            $pageData = ['status' => $db->status()];
            $title = '工作台';
            break;
        case 'database':
            $pageData = ['tables' => $sidebarTables];
            $title = $database;
            break;
        case 'create_table':
            $title = '新建数据表';
            break;
        case 'browse':
            $limit = min((int) $config['max_row_limit'], max(1, (int) query_string('limit', (string) $config['default_row_limit'])));
            $pageData = ['browse' => $db->browse($database, $table, max(1, (int) query_string('page', '1')), $limit, query_string('sort'), query_string('dir', 'ASC'), query_string('q'))];
            $title = $table . ' · 数据';
            break;
        case 'structure':
            $pageData = [
                'columns' => $db->columns($database, $table),
                'indexes' => $db->indexes($database, $table),
                'foreignKeys' => $db->foreignKeys($database, $table),
            ];
            $title = $table . ' · 结构';
            break;
        case 'row':
            $identifier = query_string('row_id');
            $pageData = [
                'columns' => $db->columns($database, $table),
                'row' => $identifier !== '' ? $db->findRow($database, $table, $identifier) : null,
                'identifier' => $identifier,
            ];
            $title = $table . ($identifier !== '' ? ' · 编辑记录' : ' · 插入记录');
            break;
        case 'column':
            $columns = $db->columns($database, $table);
            $columnName = query_string('column');
            $column = null;
            foreach ($columns as $item) {
                if ($item['Field'] === $columnName) {
                    $column = $item;
                    break;
                }
            }
            if ($columnName !== '' && $column === null) {
                throw new InvalidArgumentException('字段不存在：' . $columnName);
            }
            $pageData = ['columns' => $columns, 'column' => $column];
            $title = $table . ' · 字段';
            break;
        case 'sql':
            if ($actionData['sqlText'] !== '') {
                $sqlText = $actionData['sqlText'];
            } elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && post_string('action') === 'execute_sql') {
                $sqlText = post_string('sql');
            } elseif ($table !== '') {
                $sqlText = 'SELECT * FROM ' . Database::id($database) . '.' . Database::id($table) . ' LIMIT 50;';
            } elseif ($database !== '') {
                $sqlText = 'SHOW FULL TABLES FROM ' . Database::id($database) . ';';
            } else {
                $sqlText = 'SHOW DATABASES;';
            }
            $pageData = ['sqlText' => $sqlText];
            $title = 'SQL 控制台';
            break;
        case 'import':
            $pageData = ['tables' => $sidebarTables];
            $title = '导入 · ' . $database;
            break;
        case 'export':
            $pageData = ['tables' => $sidebarTables];
            $title = '导出 · ' . ($table !== '' ? $table : $database);
            break;
        case 'server':
            $pageData = ['status' => $db->status(), 'processes' => $db->processList()];
            $title = '服务器状态';
            break;
    }

    render_app_start($config, $databases, $server, $route, $database, $table, $title, $cspNonce, $sidebarTables);
    switch ($route) {
        case 'dashboard': view_dashboard($databases, $server, $pageData['status']); break;
        case 'database': view_database($database, $pageData['tables']); break;
        case 'create_table': view_create_table($database); break;
        case 'browse': view_browse($database, $table, $pageData['browse']); break;
        case 'structure': view_structure($database, $table, $pageData['columns'], $pageData['indexes'], $pageData['foreignKeys']); break;
        case 'row': view_row($database, $table, $pageData['columns'], $pageData['row'], $pageData['identifier']); break;
        case 'column': view_column($database, $table, $pageData['columns'], $pageData['column']); break;
        case 'sql': view_sql($database, $table, $pageData['sqlText'], $actionData['sqlResults'], $actionData['sqlNotice']); break;
        case 'import': view_import($database, $table, $pageData['tables'], (int) $config['max_import_bytes']); break;
        case 'export': view_export($database, $table, $pageData['tables']); break;
        case 'server': view_server($server, $pageData['status'], $pageData['processes']); break;
    }
    render_app_end();
} catch (Throwable $e) {
    if (!isset($db)) {
        unset($_SESSION['credentials']);
        session_regenerate_id(true);
        render_login($config, $cspNonce, $e->getMessage());
        exit;
    }
    $action = post_string('action');
    $isSqlRequest = in_array($action, ['execute_sql', 'import_sql'], true);
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isSqlRequest && !headers_sent()) {
        flash($e->getMessage(), 'error');
        $returnRoute = $route;
        switch ($action) {
            case 'create_database':
            case 'drop_database':
                $returnRoute = 'dashboard';
                break;
            case 'create_table':
                $returnRoute = 'create_table';
                break;
            case 'drop_table':
                $returnRoute = 'database';
                break;
            case 'rename_table':
            case 'truncate_table':
            case 'add_column':
            case 'update_column':
            case 'drop_column':
            case 'add_index':
            case 'drop_index':
                $returnRoute = 'structure';
                break;
            case 'save_row':
                $returnRoute = 'row';
                break;
            case 'delete_rows':
                $returnRoute = 'browse';
                break;
            case 'import_csv':
            case 'import_sql':
                $returnRoute = 'import';
                break;
            case 'export':
                $returnRoute = 'export';
                break;
        }
        $params = ['route' => $returnRoute, 'db' => $database, 'table' => $table];
        if ($returnRoute === 'row' && post_string('row_id') !== '') {
            $params['row_id'] = post_string('row_id');
        }
        redirect($params);
    }

    if ($isSqlRequest) {
        $route = 'sql';
        $pageData = ['sqlText' => post_string('sql', 'SHOW DATABASES;')];
        $actionData['sqlNotice'] = $e->getMessage();
    }
    if (!$server) {
        try { $server = isset($db) && $db instanceof Database ? $db->serverInfo() : []; } catch (Throwable) { $server = []; }
    }
    if (!$databases) {
        try { $databases = isset($db) && $db instanceof Database ? $db->databases() : []; } catch (Throwable) { $databases = []; }
    }
    render_app_start($config, $databases, $server, $route, $database, $table, '操作未完成', $cspNonce, $sidebarTables);
    if ($isSqlRequest) {
        view_sql($database, $table, $pageData['sqlText'], [], $e->getMessage());
    } else {
        view_error($e->getMessage());
    }
    render_app_end();
}
