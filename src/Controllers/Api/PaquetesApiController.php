<?php
namespace App\Controllers\Api;

class PaquetesApiController extends ApiBase
{
    private const ESTADOS = ['recibido', 'en_bodega', 'en_transito', 'en_aduana', 'liberado', 'en_reparto', 'entregado', 'cancelado'];
    private const ORIGENES = ['china', 'usa'];
    private const TRANSPORTES = ['maritimo', 'aereo'];

    private const CAMPOS = [
        'id_cliente', 'id_sucursal', 'pais_origen', 'tipo_transporte', 'peso', 'volumen',
        'tipo_mercancia', 'descripcion', 'valor_declarado', 'seguro', 'notas',
        'fecha_estimada_llegada', 'fecha_llegada',
    ];

    /** GET /api/paquetes */
    public function lista()
    {
        $rows = $this->fetchAllRows("SELECT * FROM tbl_paquetes ORDER BY created_at DESC, id_paquete DESC");
        $this->send(array_map([$this, 'proyectar'], $rows));
    }

    /** GET /api/paquetes/detalle/{id} */
    public function detalle($id)
    {
        $row = $this->fetchOne("SELECT * FROM tbl_paquetes WHERE id_paquete = ?", [(int) $this->param($id)])
            ?? $this->error(404, 'Paquete no encontrado');
        $this->send($this->conHistorial($row));
    }

    /** GET /api/paquetes/{codigo}  (rastreo por código) */
    public function porTracking($codigo)
    {
        $row = $this->fetchOne("SELECT * FROM tbl_paquetes WHERE codigo_tracking = ?", [trim($this->param($codigo))])
            ?? $this->error(404, 'Paquete no encontrado');
        $this->send($this->conHistorial($row));
    }

