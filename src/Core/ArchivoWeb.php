<?php
namespace App\Core;

/**
 * Trae del servidor de la web los adjuntos de casillero (allí se suben y allí se quedan).
 * Se autentica con CHINABOX_API_KEY, la misma clave que la web usa para llamar a la API.
 */
class ArchivoWeb {
    private const MAXIMO = 10 * 1024 * 1024;
    private const TIPOS = ['image/jpeg', 'image/png', 'application/pdf'];

    private static function env(string $nombre, string $defecto = ''): string {
        return (string) ($_ENV[$nombre] ?? $_SERVER[$nombre] ?? getenv($nombre) ?: $defecto);
    }

    /** @return array{tipo: string, contenido: string}|null */
    public function obtener(string $nombre): ?array {
        $url = rtrim(self::env('WEB_URL', 'https://www.chinabox507.com'), '/') . '/interno/casillero-archivo?archivo=' . rawurlencode($nombre);
        $clave = self::env('CHINABOX_API_KEY');
        // La clave viaja en una cabecera: solo por https (salvo en local).
        if ($clave === '' || (!str_starts_with($url, 'https://') && !in_array(self::env('APP_ENV'), ['local', 'development'], true))) {
            error_log('[archivo-web] falta CHINABOX_API_KEY o WEB_URL no es https');
            return null;
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['X-Api-Key: ' . $clave],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        ]);
        $contenido = curl_exec($ch);
        $codigo = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $tipo = trim(explode(';', (string) curl_getinfo($ch, CURLINFO_CONTENT_TYPE))[0]);
        curl_close($ch);

        if ($contenido === false || $codigo !== 200 || !in_array($tipo, self::TIPOS, true) || strlen($contenido) > self::MAXIMO) {
            error_log("[archivo-web] respuesta {$codigo} {$tipo}");
            return null;
        }
        return ['tipo' => $tipo, 'contenido' => $contenido];
    }
}
