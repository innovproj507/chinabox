<?php
namespace App\Models;

/**
 * Paquetes e historial. Los estados, orígenes y la generación de tracking deben coincidir
 * con Api\PaquetesApiController (la web depende de esos valores).
 */
class PaqueteModel extends BaseModel {
    protected string $table = 'tbl_paquetes';
    protected string $primaryKey = 'id_paquete';

    public const ESTADOS = [
        'recibido' => 'Recibido', 'en_bodega' => 'En bodega', 'en_transito' => 'En tránsito',
        'en_aduana' => 'En aduana', 'liberado' => 'Liberado', 'en_reparto' => 'En reparto',
        'entregado' => 'Entregado', 'cancelado' => 'Cancelado',
    ];
    public const ORIGENES = ['china' => 'China', 'usa' => 'USA'];
    public const TRANSPORTES = ['maritimo' => 'Marítimo', 'aereo' => 'Aéreo'];

    private const DESDE = "FROM tbl_paquetes p
        JOIN tbl_clientes c ON c.id_cliente = p.id_cliente
        LEFT JOIN tbl_sucursales s ON s.id_sucursal = p.id_sucursal";
    private const COLUMNAS = "p.*, c.codigo AS cliente_codigo,
        TRIM(CONCAT(COALESCE(c.nombre, ''), ' ', COALESCE(c.apellido, ''))) AS cliente_nombre,
        s.nombre AS sucursal_nombre";

    private function filtro(string $q, string $estado): array {
        $sql = ' WHERE 1=1';
        $params = [];
        if ($q !== '') {
            $sql .= " AND (p.codigo_tracking LIKE ? OR c.codigo LIKE ? OR CONCAT(COALESCE(c.nombre, ''), ' ', COALESCE(c.apellido, '')) LIKE ?)";
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $params = [$like, $like, $like];
        }
        if ($estado !== '') {
            $sql .= ' AND p.estado = ?';
            $params[] = $estado;
        }
        return [$sql, $params];
    }

    public function contar(string $q, string $estado): int {
        [$where, $params] = $this->filtro($q, $estado);
        $stmt = $this->db->prepare('SELECT COUNT(*) ' . self::DESDE . $where);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    public function listar(string $q, string $estado, int $limit, int $offset): array {
        [$where, $params] = $this->filtro($q, $estado);
        $limit = max(0, $limit);
        $offset = max(0, $offset);
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . $where
            . " ORDER BY p.created_at DESC, p.id_paquete DESC LIMIT {$limit} OFFSET {$offset}");
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detalle($id) {
        $stmt = $this->db->prepare('SELECT ' . self::COLUMNAS . ' ' . self::DESDE . ' WHERE p.id_paquete = ?');
        $stmt->execute([(int) $id]);
        return $stmt->fetch();
    }

    public function historial(int $idPaquete): array {
        $stmt = $this->db->prepare('SELECT * FROM tbl_paquete_historial WHERE id_paquete = ? ORDER BY created_at DESC, id DESC');
        $stmt->execute([$idPaquete]);
        return $stmt->fetchAll();
    }

    public function trackingExiste(string $tracking, int $excluirId = 0): bool {
        $stmt = $this->db->prepare('SELECT 1 FROM tbl_paquetes WHERE codigo_tracking = ? AND id_paquete <> ?');
        $stmt->execute([$tracking, $excluirId]);
        return (bool) $stmt->fetchColumn();
    }

    public function generarTracking(string $origen): string {
        $prefijo = $origen === 'usa' ? 'CBU' : 'CBC';
        for ($i = 0; $i < 10; $i++) {
            $codigo = $prefijo . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->trackingExiste($codigo)) {
                return $codigo;
            }
        }
        throw new \RuntimeException('No se pudo generar el código de tracking');
    }

    /** Inserta el paquete y su primer registro de historial. */
    public function crearConHistorial(array $datos, ?string $operador): int {
        return $this->enTransaccion(function () use ($datos, $operador) {
            $id = (int) $this->create($datos);
            $this->registrarHistorial($id, $datos['estado'], null, 'Paquete registrado', $operador);
            return $id;
        });
    }

    public function cambiarEstado(array $paquete, string $estado, ?string $ubicacion, ?string $notas, ?string $operador): void {
        $this->enTransaccion(function () use ($paquete, $estado, $ubicacion, $notas, $operador) {
            $this->update($paquete['id_paquete'], ['estado' => $estado]);
            if ($estado === 'entregado') {
                // Reloj de MySQL, el mismo de created_at y del historial (PHP corre en UTC).
                $this->db->prepare('UPDATE tbl_paquetes SET fecha_llegada = NOW() WHERE id_paquete = ? AND fecha_llegada IS NULL')
                    ->execute([$paquete['id_paquete']]);
            }
            $this->registrarHistorial((int) $paquete['id_paquete'], $estado, $ubicacion, $notas, $operador);
        });
    }

    private function registrarHistorial(int $id, string $estado, ?string $ubicacion, ?string $notas, ?string $operador): void {
        $this->db->prepare('INSERT INTO tbl_paquete_historial (id_paquete, estado, ubicacion, notas, operador) VALUES (?, ?, ?, ?, ?)')
            ->execute([$id, $estado, $ubicacion ?: null, $notas ?: null, $operador ?: null]);
    }

    private function enTransaccion(callable $accion) {
        $this->db->beginTransaction();
        try {
            $resultado = $accion();
            $this->db->commit();
            return $resultado;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
