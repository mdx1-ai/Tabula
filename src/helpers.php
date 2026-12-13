<?php

declare(strict_types=1);

// ---- PHP 7.0 compatibility shims (no-op on PHP 8+) ----

if (!function_exists('str_contains')) {
    function str_contains($haystack, $needle)
    {
        return $needle !== '' && strpos((string) $haystack, (string) $needle) !== false;
    }
}

if (!function_exists('str_starts_with')) {
    function str_starts_with($haystack, $needle)
    {
        return $needle !== '' && strncmp((string) $haystack, (string) $needle, strlen((string) $needle)) === 0;
    }
}

if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        return $needle !== '' && substr((string) $haystack, -strlen((string) $needle)) === (string) $needle;
    }
}

function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(array $params = []): string
{
    return 'index.php' . ($params ? '?' . http_build_query($params) : '');
}

function redirect($target)
{
    $location = is_array($target) ? url($target) : $target;
    header('Location: ' . $location, true, 303);
    exit;
}

function flash(string $message, string $type = 'success')
{
    $_SESSION['flashes'][] = ['message' => $message, 'type' => $type];
}

function pull_flashes(): array
{
    $items = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    return $items;
}

function post_string(string $key, string $default = ''): string
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function query_string(string $key, string $default = ''): string
{
    $value = $_GET[$key] ?? $default;
    return is_string($value) ? trim($value) : $default;
}

function bool_post(string $key): bool
{
    return isset($_POST[$key]) && in_array($_POST[$key], ['1', 'on', 'true'], true);
}

function require_write(array $config)
{
    if ($config['read_only']) {
        throw new RuntimeException('当前面板处于只读模式，写操作已在 config.php 中禁用。');
    }
}

function require_confirmation(string $expected = 'yes')
{
    if (post_string('confirmation') !== $expected) {
        throw new RuntimeException('危险操作未确认，请勾选确认项后重新提交。');
    }
}

function client_value($value, int $length = 140): string
{
    if ($value === null) {
        return 'NULL';
    }
    $text = (string) $value;
    if (!preg_match('//u', $text)) {
        return '0x' . strtoupper(bin2hex($text));
    }
    $textLength = function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    if ($textLength > $length) {
        $slice = function_exists('mb_substr') ? mb_substr($text, 0, $length) : substr($text, 0, $length);
        return $slice . '…';
    }
    return $text;
}

function format_bytes($bytes): string
{
    if ($bytes === null || $bytes <= 0) {
        return '0 B';
    }
    $units = ['B', 'KB', 'MB', 'GB', 'TB'];
    $power = min((int) floor(log((float) $bytes, 1024)), count($units) - 1);
    return round($bytes / (1024 ** $power), $power > 1 ? 2 : 0) . ' ' . $units[$power];
}

function format_number($number): string
{
    return number_format((float) ($number ?? 0));
}

function base64url_encode(string $value): string
{
    return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
}

function base64url_decode(string $value)
{
    $padding = strlen($value) % 4;
    if ($padding) {
        $value .= str_repeat('=', 4 - $padding);
    }
    return base64_decode(strtr($value, '-_', '+/'), true);
}

function row_identifier(array $row, array $columns): string
{
    $primary = array_values(array_filter($columns, static function ($column) {
        return $column['Key'] === 'PRI';
    }));
    $selected = $primary ?: $columns;
    $identity = [];
    foreach ($selected as $column) {
        $name = $column['Field'];
        $value = $row[$name] ?? null;
        $identity[$name] = $value === null
            ? ['null' => true]
            : ['value' => base64_encode((string) $value)];
    }
    $encoded = json_encode($identity);
    if ($encoded === false) {
        throw new InvalidArgumentException('无法编码记录标识：' . json_last_error_msg());
    }
    return base64url_encode($encoded);
}

function decode_row_identifier(string $identifier): array
{
    $json = base64url_decode($identifier);
    if ($json === false) {
        throw new InvalidArgumentException('记录标识无效，请刷新数据后重试。');
    }
    $encoded = json_decode($json, true);
    if (!is_array($encoded) || !$encoded) {
        throw new InvalidArgumentException('记录标识为空或格式无效。');
    }
    $identity = [];
    foreach ($encoded as $column => $item) {
        if (!is_string($column) || !is_array($item)) {
            throw new InvalidArgumentException('记录标识格式无效。');
        }
        if (($item['null'] ?? false) === true) {
            $identity[$column] = null;
            continue;
        }
        if (!isset($item['value']) || !is_string($item['value'])) {
            throw new InvalidArgumentException('记录标识缺少字段值。');
        }
        $value = base64_decode($item['value'], true);
        if ($value === false) {
            throw new InvalidArgumentException('记录标识中的字段值无法解码。');
        }
        $identity[$column] = $value;
    }
    return $identity;
}

/**
 * CSV 读写的跨版本封装：PHP 7.4 起支持 $escape 参数，7.0–7.3 仅有 4 个参数。
 * 统一以“无转义字符”语义读写，保证 7.0 到 8.x 行为一致。
 */
function tabula_fgetcsv($handle, string $delimiter = ',')
{
    if (PHP_VERSION_ID >= 70400) {
        return fgetcsv($handle, 0, $delimiter, '"', '');
    }
    return fgetcsv($handle, 0, $delimiter, '"');
}

function tabula_fputcsv($handle, array $fields, string $delimiter = ',')
{
    if (PHP_VERSION_ID >= 70400) {
        return fputcsv($handle, $fields, $delimiter, '"', '');
    }
    return fputcsv($handle, $fields, $delimiter, '"');
}

function tabula_str_getcsv(string $string, string $delimiter = ',')
{
    if (PHP_VERSION_ID >= 70400) {
        return str_getcsv($string, $delimiter, '"', '');
    }
    return str_getcsv($string, $delimiter, '"');
}

function active_class(bool $active, string $class = 'active'): string
{
    return $active ? ' ' . $class : '';
}

function old(string $key, string $default = ''): string
{
    return e($_POST[$key] ?? $default);
}
