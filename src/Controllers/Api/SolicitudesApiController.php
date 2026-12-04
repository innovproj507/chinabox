<?php
namespace App\Controllers\Api;

/** Solicitudes públicas que llegan desde la web: casillero y cotizaciones. */
class SolicitudesApiController extends ApiBase
{
    /** POST /api/casillero → {codigo} */
    public function casilleroCrear()
    {
        $d = $this->only(['nombre', 'cedula', 'celular', 'correo', 'direccion', 'cedula_url', 'pdf_url']);
        $this->required($d, ['nombre', 'cedula', 'celular', 'correo']);
        if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $this->error(422, 'Correo inválido');
        }

        $codigo = $this->insertConCodigo('tbl_casillero_solicitudes', 'CAS', $d);
        $this->send(['codigo' => $codigo], 201);
    }

    /** GET /api/casillero/{codigo} */
    public function casilleroVer($codigo)
    {
        $row = $this->fetchOne("SELECT * FROM tbl_casillero_solicitudes WHERE codigo = ?", [$this->param($codigo)])
            ?? $this->error(404, 'Solicitud no encontrada');
        unset($row['id']);
        $this->send($row);
    }

    /** POST /api/casillero/{codigo}/actualizar */
    public function casilleroActualizar($codigo)
    {
        $codigo = $this->param($codigo);
        $row = $this->fetchOne("SELECT id FROM tbl_casillero_solicitudes WHERE codigo = ?", [$codigo])
            ?? $this->error(404, 'Solicitud no encontrada');

        $d = $this->only(['direccion', 'cedula_url', 'pdf_url', 'estado']);
        if (isset($d['estado'])) {
            $this->oneOf('estado', $d['estado'], ['pendiente', 'aprobada', 'rechazada']);
        }
        $this->updateRow('tbl_casillero_solicitudes', 'id', $row['id'], $d);
        $this->send(['codigo' => $codigo]);
    }

    /** POST /api/cotizaciones → {codigo} */
    public function cotizacionCrear()
    {
        $d = $this->only(['pais_origen', 'tipo_transporte', 'largo', 'ancho', 'alto', 'tipo_mercancia', 'valor_declarado', 'nombre', 'correo']);
        $this->required($d, ['pais_origen', 'tipo_transporte', 'nombre', 'correo']);
        $this->oneOf('pais_origen', $d['pais_origen'], ['china', 'usa']);
        $this->oneOf('tipo_transporte', $d['tipo_transporte'], ['maritimo', 'aereo']);
        if (!filter_var($d['correo'], FILTER_VALIDATE_EMAIL)) {
            $this->error(422, 'Correo inválido');
        }
        foreach (['largo', 'ancho', 'alto', 'valor_declarado'] as $n) {
            if (isset($d[$n]) && (!is_numeric($d[$n]) || $d[$n] < 0)) {
                $this->error(422, "{$n} debe ser un número positivo");
            }
        }

        $codigo = $this->insertConCodigo('tbl_cotizaciones', 'COT', $d);
        $this->send(['codigo' => $codigo], 201);
    }

    /** GET /api/cotizaciones/resumen → solo conteos (sin datos personales) para el panel de la web */
    public function cotizacionesResumen()
    {
        $r = $this->fetchOne(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())), 0) AS este_mes
               FROM tbl_cotizaciones"
        );
        $this->send(['total' => (int) $r['total'], 'este_mes' => (int) $r['este_mes']]);
    }

    /** Inserta y asigna un código legible (CAS00012) basado en el id autoincremental. */
    private function insertConCodigo(string $tabla, string $prefijo, array $d): string
    {
        $this->db->beginTransaction();
        try {
            $d['codigo'] = $prefijo . 'TMP' . bin2hex(random_bytes(4));
            $id = $this->insertRow($tabla, $d);
            $codigo = $prefijo . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
            $this->db->prepare("UPDATE {$tabla} SET codigo = ? WHERE id = ?")->execute([$codigo, $id]);
            $this->db->commit();
            return $codigo;
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
