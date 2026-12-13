<?php
namespace App\Models;

class CasilleroSolicitudModel extends BaseModel {
    protected string $table = 'tbl_casillero_solicitudes';
    protected string $primaryKey = 'id';

    /**
     * Código de cliente según la costumbre del negocio: CBX + 4 últimos dígitos de la cédula
     * (o del celular si no hay). Si ya está usado, propone el siguiente libre.
     */
    public function codigoSugerido(string $cedula, string $celular): array {
        $digitos = preg_replace('/\D/', '', $cedula) ?: preg_replace('/\D/', '', $celular);
        $base = str_pad(substr((string) $digitos, -4), 4, '0', STR_PAD_LEFT);
        $existe = $this->db->prepare('SELECT 1 FROM tbl_clientes WHERE codigo = ?');
        for ($i = 0; $i < 10000; $i++) {
            $codigo = 'CBX' . str_pad((string) (((int) $base + $i) % 10000), 4, '0', STR_PAD_LEFT);
            $existe->execute([$codigo]);
            if (!$existe->fetchColumn()) {
                return ['codigo' => $codigo, 'preferido' => 'CBX' . $base];
            }
        }
        return ['codigo' => '', 'preferido' => 'CBX' . $base];
    }

    /** Clientes que parecen ser la misma persona (mismo correo o misma cédula). */
    public function clientesParecidos(array $solicitud): array {
        $stmt = $this->db->prepare("SELECT id_cliente, codigo, nombre, apellido, email, ruc FROM tbl_clientes
            WHERE (email <> '' AND email = ?) OR (ruc <> '' AND ruc = ?) ORDER BY codigo LIMIT 5");
        $stmt->execute([trim($solicitud['correo']), trim($solicitud['cedula'])]);
        return $stmt->fetchAll();
    }

    /** Cambia el estado solo si sigue pendiente, para que no se resuelva dos veces. */
    public function resolver(int $id, string $estado): bool {
        $stmt = $this->db->prepare("UPDATE {$this->table} SET estado = ? WHERE id = ? AND estado = 'pendiente'");
        $stmt->execute([$estado, $id]);
        return $stmt->rowCount() === 1;
    }

    /** Aprueba la solicitud y crea el cliente, todo o nada. Devuelve el id del cliente, o null si ya estaba resuelta. */
    public function aprobar(int $id, array $cliente): ?int {
        $this->db->beginTransaction();
        try {
            if (!$this->resolver($id, 'aprobada')) {
                $this->db->rollBack();
                return null;
            }
            $idCliente = (int) (new ClienteModel())->create($cliente);
            $this->db->commit();
            return $idCliente;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
