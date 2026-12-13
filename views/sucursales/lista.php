<?php
use App\Core\Form;
$page_title = 'Sucursales'; $page_subtitle = 'Puntos de atención que se muestran en la web';
?>
<div class="px-6 py-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center bg-gray-50">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-store text-inventory mr-2"></i>Sucursales</h3>
            <a href="<?= $baseUrl ?>sucursales/crear" class="bg-inventory hover:bg-blue-600 text-white px-4 py-2 rounded-lg text-sm font-medium flex items-center shadow-sm">
                <i class="fas fa-plus mr-2"></i> Nueva Sucursal
            </a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3 text-left">Sucursal</th>
                        <th class="px-6 py-3 text-left">Ubicación</th>
                        <th class="px-6 py-3 text-left">Contacto</th>
                        <th class="px-6 py-3 text-center">Estado</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($sucursales)): ?>
                    <tr><td colspan="5" class="px-6 py-8 text-center text-sm text-gray-500">No hay sucursales registradas.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($sucursales as $s): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900"><?= Form::e($s['nombre']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($s['encargado']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div><?= Form::e($s['ciudad']) ?>, <?= Form::e($s['pais']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($s['direccion']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div><?= Form::e($s['telefono']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($s['email']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $s['estado'] === 'activo' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= Form::e(ucfirst($s['estado'])) ?></span>
                        </td>
                        <td class="px-6 py-4 text-right">
                            <a href="<?= $baseUrl ?>sucursales/<?= (int) $s['id_sucursal'] ?>/editar" class="text-indigo-600 bg-indigo-50 p-2 rounded-lg" title="Editar"><i class="far fa-edit"></i></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../includes/pagination.php'; ?>
    </div>
</div>
