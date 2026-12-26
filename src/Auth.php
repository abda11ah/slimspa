<?php

declare(strict_types=1);

namespace Fulguleaf;

class Auth
{
    public function __construct(private readonly Database $db, private readonly Config $config)
    {
    }

    public function sessionStart(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
        session_name('blogcms_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'secure' => $https,
            'samesite' => 'Lax',
        ]);
        $handler = new DbSessionHandler($this->db, $this->config->sessionAbsoluteSeconds());
        session_set_save_handler($handler, true);
        @session_start();
    }

    public function check(): bool
    {
        if (empty($_SESSION['admin_id'])) {
            return false;
        }
        $now = time();
        $idle = (int) ($_SESSION['last_activity'] ?? 0);
        $loginAt = (int) ($_SESSION['login_at'] ?? 0);
        if ($now - $idle > $this->config->sessionIdleSeconds()
            || $now - $loginAt > $this->config->sessionAbsoluteSeconds()) {
            $this->logout();
            $_SESSION['expired'] = true;
            return false;
        }
        $_SESSION['last_activity'] = $now;
        return true;
    }

    public function userId(): ?int
    {
        return isset($_SESSION['admin_id']) ? (int) $_SESSION['admin_id'] : null;
    }

    /** @return array<string, mixed>|null */
    public function user(): ?array
    {
        $id = $this->userId();
        if ($id === null) {
            return null;
        }
        return $this->db->fetchOne('SELECT id, username FROM users WHERE id = ?', [$id]);
    }

    /** @return 'ok'|'invalid'|'locked' */
    public function attempt(string $username, string $password, string $ip): string
    {
        $now = time();
        $windowStart = $now - $this->config->loginWindowSeconds();
        $retentionCutoff = $now - max($this->config->loginWindowSeconds(), $this->config->loginLockSeconds());
        // Bounded retention: prune login attempt rows older than the lockout window.
        $this->db->execute('DELETE FROM login_attempts WHERE attempted_at < ?', [$retentionCutoff]);
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS c, MAX(attempted_at) AS latest FROM login_attempts '
            . 'WHERE (username = ? OR ip = ?) AND attempted_at >= ?',
            [$username, $ip, $windowStart]
        );
        $count = (int) ($row['c'] ?? 0);
        $latest = (int) ($row['latest'] ?? 0);
        if ($count >= $this->config->loginMaxAttempts() && ($now - $latest) < $this->config->loginLockSeconds()) {
            return 'locked';
        }
        $user = $this->db->fetchOne('SELECT * FROM users WHERE username = ?', [$username]);
        if ($user === null || !password_verify($password, (string) $user['password_hash'])) {
            $this->db->execute(
                'INSERT INTO login_attempts (username, ip, attempted_at) VALUES (?, ?, ?)',
                [$username, $ip, $now]
            );
            return 'invalid';
        }
        $this->db->execute('DELETE FROM login_attempts WHERE username = ? OR ip = ?', [$username, $ip]);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['admin_id'] = (int) $user['id'];
        $_SESSION['login_at'] = $now;
        $_SESSION['last_activity'] = $now;
        unset($_SESSION['expired']);
        return 'ok';
    }

    public function logout(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get('session.use_cookies')) {
                $p = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $p['path'] ?: '/',
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]);
            }
            session_destroy();
        }
    }

    public function changePassword(int $userId, string $current, string $new, string $confirm): void
    {
        $user = $this->db->fetchOne('SELECT * FROM users WHERE id = ?', [$userId]);
        if ($user === null || !password_verify($current, (string) $user['password_hash'])) {
            throw new ValidationException('Current password is incorrect.');
        }
        if (strlen($new) < 6) {
            throw new ValidationException('New password must be at least 6 characters.');
        }
        if (!hash_equals($new, $confirm)) {
            throw new ValidationException('New password and confirmation do not match.');
        }
        $hash = password_hash($new, PASSWORD_DEFAULT);
        $this->db->execute('UPDATE users SET password_hash = ? WHERE id = ?', [$hash, $userId]);
    }
}
