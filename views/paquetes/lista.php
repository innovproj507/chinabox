<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = 'Paquetes'; $page_subtitle = 'Rastreo y estado de los envíos';
?>
<div class="px-6 py-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-200 flex flex-wrap gap-4 justify-between items-center bg-gray-50">
            <form method="GET" action="<?= $baseUrl ?>paquetes" class="flex flex-wrap gap-2">
                <input type="text" name="q" value="<?= Form::e($q) ?>" placeholder="Tracking o cliente" class="rounded-md border border-gray-300 p-2 text-sm w-64">
                <select name="estado" class="rounded-md border border-gray-300 p-2 text-sm">
                    <option value="">Todos los estados</option>
                    <?php foreach (PaqueteModel::ESTADOS as $k => $texto): ?>
                    <option value="<?= $k ?>" <?= $estado_filtro === $k ? 'selected' : '' ?>><?= $texto ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="bg-inventory hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium"><i class="fas fa-search mr-1"></i> Buscar</button>
            </form>
            <a href="<?= $baseUrl ?>paquetes/crear" class="bg-inventory hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-plus mr-2"></i> Nuevo Paquete
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3 text-left">Tracking</th>
                        <th class="px-6 py-3 text-left">Cliente</th>
                        <th class="px-6 py-3 text-left">Ruta</th>
                        <th class="px-6 py-3 text-right">Peso (kg)</th>
                        <th class="px-6 py-3 text-center">Estado</th>
                        <th class="px-6 py-3 text-left">Registrado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($paquetes)): ?>
                    <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No hay paquetes que mostrar.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($paquetes as $p): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-mono font-bold"><a class="text-inventory" href="<?= $baseUrl ?>paquetes/<?= (int) $p['id_paquete'] ?>"><?= Form::e($p['codigo_tracking']) ?></a></td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900"><?= Form::e($p['cliente_nombre']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($p['cliente_codigo']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= Form::e(PaqueteModel::ORIGENES[$p['pais_origen']] ?? $p['pais_origen']) ?> ·
                            <?= Form::e(PaqueteModel::TRANSPORTES[$p['tipo_transporte']] ?? $p['tipo_transporte']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-right text-gray-600"><?= number_format((float) $p['peso'], 3) ?></td>
                        <td class="px-6 py-4 text-center"><?php $estado = $p['estado']; include __DIR__ . '/_estado.php'; ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap"><?= date('d/m/Y', strtotime($p['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <a href="<?= $baseUrl ?>paquetes/<?= (int) $p['id_paquete'] ?>" class="text-gray-500 bg-gray-100 p-2 rounded-lg" title="Ver y cambiar estado"><i class="far fa-eye"></i></a>
                            <a href="<?= $baseUrl ?>paquetes/<?= (int) $p['id_paquete'] ?>/editar" class="text-indigo-600 bg-indigo-50 p-2 rounded-lg ml-1" title="Editar"><i class="far fa-edit"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../includes/pagination.php'; ?>
    </div>
</div>
