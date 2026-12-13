<?php

declare(strict_types=1);

function view_dashboard(array $databases, array $server, array $status)
{
    $totalTables = array_sum(array_column($databases, 'tables'));
    $totalSize = array_sum(array_column($databases, 'size'));
    $actions = '<button class="button button-primary" type="button" data-dialog-open="create-database-dialog">' . icon('plus') . '新建数据库</button>';
    page_header('OVERVIEW / 工作台', '数据库全景', '查看实例容量、Schema 分布与实时连接状态。', $actions);
    ?>
<section class="metric-strip reveal delay-1">
    <div class="metric-item"><span>数据库</span><strong><?= number_format(count($databases)) ?></strong><small>个可见 Schema</small></div>
    <div class="metric-item"><span>数据对象</span><strong><?= number_format($totalTables) ?></strong><small>数据表与视图</small></div>
    <div class="metric-item"><span>占用空间</span><strong><?= e(format_bytes((float) $totalSize)) ?></strong><small>数据与索引估算</small></div>
    <div class="metric-item"><span>当前连接</span><strong><?= number_format((float) ($status['Threads_connected'] ?? 0)) ?></strong><small><?= number_format((float) ($status['Threads_running'] ?? 0)) ?> 个正在运行</small></div>
</section>
<div class="dashboard-grid reveal delay-2">
    <section class="panel panel-databases">
        <div class="panel-head"><div><p class="eyebrow">SCHEMAS</p><h2>数据库目录</h2></div><a class="text-link" href="<?= e(url(['route' => 'sql'])) ?>">查询全部 <?= icon('arrow') ?></a></div>
        <div class="table-scroll">
            <table class="data-table schema-table">
                <thead><tr><th>名称</th><th>数据表</th><th>字符集 / 排序规则</th><th>大小</th><th class="align-right">操作</th></tr></thead>
                <tbody>
                <?php foreach ($databases as $index => $item): $system = in_array($item['name'], ['mysql', 'information_schema', 'performance_schema', 'sys'], true); ?>
                    <tr>
                        <td><a class="object-name" href="<?= e(url(['route' => 'database', 'db' => $item['name']])) ?>"><?= icon('database') ?><span><?= e($item['name']) ?><?php if ($system): ?><small>SYSTEM</small><?php endif; ?></span></a></td>
                        <td><?= number_format((float) $item['tables']) ?></td>
                        <td><span class="mono subtle"><?= e($item['charset']) ?></span><small class="cell-subtitle"><?= e($item['collation']) ?></small></td>
                        <td><?= e(format_bytes((float) $item['size'])) ?></td>
                        <td class="align-right row-actions"><a class="icon-button" href="<?= e(url(['route' => 'database', 'db' => $item['name']])) ?>" title="管理数据库"><?= icon('arrow') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <aside class="panel server-panel">
        <div class="panel-head"><div><p class="eyebrow">SERVER PULSE</p><h2>实例状态</h2></div><span class="live-badge"><i></i>ONLINE</span></div>
        <div class="server-identity"><span class="server-symbol"><?= icon('server') ?></span><div><strong><?= e($server['distribution'] ?? 'MySQL compatible') ?></strong><p><?= e($server['version'] ?? '') ?></p></div></div>
        <dl class="detail-list">
            <div><dt>主机</dt><dd><?= e($server['hostname'] ?? '') ?>:<?= e($server['port'] ?? '') ?></dd></div>
            <div><dt>当前账号</dt><dd class="mono"><?= e($server['current_user'] ?? '') ?></dd></div>
            <div><dt>默认字符集</dt><dd><?= e($server['charset'] ?? '') ?></dd></div>
            <div><dt>服务器时间</dt><dd><?= e($server['server_time'] ?? '') ?></dd></div>
            <div><dt>累计查询</dt><dd><?= e(format_number($status['Questions'] ?? 0)) ?></dd></div>
            <div><dt>慢查询</dt><dd><?= e(format_number($status['Slow_queries'] ?? 0)) ?></dd></div>
        </dl>
        <a class="button button-secondary button-wide" href="<?= e(url(['route' => 'server'])) ?>">查看进程与状态<?= icon('arrow') ?></a>
    </aside>
</div>
<dialog id="create-database-dialog" class="app-dialog">
    <div class="dialog-card">
        <button class="icon-button dialog-close" type="button" data-dialog-close aria-label="关闭"><?= icon('close') ?></button>
        <p class="eyebrow">NEW SCHEMA</p><h2>新建数据库</h2><p class="muted">创建后即可进入数据库并添加数据表。</p>
        <form method="post" action="index.php" class="stack-form dialog-form">
            <?= Csrf::field() ?><input type="hidden" name="action" value="create_database">
            <label class="field"><span>数据库名称</span><input name="name" required maxlength="64" pattern="[^\x00]+" autocomplete="off"></label>
            <div class="form-row"><label class="field"><span>字符集</span><select name="charset"><option value="utf8mb4">utf8mb4（推荐）</option><option value="utf8">utf8</option><option value="latin1">latin1</option><option value="ascii">ascii</option></select></label><label class="field"><span>排序规则 <small>可留空</small></span><input name="collation" placeholder="utf8mb4_unicode_ci"></label></div>
            <div class="dialog-actions"><button class="button button-secondary" type="button" data-dialog-close>取消</button><button class="button button-primary" type="submit">创建数据库<?= icon('arrow') ?></button></div>
        </form>
    </div>
</dialog>
    <?php
}

