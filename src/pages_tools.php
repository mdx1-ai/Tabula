<?php

declare(strict_types=1);

function view_sql(string $database, string $table, string $sqlText, array $results = [], string $notice = '')
{
    $actions = '<button class="button button-secondary" type="button" data-format-sql>' . icon('settings') . '整理缩进</button>';
    page_header('QUERY / SQL 控制台', 'SQL 控制台', '支持多语句、DELIMITER、结果集预览与高风险操作确认。', $actions);
    if ($database !== '') {
        if ($table !== '') {
            table_tabs($database, $table, 'sql');
        } else {
            database_tabs($database, 'sql');
        }
    }
    ?>
<div class="sql-workspace reveal delay-1">
    <section class="panel sql-editor-panel">
        <div class="editor-topline"><div><span class="status-dot"></span><span><?= $database !== '' ? e($database) . ($table !== '' ? ' / ' . e($table) : '') : 'SERVER SESSION' ?></span></div><span>UTF8MB4 · CTRL + ENTER 执行</span></div>
        <form method="post" action="index.php" id="sql-form">
            <?= Csrf::field() ?><input type="hidden" name="action" value="execute_sql"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>">
            <div class="code-editor"><div class="line-numbers" data-line-numbers aria-hidden="true">1</div><textarea name="sql" spellcheck="false" data-sql-editor rows="14" aria-label="SQL 语句"><?= e($sqlText) ?></textarea></div>
            <div class="editor-statusbar"><span><?= icon('info') ?>每次最多返回 200 行；多条语句在首个错误处停止。</span><span data-sql-stats>0 字符</span></div>
            <div class="sql-submit-row"><label class="check-label risk-check"><input type="checkbox" name="confirmation" value="yes"><span>已确认 DROP / TRUNCATE / ALTER / UPDATE / DELETE 等高风险语句</span></label><button class="button button-primary" type="submit">执行 SQL<kbd>⌃ ↵</kbd></button></div>
        </form>
    </section>
    <aside class="panel sql-cheatsheet"><div class="panel-head"><div><p class="eyebrow">QUICK START</p><h2>快捷语句</h2></div></div><div class="snippet-list">
        <?php if ($database !== ''): ?>
            <button type="button" data-sql-snippet="SHOW FULL TABLES FROM <?= e('`' . str_replace('`', '``', $database) . '`') ?>;"><span>列出数据库对象</span><code>SHOW FULL TABLES</code><?= icon('arrow') ?></button>
        <?php endif; ?>
        <?php if ($table !== ''): ?>
            <button type="button" data-sql-snippet="SELECT * FROM <?= e('`' . str_replace('`', '``', $database) . '`.`' . str_replace('`', '``', $table) . '`') ?> LIMIT 50;"><span>预览前 50 行</span><code>SELECT</code><?= icon('arrow') ?></button>
            <button type="button" data-sql-snippet="SHOW CREATE TABLE <?= e('`' . str_replace('`', '``', $database) . '`.`' . str_replace('`', '``', $table) . '`') ?>;"><span>查看建表语句</span><code>SHOW CREATE</code><?= icon('arrow') ?></button>
            <button type="button" data-sql-snippet="ANALYZE TABLE <?= e('`' . str_replace('`', '``', $database) . '`.`' . str_replace('`', '``', $table) . '`') ?>;"><span>更新表统计信息</span><code>ANALYZE</code><?= icon('arrow') ?></button>
        <?php else: ?>
            <button type="button" data-sql-snippet="SHOW DATABASES;"><span>列出全部数据库</span><code>SHOW DATABASES</code><?= icon('arrow') ?></button>
            <button type="button" data-sql-snippet="SHOW GLOBAL STATUS;"><span>查看实例状态</span><code>SHOW STATUS</code><?= icon('arrow') ?></button>
            <button type="button" data-sql-snippet="SHOW FULL PROCESSLIST;"><span>查看活动连接</span><code>PROCESSLIST</code><?= icon('arrow') ?></button>
        <?php endif; ?>
        <button type="button" data-sql-snippet="SELECT VERSION() AS version, CURRENT_USER() AS user, NOW() AS server_time;"><span>当前会话信息</span><code>SESSION</code><?= icon('arrow') ?></button>
    </div><div class="notice notice-warning"><?= icon('alert') ?><p>SQL 拥有当前 MySQL 账号的全部权限。执行写操作前，请备份目标数据。</p></div></aside>
</div>
<?php if ($notice !== ''): $noticeFailed = !$results || str_contains($notice, '停止'); ?><div class="notice <?= $noticeFailed ? 'notice-error' : 'notice-success' ?> result-notice"><?= icon($noticeFailed ? 'alert' : 'check') ?><p><?= e($notice) ?></p></div><?php endif; ?>
<section class="sql-results" aria-label="SQL 执行结果">
<?php foreach ($results as $result): ?>
    <article class="panel result-panel">
        <div class="result-head"><div><span class="result-number"><?= $result['index'] ?></span><code><?= e(client_value($result['sql'], 500)) ?></code></div><span><?= $result['time'] ?> ms</span></div>
        <?php if (isset($result['error'])): ?>
            <div class="query-error"><?= icon('alert') ?><div><strong>执行失败</strong><pre><?= e($result['error']) ?></pre></div></div>
        <?php elseif ($result['query']): ?>
            <div class="result-meta"><span>返回 <?= number_format($result['affected']) ?> 行<?= $result['truncated'] ? '（已截断）' : '' ?></span><button class="text-button" type="button" data-copy-result><?= icon('copy') ?>复制 TSV</button></div>
            <?php if ($result['rows']): ?><div class="table-scroll"><table class="data-table result-table"><thead><tr><?php foreach ($result['columns'] as $column): ?><th><?= e($column) ?></th><?php endforeach; ?></tr></thead><tbody><?php foreach ($result['rows'] as $row): ?><tr><?php foreach ($row as $value): ?><td class="data-cell"><?php if ($value === null): ?><span class="null-value">NULL</span><?php else: ?><?= e(client_value($value, 300)) ?><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><?php else: ?><div class="mini-empty"><p>查询成功，结果集为空。</p></div><?php endif; ?>
        <?php else: ?><div class="query-success"><?= icon('check') ?><span>执行成功，影响 <?= number_format($result['affected']) ?> 行。</span></div><?php endif; ?>
    </article>
<?php endforeach; ?>
</section>
    <?php
}

