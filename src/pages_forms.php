<?php

declare(strict_types=1);

function column_type_options(string $selected = 'VARCHAR'): string
{
    $groups = [
        '数值' => ['INT', 'BIGINT', 'SMALLINT', 'TINYINT', 'MEDIUMINT', 'DECIMAL', 'FLOAT', 'DOUBLE', 'BIT', 'BOOLEAN'],
        '文本' => ['VARCHAR', 'CHAR', 'TEXT', 'TINYTEXT', 'MEDIUMTEXT', 'LONGTEXT', 'ENUM', 'SET', 'JSON'],
        '日期时间' => ['DATE', 'DATETIME', 'TIMESTAMP', 'TIME', 'YEAR'],
        '二进制' => ['BINARY', 'VARBINARY', 'BLOB', 'TINYBLOB', 'MEDIUMBLOB', 'LONGBLOB'],
        '空间与其他' => ['GEOMETRY', 'POINT', 'LINESTRING', 'POLYGON'],
    ];
    $html = '';
    foreach ($groups as $label => $types) {
        $html .= '<optgroup label="' . e($label) . '">';
        foreach ($types as $type) {
            $html .= '<option value="' . $type . '" ' . ($type === $selected ? 'selected' : '') . '>' . $type . '</option>';
        }
        $html .= '</optgroup>';
    }
    return $html;
}

function field_builder_row($index, array $field = [])
{
    $name = $field['name'] ?? '';
    $type = $field['type'] ?? 'VARCHAR';
    $length = $field['length'] ?? ($type === 'VARCHAR' ? '255' : '');
    $nullable = !empty($field['null']);
    $primary = !empty($field['primary']);
    $autoIncrement = !empty($field['auto_increment']);
    $unsigned = !empty($field['unsigned']);
    $defaultKind = $field['default_kind'] ?? 'none';
    $default = $field['default'] ?? '';
    ?>
<div class="field-builder-row" data-field-row>
    <div class="builder-order"><span><?= icon('rows') ?></span><button type="button" class="icon-button danger-text" data-remove-field title="删除字段"><?= icon('close') ?></button></div>
    <div class="builder-main">
        <label class="field"><span>字段名称</span><input name="fields[<?= e((string) $index) ?>][name]" value="<?= e($name) ?>" required maxlength="64" placeholder="例如：customer_id"></label>
        <label class="field"><span>数据类型</span><select name="fields[<?= e((string) $index) ?>][type]" data-field-type><?= column_type_options($type) ?></select></label>
        <label class="field"><span>长度 / 选项</span><input name="fields[<?= e((string) $index) ?>][length]" value="<?= e($length) ?>" placeholder="255 或 10,2"></label>
        <label class="field"><span>注释 <small>可选</small></span><input name="fields[<?= e((string) $index) ?>][comment]" value="<?= e($field['comment'] ?? '') ?>" maxlength="1024"></label>
    </div>
    <div class="builder-options">
        <label class="check-label"><input type="checkbox" name="fields[<?= e((string) $index) ?>][null]" value="1" <?= $nullable ? 'checked' : '' ?>><span>允许 NULL</span></label>
        <label class="check-label"><input type="checkbox" name="fields[<?= e((string) $index) ?>][unsigned]" value="1" <?= $unsigned ? 'checked' : '' ?>><span>UNSIGNED</span></label>
        <label class="check-label"><input type="checkbox" name="fields[<?= e((string) $index) ?>][primary]" value="1" <?= $primary ? 'checked' : '' ?>><span>主键</span></label>
        <label class="check-label"><input type="checkbox" name="fields[<?= e((string) $index) ?>][auto_increment]" value="1" <?= $autoIncrement ? 'checked' : '' ?>><span>自动递增</span></label>
        <label class="default-control"><span>默认值</span><select name="fields[<?= e((string) $index) ?>][default_kind]" data-default-kind><option value="none" <?= $defaultKind === 'none' ? 'selected' : '' ?>>无</option><option value="null" <?= $defaultKind === 'null' ? 'selected' : '' ?>>NULL</option><option value="value" <?= $defaultKind === 'value' ? 'selected' : '' ?>>指定值</option><option value="expression" <?= $defaultKind === 'expression' ? 'selected' : '' ?>>时间表达式</option></select><input name="fields[<?= e((string) $index) ?>][default]" value="<?= e($default) ?>" placeholder="默认值 / CURRENT_TIMESTAMP"></label>
    </div>
</div>
    <?php
}