function view_database(string $database, array $tables)
{
    $totalSize = 0;
    $totalRows = 0;
    foreach ($tables as $item) {
        $totalSize += (float) $item['data_size'] + (float) $item['index_size'];
        $totalRows += (float) ($item['estimated_rows'] ?? 0);
    }
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'import', 'db' => $database])) . '">' . icon('import') . '导入</a>'
        . '<a class="button button-primary" href="' . e(url(['route' => 'create_table', 'db' => $database])) . '">' . icon('plus') . '新建数据表</a>';
    page_header('SCHEMA / 数据库', $database, count($tables) . ' 个数据对象 · ' . format_bytes($totalSize) . ' · 约 ' . format_number($totalRows) . ' 行', $actions);
    database_tabs($database, 'database');
    ?>
<section class="panel reveal delay-1">
    <div class="panel-head"><div><p class="eyebrow">TABLES & VIEWS</p><h2>数据对象</h2></div><span class="subtle">行数为存储引擎估算值</span></div>
    <?php if ($tables): ?>
    <div class="table-scroll"><table class="data-table">
        <thead><tr><th>数据表</th><th>类型 / 引擎</th><th>估算行数</th><th>数据大小</th><th>索引大小</th><th>修改时间</th><th class="align-right">操作</th></tr></thead>
        <tbody>
        <?php foreach ($tables as $item): $isView = str_contains((string) $item['type'], 'VIEW'); ?>
            <tr>
                <td><a class="object-name" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $item['name']])) ?>"><?= icon($isView ? 'eye' : 'table') ?><span><?= e($item['name']) ?><?php if ($item['comment']): ?><small class="cell-subtitle"><?= e($item['comment']) ?></small><?php endif; ?></span></a></td>
                <td><span class="tag"><?= $isView ? 'VIEW' : e($item['engine'] ?? 'TABLE') ?></span></td>
                <td><?= $isView ? '—' : e(format_number($item['estimated_rows'])) ?></td>
                <td><?= e(format_bytes((float) $item['data_size'])) ?></td>
                <td><?= e(format_bytes((float) $item['index_size'])) ?></td>
                <td><span class="subtle"><?= e($item['updated_at'] ?? $item['created_at'] ?? '—') ?></span></td>
                <td class="align-right row-actions"><a class="icon-button" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $item['name']])) ?>" title="浏览数据"><?= icon('rows') ?></a><a class="icon-button" href="<?= e(url(['route' => 'structure', 'db' => $database, 'table' => $item['name']])) ?>" title="表结构"><?= icon('settings') ?></a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php else: ?>
        <div class="empty-state"><span class="empty-symbol"><?= icon('table') ?></span><h3>这里还是一张白纸</h3><p>创建第一张数据表，或导入已有的 SQL 文件。</p><a class="button button-primary" href="<?= e(url(['route' => 'create_table', 'db' => $database])) ?>"><?= icon('plus') ?>新建数据表</a></div>
    <?php endif; ?>
</section>
<section class="danger-zone reveal delay-2"><div><p class="eyebrow">DANGER ZONE</p><h2>删除整个数据库</h2><p>将永久删除 <?= e($database) ?> 及其中的全部表、视图和数据，无法撤销。</p></div><form method="post" action="index.php" data-confirm="确认永久删除数据库 <?= e($database) ?> 及全部数据？此操作无法撤销。"><?= Csrf::field() ?><input type="hidden" name="action" value="drop_database"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="confirmation" value="no"><button class="button button-danger-ghost" type="submit"><?= icon('trash') ?>删除数据库</button></form></section>
    <?php
}

