<?php
use App\Core\Form;
$page_title = 'Solicitudes de casillero'; $page_subtitle = 'Enviadas desde la web';
$color = ['aprobada' => 'bg-green-100 text-green-800', 'rechazada' => 'bg-red-100 text-red-800'];
?>
<div class="px-6 py-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-inbox text-inventory mr-2"></i>Solicitudes de casillero</h3>
            <p class="text-xs text-gray-500 mt-1">Pulse «Ver» para revisar los datos y los documentos adjuntos.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3 text-left">Código</th>
                        <th class="px-6 py-3 text-left">Solicitante</th>
                        <th class="px-6 py-3 text-left">Contacto</th>
                        <th class="px-6 py-3 text-left">Dirección y archivos</th>
                        <th class="px-6 py-3 text-center">Estado</th>
                        <th class="px-6 py-3 text-left">Fecha</th>
                        <th class="px-6 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($filas)): ?>
                    <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No hay solicitudes.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($filas as $f): ?>
                    <tr class="hover:bg-gray-50 align-top">
                        <td class="px-6 py-4 text-sm font-mono font-bold text-gray-500"><?= Form::e($f['codigo']) ?></td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900"><?= Form::e($f['nombre']) ?></div>
                            <div class="text-xs text-gray-500">Cédula: <?= Form::e($f['cedula']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <div><?= Form::e($f['celular']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($f['correo']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 max-w-xs break-all">
                            <div><?= Form::e($f['direccion'] ?: '—') ?></div>
                            <div class="text-xs mt-1 space-x-3">
                                <?php if ($f['cedula_url']): ?><a class="text-inventory hover:underline" data-visor="<?= str_ends_with(strtolower($f['cedula_url']), '.pdf') ? 'pdf' : 'imagen' ?>" data-titulo="Cédula — <?= Form::e($f['nombre']) ?>" href="<?= $baseUrl ?>solicitudes/casillero/<?= (int) $f['id'] ?>/archivo/cedula"><i class="fas fa-id-card mr-1"></i>Cédula</a><?php endif; ?>
                                <?php if ($f['pdf_url']): ?><a class="text-inventory hover:underline" data-visor="pdf" data-titulo="Solicitud <?= Form::e($f['codigo']) ?>" href="<?= $baseUrl ?>solicitudes/casillero/<?= (int) $f['id'] ?>/archivo/pdf"><i class="fas fa-file-pdf mr-1"></i>PDF</a><?php endif; ?>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span class="px-2 py-1 text-xs font-semibold rounded-full <?= $color[$f['estado']] ?? 'bg-yellow-100 text-yellow-800' ?>"><?= Form::e(ucfirst($f['estado'])) ?></span>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($f['created_at'])) ?></td>
                        <td class="px-6 py-4 text-right whitespace-nowrap">
                            <a href="<?= $baseUrl ?>solicitudes/casillero/<?= (int) $f['id'] ?>" class="inline-block px-3 py-1.5 text-xs font-semibold rounded-md border border-gray-300 text-gray-700 hover:bg-gray-100">Ver</a>
                            <?php if ($f['estado'] === 'pendiente'): ?>
                            <a href="<?= $baseUrl ?>solicitudes/casillero/<?= (int) $f['id'] ?>" class="inline-block px-3 py-1.5 text-xs font-semibold rounded-md bg-green-600 text-white hover:bg-green-700">Aprobar</a>
                            <form method="post" action="<?= $baseUrl ?>solicitudes/casillero/<?= (int) $f['id'] ?>/resolver" class="inline" onsubmit="return confirm('¿Rechazar esta solicitud?')">
                                <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
                                <input type="hidden" name="estado" value="rechazada">
                                <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-md bg-red-50 text-red-700 hover:bg-red-100">Rechazar</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../includes/pagination.php'; ?>
    </div>
</div>
<?php include __DIR__ . '/../includes/visor_modal.php'; ?>