function view_create_table(string $database)
{
    page_header('SCHEMA / 可视化建表', '新建数据表', '定义字段、主键和存储引擎。保存后将立即在 ' . $database . ' 中执行 CREATE TABLE。');
    database_tabs($database, 'create_table');
    ?>
<form method="post" action="index.php" id="create-table-form" class="reveal delay-1">
    <?= Csrf::field() ?><input type="hidden" name="action" value="create_table"><input type="hidden" name="db" value="<?= e($database) ?>">
    <section class="panel table-settings-panel">
        <div class="form-row"><label class="field grow"><span>数据表名称</span><input name="name" required maxlength="64" placeholder="例如：orders" autofocus></label><label class="field"><span>存储引擎</span><select name="engine"><option value="InnoDB">InnoDB（推荐）</option><option value="MyISAM">MyISAM</option><option value="MEMORY">MEMORY</option><option value="ARCHIVE">ARCHIVE</option><option value="CSV">CSV</option></select></label><label class="field grow"><span>表注释 <small>可选</small></span><input name="comment" maxlength="2048"></label></div>
    </section>
    <section class="panel builder-panel">
        <div class="panel-head"><div><p class="eyebrow">COLUMN BUILDER</p><h2>字段设计</h2><p>首行提供常用的 BIGINT 自增主键，可直接修改。</p></div><button class="button button-secondary button-small" type="button" data-add-field><?= icon('plus') ?>添加字段</button></div>
        <div class="field-builder" data-field-builder>
            <?php field_builder_row(0, ['name' => 'id', 'type' => 'BIGINT', 'length' => '', 'unsigned' => true, 'primary' => true, 'auto_increment' => true]); ?>
            <?php field_builder_row(1, ['name' => 'name', 'type' => 'VARCHAR', 'length' => '255']); ?>
        </div>
        <button class="add-field-dashed" type="button" data-add-field><?= icon('plus') ?>添加另一个字段</button>
    </section>
    <div class="form-submit-bar"><div><strong>准备创建 <span data-field-count>2</span> 个字段</strong><p>字符集使用 utf8mb4；复杂外键可在建表后通过 SQL 添加。</p></div><a class="button button-secondary" href="<?= e(url(['route' => 'database', 'db' => $database])) ?>">取消</a><button class="button button-primary" type="submit">执行建表<?= icon('arrow') ?></button></div>
</form>
<template id="field-row-template"><?php field_builder_row('__INDEX__'); ?></template>
    <?php
}

function view_column(string $database, string $table, array $columns, $column = null)
{
    $editing = $column !== null;
    $parsed = $editing ? parse_column_type($column['Type']) : ['type' => 'VARCHAR', 'length' => '255', 'unsigned' => false];
    $default = $column['Default'] ?? null;
    $defaultKind = 'none';
    $defaultValue = '';
    if ($editing && $default !== null) {
        if (preg_match('/^(CURRENT_TIMESTAMP|NOW\(\)|CURRENT_DATE)/i', (string) $default)) {
            $defaultKind = 'expression';
            $defaultValue = (string) $default;
        } else {
            $defaultKind = 'value';
            $defaultValue = (string) $default;
        }
    } elseif ($editing && $column['Null'] === 'YES') {
        $defaultKind = 'null';
    }
    $fieldName = $editing ? $column['Field'] : '';
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'structure', 'db' => $database, 'table' => $table])) . '">返回表结构</a>';
    page_header('TABLE / ' . ($editing ? '修改字段' : '添加字段'), $editing ? $fieldName : '新字段', ($editing ? 'ALTER TABLE · CHANGE COLUMN' : 'ALTER TABLE · ADD COLUMN') . ' / ' . $table, $actions);
    table_tabs($database, $table, 'structure');
    ?>