function view_structure(string $database, string $table, array $columns, array $indexes, array $foreignKeys)
{
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'export', 'db' => $database, 'table' => $table])) . '">' . icon('export') . '导出表</a>'
        . '<a class="button button-primary" href="' . e(url(['route' => 'column', 'db' => $database, 'table' => $table])) . '">' . icon('plus') . '添加字段</a>';
    page_header('TABLE / 表结构', $table, count($columns) . ' 个字段 · ' . count($indexes) . ' 条索引记录 · ' . count($foreignKeys) . ' 个外键关系', $actions);
    table_tabs($database, $table, 'structure');
    $groupedIndexes = [];
    foreach ($indexes as $index) {
        $name = $index['Key_name'];
        if (!isset($groupedIndexes[$name])) {
            $groupedIndexes[$name] = ['name' => $name, 'unique' => !(bool) $index['Non_unique'], 'type' => $index['Index_type'], 'columns' => []];
        }
        $groupedIndexes[$name]['columns'][] = $index['Column_name'] . (!empty($index['Sub_part']) ? '(' . $index['Sub_part'] . ')' : '');
    }
    ?>
<section class="panel reveal delay-1">
    <div class="panel-head"><div><p class="eyebrow">COLUMNS</p><h2>字段定义</h2></div><a class="text-link" href="<?= e(url(['route' => 'column', 'db' => $database, 'table' => $table])) ?>"><?= icon('plus') ?>添加字段</a></div>
    <div class="table-scroll"><table class="data-table structure-table">
        <thead><tr><th>#</th><th>字段</th><th>类型</th><th>NULL</th><th>键</th><th>默认值</th><th>额外属性</th><th>注释</th><th class="align-right">操作</th></tr></thead>
        <tbody>
        <?php foreach ($columns as $position => $column): ?>
            <tr>
                <td class="subtle"><?= $position + 1 ?></td>
                <td><strong class="mono"><?= e($column['Field']) ?></strong></td>
                <td><span class="type-chip"><?= e($column['Type']) ?></span></td>
                <td><?= $column['Null'] === 'YES' ? '<span class="subtle">YES</span>' : 'NO' ?></td>
                <td><?php if ($column['Key']): ?><span class="key-badge key-<?= e(strtolower($column['Key'])) ?>"><?= icon('key') ?><?= e($column['Key']) ?></span><?php else: ?><span class="subtle">—</span><?php endif; ?></td>
                <td><?= $column['Default'] === null ? '<span class="null-value">NULL</span>' : '<span class="mono">' . e($column['Default']) . '</span>' ?></td>
                <td><span class="subtle mono"><?= e($column['Extra'] ?: '—') ?></span></td>
                <td><span class="subtle"><?= e($column['Comment'] ?: '—') ?></span></td>
                <td class="align-right row-actions"><a class="icon-button" href="<?= e(url(['route' => 'column', 'db' => $database, 'table' => $table, 'column' => $column['Field']])) ?>" title="修改字段"><?= icon('edit') ?></a><form method="post" action="index.php" data-confirm="确认删除字段 <?= e($column['Field']) ?>？该字段中的数据将永久丢失。"><?= Csrf::field() ?><input type="hidden" name="action" value="drop_column"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="column" value="<?= e($column['Field']) ?>"><input type="hidden" name="confirmation" value="no"><button class="icon-button danger-text" type="submit" title="删除字段"><?= icon('trash') ?></button></form></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<div class="two-column-grid reveal delay-2">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">INDEXES</p><h2>索引</h2></div><button class="text-button" type="button" data-toggle-target="add-index-panel"><?= icon('plus') ?>添加索引</button></div>
        <?php if ($groupedIndexes): ?><div class="index-list">
            <?php foreach ($groupedIndexes as $index): ?><div class="index-item"><div class="index-icon"><?= icon($index['name'] === 'PRIMARY' ? 'key' : 'index') ?></div><div><strong class="mono"><?= e($index['name']) ?></strong><p><?= e(implode(', ', $index['columns'])) ?></p><small><?= $index['unique'] ? 'UNIQUE · ' : '' ?><?= e($index['type']) ?></small></div><form method="post" action="index.php" data-confirm="确认删除索引 <?= e($index['name']) ?>？"><?= Csrf::field() ?><input type="hidden" name="action" value="drop_index"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="index" value="<?= e($index['name']) ?>"><input type="hidden" name="confirmation" value="no"><button class="icon-button danger-text" type="submit"><?= icon('trash') ?></button></form></div><?php endforeach; ?>
        </div><?php else: ?><p class="panel-empty">尚未创建索引。</p><?php endif; ?>
        <div class="collapsible-panel" id="add-index-panel" hidden>
            <form method="post" action="index.php" class="stack-form compact-form">
                <?= Csrf::field() ?><input type="hidden" name="action" value="add_index"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>">
                <div class="form-row"><label class="field"><span>索引名称</span><input name="name" required maxlength="64"></label><label class="field"><span>类型</span><select name="index_type"><option value="INDEX">普通索引</option><option value="UNIQUE">唯一索引</option><option value="FULLTEXT">全文索引</option></select></label></div>
                <fieldset class="field"><legend>选择字段</legend><div class="checkbox-grid"><?php foreach ($columns as $column): ?><label class="check-label"><input type="checkbox" name="columns[]" value="<?= e($column['Field']) ?>"><span class="mono"><?= e($column['Field']) ?></span></label><?php endforeach; ?></div></fieldset>
                <button class="button button-primary" type="submit">创建索引</button>
            </form>
        </div>
    </section>
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">RELATIONS</p><h2>外键关系</h2></div><?= icon('link', 'muted-icon') ?></div>
        <?php if ($foreignKeys): ?><div class="relation-list"><?php foreach ($foreignKeys as $key): ?><div class="relation-item"><span class="relation-line"></span><strong class="mono"><?= e($key['column_name']) ?></strong><span class="relation-arrow">→</span><div><a href="<?= e(url(['route' => 'browse', 'db' => $key['referenced_database'], 'table' => $key['referenced_table']])) ?>"><?= e($key['referenced_table']) ?></a><span class="mono">.<?= e($key['referenced_column']) ?></span><small><?= e($key['name']) ?> · ON DELETE <?= e($key['on_delete']) ?></small></div></div><?php endforeach; ?></div><?php else: ?><div class="mini-empty"><?= icon('link') ?><p>没有外键关系</p><span>可通过 SQL 控制台添加复杂约束。</span></div><?php endif; ?>
    </section>
