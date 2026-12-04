<?php
namespace App\Controllers\Api;

use App\Core\Database;
use PDO;

/**
 * Base de la API JSON consumida por la web (web_chinabox).
 * - Autenticación por cabecera X-Api-Key (comparada con CHINABOX_API_KEY del .env).
 * - Respuestas JSON "planas" (sin envoltorio): el cliente de la web lee `data` directamente.
 * - Errores: {"error": "mensaje"} con el código HTTP correspondiente.
 */
abstract class ApiBase
{
    protected PDO $db;
    private ?array $bodyCache = null;

    public function __construct()
    {
        // Los errores no controlados nunca deben filtrar detalles internos.
        set_exception_handler(function (\Throwable $e) {
            error_log('[API] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
            $this->send(['error' => 'Error interno del servidor'], 500);
        });

        // Lista blanca opcional de IPs que pueden llamar a la API (p. ej. la IP del servidor de la web).
        $permitidas = array_filter(array_map('trim', explode(',', self::env('API_ALLOWED_IPS'))));
        if ($permitidas && !in_array($_SERVER['REMOTE_ADDR'] ?? '', $permitidas, true)) {
            $this->send(['error' => 'Origen no permitido'], 403);
        }

        $expected = self::env('CHINABOX_API_KEY');
        $given = $_SERVER['HTTP_X_API_KEY'] ?? '';
        if ($expected === '' || !hash_equals($expected, $given)) {
            $this->send(['error' => 'API key inválida'], 401);
        }

        $this->db = Database::getInstance()->getConnection();
    }

    protected static function env(string $key): string
    {
        $v = $_ENV[$key] ?? $_SERVER[$key] ?? getenv($key);
        return $v === false || $v === null ? '' : (string) $v;
    }

    protected function send($data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }

    protected function error(int $status, string $message): never
    {
        $this->send(['error' => $message], $status);
    }

    /** Cuerpo de la petición: JSON o formulario. */
    protected function body(): array
    {
        if ($this->bodyCache === null) {
            $raw = file_get_contents('php://input');
            $decoded = $raw !== '' && $raw !== false ? json_decode($raw, true) : null;
            $this->bodyCache = is_array($decoded) ? $decoded : $_POST;
        }
        return $this->bodyCache;
    }

    /** Parámetro de ruta (llega codificado en la URL, p. ej. correos con %40). */
    protected function param(string $value): string
    {
        return rawurldecode($value);
    }

    /** Devuelve solo las claves permitidas que vengan en el cuerpo. */
    protected function only(array $allowed): array
    {
        $body = $this->body();
        $out = [];
        foreach ($allowed as $key) {
            if (array_key_exists($key, $body)) {
                $out[$key] = $body[$key] === '' ? null : $body[$key];
            }
        }
        return $out;
    }

    protected function required(array $data, array $fields): void
    {
        $missing = array_filter($fields, fn($f) => !isset($data[$f]) || trim((string) $data[$f]) === '');
        if ($missing) {
            $this->error(422, 'Campos requeridos: ' . implode(', ', $missing));
        }
    }

    protected function oneOf(string $field, $value, array $allowed): void
    {
        if (!in_array($value, $allowed, true)) {
            $this->error(422, "Valor inválido para {$field}. Permitidos: " . implode(', ', $allowed));
        }
    }

    /** UPDATE parcial con nombres de columna ya validados por el llamador. */
    protected function updateRow(string $table, string $pk, $id, array $data): void
    {
        if (!$data) {
            return;
        }
        $sets = implode(', ', array_map(fn($c) => "`{$c}` = :{$c}", array_keys($data)));
        $stmt = $this->db->prepare("UPDATE `{$table}` SET {$sets} WHERE `{$pk}` = :__id");
        foreach ($data as $col => $val) {
            $stmt->bindValue(':' . $col, $val);
        }
        $stmt->bindValue(':__id', $id);
        $stmt->execute();
    }

    protected function insertRow(string $table, array $data): int
    {
        $cols = implode(', ', array_map(fn($c) => "`{$c}`", array_keys($data)));
        $params = implode(', ', array_map(fn($c) => ':' . $c, array_keys($data)));
        $stmt = $this->db->prepare("INSERT INTO `{$table}` ({$cols}) VALUES ({$params})");
        foreach ($data as $col => $val) {
            $stmt->bindValue(':' . $col, $val);
        }
        $stmt->execute();
        return (int) $this->db->lastInsertId();
    }

    protected function fetchOne(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    protected function fetchAllRows(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── Límite de intentos de login ─────────────────────────
    private const MAX_POR_USUARIO = 5;    // fallos por usuario en la ventana
    private const MAX_POR_IP      = 20;   // fallos por IP en la ventana
    private const VENTANA_MIN     = 15;

    /** IP del visitante final: la web la reenvía en el cuerpo (solo se confía por venir con API key válida). */
    protected function ipVisitante(): string
    {
        $ip = $this->body()['ip'] ?? '';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    private function claveIntento(string $usuario): string
    {
        return hash('sha256', mb_strtolower(trim($usuario)));
    }

    /** Responde 429 si el usuario o la IP superaron el límite de fallos recientes. */
    protected function bloquearSiExcedido(string $tipo, string $usuario): void
    {
        // Todo con el reloj de MySQL (created_at usa CURRENT_TIMESTAMP): PHP y MySQL pueden tener zonas distintas.
        $ventana = self::VENTANA_MIN;
        $porUsuario = (int) $this->fetchOne(
            "SELECT COUNT(*) n FROM tbl_api_intentos
              WHERE tipo = ? AND clave = ? AND created_at >= (NOW() - INTERVAL {$ventana} MINUTE)",
            [$tipo, $this->claveIntento($usuario)]
        )['n'];
        $porIp = (int) $this->fetchOne(
            "SELECT COUNT(*) n FROM tbl_api_intentos
              WHERE ip = ? AND created_at >= (NOW() - INTERVAL {$ventana} MINUTE)",
            [$this->ipVisitante()]
        )['n'];

        if ($porUsuario >= self::MAX_POR_USUARIO || $porIp >= self::MAX_POR_IP) {
            header('Retry-After: ' . self::VENTANA_MIN * 60);
            $this->error(429, 'Demasiados intentos fallidos. Intente más tarde.');
        }
    }

    protected function registrarFallo(string $tipo, string $usuario): void
    {
        $this->insertRow('tbl_api_intentos', [
            'tipo' => $tipo, 'clave' => $this->claveIntento($usuario), 'ip' => $this->ipVisitante(),
        ]);
        // Limpieza oportunista de registros viejos.
        if (random_int(1, 50) === 1) {
            $this->db->exec("DELETE FROM tbl_api_intentos WHERE created_at < (NOW() - INTERVAL 1 DAY)");
        }
    }

    protected function limpiarFallos(string $tipo, string $usuario): void
    {
        $this->db->prepare("DELETE FROM tbl_api_intentos WHERE tipo = ? AND clave = ?")
            ->execute([$tipo, $this->claveIntento($usuario)]);
    }
}