<form method="post" action="index.php" class="column-form-layout reveal delay-1">
    <?= Csrf::field() ?><input type="hidden" name="action" value="<?= $editing ? 'update_column' : 'add_column' ?>"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><?php if ($editing): ?><input type="hidden" name="original_column" value="<?= e($fieldName) ?>"><?php endif; ?>
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">DEFINITION</p><h2>字段定义</h2></div><span class="tag"><?= $editing ? 'EDIT' : 'NEW' ?></span></div>
        <div class="form-grid padded-content">
            <label class="field"><span>字段名称</span><input name="field[name]" value="<?= e($fieldName) ?>" required maxlength="64" autofocus></label>
            <label class="field"><span>数据类型</span><select name="field[type]" data-field-type><?= column_type_options($parsed['type']) ?></select></label>
            <label class="field"><span>长度 / 选项</span><input name="field[length]" value="<?= e($parsed['length']) ?>" placeholder="VARCHAR: 255；DECIMAL: 10,2"></label>
            <label class="field"><span>注释 <small>可选</small></span><input name="field[comment]" value="<?= e($column['Comment'] ?? '') ?>" maxlength="1024"></label>
            <label class="field"><span>默认值模式</span><select name="field[default_kind]" data-default-kind><option value="none" <?= $defaultKind === 'none' ? 'selected' : '' ?>>不设置默认值</option><option value="null" <?= $defaultKind === 'null' ? 'selected' : '' ?>>NULL</option><option value="value" <?= $defaultKind === 'value' ? 'selected' : '' ?>>指定常量</option><option value="expression" <?= $defaultKind === 'expression' ? 'selected' : '' ?>>日期时间表达式</option></select></label>
            <label class="field"><span>默认值 / 表达式</span><input name="field[default]" value="<?= e($defaultValue) ?>" placeholder="常量或 CURRENT_TIMESTAMP"></label>
            <label class="field"><span>字段位置</span><select name="position" data-position-select><option value="END">最后</option><option value="FIRST">最前</option><option value="AFTER">指定字段之后</option></select></label>
            <label class="field" data-after-field hidden><span>位于此字段之后</span><select name="after"><?php foreach ($columns as $item): ?><option value="<?= e($item['Field']) ?>"><?= e($item['Field']) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="form-check-row"><label class="check-label"><input type="checkbox" name="field[null]" value="1" <?= ($column['Null'] ?? 'NO') === 'YES' ? 'checked' : '' ?>><span>允许 NULL</span></label><label class="check-label"><input type="checkbox" name="field[unsigned]" value="1" <?= $parsed['unsigned'] ? 'checked' : '' ?>><span>UNSIGNED</span></label><label class="check-label"><input type="checkbox" name="field[auto_increment]" value="1" <?= $editing && str_contains(strtolower($column['Extra']), 'auto_increment') ? 'checked' : '' ?>><span>AUTO_INCREMENT</span></label></div>
    </section>
    <aside class="panel field-help"><p class="eyebrow">FIELD NOTES</p><h2>填写参考</h2><dl class="help-list"><div><dt>VARCHAR</dt><dd>长度建议 1–16383，常用短文本设 255。</dd></div><div><dt>DECIMAL</dt><dd>长度填写“总位数,小数位”，金额常用 10,2。</dd></div><div><dt>ENUM / SET</dt><dd>选项使用英文逗号分隔，如 active,disabled。</dd></div><div><dt>时间表达式</dt><dd>支持 CURRENT_TIMESTAMP、NOW()、CURRENT_DATE。</dd></div><div><dt>自动递增</dt><dd>仅限整数，字段必须同时具有索引；已有主键的表请谨慎使用。</dd></div></dl><div class="notice notice-info"><?= icon('info') ?><p>修改字段类型可能触发整表重建，大表请先在低峰期备份。</p></div></aside>
    <div class="form-submit-bar full-width"><div><strong>将直接修改 <?= e($table) ?> 的结构</strong><p>请确认字段类型与现有数据兼容。</p></div><a class="button button-secondary" href="<?= e(url(['route' => 'structure', 'db' => $database, 'table' => $table])) ?>">取消</a><button class="button button-primary" type="submit"><?= $editing ? '保存字段' : '添加字段' ?><?= icon('arrow') ?></button></div>
</form>
    <?php
}