</div>
<section class="panel maintenance-panel reveal delay-3">
    <div class="panel-head"><div><p class="eyebrow">MAINTENANCE</p><h2>表维护</h2></div></div>
    <div class="maintenance-grid">
        <form method="post" action="index.php" class="inline-action-form"><?= Csrf::field() ?><input type="hidden" name="action" value="rename_table"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><label class="field"><span>重命名数据表</span><input name="new_name" value="<?= e($table) ?>" required maxlength="64"></label><button class="button button-secondary" type="submit">应用新名称</button></form>
        <div class="maintenance-action"><div><strong>清空全部记录</strong><p>保留表结构，同时重置自增计数。</p></div><form method="post" action="index.php" data-confirm="确认清空 <?= e($table) ?> 的全部记录？此操作无法回滚。"><?= Csrf::field() ?><input type="hidden" name="action" value="truncate_table"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="confirmation" value="no"><button class="button button-danger-ghost" type="submit"><?= icon('trash') ?>清空数据表</button></form></div>
        <div class="maintenance-action"><div><strong>删除数据表</strong><p>永久删除表结构和全部记录。</p></div><form method="post" action="index.php" data-confirm="确认永久删除数据表 <?= e($table) ?>？"><?= Csrf::field() ?><input type="hidden" name="action" value="drop_table"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="confirmation" value="no"><button class="button button-danger-ghost" type="submit"><?= icon('trash') ?>删除数据表</button></form></div>
    </div>
</section>
    <?php
}

function view_browse(string $database, string $table, array $data)
{
    $columns = $data['columns'];
    $rows = $data['rows'];
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'export', 'db' => $database, 'table' => $table])) . '">' . icon('export') . '导出</a>'
        . '<a class="button button-primary" href="' . e(url(['route' => 'row', 'db' => $database, 'table' => $table])) . '">' . icon('plus') . '插入记录</a>';
    page_header('TABLE / 浏览数据', $table, '共 ' . number_format($data['total']) . ' 条匹配记录 · 第 ' . $data['page'] . ' / ' . $data['last_page'] . ' 页', $actions);
    table_tabs($database, $table, 'browse');
    ?>