    /** POST /api/paquetes */
    public function crear()
    {
        $data = $this->sinNulos($this->only(self::CAMPOS));
        $this->required($data, ['id_cliente', 'pais_origen', 'tipo_transporte']);
        $this->validar($data);

        $b = $this->body();
        $tracking = trim((string) ($b['codigo_tracking'] ?? ''));
        if ($tracking !== '') {
            if (strlen($tracking) > 30) {
                $this->error(422, 'El código de tracking no puede superar 30 caracteres');
            }
            if ($this->fetchOne("SELECT 1 FROM tbl_paquetes WHERE codigo_tracking = ?", [$tracking])) {
                $this->error(409, 'El código de tracking ya existe');
            }
        } else {
            $tracking = $this->generarTracking($data['pais_origen']);
        }
        $data['codigo_tracking'] = $tracking;

        $estado = $b['estado'] ?? 'recibido';
        $this->oneOf('estado', $estado, self::ESTADOS);
        $data['estado'] = $estado;
        $data += ['tipo_mercancia' => ''];

        $this->db->beginTransaction();
        try {
            $id = $this->insertRow('tbl_paquetes', $data);
            $this->historial($id, $estado, null, 'Paquete registrado', $b['operador'] ?? null);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->send(['id' => $id, 'codigo_tracking' => $tracking], 201);
    }

    /** POST /api/paquetes/{id} */
    public function actualizar($id)
    {
        $paquete = $this->buscar($id);
        $data = $this->sinNulos($this->only(self::CAMPOS));
        $b = $this->body();
        if (isset($b['codigo_tracking'])) {
            $nuevo = trim((string) $b['codigo_tracking']);
            if ($nuevo === '' || strlen($nuevo) > 30) {
                $this->error(422, 'Código de tracking inválido');
            }
            if ($this->fetchOne("SELECT 1 FROM tbl_paquetes WHERE codigo_tracking = ? AND id_paquete <> ?", [$nuevo, $paquete['id_paquete']])) {
                $this->error(409, 'El código de tracking ya existe');
            }
            $data['codigo_tracking'] = $nuevo;
        }
        $this->validar($data);

        $estadoNuevo = $b['estado'] ?? null;
        if ($estadoNuevo !== null) {
            $this->oneOf('estado', $estadoNuevo, self::ESTADOS);
            $data['estado'] = $estadoNuevo;
        }

        $this->updateRow('tbl_paquetes', 'id_paquete', $paquete['id_paquete'], $data);
        if ($estadoNuevo !== null && $estadoNuevo !== $paquete['estado']) {
            $this->historial((int) $paquete['id_paquete'], $estadoNuevo, null, null, $b['operador'] ?? null);
        }
        $this->send(['id' => (int) $paquete['id_paquete']]);
    }

    /** POST /api/paquetes/{id}/estado  {estado, ubicacion, notas, operador} */
    public function estado($id)
    {
        $paquete = $this->buscar($id);
        $b = $this->body();
        $this->required($b, ['estado']);
        $this->oneOf('estado', $b['estado'], self::ESTADOS);

        $this->db->beginTransaction();
        try {
            $cambios = ['estado' => $b['estado']];
            if ($b['estado'] === 'entregado' && empty($paquete['fecha_llegada'])) {
                $cambios['fecha_llegada'] = date('Y-m-d H:i:s');
            }
            $this->updateRow('tbl_paquetes', 'id_paquete', $paquete['id_paquete'], $cambios);
            $this->historial((int) $paquete['id_paquete'], $b['estado'], $b['ubicacion'] ?? null, $b['notas'] ?? null, $b['operador'] ?? null);
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $this->send(['id' => (int) $paquete['id_paquete'], 'estado' => $b['estado']]);
    }

    /** POST /api/paquetes/{id}/eliminar  (el historial se borra en cascada) */
    public function eliminar($id)
    {
        $paquete = $this->buscar($id);
        $this->db->prepare("DELETE FROM tbl_paquetes WHERE id_paquete = ?")->execute([$paquete['id_paquete']]);
        $this->send(['id' => (int) $paquete['id_paquete'], 'eliminado' => true]);
    }

    // ── helpers ─────────────────────────────────────────────

    private function buscar($id): array
    {
        return $this->fetchOne("SELECT * FROM tbl_paquetes WHERE id_paquete = ?", [(int) $this->param($id)])
            ?? $this->error(404, 'Paquete no encontrado');
    }

    /** Columnas NOT NULL: un valor vacío significa "no enviado", no NULL. */
    private function sinNulos(array $d): array
    {
        $anulables = ['id_sucursal', 'descripcion', 'notas', 'fecha_estimada_llegada', 'fecha_llegada'];
        return array_filter($d, fn($v, $k) => $v !== null || in_array($k, $anulables, true), ARRAY_FILTER_USE_BOTH);
    }

    private function validar(array $data): void
    {
        if (isset($data['pais_origen'])) {
            $this->oneOf('pais_origen', $data['pais_origen'], self::ORIGENES);
        }
        if (isset($data['tipo_transporte'])) {
            $this->oneOf('tipo_transporte', $data['tipo_transporte'], self::TRANSPORTES);
        }
        if (isset($data['id_cliente']) && !$this->fetchOne("SELECT 1 FROM tbl_clientes WHERE id_cliente = ?", [(int) $data['id_cliente']])) {
            $this->error(422, 'El cliente indicado no existe');
        }
        if (!empty($data['id_sucursal']) && !$this->fetchOne("SELECT 1 FROM tbl_sucursales WHERE id_sucursal = ?", [(int) $data['id_sucursal']])) {
            $this->error(422, 'La sucursal indicada no existe');
        }
        foreach (['peso', 'volumen', 'valor_declarado'] as $num) {
            if (isset($data[$num]) && (!is_numeric($data[$num]) || $data[$num] < 0)) {
                $this->error(422, "{$num} debe ser un número positivo");
            }
        }
    }

    private function historial(int $idPaquete, string $estado, ?string $ubicacion, ?string $notas, ?string $operador): void
    {
        $this->insertRow('tbl_paquete_historial', [
            'id_paquete' => $idPaquete,
            'estado'     => $estado,
            'ubicacion'  => $ubicacion ?: null,
            'notas'      => $notas ?: null,
            'operador'   => $operador ?: null,
        ]);
    }

    private function generarTracking(string $origen): string
    {
        $prefijo = $origen === 'usa' ? 'CBU' : 'CBC';
        for ($i = 0; $i < 10; $i++) {
            $codigo = $prefijo . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
            if (!$this->fetchOne("SELECT 1 FROM tbl_paquetes WHERE codigo_tracking = ?", [$codigo])) {
                return $codigo;
            }
        }
        $this->error(500, 'No se pudo generar el código de tracking');
    }

    private function conHistorial(array $row): array
    {
        $p = $this->proyectar($row);
        $p['historial'] = $this->fetchAllRows(
            "SELECT estado, ubicacion, notas, operador, created_at
               FROM tbl_paquete_historial WHERE id_paquete = ? ORDER BY created_at DESC, id DESC",
            [$row['id_paquete']]
        );
        return $p;
    }

    private function proyectar(array $r): array
    {
        return [
            'id'                     => (int) $r['id_paquete'],
            'codigo_tracking'        => $r['codigo_tracking'],
            'id_cliente'             => (int) $r['id_cliente'],
            'id_sucursal'            => $r['id_sucursal'] !== null ? (int) $r['id_sucursal'] : null,
            'pais_origen'            => $r['pais_origen'],
            'tipo_transporte'        => $r['tipo_transporte'],
            'peso'                   => $r['peso'],
            'volumen'                => $r['volumen'],
            'tipo_mercancia'         => $r['tipo_mercancia'],
            'descripcion'            => $r['descripcion'],
            'estado'                 => $r['estado'],
            'valor_declarado'        => $r['valor_declarado'],
            'seguro'                 => (int) $r['seguro'],
            'notas'                  => $r['notas'],
            'fecha_estimada_llegada' => $r['fecha_estimada_llegada'],
            'fecha_llegada'          => $r['fecha_llegada'],
            'created_at'             => $r['created_at'],
            'updated_at'             => $r['updated_at'],
        ];
    }
}
