<?php

declare(strict_types=1);

/**
 * 轻量 SQL 分割器：识别字符串、反引号、注释及 DELIMITER 指令。
 * 不试图验证 SQL 语法，最终权限和语法由 MySQL 服务端处理。
 */
final class SqlParser
{
    public static function split(string $sql): array
    {
        $statements = [];
        $buffer = '';
        $delimiter = ';';
        $length = strlen($sql);
        $quote = null;
        $lineComment = false;
        $blockComment = false;
        $atLineStart = true;

        for ($i = 0; $i < $length; $i++) {
            $char = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($atLineStart && $quote === null && !$lineComment && !$blockComment) {
                $rest = substr($sql, $i);
                if (preg_match('/^\s*DELIMITER\s+(\S+)[^\r\n]*(?:\r\n|\n|\r)/i', $rest, $match, 0, 0)) {
                    $delimiter = $match[1];
                    $i += strlen($match[0]) - 1;
                    $atLineStart = true;
                    continue;
                }
            }

            if ($lineComment) {
                $buffer .= $char;
                if ($char === "\n" || $char === "\r") {
                    $lineComment = false;
                    $atLineStart = true;
                }
                continue;
            }

            if ($blockComment) {
                $buffer .= $char;
                if ($char === '*' && $next === '/') {
                    $buffer .= '/';
                    $i++;
                    $blockComment = false;
                }
                continue;
            }

            if ($quote !== null) {
                $buffer .= $char;
                if ($char === '\\' && $quote !== '`' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                    continue;
                }
                if ($char === $quote) {
                    if ($next === $quote) {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $quote = null;
                    }
                }
                $atLineStart = false;
                continue;
            }

            if ($char === '#' || ($char === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
                $buffer .= $char;
                if ($char === '-') {
                    $buffer .= $next;
                    $i++;
                }
                $lineComment = true;
                continue;
            }
            if ($char === '/' && $next === '*') {
                $buffer .= '/*';
                $i++;
                $blockComment = true;
                continue;
            }
            if ($char === "'" || $char === '"' || $char === '`') {
                $quote = $char;
                $buffer .= $char;
                $atLineStart = false;
                continue;
            }

            if ($delimiter !== '' && substr($sql, $i, strlen($delimiter)) === $delimiter) {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $statements[] = $statement;
                }
                $buffer = '';
                $i += strlen($delimiter) - 1;
                $atLineStart = false;
                continue;
            }

            $buffer .= $char;
            $atLineStart = $char === "\n" || $char === "\r";
        }

        $statement = trim($buffer);
        if ($statement !== '') {
            $statements[] = $statement;
        }
        return $statements;
    }

    public static function isDangerous(string $statement): bool
    {
        $clean = preg_replace('/^\s*(?:\/\*.*?\*\/\s*|--[^\r\n]*(?:\r\n|\n|\r)|#[^\r\n]*(?:\r\n|\n|\r))*/s', '', $statement);
        return (bool) preg_match('/^\s*(DROP|TRUNCATE|ALTER|RENAME|GRANT|REVOKE|CREATE\s+USER|DELETE\s+FROM|UPDATE)\b/i', $clean ?? $statement);
    }

    public static function hasDangerous(array $statements): bool
    {
        foreach ($statements as $statement) {
            if (self::isDangerous($statement)) {
                return true;
            }
        }
        return false;
    }

    public static function isReadOnly(array $statements): bool
    {
        foreach ($statements as $statement) {
            $clean = preg_replace('/^\s*(?:\/\*.*?\*\/\s*|--[^\r\n]*(?:\r\n|\n|\r)|#[^\r\n]*(?:\r\n|\n|\r))*/s', '', $statement);
            if (!preg_match('/^\s*(SELECT|SHOW|DESC|DESCRIBE|EXPLAIN)\b/i', $clean ?? $statement)) {
                return false;
            }
        }
        return true;
    }
}
