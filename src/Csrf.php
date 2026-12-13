<?php

declare(strict_types=1);

final class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify()
    {
        $token = $_POST['csrf_token'] ?? '';
        if (!is_string($token) || !hash_equals(self::token(), $token)) {
            throw new RuntimeException('请求令牌无效或页面已过期，请刷新后重试。');
        }
    }
}
