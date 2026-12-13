<?php

declare(strict_types=1);

function icon(string $name, string $class = ''): string
{
    $icons = [
        'dashboard' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="4" rx="1.5"/><rect x="14" y="11" width="7" height="10" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>',
        'database' => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v6c0 1.66 3.58 3 8 3s8-1.34 8-3V5"/><path d="M4 11v6c0 1.66 3.58 3 8 3s8-1.34 8-3v-6"/>',
        'table' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M3 9h18M9 9v11M15 9v11"/>',
        'sql' => '<path d="m8 9-4 3 4 3M16 9l4 3-4 3M14 5l-4 14"/>',
        'import' => '<path d="M12 3v12m0 0 4-4m-4 4-4-4"/><path d="M5 15v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/>',
        'export' => '<path d="M12 15V3m0 0 4 4m-4-4L8 7"/><path d="M5 15v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"/>',
        'server' => '<rect x="3" y="4" width="18" height="6" rx="2"/><rect x="3" y="14" width="18" height="6" rx="2"/><path d="M7 7h.01M7 17h.01M11 7h6M11 17h6"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.42 1.42M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.42-1.42M17.66 6.34l1.41-1.41"/>',
        'moon' => '<path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5 8.5 8.5 0 1 0 20.5 14.2Z"/>',
        'monitor' => '<rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8M12 17v4"/>',
        'chevron' => '<path d="m9 18 6-6-6-6"/>',
        'down' => '<path d="m6 9 6 6 6-6"/>',
        'edit' => '<path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 15H6L5 6M10 11v5M14 11v5"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M15 8l3 3M17 6l2 2"/>',
        'index' => '<path d="M4 6h16M4 12h10M4 18h7"/><path d="m17 15 3 3-3 3"/>',
        'close' => '<path d="m6 6 12 12M18 6 6 18"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/>',
        'refresh' => '<path d="M20 6v5h-5M4 18v-5h5"/><path d="M18.5 9A7 7 0 0 0 6 6.5L4 11M5.5 15A7 7 0 0 0 18 17.5l2-4.5"/>',
        'arrow' => '<path d="M5 12h14M14 7l5 5-5 5"/>',
        'copy' => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'eye' => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'rows' => '<path d="M4 6h16M4 12h16M4 18h16"/><path d="M2 6h.01M2 12h.01M2 18h.01"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'alert' => '<path d="M10.3 3.7 2.6 17a2 2 0 0 0 1.7 3h15.4a2 2 0 0 0 1.7-3L13.7 3.7a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
        'info' => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6M12 7h.01"/>',
        'more' => '<circle cx="5" cy="12" r="1"/><circle cx="12" cy="12" r="1"/><circle cx="19" cy="12" r="1"/>',
        'file' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6M8 13h8M8 17h6"/>',
        'link' => '<path d="M10 13a5 5 0 0 0 7.1.1l2-2a5 5 0 0 0-7.1-7.1l-1.1 1.1"/><path d="M14 11a5 5 0 0 0-7.1-.1l-2 2A5 5 0 0 0 12 20l1.1-1.1"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.9l.1.1-2.8 2.8-.1-.1a1.7 1.7 0 0 0-1.9-.3 1.7 1.7 0 0 0-1 1.6v.2h-4V21a1.7 1.7 0 0 0-1-1.6 1.7 1.7 0 0 0-1.9.3l-.1.1L4.2 17l.1-.1a1.7 1.7 0 0 0 .3-1.9A1.7 1.7 0 0 0 3 14H2.8v-4H3a1.7 1.7 0 0 0 1.6-1 1.7 1.7 0 0 0-.3-1.9L4.2 7 7 4.2l.1.1a1.7 1.7 0 0 0 1.9.3A1.7 1.7 0 0 0 10 3V2.8h4V3a1.7 1.7 0 0 0 1 1.6 1.7 1.7 0 0 0 1.9-.3l.1-.1L19.8 7l-.1.1a1.7 1.7 0 0 0-.3 1.9 1.7 1.7 0 0 0 1.6 1h.2v4H21a1.7 1.7 0 0 0-1.6 1Z"/>',
    ];
    return '<svg class="icon ' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($icons[$name] ?? $icons['info']) . '</svg>';
}

function render_head(string $title, string $nonce, string $bodyClass = '')
{
    ?>
<!doctype html>
<html lang="zh-CN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <meta name="csrf-token" content="<?= e(Csrf::token()) ?>">
    <title><?= e($title) ?> · Tabula</title>
    <link rel="stylesheet" href="assets/app.css?v=1.0.0">
    <script nonce="<?= e($nonce) ?>">
        try { const t = localStorage.getItem('tabula-theme'); if (t === 'light' || t === 'dark') document.documentElement.dataset.theme = t; } catch (_) {}
    </script>
    <script defer src="assets/app.js?v=1.0.0"></script>
</head>
<body class="<?= e($bodyClass) ?>">
    <?php
}

