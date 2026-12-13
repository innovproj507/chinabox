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
use App\Models\ClienteModel;
use App\Models\PaqueteModel;
use App\Models\SucursalModel;

class PaqueteController {
    private PaqueteModel $paquetes;
    private string $token;

    public function __construct() {
        if (!Auth::check()) {
            Response::redirect('');
        }
        $this->paquetes = new PaqueteModel();
        $this->token = Csrf::token();
    }

    public function lista() {
        $q = Form::texto($_GET, 'q');
        $estado = Form::texto($_GET, 'estado');
        $paginator = new Paginator($this->paquetes->contar($q, $estado), 15, max(1, (int) Request::get('page', 1)));

        View::render('paquetes/lista', [
            'paquetes' => $this->paquetes->listar($q, $estado, $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
            'q' => $q,
            'estado_filtro' => $estado,
        ]);
    }

    public function crear() {
        $this->formulario(null, ['pais_origen' => 'china', 'tipo_transporte' => 'maritimo', 'estado' => 'recibido']);
    }

    public function editar($id) {
        $this->formulario($this->buscar($id), []);
    }

    public function detalle($id) {
        $paquete = $this->buscar($id);
        View::render('paquetes/detalle', [
            'paquete' => $paquete,
            'historial' => $this->paquetes->historial((int) $paquete['id_paquete']),
            'token' => $this->token,
        ]);
    }

    public function estado($id) {
        $paquete = $this->buscar($id);
        $volver = 'paquetes/' . (int) $paquete['id_paquete'];
        if (!Csrf::valido()) {
            Flash::error('El formulario expiró. Intente de nuevo.');
            Response::redirect($volver);
        }

        $errores = [];
        $datos = Form::validar([
            'estado' => ['tipo' => 'enum', 'label' => 'Estado', 'valores' => array_keys(PaqueteModel::ESTADOS), 'requerido' => true],
            'ubicacion' => ['label' => 'Ubicación', 'max' => 255],
            'notas' => ['label' => 'Notas', 'max' => 2000],
        ], $_POST, $errores);

        if ($errores) {
            // Los mensajes solo contienen etiquetas y límites fijos, no datos del usuario.
            Flash::error(implode(' ', $errores));
        } else {
            try {
                $this->paquetes->cambiarEstado($paquete, $datos['estado'], $datos['ubicacion'], $datos['notas'], $this->operador());
                Flash::success('Estado actualizado');
            } catch (\PDOException $e) {
                error_log('[paquetes] ' . $e->getMessage());
                Flash::error('No se pudo actualizar el estado.');
            }
        }
        Response::redirect($volver);
    }

    private function formulario(?array $paquete, array $valores) {
        $id = $paquete ? (int) $paquete['id_paquete'] : null;
        if ($paquete) {
            $valores = $paquete;
            foreach (['fecha_estimada_llegada', 'fecha_llegada'] as $f) {
                $valores[$f] = substr((string) $paquete[$f], 0, 10);
            }
        }

        $sucursales = (new SucursalModel())->all('nombre');
        $clientes = new ClienteModel();
        $errores = [];

        if (Request::isPost()) {
            $datos = Form::validar($this->reglas($id !== null, $sucursales), $_POST, $errores);
            if (!Csrf::valido()) {
                $errores[] = 'El formulario expiró. Vuelva a guardar.';
            }
            if ($datos['id_cliente'] !== null && !$clientes->find((int) $datos['id_cliente'])) {
                $errores[] = 'El cliente indicado no existe.';
            }
            if ($datos['codigo_tracking'] !== '' && $this->paquetes->trackingExiste($datos['codigo_tracking'], (int) $id)) {
                $errores[] = 'El código de tracking ya existe.';
            }
            $valores = array_merge($valores, $datos);

            if (!$errores) {
                try {
                    if ($id) {
                        // Si la fecha no cambió, conservar la hora registrada.
                        if ((string) $datos['fecha_llegada'] === substr((string) $paquete['fecha_llegada'], 0, 10)) {
                            unset($datos['fecha_llegada']);
                        }
                        $this->paquetes->update($id, $datos);
                        Flash::success('Paquete actualizado');
                    } else {
                        if ($datos['codigo_tracking'] === '') {
                            $datos['codigo_tracking'] = $this->paquetes->generarTracking($datos['pais_origen']);
                        }
                        $id = $this->paquetes->crearConHistorial($datos, $this->operador());
                        Flash::success('Paquete registrado');
                    }
                    Response::redirect('paquetes/' . $id);
                } catch (\PDOException $e) {
                    error_log('[paquetes] ' . $e->getMessage());
                    $errores[] = 'No se pudo guardar el paquete.';
                }
            }
        }

        View::render('paquetes/form', [
            'id' => $id,
            'valores' => $valores,
            'errores' => $errores,
            'sucursales' => $sucursales,
            'cliente' => !empty($valores['id_cliente']) ? $clientes->find((int) $valores['id_cliente']) : null,
            'token' => $this->token,
        ]);
    }

    private function reglas(bool $edicion, array $sucursales): array {
        $reglas = [
            'codigo_tracking' => ['label' => 'Código de tracking', 'max' => 30, 'requerido' => $edicion],
            'id_cliente' => ['tipo' => 'int', 'label' => 'Cliente', 'min' => 1, 'max' => 2147483647, 'requerido' => true, 'nulo' => true],
            'id_sucursal' => ['tipo' => 'enum', 'label' => 'Sucursal', 'valores' => array_column($sucursales, 'id_sucursal'), 'nulo' => true],
            'pais_origen' => ['tipo' => 'enum', 'label' => 'Origen', 'valores' => array_keys(PaqueteModel::ORIGENES), 'requerido' => true],
            'tipo_transporte' => ['tipo' => 'enum', 'label' => 'Transporte', 'valores' => array_keys(PaqueteModel::TRANSPORTES), 'requerido' => true],
            'peso' => ['tipo' => 'decimal', 'label' => 'Peso', 'max' => 9999999.999],
            'volumen' => ['tipo' => 'decimal', 'label' => 'Volumen', 'max' => 999999.9999],
            'tipo_mercancia' => ['label' => 'Tipo de mercancía', 'max' => 150],
            'descripcion' => ['label' => 'Descripción', 'max' => 5000, 'nulo' => true],
            'valor_declarado' => ['tipo' => 'decimal', 'label' => 'Valor declarado', 'max' => 9999999999.99],
            'seguro' => ['tipo' => 'bool', 'label' => 'Seguro'],
            'notas' => ['label' => 'Notas', 'max' => 5000, 'nulo' => true],
            'fecha_estimada_llegada' => ['tipo' => 'date', 'label' => 'Llegada estimada', 'nulo' => true],
        ];
        if ($edicion) {
            // El estado se cambia desde el detalle, para que quede en el historial.
            $reglas['fecha_llegada'] = ['tipo' => 'date', 'label' => 'Fecha de llegada', 'nulo' => true];
        } else {
            $reglas['estado'] = ['tipo' => 'enum', 'label' => 'Estado', 'valores' => array_keys(PaqueteModel::ESTADOS), 'requerido' => true];
        }
        return $reglas;
    }

    private function buscar($id): array {
        $paquete = $this->paquetes->detalle($id);
        if (!$paquete) {
            Flash::error('Paquete no encontrado');
            Response::redirect('paquetes');
        }
        return $paquete;
    }

    private function operador(): ?string {
        $u = Auth::user() ?: [];
        $nombre = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '')) ?: ($u['username'] ?? '');
        return $nombre !== '' ? mb_substr($nombre, 0, 150) : null;
    }
}
