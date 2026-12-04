<?php
namespace App\Core;

class Session {
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            // Duración de la sesión (segundos). Configurable con SESSION_LIFETIME en .env (default 12 h).
            $lifetime = (int) ($_ENV['SESSION_LIFETIME'] ?? $_SERVER['SESSION_LIFETIME'] ?? getenv('SESSION_LIFETIME') ?: 43200);

            ini_set('session.cookie_httponly', 1);
            ini_set('session.use_only_cookies', 1);
            ini_set('session.use_strict_mode', 1); // rechaza IDs de sesión no emitidos por el servidor (fijación de sesión)
            ini_set('session.gc_maxlifetime', (string) $lifetime);

            // Carpeta propia: evita que el recolector de basura de otras apps (default 24 min) borre las sesiones.
            $savePath = dirname(__DIR__, 2) . '/storage/sessions';
            if (!is_dir($savePath)) {
                @mkdir($savePath, 0775, true);
            }
            if (is_dir($savePath) && is_writable($savePath)) {
                session_save_path($savePath);
            }

            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);

            session_start();

            // Sesión deslizante: cada request renueva la cookie por otro período completo.
            if (!headers_sent() && session_id() !== '') {
                setcookie(session_name(), session_id(), [
                    'expires' => time() + $lifetime,
                    'path' => '/',
                    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                    'httponly' => true,
                    'samesite' => 'Lax'
                ]);
            }
        }
    }

    public static function set(string $key, $value) {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, $default = null) {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key) {
        if (self::has($key)) {
            unset($_SESSION[$key]);
        }
    }

    public static function destroy() {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
            $_SESSION = [];
        }
    }
}