function render_login(array $config, string $nonce, string $error = '')
{
    render_head('连接数据库', $nonce, 'login-page');
    ?>
<main class="login-shell">
    <section class="login-story" aria-label="Tabula 产品介绍">
        <a class="brand brand-large" href="index.php" aria-label="Tabula 首页">
            <span class="brand-mark"><i></i><i></i><i></i></span>
            <span>tabula<span class="brand-dot">.</span></span>
        </a>
        <div class="story-copy">
            <p class="eyebrow">DATABASE, DISTILLED</p>
            <h1>让每一张表，<br>都<span>清晰可读。</span></h1>
            <p>一个轻量、私密、专注于数据本身的数据库工作台。无外部服务，无遥测，直接连接你的 MySQL。</p>
        </div>
        <div class="schema-art" aria-hidden="true">
            <div class="schema-node node-main"><span>orders</span><small>8 columns · InnoDB</small></div>
            <div class="schema-node node-one"><span>customers</span><small>primary key</small></div>
            <div class="schema-node node-two"><span>order_items</span><small>foreign key</small></div>
            <svg viewBox="0 0 600 230" preserveAspectRatio="none"><path d="M170 98C235 98 200 46 285 46M170 110c75 0 38 82 125 82M335 46h130M330 192h135"/></svg>
        </div>
        <div class="story-foot"><span>PDO / PREPARED</span><span>SESSION / SECURED</span><span>THEME / ADAPTIVE</span></div>
    </section>
    <section class="login-panel">
        <div class="login-form-wrap">
            <div class="mobile-brand brand"><span class="brand-mark"><i></i><i></i><i></i></span><span>tabula<span class="brand-dot">.</span></span></div>
            <p class="eyebrow">SECURE CONNECTION</p>
            <h2>连接数据库</h2>
            <p class="muted login-intro">使用现有 MySQL 账号登录，权限由数据库服务器决定。</p>
            <?php if ($error !== ''): ?>
                <div class="notice notice-error" role="alert"><?= icon('alert') ?><div><strong>连接失败</strong><p><?= e($error) ?></p></div></div>
            <?php endif; ?>
            <?php foreach (pull_flashes() as $flash): ?>
                <div class="notice notice-<?= e($flash['type']) ?>"><?= icon('info') ?><p><?= e($flash['message']) ?></p></div>
            <?php endforeach; ?>
            <form method="post" action="index.php" class="stack-form" autocomplete="on">
                <?= Csrf::field() ?>
                <input type="hidden" name="action" value="login">
                <div class="form-row host-row">
                    <label class="field grow"><span>主机</span><input name="host" value="<?= old('host', $config['default_host']) ?>" required maxlength="255" autocomplete="off"></label>
                    <label class="field port-field"><span>端口</span><input name="port" type="number" value="<?= old('port', (string) $config['default_port']) ?>" min="1" max="65535" required></label>
                </div>
                <label class="field"><span>用户名</span><input name="username" value="<?= old('username') ?>" required maxlength="128" autocomplete="username" autofocus></label>
                <label class="field"><span>密码 <small>空密码可直接提交</small></span><span class="password-wrap"><input name="password" type="password" autocomplete="current-password" data-password><button type="button" class="input-action" data-toggle-password aria-label="显示密码"><?= icon('eye') ?></button></span></label>
                <button class="button button-primary button-wide" type="submit"><span>建立连接</span><?= icon('arrow') ?></button>
            </form>
            <div class="login-security"><?= icon('key') ?><p>凭据仅保存在当前服务端会话，闲置 <?= (int) ($config['session_lifetime'] / 60) ?> 分钟后自动失效。生产环境请启用 HTTPS。</p></div>
        </div>
        <footer class="login-footer"><span>Tabula 1.0</span><button class="text-button" type="button" data-theme-toggle><?= icon('monitor') ?><span>跟随系统</span></button></footer>
    </section>
</main>
</body>
</html>
    <?php
}

