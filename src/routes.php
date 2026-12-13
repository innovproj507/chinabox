<?php
// Archivo central de rutas

// Auth
$router->get('/', 'AuthController', 'login');
$router->post('/', 'AuthController', 'login');
$router->post('/logout', 'AuthController', 'logout');
$router->get('/logout', 'AuthController', 'logout'); // helper

// Dashboard
$router->get('/dashboard', 'DashboardController', 'index');

// Facturas
$router->get('/facturas', 'FacturaController', 'lista');
$router->get('/facturas/crear', 'FacturaController', 'crear');
$router->post('/facturas/crear', 'FacturaController', 'crear');
$router->get('/facturas/{id}', 'FacturaController', 'detalle');
$router->get('/facturas/{id}/editar', 'FacturaController', 'editar');
$router->post('/facturas/{id}/editar', 'FacturaController', 'editar');
$router->post('/facturas/{id}/eliminar', 'FacturaController', 'eliminar');
$router->get('/facturas/{id}/imprimir', 'FacturaController', 'imprimir');
$router->get('/facturas/{id}/pdf', 'FacturaController', 'pdf');
$router->get('/facturas-exportar', 'FacturaController', 'exportar');
$router->get('/facturas/{id}/json', 'FacturaController', 'datosJson');
$router->post('/facturas/{id}/whatsapp', 'FacturaController', 'whatsapp');
$router->post('/facturas/{id}/anular', 'FacturaController', 'anular');
$router->post('/facturas/{id}/abrir-app', 'FacturaController', 'abrirApp');

// Clientes
$router->get('/clientes', 'ClienteController', 'lista');
$router->get('/clientes/crear', 'ClienteController', 'crear');
$router->post('/clientes/crear', 'ClienteController', 'crear');
$router->get('/clientes-importar', 'ClienteController', 'importar');
$router->post('/clientes-importar', 'ClienteController', 'importar');
$router->get('/buscar-clientes', 'ClienteController', 'buscar'); // API helper
$router->get('/clientes/{id}', 'ClienteController', 'detalle');
$router->get('/clientes/{id}/editar', 'ClienteController', 'editar');
$router->post('/clientes/{id}/editar', 'ClienteController', 'editar');
$router->post('/clientes/{id}/eliminar', 'ClienteController', 'eliminar');
$router->get('/clientes/{id}/exportar-facturas', 'ClienteController', 'exportarFacturas');
$router->get('/clientes-exportar', 'ClienteController', 'exportarClientes');

// Servicios
$router->get('/servicios', 'ServicioController', 'lista');
$router->get('/servicios/crear', 'ServicioController', 'crear');
$router->post('/servicios/crear', 'ServicioController', 'crear');
$router->get('/servicios/{id}', 'ServicioController', 'detalle');
$router->get('/servicios/{id}/editar', 'ServicioController', 'editar');
$router->post('/servicios/{id}/editar', 'ServicioController', 'editar');
$router->post('/servicios/{id}/eliminar', 'ServicioController', 'eliminar');

// Paquetes
$router->get('/paquetes', 'PaqueteController', 'lista');
$router->get('/paquetes/crear', 'PaqueteController', 'crear');
$router->post('/paquetes/crear', 'PaqueteController', 'crear');
$router->get('/paquetes/{id}', 'PaqueteController', 'detalle');
$router->get('/paquetes/{id}/editar', 'PaqueteController', 'editar');
$router->post('/paquetes/{id}/editar', 'PaqueteController', 'editar');
$router->post('/paquetes/{id}/estado', 'PaqueteController', 'estado');

// Tarifas
$router->get('/tarifas', 'TarifaController', 'lista');
$router->get('/tarifas/crear', 'TarifaController', 'crear');
$router->post('/tarifas/crear', 'TarifaController', 'crear');
$router->get('/tarifas/{id}/editar', 'TarifaController', 'editar');
$router->post('/tarifas/{id}/editar', 'TarifaController', 'editar');

// Sucursales
$router->get('/sucursales', 'SucursalController', 'lista');
$router->get('/sucursales/crear', 'SucursalController', 'crear');
$router->post('/sucursales/crear', 'SucursalController', 'crear');
$router->get('/sucursales/{id}/editar', 'SucursalController', 'editar');
$router->post('/sucursales/{id}/editar', 'SucursalController', 'editar');