<section class="panel reveal delay-1">
    <div class="browse-toolbar">
        <form method="get" action="index.php" class="search-form">
            <input type="hidden" name="route" value="browse"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="sort" value="<?= e($data['sort']) ?>"><input type="hidden" name="dir" value="<?= e($data['direction']) ?>">
            <label class="search-box"><?= icon('search') ?><input type="search" name="q" value="<?= e($data['search']) ?>" placeholder="搜索当前表的所有字段…"><kbd>↵</kbd></label>
            <noscript><button class="button button-secondary" type="submit">搜索</button></noscript>
        </form>
        <div class="browse-options"><span>每页</span><form method="get" action="index.php"><input type="hidden" name="route" value="browse"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="q" value="<?= e($data['search']) ?>"><select name="limit" data-auto-submit><?php foreach ([25, 50, 100, 200, 500] as $limit): ?><option value="<?= $limit ?>" <?= $limit === $data['limit'] ? 'selected' : '' ?>><?= $limit ?></option><?php endforeach; ?></select></form><span>条</span><a class="icon-button" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $table, 'q' => $data['search'], 'limit' => $data['limit'], 'sort' => $data['sort'], 'dir' => $data['direction']])) ?>" title="刷新"><?= icon('refresh') ?></a></div>
    </div>
    <form method="post" action="index.php" data-confirm="确认删除所选记录？删除后无法恢复。">
        <?= Csrf::field() ?><input type="hidden" name="action" value="delete_rows"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="confirmation" value="no">
        <div class="selection-bar"><label class="check-label"><input type="checkbox" data-select-all><span>全选本页</span></label><span class="selection-count" data-selection-count>未选择记录</span><button class="text-button danger-text" type="submit" data-bulk-delete disabled><?= icon('trash') ?>删除所选</button></div>
        <?php if ($rows): ?>
        <div class="table-scroll browse-scroll"><table class="data-table browse-table">
            <thead><tr><th class="select-column"><span class="sr-only">选择</span></th><th class="row-number">#</th><?php foreach ($columns as $column): $name = $column['Field']; $nextDirection = $data['sort'] === $name && $data['direction'] === 'ASC' ? 'DESC' : 'ASC'; ?><th><a class="sort-link <?= $data['sort'] === $name ? 'active' : '' ?>" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $table, 'q' => $data['search'], 'limit' => $data['limit'], 'sort' => $name, 'dir' => $nextDirection])) ?>"><span><?= e($name) ?><?php if ($column['Key'] === 'PRI'): ?><?= icon('key') ?><?php endif; ?></span><small><?= e($column['Type']) ?><?= $data['sort'] === $name ? ($data['direction'] === 'ASC' ? ' ↑' : ' ↓') : '' ?></small></a></th><?php endforeach; ?><th class="align-right sticky-actions">操作</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $rowIndex => $row): $identifier = row_identifier($row, $columns); ?>
                <tr>
                    <td class="select-column"><input type="checkbox" name="row_ids[]" value="<?= e($identifier) ?>" data-row-select aria-label="选择第 <?= $rowIndex + 1 ?> 行"></td>
                    <td class="row-number"><?= ($data['page'] - 1) * $data['limit'] + $rowIndex + 1 ?></td>
                    <?php foreach ($columns as $column): $value = $row[$column['Field']] ?? null; ?><td class="data-cell" title="<?= e($value === null ? 'NULL' : (is_string($value) && preg_match('//u', $value) ? $value : '0x' . strtoupper(bin2hex((string) $value)))) ?>"><?php if ($value === null): ?><span class="null-value">NULL</span><?php else: ?><span><?= e(client_value($value)) ?></span><?php endif; ?></td><?php endforeach; ?>
                    <td class="align-right row-actions sticky-actions"><a class="icon-button" href="<?= e(url(['route' => 'row', 'db' => $database, 'table' => $table, 'row_id' => $identifier])) ?>" title="编辑记录"><?= icon('edit') ?></a><button class="icon-button danger-text" type="submit" name="delete_one" value="<?= e($identifier) ?>" title="删除记录"><?= icon('trash') ?></button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php else: ?><div class="empty-state"><span class="empty-symbol"><?= icon('search') ?></span><h3><?= $data['search'] !== '' ? '没有匹配的记录' : '这张表还没有数据' ?></h3><p><?= $data['search'] !== '' ? '尝试更换关键词，或清空搜索条件。' : '插入第一条记录，让数据开始流动。' ?></p><?php if ($data['search'] !== ''): ?><a class="button button-secondary" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $table])) ?>">清空搜索</a><?php else: ?><a class="button button-primary" href="<?= e(url(['route' => 'row', 'db' => $database, 'table' => $table])) ?>"><?= icon('plus') ?>插入记录</a><?php endif; ?></div><?php endif; ?>
    </form>
    <div class="table-footer"><span>显示 <?= $rows ? (($data['page'] - 1) * $data['limit'] + 1) : 0 ?>–<?= min($data['page'] * $data['limit'], $data['total']) ?> 条，共 <?= number_format($data['total']) ?> 条</span><?php pagination('browse', $database, $table, $data); ?></div>
</section>
    <?php
}