function view_import(string $database, string $table, array $tables, int $maxBytes)
{
    page_header('TRANSFER / 导入数据', '导入到 ' . $database, '支持 SQL 脚本与带表头的 CSV 文件，上传内容仅在当前请求中处理。');
    database_tabs($database, 'import');
    ?>
<div class="two-column-grid transfer-grid reveal delay-1">
    <section class="panel transfer-panel">
        <div class="transfer-icon"><?= icon('file') ?></div><p class="eyebrow">SQL SCRIPT</p><h2>导入 SQL 文件</h2><p class="muted">支持多语句和 DELIMITER 指令。遇到首条错误即停止，DDL 语句无法统一回滚。</p>
        <form method="post" action="index.php" enctype="multipart/form-data" class="stack-form">
            <?= Csrf::field() ?><input type="hidden" name="action" value="import_sql"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>">
            <label class="upload-zone"><input type="file" name="sql_file" accept=".sql,application/sql,text/sql" required data-file-input><span class="upload-symbol"><?= icon('import') ?></span><strong data-file-name>选择或拖入 .sql 文件</strong><small>最大 <?= e(format_bytes($maxBytes)) ?>，单次最多 10,000 条语句</small></label>
            <label class="check-label risk-check"><input type="checkbox" name="confirmation" value="yes"><span>若脚本含高风险语句，我确认已备份并允许执行</span></label>
            <button class="button button-primary button-wide" type="submit">上传并执行<?= icon('arrow') ?></button>
        </form>
    </section>
    <section class="panel transfer-panel">
        <div class="transfer-icon"><?= icon('table') ?></div><p class="eyebrow">CSV DATA</p><h2>导入 CSV 记录</h2><p class="muted">字段名由白名单校验，记录值使用预处理写入；整批导入在事务中完成。</p>
        <form method="post" action="index.php" enctype="multipart/form-data" class="stack-form">
            <?= Csrf::field() ?><input type="hidden" name="action" value="import_csv"><input type="hidden" name="db" value="<?= e($database) ?>">
            <label class="field"><span>目标数据表</span><select name="table" required><option value="">请选择数据表</option><?php foreach ($tables as $item): if (str_contains((string) $item['type'], 'VIEW')) continue; ?><option value="<?= e($item['name']) ?>" <?= $item['name'] === $table ? 'selected' : '' ?>><?= e($item['name']) ?></option><?php endforeach; ?></select></label>
            <label class="upload-zone compact-upload"><input type="file" name="csv_file" accept=".csv,.txt,text/csv" required data-file-input><span class="upload-symbol"><?= icon('import') ?></span><strong data-file-name>选择 .csv 文件</strong><small>UTF-8 编码，单次最多 100,000 行</small></label>
            <div class="form-row"><label class="field"><span>分隔符</span><select name="delimiter"><option value=",">逗号 ,</option><option value=";">分号 ;</option><option value="&#9;">制表符 TAB</option></select></label><label class="check-label header-check"><input type="checkbox" name="has_header" value="1" checked><span>第一行为字段名</span></label></div>
            <button class="button button-primary button-wide" type="submit" <?= !$tables ? 'disabled' : '' ?>>导入记录<?= icon('arrow') ?></button>
        </form>
    </section>
</div>
<div class="notice notice-info reveal delay-2 transfer-notice"><?= icon('info') ?><div><strong>PHP 上传限制同样生效</strong><p>面板允许 <?= e(format_bytes($maxBytes)) ?>，实际还受 php.ini 中 upload_max_filesize 与 post_max_size 的较小值约束。大文件建议通过 MySQL 客户端导入。</p></div></div>
    <?php
}