function render_app_start(array $config, array $databases, array $server, string $route, string $database, string $table, string $title, string $nonce, array $sidebarTables = [])
{
    render_head($title, $nonce, 'app-page');
    $credentials = Auth::credentials();
    ?>
<div class="app-shell">
    <div class="sidebar-overlay" data-sidebar-close></div>
    <aside class="sidebar" aria-label="数据库导航">
        <div class="sidebar-head">
            <a class="brand" href="<?= e(url(['route' => 'dashboard'])) ?>"><span class="brand-mark"><i></i><i></i><i></i></span><span>tabula<span class="brand-dot">.</span></span></a>
            <button class="icon-button sidebar-close" type="button" data-sidebar-close aria-label="关闭导航"><?= icon('close') ?></button>
        </div>
        <div class="connection-pill"><span class="status-dot"></span><div><strong><?= e($server['hostname'] ?? $credentials['host']) ?></strong><small><?= e($credentials['username']) ?>@<?= e($credentials['host']) ?>:<?= (int) $credentials['port'] ?></small></div></div>
        <nav class="primary-nav">
            <a class="nav-item<?= active_class($route === 'dashboard') ?>" href="<?= e(url(['route' => 'dashboard'])) ?>"><?= icon('dashboard') ?><span>工作台</span></a>
            <a class="nav-item<?= active_class($route === 'server') ?>" href="<?= e(url(['route' => 'server'])) ?>"><?= icon('server') ?><span>服务器状态</span></a>
            <a class="nav-item<?= active_class($route === 'sql' && $database === '') ?>" href="<?= e(url(['route' => 'sql'])) ?>"><?= icon('sql') ?><span>SQL 控制台</span><kbd>⌃↵</kbd></a>
        </nav>
        <div class="nav-section-title"><span>数据库</span><span><?= count($databases) ?></span></div>
        <nav class="database-tree">
            <?php foreach ($databases as $item): $name = $item['name']; $isActive = $name === $database; ?>
                <details <?= $isActive ? 'open' : '' ?> class="database-node">
                    <summary class="<?= $isActive ? 'active' : '' ?>">
                        <?= icon('chevron', 'tree-chevron') ?><?= icon('database') ?>
                        <a href="<?= e(url(['route' => 'database', 'db' => $name])) ?>"><?= e($name) ?></a>
                        <small><?= (int) $item['tables'] ?></small>
                    </summary>
                    <?php if ($isActive): ?>
                        <div class="table-tree">
                            <a class="tree-action" href="<?= e(url(['route' => 'create_table', 'db' => $name])) ?>"><?= icon('plus') ?>新建数据表</a>
                            <?php foreach ($sidebarTables as $sideTable): ?>
                                <a class="<?= $sideTable['name'] === $table ? 'active' : '' ?>" href="<?= e(url(['route' => 'browse', 'db' => $name, 'table' => $sideTable['name']])) ?>"><?= icon(str_contains((string) $sideTable['type'], 'VIEW') ? 'eye' : 'table') ?><span><?= e($sideTable['name']) ?></span></a>
                            <?php endforeach; ?>
                            <?php if (!$sidebarTables): ?><p class="tree-empty">此数据库暂无数据表</p><?php endif; ?>
                        </div>
                    <?php endif; ?>
                </details>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-foot"><span class="mini-label">MYSQL / MARIADB</span><span><?= e($server['version'] ?? '') ?></span></div>
    </aside>
    <div class="main-column">
        <header class="topbar">
            <div class="topbar-left">
                <button class="icon-button mobile-menu" type="button" data-sidebar-open aria-label="打开导航"><?= icon('menu') ?></button>
                <div class="breadcrumbs">
                    <a href="<?= e(url(['route' => 'dashboard'])) ?>">工作台</a>
                    <?php if ($database !== ''): ?><span>/</span><a href="<?= e(url(['route' => 'database', 'db' => $database])) ?>"><?= e($database) ?></a><?php endif; ?>
                    <?php if ($table !== ''): ?><span>/</span><span><?= e($table) ?></span><?php endif; ?>
                </div>
            </div>
            <div class="topbar-actions">
                <button class="theme-button" type="button" data-theme-toggle title="切换外观：跟随系统、浅色、深色"><?= icon('monitor') ?><span>跟随系统</span></button>
                <a class="icon-button" href="<?= e(url(['route' => 'sql', 'db' => $database, 'table' => $table])) ?>" title="打开 SQL 控制台"><?= icon('sql') ?></a>
                <span class="topbar-divider"></span>
                <span class="avatar" title="<?= e($credentials['username']) ?>"><?= e(strtoupper(substr($credentials['username'], 0, 1))) ?></span>
                <form method="post" action="index.php">
                    <?= Csrf::field() ?><input type="hidden" name="action" value="logout">
                    <button class="icon-button" type="submit" title="断开连接"><?= icon('logout') ?></button>
                </form>
            </div>
        </header>
        <main class="content" id="main-content">
    <?php
}

