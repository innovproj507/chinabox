<?php
namespace App\Core;

/** Validación y campos HTML de los formularios de administración (paquetes, tarifas, sucursales). */
class Form {
    private const CSS = 'w-full rounded-md border-gray-300 shadow-sm focus:border-inventory sm:text-sm border p-2';

    public static function e($valor): string {
        return htmlspecialchars((string) ($valor ?? ''), ENT_QUOTES, 'UTF-8');
    }

    /** Valor de texto de la petición (ignora arreglos inyectados). */
    public static function texto(array $entrada, string $campo): string {
        $v = $entrada[$campo] ?? '';
        return is_scalar($v) ? trim((string) $v) : '';
    }

    /**
     * Valida según las reglas y devuelve los datos listos para la base.
     * Regla: ['tipo' => text|decimal|int|enum|date|email|bool, 'label', 'requerido', 'nulo', 'max', 'min', 'valores'].
     */
    public static function validar(array $reglas, array $entrada, array &$errores): array {
        $datos = [];
        foreach ($reglas as $campo => $r) {
            $tipo = $r['tipo'] ?? 'text';
            $label = $r['label'];
            if ($tipo === 'bool') {
                $datos[$campo] = empty($entrada[$campo]) ? 0 : 1;
                continue;
            }

            $v = self::texto($entrada, $campo);
            if ($v === '') {
                if (!empty($r['requerido'])) {
                    $errores[] = "{$label}: es obligatorio.";
                }
                // Vacío: NULL si la columna lo admite; si no, 0 en números y '' en texto.
                $datos[$campo] = !empty($r['nulo']) ? null : ($tipo === 'decimal' || $tipo === 'int' ? 0 : '');
                continue;
            }

            if ($tipo === 'decimal' || $tipo === 'int') {
                $min = $r['min'] ?? 0;
                $numero = $tipo === 'int' ? preg_match('/^-?\d+$/', $v) : is_numeric($v);
                if (!$numero || $v < $min || $v > $r['max']) {
                    $errores[] = "{$label}: debe ser un número entre {$min} y {$r['max']}.";
                }
            } elseif ($tipo === 'enum') {
                if (!in_array($v, array_map('strval', $r['valores']), true)) {
                    $errores[] = "{$label}: opción no válida.";
                }
            } elseif ($tipo === 'date') {
                $d = \DateTime::createFromFormat('!Y-m-d', $v);
                if (!$d || $d->format('Y-m-d') !== $v) {
                    $errores[] = "{$label}: fecha no válida.";
                }
            } else {
                if ($tipo === 'email' && !filter_var($v, FILTER_VALIDATE_EMAIL)) {
                    $errores[] = "{$label}: correo no válido.";
                }
                if (isset($r['max']) && mb_strlen($v) > $r['max']) {
                    $errores[] = "{$label}: máximo {$r['max']} caracteres.";
                }
            }
            $datos[$campo] = $v;
        }
        return $datos;
    }

    /** Campo de formulario con etiqueta. $o: type, options, required, attrs, help. */
    public static function campo(string $nombre, string $label, $valor, array $o = []): string {
        $tipo = $o['type'] ?? 'text';
        $req = !empty($o['required']) ? ' required' : '';
        $attrs = ' name="' . $nombre . '" id="' . $nombre . '"' . $req . (isset($o['attrs']) ? ' ' . $o['attrs'] : '');

        if ($tipo === 'textarea') {
            $control = '<textarea' . $attrs . ' rows="3" class="' . self::CSS . '">' . self::e($valor) . '</textarea>';
        } elseif ($tipo === 'select') {
            $control = '<select' . $attrs . ' class="' . self::CSS . '">';
            foreach ($o['options'] as $k => $texto) {
                $sel = (string) $k === (string) $valor ? ' selected' : '';
                $control .= '<option value="' . self::e($k) . '"' . $sel . '>' . self::e($texto) . '</option>';
            }
            $control .= '</select>';
        } else {
            $control = '<input type="' . $tipo . '"' . $attrs . ' value="' . self::e($valor) . '" class="' . self::CSS . '">';
        }

        $marca = $req ? ' <span class="text-red-500">*</span>' : '';
        $ayuda = isset($o['help']) ? '<p class="text-xs text-gray-500 mt-1">' . self::e($o['help']) . '</p>' : '';
        return '<div><label for="' . $nombre . '" class="block text-sm font-medium text-gray-700 mb-1">'
            . self::e($label) . $marca . '</label>' . $control . $ayuda . '</div>';
    }
}
