<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = 'Cotizaciones'; $page_subtitle = 'Solicitadas desde la web (solo consulta)';
?>
<div class="px-6 py-4">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="p-6 border-b border-gray-200 bg-gray-50">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-calculator text-inventory mr-2"></i>Cotizaciones</h3>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr class="text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th class="px-6 py-3 text-left">Código</th>
                        <th class="px-6 py-3 text-left">Solicitante</th>
                        <th class="px-6 py-3 text-left">Ruta</th>
                        <th class="px-6 py-3 text-left">Mercancía</th>
                        <th class="px-6 py-3 text-left">Medidas (L × An × Al)</th>
                        <th class="px-6 py-3 text-right">Valor declarado</th>
                        <th class="px-6 py-3 text-left">Fecha</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php if (empty($filas)): ?>
                    <tr><td colspan="7" class="px-6 py-8 text-center text-sm text-gray-500">No hay cotizaciones.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($filas as $f): ?>
                    <tr class="hover:bg-gray-50">
                        <td class="px-6 py-4 text-sm font-mono font-bold text-gray-500"><?= Form::e($f['codigo']) ?></td>
                        <td class="px-6 py-4">
                            <div class="text-sm font-bold text-gray-900"><?= Form::e($f['nombre']) ?></div>
                            <div class="text-xs text-gray-500"><?= Form::e($f['correo']) ?></div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600">
                            <?= Form::e(PaqueteModel::ORIGENES[$f['pais_origen']] ?? $f['pais_origen']) ?> ·
                            <?= Form::e(PaqueteModel::TRANSPORTES[$f['tipo_transporte']] ?? $f['tipo_transporte']) ?>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= Form::e($f['tipo_mercancia'] ?: '—') ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?= Form::e($f['largo'] ?? '—') ?> × <?= Form::e($f['ancho'] ?? '—') ?> × <?= Form::e($f['alto'] ?? '—') ?></td>
                        <td class="px-6 py-4 text-sm text-right text-gray-600"><?= $f['valor_declarado'] !== null ? '$' . number_format((float) $f['valor_declarado'], 2) : '—' ?></td>
                        <td class="px-6 py-4 text-sm text-gray-600 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime($f['created_at'])) ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php include __DIR__ . '/../includes/pagination.php'; ?>
    </div>
</div>
