<?php
namespace App\Core;

/** Token anti-CSRF por sesión para los formularios que modifican datos. */
class Csrf {
    /**
     * Devuelve el token (creándolo si falta). Llamar ANTES de View::render:
     * la vista se renderiza con la sesión ya cerrada y no podría guardarlo.
     */
    public static function token(): string {
        if (!Session::has('csrf_token')) {
            Session::set('csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('csrf_token');
    }

    public static function valido(): bool {
        $enviado = $_POST['_token'] ?? '';
        return is_string($enviado) && $enviado !== '' && hash_equals((string) Session::get('csrf_token', ''), $enviado);
    }
}
