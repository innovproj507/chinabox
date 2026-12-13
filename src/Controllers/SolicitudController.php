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
use App\Core\ArchivoWeb;
use App\Models\CasilleroSolicitudModel;
use App\Models\ClienteModel;
use App\Models\CotizacionModel;

/** Lo que el público envía desde la web. Las solicitudes de casillero se aprueban o rechazan aquí. */
class SolicitudController {
    private string $token;

    public function __construct() {
        if (!Auth::check()) {
            Response::redirect('');
        }
        $this->token = Csrf::token();
    }

    public function casilleros() {
        $this->listar(new CasilleroSolicitudModel(), 'solicitudes/casilleros');
    }

    public function cotizaciones() {
        $this->listar(new CotizacionModel(), 'solicitudes/cotizaciones');
    }

    /** GET: detalle con adjuntos (y, si está pendiente, los datos del cliente a crear). POST: aprueba. */
    public function revisar($id) {
        $solicitudes = new CasilleroSolicitudModel();
        $solicitud = Request::isPost() ? $this->pendiente($solicitudes, (int) $id) : $solicitudes->find((int) $id);
        if (!$solicitud) {
            Flash::error('Esa solicitud no existe.');
            Response::redirect('solicitudes/casillero');
        }
        $clientes = new ClienteModel();
        $sugerido = $solicitudes->codigoSugerido($solicitud['cedula'], $solicitud['celular']);
        $errores = [];
        $valores = [
            'codigo' => $sugerido['codigo'], 'nombre' => mb_substr($solicitud['nombre'], 0, 100), 'apellido' => '',
            'ruc' => $solicitud['cedula'], 'email' => mb_substr($solicitud['correo'], 0, 150),
            'telefono' => $solicitud['celular'], 'direccion' => mb_substr((string) $solicitud['direccion'], 0, 255),
        ];

        if (Request::isPost()) {
            $datos = Form::validar([
                'codigo' => ['label' => 'Código', 'max' => 20, 'requerido' => true],
                'nombre' => ['label' => 'Nombre', 'max' => 100, 'requerido' => true],
                'apellido' => ['label' => 'Apellido', 'max' => 100],
                'ruc' => ['label' => 'Cédula / RUC', 'max' => 100],
                'email' => ['tipo' => 'email', 'label' => 'Correo', 'max' => 150],
                'telefono' => ['label' => 'Teléfono', 'max' => 50],
                'direccion' => ['label' => 'Dirección', 'max' => 255],
            ], $_POST, $errores);
            $datos['codigo'] = strtoupper($datos['codigo']);
            if (!Csrf::valido()) {
                $errores[] = 'El formulario expiró. Vuelva a aprobar.';
            }
            if ($datos['codigo'] !== '' && !preg_match('/^CBX\d{4}$/', $datos['codigo'])) {
                $errores[] = 'El código debe ser CBX seguido de 4 números.';
            } elseif ($datos['codigo'] !== '' && $clientes->getByCodigo($datos['codigo'])) {
                $errores[] = 'Ese código ya pertenece a otro cliente.';
            }
            if ($datos['email'] !== '' && $clientes->getByEmail($datos['email'])) {
                $errores[] = 'Ya hay un cliente con ese correo.';
            }
            $valores = array_merge($valores, $datos);

            if (!$errores) {
                try {
                    $idCliente = $solicitudes->aprobar((int) $id, $datos + [
                        'grupo' => 'CLIENTE', 'ciudad' => '', 'pais' => 'Panamá',
                        'estado' => 'activo', 'fecha_registro' => date('Y-m-d H:i:s'),
                    ]);
                    if ($idCliente === null) {
                        Flash::error('Esa solicitud ya estaba resuelta.');
                        Response::redirect('solicitudes/casillero');
                    }
                    Flash::success('Solicitud aprobada. Cliente creado.');
                    Response::redirect('clientes/' . $idCliente);
                } catch (\PDOException $e) {
                    error_log('[solicitudes] ' . $e->getMessage());
                    $errores[] = 'No se pudo crear el cliente.';
                }
            }
        }

        View::render('solicitudes/aprobar', [
            'adjuntos' => $this->adjuntos($solicitud),
            'pendiente' => $solicitud['estado'] === 'pendiente',
            'solicitud' => $solicitud,
            'valores' => $valores,
            'errores' => $errores,
            'preferido' => $sugerido['preferido'],
            'ocupado' => $sugerido['codigo'] !== $sugerido['preferido'],
            'parecidos' => $solicitudes->clientesParecidos($solicitud),
            'token' => $this->token,
        ]);
    }

    /** POST: resolver sin crear cliente (rechazada, o aprobada porque el cliente ya existía). */
    public function resolver($id) {
        $solicitudes = new CasilleroSolicitudModel();
        $this->pendiente($solicitudes, (int) $id);
        $estado = Form::texto($_POST, 'estado');
        if (!Csrf::valido() || !in_array($estado, ['aprobada', 'rechazada'], true)) {
            Flash::error('El formulario expiró. Intente de nuevo.');
        } elseif ($solicitudes->resolver((int) $id, $estado)) {
            Flash::success('Solicitud ' . $estado . '.');
        }
        Response::redirect('solicitudes/casillero');
    }

    /** GET: muestra un adjunto de la solicitud, pidiéndolo al servidor de la web. */
    public function archivo($id, $tipo) {
        $solicitud = (new CasilleroSolicitudModel())->find((int) $id);
        $nombre = $solicitud ? ($this->adjuntos($solicitud)[$tipo] ?? null) : null;
        if (!$nombre) {
            Flash::error('Esa solicitud no tiene ese archivo.');
            Response::redirect('solicitudes/casillero');
        }
        session_write_close();

        $archivo = (new ArchivoWeb())->obtener($nombre);
        if (!$archivo) {
            http_response_code(502);
            header('Content-Type: text/plain; charset=utf-8');
            exit('No se pudo obtener el archivo desde la web.');
        }
        header('Content-Type: ' . $archivo['tipo']);
        header('Content-Disposition: inline; filename="' . $nombre . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        echo $archivo['contenido'];
        exit;
    }

    /** Nombres de los adjuntos (la base guarda rutas del servidor de la web). */
    private function adjuntos(array $solicitud): array {
        return array_filter([
            'cedula' => basename((string) $solicitud['cedula_url']),
            'pdf' => basename((string) $solicitud['pdf_url']),
        ]);
    }

    private function pendiente(CasilleroSolicitudModel $solicitudes, int $id): array {
        $solicitud = $solicitudes->find($id);
        if (!$solicitud || $solicitud['estado'] !== 'pendiente') {
            Flash::error('Esa solicitud no existe o ya estaba resuelta.');
            Response::redirect('solicitudes/casillero');
        }
        return $solicitud;
    }

    private function listar($modelo, string $vista): void {
        $paginator = new Paginator($modelo->count(), 15, max(1, (int) Request::get('page', 1)));
        View::render($vista, [
            'token' => $this->token,
            'filas' => $modelo->pagina('created_at DESC, id DESC', $paginator->getLimit(), $paginator->getOffset()),
            'paginator' => $paginator,
        ]);
    }
}
