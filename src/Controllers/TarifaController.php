<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Flash;
use App\Core\Form;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Models\PaqueteModel;
use App\Models\TarifaModel;

class TarifaController {
    private TarifaModel $tarifas;
    private string $token;

    public function __construct() {
        if (!Auth::check()) {
            Response::redirect('');
        }
        $this->tarifas = new TarifaModel();
        $this->token = Csrf::token();
    }

    public function lista() {
        $paginator = new Paginator($this->tarifas->count(), 15, max(1, (int) Request::get('page', 1)));
        View::render('tarifas/lista', [
            'tarifas' => $this->tarifas->pagina('pais_origen, transporte, nombre', $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
        ]);
    }

    public function crear() {
        $valores = ['estado' => 'activo', 'pais_origen' => 'china', 'transporte' => 'maritimo', 'transito_min' => 1, 'transito_max' => 30];
        $this->formulario(null, $valores);
    }

    public function editar($id) {
        $tarifa = $this->tarifas->find((int) $id);
        if (!$tarifa) {
            Flash::error('Tarifa no encontrada');
            Response::redirect('tarifas');
        }
        $this->formulario((int) $id, $tarifa);
    }

    private function formulario(?int $id, array $valores) {
        $errores = [];
        if (Request::isPost()) {
            $datos = Form::validar($this->reglas(), $_POST, $errores);
            if (!Csrf::valido()) {
                $errores[] = 'El formulario expiró. Vuelva a guardar.';
            }
            if (!$errores && (int) $datos['transito_min'] > (int) $datos['transito_max']) {
                $errores[] = 'El tránsito mínimo no puede ser mayor que el máximo.';
            }
            if (!$errores) {
                try {
                    $id ? $this->tarifas->update($id, $datos) : $this->tarifas->create($datos);
                    Flash::success($id ? 'Tarifa actualizada' : 'Tarifa creada');
                    Response::redirect('tarifas');
                } catch (\PDOException $e) {
                    error_log('[tarifas] ' . $e->getMessage());
                    $errores[] = 'No se pudo guardar la tarifa.';
                }
            }
            $valores = array_merge($valores, $datos);
        }

        View::render('tarifas/form', ['id' => $id, 'valores' => $valores, 'errores' => $errores, 'token' => $this->token]);
    }

    private function reglas(): array {
        $dec = fn(string $label, float $max) => ['tipo' => 'decimal', 'label' => $label, 'max' => $max];
        $dias = fn(string $label) => ['tipo' => 'int', 'label' => $label, 'max' => 65535, 'requerido' => true];
        return [
            'nombre' => ['label' => 'Nombre', 'max' => 150, 'requerido' => true],
            'pais_origen' => ['tipo' => 'enum', 'label' => 'Origen', 'valores' => array_keys(PaqueteModel::ORIGENES), 'requerido' => true],
            'transporte' => ['tipo' => 'enum', 'label' => 'Transporte', 'valores' => array_keys(PaqueteModel::TRANSPORTES), 'requerido' => true],
            'precio_kg' => $dec('Precio por kg', 999999.9999),
            'precio_cbm' => $dec('Precio por m³', 999999.9999),
            'peso_minimo' => $dec('Peso mínimo', 999999.99),
            'transito_min' => $dias('Tránsito mínimo'),
            'transito_max' => $dias('Tránsito máximo'),
            'recargo_combustible' => $dec('Recargo por combustible', 9999.99),
            'cargo_manejo' => $dec('Cargo por manejo', 99999999.99),
            'tasa_aduana' => $dec('Tasa de aduana', 9999.99),
            'tasa_seguro' => $dec('Tasa de seguro', 999.999),
            'estado' => ['tipo' => 'enum', 'label' => 'Estado', 'valores' => ['activo', 'inactivo'], 'requerido' => true],
        ];
    }
}