function view_row(string $database, string $table, array $columns, $row = null, string $identifier = '')
{
    $editing = $identifier !== '';
    $actions = '<a class="button button-secondary" href="' . e(url(['route' => 'browse', 'db' => $database, 'table' => $table])) . '">返回数据浏览</a>';
    page_header('RECORD / ' . ($editing ? '编辑记录' : '插入记录'), $editing ? '编辑一条记录' : '写入一条新记录', $table . ' · ' . count($columns) . ' 个字段', $actions);
    table_tabs($database, $table, 'row');
    if ($editing && $row === null) {
        echo '<div class="notice notice-error">' . icon('alert') . '<div><strong>记录不存在</strong><p>记录可能已被其他连接修改或删除，请返回列表刷新。</p></div></div>';
        return;
    }
    ?>
<form method="post" action="index.php" class="record-form reveal delay-1">
    <?= Csrf::field() ?><input type="hidden" name="action" value="save_row"><input type="hidden" name="db" value="<?= e($database) ?>"><input type="hidden" name="table" value="<?= e($table) ?>"><input type="hidden" name="row_id" value="<?= e($identifier) ?>">
    <section class="panel">
        <div class="panel-head"><div><p class="eyebrow">FIELD VALUES</p><h2>记录内容</h2><p>每个字段可选择直接输入、设为 NULL 或使用数据库默认值。</p></div><span class="tag"><?= $editing ? 'UPDATE · LIMIT 1' : 'INSERT' ?></span></div>
        <div class="record-fields">
        <?php foreach ($columns as $index => $column):
            $name = $column['Field'];
            $token = base64url_encode($name);
            $type = strtolower($column['Type']);
            $isGenerated = str_contains(strtolower($column['Extra']), 'generated');
            $isAuto = str_contains(strtolower($column['Extra']), 'auto_increment');
            $value = $editing ? ($row[$name] ?? null) : null;
            $nullable = $column['Null'] === 'YES';
            $isBinaryValue = $editing && $value !== null && !preg_match('//u', (string) $value);
            $supportsHex = $isBinaryValue || (bool) preg_match('/binary|blob/', $type);
            $displayValue = $isBinaryValue ? bin2hex((string) $value) : ($value !== null ? (string) $value : '');
            $mode = $editing && $value === null ? 'null' : ($isBinaryValue ? 'hex' : (!$editing && ($isAuto || $isGenerated) ? 'default' : 'value'));
            $long = (bool) preg_match('/text|blob|json|enum|set/', $type);
            ?>
            <div class="record-field <?= $long ? 'record-field-wide' : '' ?>" data-record-field>
                <div class="record-field-label"><label for="field-<?= $index ?>"><?= e($name) ?></label><div><?php if ($column['Key'] === 'PRI'): ?><span class="key-badge key-pri"><?= icon('key') ?>PRI</span><?php endif; ?><span class="type-chip"><?= e($column['Type']) ?></span></div></div>
                <div class="record-input-group">
                    <?php if ($isGenerated): ?>
                        <input type="text" value="生成列由 MySQL 自动计算" disabled><input type="hidden" name="modes[<?= e($token) ?>]" value="default">
                    <?php else: ?>
                        <?php if ($long): ?><textarea id="field-<?= $index ?>" name="row[<?= e($token) ?>]" rows="<?= str_contains($type, 'json') ? '6' : '4' ?>" data-value-input <?= !in_array($mode, ['value', 'hex'], true) ? 'disabled' : '' ?>><?= e($displayValue) ?></textarea><?php else: ?><input id="field-<?= $index ?>" name="row[<?= e($token) ?>]" value="<?= e($displayValue) ?>" data-value-input <?= !in_array($mode, ['value', 'hex'], true) ? 'disabled' : '' ?>><?php endif; ?>
                        <select name="modes[<?= e($token) ?>]" data-value-mode aria-label="字段 <?= e($name) ?> 的赋值方式"><option value="value" <?= $mode === 'value' ? 'selected' : '' ?>>输入值</option><?php if ($supportsHex): ?><option value="hex" <?= $mode === 'hex' ? 'selected' : '' ?>>HEX 二进制</option><?php endif; ?><?php if ($nullable): ?><option value="null" <?= $mode === 'null' ? 'selected' : '' ?>>NULL</option><?php endif; ?><option value="default" <?= $mode === 'default' ? 'selected' : '' ?>>数据库默认值</option></select>
                    <?php endif; ?>
                </div>
                <div class="record-field-meta"><span><?= $nullable ? '允许 NULL' : 'NOT NULL' ?><?= $isAuto ? ' · AUTO_INCREMENT' : '' ?><?= $isBinaryValue ? ' · 原始二进制已转为 HEX，保存时将原样解码' : '' ?></span><?php if ($column['Default'] !== null): ?><span>默认：<code><?= e($column['Default']) ?></code></span><?php endif; ?></div>
            </div>
        <?php endforeach; ?>
        </div>
    </section>
    <div class="form-submit-bar"><div><strong><?= $editing ? '仅更新匹配的这一条记录' : '新记录将立即写入数据库' ?></strong><p>空字符串与 NULL 不同，请通过右侧赋值方式明确选择。</p></div><a class="button button-secondary" href="<?= e(url(['route' => 'browse', 'db' => $database, 'table' => $table])) ?>">取消</a><button class="button button-primary" type="submit"><?= $editing ? '保存更改' : '插入记录' ?><?= icon('arrow') ?></button></div>
</form>
    <?php
}
