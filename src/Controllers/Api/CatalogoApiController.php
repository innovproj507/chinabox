<?php
namespace App\Controllers\Api;

/**
 * Sucursales y tarifas: catálogos administrados desde la web.
 * Ambos comparten el mismo patrón CRUD; cada acción declara su tabla y campos.
 */
class CatalogoApiController extends ApiBase
{
    // ── Sucursales ──────────────────────────────────────────

    private const SUC_CAMPOS = ['nombre', 'pais', 'ciudad', 'direccion', 'telefono', 'email', 'encargado', 'horario', 'latitud', 'longitud', 'estado'];

    public function sucursales()
    {
        $this->send(array_map([$this, 'sucursal'], $this->fetchAllRows("SELECT * FROM tbl_sucursales ORDER BY pais, nombre")));
    }

    public function sucursalesActivas()
    {
        $this->send(array_map([$this, 'sucursal'], $this->fetchAllRows("SELECT * FROM tbl_sucursales WHERE estado = 'activo' ORDER BY pais, nombre")));
    }

    public function sucursalCrear()
    {
        $d = $this->only(self::SUC_CAMPOS);
        $this->required($d, ['nombre', 'pais', 'ciudad', 'direccion']);
        $d['estado'] = $this->estado($d['estado'] ?? 'activo');
        $d['telefono'] = $d['telefono'] ?? '';
        $d['email'] = $d['email'] ?? '';
        $this->send(['id' => $this->insertRow('tbl_sucursales', $d)], 201);
    }

    public function sucursalActualizar($id)
    {
        $id = (int) $this->param($id);
        $this->existe('tbl_sucursales', 'id_sucursal', $id, 'Sucursal');
        $d = $this->only(self::SUC_CAMPOS);
        if (isset($d['estado'])) {
            $d['estado'] = $this->estado($d['estado']);
        }
        foreach (['nombre', 'pais', 'ciudad', 'direccion'] as $req) {
            if (array_key_exists($req, $d) && $d[$req] === null) {
                $this->error(422, "{$req} no puede estar vacío");
            }
        }
        $this->updateRow('tbl_sucursales', 'id_sucursal', $id, $d);
        $this->send(['id' => $id]);
    }

    public function sucursalEliminar($id)
    {
        $id = (int) $this->param($id);
        $this->existe('tbl_sucursales', 'id_sucursal', $id, 'Sucursal');
        $this->db->prepare("DELETE FROM tbl_sucursales WHERE id_sucursal = ?")->execute([$id]); // paquetes: ON DELETE SET NULL
        $this->send(['id' => $id, 'eliminado' => true]);
    }

    // ── Tarifas ─────────────────────────────────────────────

    private const TAR_CAMPOS = [
        'nombre', 'pais_origen', 'transporte', 'precio_kg', 'precio_cbm', 'peso_minimo', 'transito_min',
        'transito_max', 'recargo_combustible', 'cargo_manejo', 'tasa_aduana', 'tasa_seguro', 'estado',
    ];
    private const TAR_NUM = ['precio_kg', 'precio_cbm', 'peso_minimo', 'transito_min', 'transito_max', 'recargo_combustible', 'cargo_manejo', 'tasa_aduana', 'tasa_seguro'];

    public function tarifas()
    {
        $this->send(array_map([$this, 'tarifa'], $this->fetchAllRows("SELECT * FROM tbl_tarifas ORDER BY pais_origen, transporte")));
    }

    public function tarifasActivas()
    {
        $this->send(array_map([$this, 'tarifa'], $this->fetchAllRows("SELECT * FROM tbl_tarifas WHERE estado = 'activo' ORDER BY pais_origen, transporte")));
    }

    public function tarifaCrear()
    {
        $d = array_filter($this->only(self::TAR_CAMPOS), fn($v) => $v !== null);
        $this->required($d, ['nombre', 'pais_origen', 'transporte']);
        $this->validarTarifa($d);
        $d['estado'] = $this->estado($d['estado'] ?? 'activo');
        $this->send(['id' => $this->insertRow('tbl_tarifas', $d)], 201);
    }

    public function tarifaActualizar($id)
    {
        $id = (int) $this->param($id);
        $this->existe('tbl_tarifas', 'id_tarifa', $id, 'Tarifa');
        $d = array_filter($this->only(self::TAR_CAMPOS), fn($v) => $v !== null);
        $this->validarTarifa($d);
        if (isset($d['estado'])) {
            $d['estado'] = $this->estado($d['estado']);
        }
        $this->updateRow('tbl_tarifas', 'id_tarifa', $id, $d);
        $this->send(['id' => $id]);
    }

    public function tarifaEliminar($id)
    {
        $id = (int) $this->param($id);
        $this->existe('tbl_tarifas', 'id_tarifa', $id, 'Tarifa');
        $this->db->prepare("DELETE FROM tbl_tarifas WHERE id_tarifa = ?")->execute([$id]);
        $this->send(['id' => $id, 'eliminado' => true]);
    }

    // ── helpers ─────────────────────────────────────────────

    private function existe(string $tabla, string $pk, int $id, string $nombre): void
    {
        if (!$this->fetchOne("SELECT 1 FROM {$tabla} WHERE {$pk} = ?", [$id])) {
            $this->error(404, "{$nombre} no encontrada");
        }
    }

    private function estado($valor): string
    {
        $this->oneOf('estado', $valor, ['activo', 'inactivo']);
        return $valor;
    }

    private function validarTarifa(array $d): void
    {
        if (isset($d['pais_origen'])) {
            $this->oneOf('pais_origen', $d['pais_origen'], ['china', 'usa']);
        }
        if (isset($d['transporte'])) {
            $this->oneOf('transporte', $d['transporte'], ['maritimo', 'aereo']);
        }
        foreach (self::TAR_NUM as $n) {
            if (isset($d[$n]) && (!is_numeric($d[$n]) || $d[$n] < 0)) {
                $this->error(422, "{$n} debe ser un número positivo");
            }
        }
    }

    private function sucursal(array $r): array
    {
        return [
            'id' => (int) $r['id_sucursal'], 'nombre' => $r['nombre'], 'pais' => $r['pais'], 'ciudad' => $r['ciudad'],
            'direccion' => $r['direccion'], 'telefono' => $r['telefono'], 'email' => $r['email'],
            'encargado' => $r['encargado'], 'horario' => $r['horario'], 'latitud' => $r['latitud'],
            'longitud' => $r['longitud'], 'estado' => $r['estado'],
            'created_at' => $r['created_at'], 'updated_at' => $r['updated_at'],
        ];
    }

    private function tarifa(array $r): array
    {
        return [
            'id' => (int) $r['id_tarifa'], 'nombre' => $r['nombre'], 'pais_origen' => $r['pais_origen'],
            'transporte' => $r['transporte'], 'precio_kg' => $r['precio_kg'], 'precio_cbm' => $r['precio_cbm'],
            'peso_minimo' => $r['peso_minimo'], 'transito_min' => (int) $r['transito_min'],
            'transito_max' => (int) $r['transito_max'], 'recargo_combustible' => $r['recargo_combustible'],
            'cargo_manejo' => $r['cargo_manejo'], 'tasa_aduana' => $r['tasa_aduana'],
            'tasa_seguro' => $r['tasa_seguro'], 'estado' => $r['estado'],
        ];
    }
}