function view_export(string $database, string $table, array $tables)
{
    page_header('TRANSFER / 导出备份', '导出 ' . ($table !== '' ? $table : $database), '生成可下载的 SQL 备份或 UTF-8 CSV 文件，不在服务器保留导出副本。');
    if ($table !== '') {
        table_tabs($database, $table, 'export');
    } else {
        database_tabs($database, 'export');
    }
    ?>
<form method="post" action="index.php" class="export-layout reveal delay-1">
    <?= Csrf::field() ?><input type="hidden" name="action" value="export"><input type="hidden" name="db" value="<?= e($database) ?>">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">EXPORT OPTIONS</p><h2>导出选项</h2></div><span class="export-watermark"><?= icon('export') ?></span></div>
        <div class="padded-content stack-form">
            <fieldset class="field"><legend>导出范围</legend><div class="radio-cards"><label class="radio-card"><input type="radio" name="scope" value="table" <?= $table !== '' ? 'checked' : '' ?> <?= $table === '' ? 'disabled' : '' ?>><span><?= icon('table') ?><strong>当前数据表</strong><small><?= $table !== '' ? e($table) : '请先从数据库中选择表' ?></small></span></label><label class="radio-card"><input type="radio" name="scope" value="database" <?= $table === '' ? 'checked' : '' ?>><span><?= icon('database') ?><strong>整个数据库</strong><small><?= count($tables) ?> 个数据对象，仅限 SQL</small></span></label></div></fieldset>
            <label class="field"><span>文件格式</span><select name="format" data-export-format><option value="sql">SQL — 结构与数据备份</option><option value="csv" <?= $table === '' ? 'disabled' : '' ?>>CSV — 当前表原始数据</option></select></label>
            <div class="form-row" data-sql-options><label class="check-label option-check"><input type="checkbox" name="structure" value="1" checked><span><strong>包含结构</strong><small>DROP 与 CREATE 语句</small></span></label><label class="check-label option-check"><input type="checkbox" name="data" value="1" checked><span><strong>包含数据</strong><small>逐行 INSERT 语句</small></span></label></div>
            <label class="field" data-csv-options hidden><span>CSV 分隔符</span><select name="delimiter"><option value=",">逗号 ,</option><option value=";">分号 ;</option><option value="&#9;">制表符 TAB</option></select></label>
        </div>
    </section>
    <aside class="panel export-summary"><p class="eyebrow">BACKUP NOTE</p><h2>下载前检查</h2><ul class="check-list"><li><?= icon('check') ?>SQL 文件包含 SET NAMES utf8mb4</li><li><?= icon('check') ?>导出期间禁用外键检查，结尾恢复</li><li><?= icon('check') ?>CSV 添加 UTF-8 BOM，便于 Excel 打开</li><li><?= icon('check') ?>大表采用分批读取，避免一次性载入内存</li></ul><div class="notice notice-warning"><?= icon('alert') ?><p>SQL 导出包含 DROP IF EXISTS，恢复时会覆盖同名对象。建议先在测试库验证备份。</p></div><button class="button button-primary button-wide" type="submit">生成并下载<?= icon('export') ?></button></aside>
</form>
    <?php
}

function view_server(array $server, array $status, array $processes)
{
    $uptime = (int) ($status['Uptime'] ?? 0);
    $days = floor($uptime / 86400);
    $hours = floor(($uptime % 86400) / 3600);
    $minutes = floor(($uptime % 3600) / 60);
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'server'])) . '">' . icon('refresh') . '刷新状态</a>';
    page_header('SERVER / 可观测性', '服务器状态', '实时查看 MySQL 实例指标、配置与当前连接。', $actions);
    ?>
