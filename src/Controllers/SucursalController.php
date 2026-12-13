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
use App\Models\SucursalModel;

class SucursalController {
    private SucursalModel $sucursales;
    private string $token;

    public function __construct() {
        if (!Auth::check()) {
            Response::redirect('');
        }
        $this->sucursales = new SucursalModel();
        $this->token = Csrf::token();
    }

    public function lista() {
        $paginator = new Paginator($this->sucursales->count(), 15, max(1, (int) Request::get('page', 1)));
        View::render('sucursales/lista', [
            'sucursales' => $this->sucursales->pagina('pais, nombre', $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
        ]);
    }

    public function crear() {
        $this->formulario(null, ['estado' => 'activo']);
    }

    public function editar($id) {
        $sucursal = $this->sucursales->find((int) $id);
        if (!$sucursal) {
            Flash::error('Sucursal no encontrada');
            Response::redirect('sucursales');
        }
        $this->formulario((int) $id, $sucursal);
    }

    private function formulario(?int $id, array $valores) {
        $errores = [];
        if (Request::isPost()) {
            $datos = Form::validar($this->reglas(), $_POST, $errores);
            if (!Csrf::valido()) {
                $errores[] = 'El formulario expiró. Vuelva a guardar.';
            }
            if (!$errores) {
                try {
                    $id ? $this->sucursales->update($id, $datos) : $this->sucursales->create($datos);
                    Flash::success($id ? 'Sucursal actualizada' : 'Sucursal creada');
                    Response::redirect('sucursales');
                } catch (\PDOException $e) {
                    error_log('[sucursales] ' . $e->getMessage());
                    $errores[] = 'No se pudo guardar la sucursal.';
                }
            }
            $valores = array_merge($valores, $datos);
        }

        View::render('sucursales/form', ['id' => $id, 'valores' => $valores, 'errores' => $errores, 'token' => $this->token]);
    }

    private function reglas(): array {
        return [
            'nombre' => ['label' => 'Nombre', 'max' => 150, 'requerido' => true],
            'pais' => ['label' => 'País', 'max' => 100, 'requerido' => true],
            'ciudad' => ['label' => 'Ciudad', 'max' => 100, 'requerido' => true],
            'direccion' => ['label' => 'Dirección', 'max' => 300, 'requerido' => true],
            'telefono' => ['label' => 'Teléfono', 'max' => 50],
            'email' => ['tipo' => 'email', 'label' => 'Correo', 'max' => 180],
            'encargado' => ['label' => 'Encargado', 'max' => 150, 'nulo' => true],
            'horario' => ['label' => 'Horario', 'max' => 150, 'nulo' => true],
            'latitud' => ['tipo' => 'decimal', 'label' => 'Latitud', 'min' => -90, 'max' => 90, 'nulo' => true],
            'longitud' => ['tipo' => 'decimal', 'label' => 'Longitud', 'min' => -180, 'max' => 180, 'nulo' => true],
            'estado' => ['tipo' => 'enum', 'label' => 'Estado', 'valores' => ['activo', 'inactivo'], 'requerido' => true],
        ];
    }
}