// Solicitudes recibidas desde la web (solo consulta)
$router->get('/solicitudes/casillero', 'SolicitudController', 'casilleros');
$router->get('/solicitudes/cotizaciones', 'SolicitudController', 'cotizaciones');
$router->get('/solicitudes/casillero/{id}', 'SolicitudController', 'revisar');
$router->post('/solicitudes/casillero/{id}', 'SolicitudController', 'revisar');
$router->post('/solicitudes/casillero/{id}/resolver', 'SolicitudController', 'resolver');
$router->get('/solicitudes/casillero/{id}/archivo/{tipo}', 'SolicitudController', 'archivo');

// Configuracion
$router->get('/configuracion', 'ConfiguracionController', 'sistema');
$router->post('/configuracion', 'ConfiguracionController', 'sistema');

$router->get('/configuracion/usuarios', 'ConfiguracionController', 'usuarios');
$router->get('/configuracion/usuarios/crear', 'ConfiguracionController', 'usuarioCrear');
$router->post('/configuracion/usuarios/crear', 'ConfiguracionController', 'usuarioCrear');
$router->get('/configuracion/usuarios/{id}/editar', 'ConfiguracionController', 'usuarioEditar');
$router->post('/configuracion/usuarios/{id}/editar', 'ConfiguracionController', 'usuarioEditar');
$router->post('/configuracion/usuarios/{id}/eliminar', 'ConfiguracionController', 'usuarioEliminar');
$router->post('/configuracion/usuarios/{id}/toggle', 'ConfiguracionController', 'usuarioToggle');

$router->get('/configuracion/roles', 'ConfiguracionController', 'roles');


// ── API JSON (consumida por la web; requiere cabecera X-Api-Key) ──────────
// Las rutas más específicas van antes que las que capturan {param}.
$router->post('/api/auth/login', 'Api\AuthApiController', 'login');

$router->get('/api/clientes', 'Api\ClientesApiController', 'lista');
$router->post('/api/clientes', 'Api\ClientesApiController', 'crear');
$router->post('/api/clientes/login', 'Api\ClientesApiController', 'login');
$router->get('/api/clientes/{ref}', 'Api\ClientesApiController', 'ver');
$router->get('/api/clientes/{ref}/paquetes', 'Api\ClientesApiController', 'paquetes');
$router->post('/api/clientes/{ref}/actualizar', 'Api\ClientesApiController', 'actualizar');
$router->post('/api/clientes/{ref}/eliminar', 'Api\ClientesApiController', 'eliminar');

$router->get('/api/paquetes', 'Api\PaquetesApiController', 'lista');
$router->post('/api/paquetes', 'Api\PaquetesApiController', 'crear');
$router->get('/api/paquetes/detalle/{id}', 'Api\PaquetesApiController', 'detalle');
$router->get('/api/paquetes/{codigo}', 'Api\PaquetesApiController', 'porTracking');
$router->post('/api/paquetes/{id}', 'Api\PaquetesApiController', 'actualizar');
$router->post('/api/paquetes/{id}/estado', 'Api\PaquetesApiController', 'estado');
$router->post('/api/paquetes/{id}/eliminar', 'Api\PaquetesApiController', 'eliminar');

$router->get('/api/sucursales', 'Api\CatalogoApiController', 'sucursales');
$router->get('/api/sucursales/activas', 'Api\CatalogoApiController', 'sucursalesActivas');
$router->post('/api/sucursales', 'Api\CatalogoApiController', 'sucursalCrear');
$router->post('/api/sucursales/{id}', 'Api\CatalogoApiController', 'sucursalActualizar');
$router->post('/api/sucursales/{id}/eliminar', 'Api\CatalogoApiController', 'sucursalEliminar');

$router->get('/api/tarifas', 'Api\CatalogoApiController', 'tarifas');
$router->get('/api/tarifas/activas', 'Api\CatalogoApiController', 'tarifasActivas');
$router->post('/api/tarifas', 'Api\CatalogoApiController', 'tarifaCrear');
$router->post('/api/tarifas/{id}', 'Api\CatalogoApiController', 'tarifaActualizar');
$router->post('/api/tarifas/{id}/eliminar', 'Api\CatalogoApiController', 'tarifaEliminar');

$router->post('/api/casillero', 'Api\SolicitudesApiController', 'casilleroCrear');
$router->get('/api/casillero/{codigo}', 'Api\SolicitudesApiController', 'casilleroVer');
$router->post('/api/casillero/{codigo}/actualizar', 'Api\SolicitudesApiController', 'casilleroActualizar');
$router->post('/api/cotizaciones', 'Api\SolicitudesApiController', 'cotizacionCrear');
$router->get('/api/cotizaciones/resumen', 'Api\SolicitudesApiController', 'cotizacionesResumen');
