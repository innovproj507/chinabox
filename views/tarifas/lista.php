<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = 'Tarifas'; $page_subtitle = 'Tarifas de envío que usa la web para cotizar';
?>
<div class="px-6 py-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center bg-gray-50">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-tags text-inventory mr-2"></i>Tarifas de envío</h3>
            <a href="<?= $baseUrl ?>tarifas/crear" class="bg-inventory hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-plus mr-2"></i> Nueva Tarifa
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3 text-left">Nombre</th>
                        <th class="px-6 py-3 text-left">Ruta</th>
                        <th class="px-6 py-3 text-right">Precio kg</th>
                        <th class="px-6 py-3 text-right">Precio m³</th>
                        <th class="px-6 py-3 text-center">Tránsito (días)</th>
                        <th class="px-6 py-3 text-center">Estado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($tarifas)): ?>
                    <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No hay tarifas registradas.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($tarifas as $t): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-bold text-gray-900"><?= Form::e($t['nombre']) ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= Form::e(PaqueteModel::ORIGENES[$t['pais_origen']] ?? $t['pais_origen']) ?> ·
                            <?= Form::e(PaqueteModel::TRANSPORTES[$t['transporte']] ?? $t['transporte']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-right font-bold text-inventory">$<?= number_format((float) $t['precio_kg'], 2) ?></td>
                        <td class="px-6 py-4 text-sm text-right text-gray-600">$<?= number_format((float) $t['precio_cbm'], 2) ?></td>
                        <td class="px-6 py-4 text-sm text-center text-gray-600"><?= (int) $t['transito_min'] ?> – <?= (int) $t['transito_max'] ?></td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $t['estado'] === 'activo' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= Form::e(ucfirst($t['estado'])) ?></span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="<?= $baseUrl ?>tarifas/<?= (int) $t['id_tarifa'] ?>/editar" class="text-indigo-600 bg-indigo-50 p-2 rounded-lg" title="Editar"><i class="far fa-edit"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../includes/pagination.php'; ?>
    </div>
</div>
