<?php

require_once __DIR__ . '/vendor/autoload.php';

// Cargar variables de entorno
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__);
$dotenv->load();

// Iniciar sesión
// (la API JSON /api/* es sin estado: no necesita cookie de sesión)
if (strpos((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/api/') !== 0) {
    \App\Core\Session::start();
}

// Configurar y ejecutar enrutador
$router = new \App\Core\Router();

// Registrar rutas
require_once __DIR__ . '/src/routes.php';

// Despachar la petición
$router->dispatch(
    $_SERVER['REQUEST_URI'],
    $_SERVER['REQUEST_METHOD']
);
