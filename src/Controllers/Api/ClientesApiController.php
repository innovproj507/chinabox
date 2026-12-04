<?php
namespace App\Controllers\Api;

class ClientesApiController extends ApiBase
{
    private const CAMPOS = ['nombre', 'apellido', 'ruc', 'email', 'telefono', 'direccion', 'ciudad', 'pais'];

    /** GET /api/clientes */
    public function lista()
    {
        $rows = $this->fetchAllRows("SELECT * FROM tbl_clientes ORDER BY codigo ASC");
        $this->send(array_map([$this, 'proyectar'], $rows));
    }

    /** GET /api/clientes/{ref}  — ref = id numérico, código (CBX0001) o correo */
    public function ver($ref)
    {
        $this->send($this->proyectar($this->buscar($this->param($ref))));
    }

    /** POST /api/clientes */
    public function crear()
    {
        $data = $this->only(self::CAMPOS);
        $this->required($data, ['nombre']);
        $this->validarEmail($data['email'] ?? null);

        if (!empty($data['email']) && $this->fetchOne("SELECT 1 FROM tbl_clientes WHERE email = ?", [$data['email']])) {
            $this->error(409, 'El correo ya está registrado');
        }

        $b = $this->body();
        $data['pais'] = $data['pais'] ?? 'Panamá';
        $data['grupo'] = 'CLIENTE';
        $data['estado'] = 'activo';
        $data['fecha_registro'] = date('Y-m-d H:i:s');
        if (!empty($b['password'])) {
            $this->validarPassword($b['password']);
            $data['password_hash'] = password_hash($b['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }

        // Código CBW#### consecutivo (los CBX#### los asigna el personal a mano); el índice UNIQUE protege de carreras (reintenta).
        for ($i = 0; $i < 5; $i++) {
            $data['codigo'] = $this->siguienteCodigo();
            try {
                $id = $this->insertRow('tbl_clientes', $data);
                $this->send(['id' => $id, 'codigo' => $data['codigo']], 201);
            } catch (\PDOException $e) {
                if ($e->getCode() !== '23000') {
                    throw $e;
                }
            }
        }
        $this->error(500, 'No se pudo generar el código de cliente');
    }

    /** POST /api/clientes/{ref}/actualizar */
    public function actualizar($ref)
    {
        $cliente = $this->buscar($this->param($ref));
        $data = $this->only(self::CAMPOS);

        if (isset($data['nombre']) && trim($data['nombre']) === '') {
            $this->error(422, 'El nombre no puede estar vacío');
        }
        if (array_key_exists('email', $data)) {
            $this->validarEmail($data['email']);
            if ($data['email'] && $this->fetchOne(
                "SELECT 1 FROM tbl_clientes WHERE email = ? AND id_cliente <> ?",
                [$data['email'], $cliente['id_cliente']]
            )) {
                $this->error(409, 'El correo ya está registrado');
            }
        }

        $b = $this->body();
        if (!empty($b['password'])) {
            $this->validarPassword($b['password']);
            $data['password_hash'] = password_hash($b['password'], PASSWORD_BCRYPT, ['cost' => 12]);
        }
        if (isset($b['estado'])) {
            $this->oneOf('estado', $b['estado'], ['activo', 'inactivo']);
            $data['estado'] = $b['estado'];
        }

        $this->updateRow('tbl_clientes', 'id_cliente', $cliente['id_cliente'], $data);
        $this->send($this->proyectar($this->buscar((string) $cliente['id_cliente'])));
    }

    /** POST /api/clientes/{ref}/eliminar — baja lógica: tiene facturas asociadas. */
    public function eliminar($ref)
    {
        $cliente = $this->buscar($this->param($ref));
        $this->updateRow('tbl_clientes', 'id_cliente', $cliente['id_cliente'], ['estado' => 'inactivo']);
        $this->send(['id' => (int) $cliente['id_cliente'], 'estado' => 'inactivo']);
    }

    /** POST /api/clientes/login  {email, password} */
    public function login()
    {
        $b = $this->body();
        $this->required($b, ['email', 'password']);
        $this->bloquearSiExcedido('cliente', (string) $b['email']);

        $cliente = $this->fetchOne(
            "SELECT * FROM tbl_clientes WHERE email = ? AND estado = 'activo' AND password_hash IS NOT NULL LIMIT 1",
            [trim((string) $b['email'])]
        );

        // Hash ficticio para igualar el tiempo de respuesta cuando el correo no existe.
        $hash = $cliente['password_hash'] ?? '$2y$12$KqzIUwAh8P0Mfod0MILL1.RFX.1PDEyH.jNy33lNMggn5ucyEGcbq';
        if (!password_verify((string) $b['password'], $hash) || !$cliente) {
            $this->registrarFallo('cliente', (string) $b['email']);
            $this->error(401, 'Credenciales incorrectas');
        }

        $this->limpiarFallos('cliente', (string) $b['email']);
        $this->send($this->proyectar($cliente));
    }

    /** GET /api/clientes/{ref}/paquetes */
    public function paquetes($ref)
    {
        $cliente = $this->buscar($this->param($ref));
        $rows = $this->fetchAllRows(
            "SELECT codigo_tracking, estado, pais_origen, tipo_transporte, fecha_estimada_llegada
               FROM tbl_paquetes WHERE id_cliente = ? ORDER BY created_at DESC",
            [$cliente['id_cliente']]
        );
        $this->send($rows);
    }

    // ── helpers ─────────────────────────────────────────────

    private function buscar(string $ref): array
    {
        if (str_contains($ref, '@')) {
            $col = 'email';
        } elseif (ctype_digit($ref)) {
            $col = 'id_cliente';
        } else {
            $col = 'codigo';
        }
        $row = $this->fetchOne("SELECT * FROM tbl_clientes WHERE {$col} = ? LIMIT 1", [$ref]);
        return $row ?? $this->error(404, 'Cliente no encontrado');
    }

    /** Nunca expone password_hash. */
    private function proyectar(array $r): array
    {
        return [
            'id'             => (int) $r['id_cliente'],
            'codigo'         => $r['codigo'],
            'grupo'          => $r['grupo'],
            'nombre'         => $r['nombre'],
            'apellido'       => $r['apellido'],
            'ruc'            => $r['ruc'],
            'email'          => $r['email'],
            'telefono'       => $r['telefono'],
            'direccion'      => $r['direccion'],
            'ciudad'         => $r['ciudad'],
            'pais'           => $r['pais'],
            'fecha_registro' => $r['fecha_registro'],
            'estado'         => $r['estado'],
        ];
    }

    private function siguienteCodigo(): string
    {
        $max = (int) $this->db->query(
            "SELECT MAX(CAST(SUBSTRING(codigo, 4) AS UNSIGNED)) FROM tbl_clientes WHERE codigo REGEXP '^CBW[0-9]+$'"
        )->fetchColumn();
        return 'CBW' . str_pad((string) ($max + 1), 4, '0', STR_PAD_LEFT);
    }

    private function validarEmail(?string $email): void
    {
        if ($email !== null && $email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error(422, 'Correo inválido');
        }
    }

    private function validarPassword(string $password): void
    {
        if (strlen($password) < 8) {
            $this->error(422, 'La contraseña debe tener al menos 8 caracteres');
        }
    }
}
