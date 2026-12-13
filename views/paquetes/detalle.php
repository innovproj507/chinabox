<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = 'Paquete ' . Form::e($paquete['codigo_tracking']); $page_subtitle = 'Detalle, estado e historial';
$id = (int) $paquete['id_paquete'];
$fecha = fn($f, string $formato = 'd/m/Y') => $f ? date($formato, strtotime($f)) : '—';
$datos = [
    'Cliente' => $paquete['cliente_codigo'] . ' — ' . $paquete['cliente_nombre'],
    'Sucursal' => $paquete['sucursal_nombre'] ?: 'Sin asignar',
    'Origen' => PaqueteModel::ORIGENES[$paquete['pais_origen']] ?? $paquete['pais_origen'],
    'Transporte' => PaqueteModel::TRANSPORTES[$paquete['tipo_transporte']] ?? $paquete['tipo_transporte'],
    'Peso' => number_format((float) $paquete['peso'], 3) . ' kg',
    'Volumen' => number_format((float) $paquete['volumen'], 4) . ' m³',
    'Tipo de mercancía' => $paquete['tipo_mercancia'] ?: '—',
    'Valor declarado' => '$' . number_format((float) $paquete['valor_declarado'], 2),
    'Seguro' => $paquete['seguro'] ? 'Sí' : 'No',
    'Registrado' => $fecha($paquete['created_at'], 'd/m/Y H:i'),
    'Llegada estimada' => $fecha($paquete['fecha_estimada_llegada']),
    'Fecha de llegada' => $fecha($paquete['fecha_llegada'], 'd/m/Y H:i'),
    'Descripción' => $paquete['descripcion'] ?: '—',
    'Notas' => $paquete['notas'] ?: '—',
];
?>
<div class="px-6 py-4 grid grid-cols-1 xl:grid-cols-3 gap-4">
    <div class="xl:col-span-2 space-y-4">
        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-6 border-b border-gray-200 bg-gray-50 flex flex-wrap gap-3 justify-between items-center">
                <h3 class="text-lg font-bold text-gray-800 font-mono">
                    <?= Form::e($paquete['codigo_tracking']) ?>
                    <span class="ml-2 font-sans"><?php $estado = $paquete['estado']; include __DIR__ . '/_estado.php'; ?></span>
                </h3>
                <div class="flex items-center space-x-3">
                    <a href="<?= $baseUrl ?>paquetes" class="text-sm text-gray-500 font-medium"><i class="fas fa-arrow-left mr-1"></i> Volver</a>
                    <a href="<?= $baseUrl ?>paquetes/<?= $id ?>/editar" class="bg-inventory hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="far fa-edit mr-1"></i> Editar</a>
                </div>
            </div>
            <dl class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                <?php foreach ($datos as $label => $valor): ?>
                <div>
                    <dt class="text-xs font-semibold text-gray-500 uppercase"><?= $label ?></dt>
                    <dd class="text-sm text-gray-900 mt-1 whitespace-pre-line"><?= Form::e($valor) ?></dd>
                </div>
                <?php endforeach; ?>
            </dl>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-100">
            <div class="p-6 border-b border-gray-200 bg-gray-50"><h3 class="text-lg font-bold text-gray-800"><i class="fas fa-history text-inventory mr-2"></i>Historial</h3></div>
            <ul class="divide-y divide-gray-100">
                <?php if (empty($historial)): ?>
                <li class="p-6 text-sm text-gray-500">Sin movimientos registrados.</li>
                <?php endif; ?>
                <?php foreach ($historial as $h): ?>
                <li class="p-4 px-6 flex flex-wrap gap-3 items-start">
                    <span class="text-xs text-gray-500 w-32"><?= $fecha($h['created_at'], 'd/m/Y H:i') ?></span>
                    <?php $estado = $h['estado']; include __DIR__ . '/_estado.php'; ?>
                    <div class="text-sm text-gray-700 flex-1">
                        <?php if ($h['ubicacion']): ?><div><i class="fas fa-map-marker-alt mr-1 text-gray-400"></i><?= Form::e($h['ubicacion']) ?></div><?php endif; ?>
                        <?php if ($h['notas']): ?><div><?= Form::e($h['notas']) ?></div><?php endif; ?>
                        <?php if ($h['operador']): ?><div class="text-xs text-gray-500">Por <?= Form::e($h['operador']) ?></div><?php endif; ?>
                    </div>
                </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>

    <div>
        <form method="POST" action="<?= $baseUrl ?>paquetes/<?= $id ?>/estado" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 space-y-4">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-truck text-inventory mr-2"></i>Cambiar estado</h3>
            <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
            <?= Form::campo('estado', 'Nuevo estado', $paquete['estado'], ['type' => 'select', 'options' => PaqueteModel::ESTADOS]) ?>
            <?= Form::campo('ubicacion', 'Ubicación', '', ['attrs' => 'maxlength="255"']) ?>
            <?= Form::campo('notas', 'Notas del movimiento', '', ['type' => 'textarea', 'attrs' => 'maxlength="2000"', 'help' => 'Visibles para quien rastree el paquete en la web.']) ?>
            <button type="submit" class="w-full bg-inventory hover:bg-blue-600 py-2 px-4 rounded-md text-sm font-medium text-white">Guardar estado</button>
        </form>
    </div>
</div>