function render_app_end()
{
    ?>
        </main>
        <footer class="app-footer"><span>TABULA / LOCAL-FIRST DATABASE WORKBENCH</span><span>PHP <?= PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION ?></span></footer>
    </div>
</div>
<div class="toast-stack" aria-live="polite">
    <?php foreach (pull_flashes() as $flash): ?>
        <div class="toast toast-<?= e($flash['type']) ?>" role="status"><?= icon($flash['type'] === 'error' ? 'alert' : ($flash['type'] === 'warning' ? 'info' : 'check')) ?><p><?= e($flash['message']) ?></p><button type="button" data-dismiss aria-label="关闭提示"><?= icon('close') ?></button></div>
    <?php endforeach; ?>
</div>
<dialog class="confirm-dialog" id="confirm-dialog">
    <form method="dialog" class="dialog-card">
        <div class="dialog-icon danger-icon"><?= icon('alert') ?></div>
        <p class="eyebrow">DESTRUCTIVE ACTION</p>
        <h2 id="confirm-title">确认危险操作</h2>
        <p class="muted" id="confirm-message">此操作无法撤销，请确认。</p>
        <div class="dialog-actions"><button class="button button-secondary" value="cancel">取消</button><button class="button button-danger" value="confirm">确认执行</button></div>
    </form>
</dialog>
</body>
</html>
    <?php
}

function page_header(string $eyebrow, string $title, string $description = '', string $actions = '')
{
    ?>
<div class="page-header reveal">
    <div><p class="eyebrow"><?= e($eyebrow) ?></p><h1><?= e($title) ?></h1><?php if ($description !== ''): ?><p class="page-description"><?= e($description) ?></p><?php endif; ?></div>
    <?php if ($actions !== ''): ?><div class="page-actions"><?= $actions ?></div><?php endif; ?>
</div>
    <?php
}

function table_tabs(string $database, string $table, string $active)
{
    $tabs = [
        'browse' => ['rows', '浏览数据'],
        'structure' => ['settings', '结构'],
        'row' => ['plus', '插入记录'],
        'sql' => ['sql', 'SQL'],
        'export' => ['export', '导出'],
    ];
    echo '<nav class="context-tabs" aria-label="数据表操作">';
    foreach ($tabs as $route => [$icon, $label]) {
        echo '<a class="' . ($route === $active ? 'active' : '') . '" href="' . e(url(['route' => $route, 'db' => $database, 'table' => $table])) . '">' . icon($icon) . '<span>' . e($label) . '</span></a>';
    }
    echo '</nav>';
}

function database_tabs(string $database, string $active)
{
    $tabs = [
        'database' => ['table', '数据表'],
        'create_table' => ['plus', '新建表'],
        'sql' => ['sql', 'SQL'],
        'import' => ['import', '导入'],
        'export' => ['export', '导出'],
    ];
    echo '<nav class="context-tabs" aria-label="数据库操作">';
    foreach ($tabs as $route => [$icon, $label]) {
        echo '<a class="' . ($route === $active ? 'active' : '') . '" href="' . e(url(['route' => $route, 'db' => $database])) . '">' . icon($icon) . '<span>' . e($label) . '</span></a>';
    }
    echo '</nav>';
}

function pagination(string $route, string $database, string $table, array $data)
{
    if ($data['last_page'] <= 1) {
        return;
    }
    $base = ['route' => $route, 'db' => $database, 'table' => $table, 'limit' => $data['limit'], 'sort' => $data['sort'], 'dir' => $data['direction'], 'q' => $data['search']];
    $start = max(1, $data['page'] - 2);
    $end = min($data['last_page'], $data['page'] + 2);
    echo '<nav class="pagination" aria-label="分页">';
    if ($data['page'] > 1) {
        echo '<a href="' . e(url($base + ['page' => $data['page'] - 1])) . '">上一页</a>';
    }
    for ($i = $start; $i <= $end; $i++) {
        echo '<a class="' . ($i === $data['page'] ? 'active' : '') . '" href="' . e(url($base + ['page' => $i])) . '">' . $i . '</a>';
    }
    if ($data['page'] < $data['last_page']) {
        echo '<a href="' . e(url($base + ['page' => $data['page'] + 1])) . '">下一页</a>';
    }
    echo '<span>共 ' . number_format($data['last_page']) . ' 页</span></nav>';
}

function parse_column_type(string $definition): array
{
    preg_match('/^([a-zA-Z0-9]+)(?:\((.*)\))?\s*(unsigned)?/i', $definition, $match);
    $type = strtoupper($match[1] ?? $definition);
    $length = $match[2] ?? '';
    if (in_array($type, ['ENUM', 'SET'], true) && $length !== '') {
        $values = str_getcsv($length, ',', "'", '\\');
        $length = implode(',', $values);
    }
    return ['type' => $type, 'length' => $length, 'unsigned' => !empty($match[3])];
}
