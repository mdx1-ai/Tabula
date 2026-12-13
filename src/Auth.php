<?php

declare(strict_types=1);

final class Auth
{
    public static function check(array $config): bool
    {
        if (empty($_SESSION['credentials']) || !is_array($_SESSION['credentials'])) {
            return false;
        }

        $lastActive = (int) ($_SESSION['last_active'] ?? 0);
        if ($lastActive > 0 && time() - $lastActive > $config['session_lifetime']) {
            self::logout();
            flash('登录会话已超时，请重新连接。', 'warning');
            return false;
        }

        $_SESSION['last_active'] = time();
        return true;
    }

    public static function login(array $config, string $host, int $port, string $username, string $password)
    {
        $attempts = (int) ($_SESSION['login_attempts'] ?? 0);
        $lastAttempt = (int) ($_SESSION['last_login_attempt'] ?? 0);
        if ($attempts >= 5 && time() - $lastAttempt < 60) {
            throw new RuntimeException('连接尝试过于频繁，请 60 秒后重试。');
        }

        if (!self::hostAllowed($config, $host)) {
            throw new RuntimeException('该数据库主机不在允许列表中，请修改 config.php 的 allowed_hosts。');
        }
        if ($port < 1 || $port > 65535 || $username === '') {
            throw new RuntimeException('请填写有效的主机、端口和用户名。');
        }

        $_SESSION['login_attempts'] = $attempts + 1;
        $_SESSION['last_login_attempt'] = time();

        $pdo = Database::connect($host, $port, $username, $password, $config['default_charset']);
        $pdo->query('SELECT 1');

        session_regenerate_id(true);
        $_SESSION['credentials'] = [
            'host' => $host,
            'port' => $port,
            'username' => $username,
            'password' => $password,
            'charset' => $config['default_charset'],
        ];
        $_SESSION['last_active'] = time();
        $_SESSION['login_attempts'] = 0;
        $_SESSION['last_login_attempt'] = 0;
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }

    public static function logout()
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function credentials(): array
    {
        return $_SESSION['credentials'];
    }

    private static function hostAllowed(array $config, string $host): bool
    {
        $allowed = $config['allowed_hosts'];
        if ($allowed === []) {
            return true;
        }
        foreach ($allowed as $item) {
            if (strcasecmp($item, $host) === 0) {
                return true;
            }
        }
        return false;
    }
}