<section class="metric-strip reveal delay-1"><div class="metric-item"><span>运行时长</span><strong><?= $days ?>d <?= $hours ?>h</strong><small><?= $minutes ?> 分钟</small></div><div class="metric-item"><span>活动连接</span><strong><?= number_format((float) ($status['Threads_connected'] ?? 0)) ?></strong><small>最大允许 <?= number_format((float) ($server['max_connections'] ?? 0)) ?></small></div><div class="metric-item"><span>运行线程</span><strong><?= number_format((float) ($status['Threads_running'] ?? 0)) ?></strong><small>SHOW GLOBAL STATUS</small></div><div class="metric-item"><span>慢查询</span><strong><?= number_format((float) ($status['Slow_queries'] ?? 0)) ?></strong><small>累计 <?= number_format((float) ($status['Questions'] ?? 0)) ?> 次查询</small></div></section>
<div class="two-column-grid server-config-grid reveal delay-2">
    <section class="panel"><div class="panel-head"><div><p class="eyebrow">CONFIGURATION</p><h2>实例配置</h2></div><?= icon('server', 'muted-icon') ?></div><dl class="detail-list spacious"><div><dt>版本</dt><dd><?= e($server['distribution'] ?? '') ?> <?= e($server['version'] ?? '') ?></dd></div><div><dt>当前账号</dt><dd class="mono"><?= e($server['current_user'] ?? '') ?></dd></div><div><dt>字符集 / 排序</dt><dd><?= e($server['charset'] ?? '') ?> / <?= e($server['collation'] ?? '') ?></dd></div><div><dt>SQL 模式</dt><dd class="wrap-value mono"><?= e($server['sql_mode'] ?? '') ?></dd></div><div><dt>连接超时</dt><dd><?= number_format((float) ($server['wait_timeout'] ?? 0)) ?> 秒</dd></div><div><dt>服务器时间</dt><dd><?= e($server['server_time'] ?? '') ?></dd></div></dl></section>
    <section class="panel"><div class="panel-head"><div><p class="eyebrow">TRAFFIC</p><h2>流量与缓存</h2></div><?= icon('dashboard', 'muted-icon') ?></div><dl class="detail-list spacious"><div><dt>累计连接</dt><dd><?= number_format((float) ($status['Connections'] ?? 0)) ?></dd></div><div><dt>接收流量</dt><dd><?= e(format_bytes((float) ($status['Bytes_received'] ?? 0))) ?></dd></div><div><dt>发送流量</dt><dd><?= e(format_bytes((float) ($status['Bytes_sent'] ?? 0))) ?></dd></div><div><dt>缓冲池物理读</dt><dd><?= number_format((float) ($status['Innodb_buffer_pool_reads'] ?? 0)) ?></dd></div><div><dt>缓冲池逻辑读</dt><dd><?= number_format((float) ($status['Innodb_buffer_pool_read_requests'] ?? 0)) ?></dd></div></dl></section>
</div>
<section class="panel reveal delay-3"><div class="panel-head"><div><p class="eyebrow">PROCESSLIST</p><h2>当前进程</h2></div><span class="tag"><?= count($processes) ?> CONNECTIONS</span></div><div class="table-scroll"><table class="data-table"><thead><tr><th>ID</th><th>用户</th><th>主机</th><th>数据库</th><th>命令</th><th>耗时</th><th>状态</th><th>查询</th></tr></thead><tbody><?php foreach ($processes as $process): ?><tr><td class="mono"><?= e($process['Id']) ?></td><td><?= e($process['User']) ?></td><td class="mono"><?= e($process['Host']) ?></td><td><?= e($process['Db'] ?? 'NULL') ?></td><td><span class="tag"><?= e($process['Command']) ?></span></td><td><?= number_format((float) $process['Time']) ?> s</td><td><?= e($process['State'] ?? '—') ?></td><td class="process-query"><code><?= e(client_value($process['Info'] ?? '', 260)) ?></code></td></tr><?php endforeach; ?></tbody></table></div></section>
    <?php
}

function view_error(string $message)
{
    page_header('ERROR / 请求未完成', '暂时无法完成操作', '请检查连接权限、对象是否存在，或根据下方错误信息修正输入。');
    echo '<div class="error-state panel"><div class="dialog-icon danger-icon">' . icon('alert') . '</div><h2>数据库返回了错误</h2><pre>' . e($message) . '</pre><a class="button button-secondary" href="' . e(url(['route' => 'dashboard'])) . '">返回工作台</a></div>';
}
