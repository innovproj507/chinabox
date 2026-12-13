<?php
use App\Core\Form;
$page_title = 'Solicitud ' . Form::e($solicitud['codigo']); $page_subtitle = 'Datos y documentos enviados desde la web';
$id = (int) $solicitud['id'];
?>
<div class="px-6 py-4 max-w-3xl mx-auto">
    <?php include __DIR__ . '/../includes/form_errors.php'; ?>

    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6 mb-4">
        <dl class="grid grid-cols-1 md:grid-cols-2 gap-3 text-sm">
            <?php foreach ([
                'Solicitante' => $solicitud['nombre'], 'Cédula' => $solicitud['cedula'],
                'Celular' => $solicitud['celular'], 'Correo' => $solicitud['correo'],
                'Dirección' => $solicitud['direccion'] ?: '—', 'Estado' => ucfirst($solicitud['estado']),
                'Enviada' => date('d/m/Y H:i', strtotime($solicitud['created_at'])),
            ] as $etiqueta => $dato): ?>
            <div><dt class="text-xs text-gray-500"><?= $etiqueta ?></dt><dd class="text-gray-800 break-words"><?= Form::e($dato) ?></dd></div>
            <?php endforeach; ?>
        </dl>

        <h4 class="text-sm font-bold text-gray-800 mt-5 mb-2">Documentos adjuntos</h4>
        <?php $enlace = $baseUrl . 'solicitudes/casillero/' . $id . '/archivo/'; ?>
        <?php if (!$adjuntos): ?><p class="text-sm text-gray-500">La solicitud no tiene archivos.</p><?php endif; ?>
        <div class="flex flex-wrap gap-3">
            <?php if (isset($adjuntos['cedula'])): ?><a data-visor="<?= str_ends_with(strtolower($adjuntos['cedula']), '.pdf') ? 'pdf' : 'imagen' ?>" data-titulo="Cédula — <?= Form::e($solicitud['nombre']) ?>" href="<?= $enlace ?>cedula" class="px-3 py-2 text-sm rounded-md border border-gray-300 text-inventory hover:bg-gray-100"><i class="fas fa-id-card mr-1"></i>Abrir cédula</a><?php endif; ?>
            <?php if (isset($adjuntos['pdf'])): ?><a data-visor="pdf" data-titulo="Solicitud <?= Form::e($solicitud['codigo']) ?>" href="<?= $enlace ?>pdf" class="px-3 py-2 text-sm rounded-md border border-gray-300 text-inventory hover:bg-gray-100"><i class="fas fa-file-pdf mr-1"></i>Abrir solicitud (PDF)</a><?php endif; ?>
        </div>
        <?php if (isset($adjuntos['cedula']) && preg_match('/\.(jpe?g|png)$/i', $adjuntos['cedula'])): ?>
        <a data-visor="imagen" data-titulo="Cédula — <?= Form::e($solicitud['nombre']) ?>" href="<?= $enlace ?>cedula" class="inline-block cursor-zoom-in"><img src="<?= $enlace ?>cedula" alt="Cédula enviada" class="mt-3 max-w-full max-h-96 rounded-md border border-gray-200"></a>
        <?php endif; ?>
    </div>

    <?php if ($pendiente): ?>

    <?php if ($ocupado): ?>
    <div class="p-4 mb-4 text-sm bg-yellow-100 text-yellow-800 border border-yellow-200 rounded-lg">
        El código <?= Form::e($preferido) ?> (4 últimos dígitos de la cédula) ya está en uso. Se propone otro libre; puede cambiarlo.
    </div>
    <?php endif; ?>

    <?php if ($parecidos): ?>
    <div class="p-4 mb-4 text-sm bg-yellow-100 text-yellow-800 border border-yellow-200 rounded-lg">
        <p class="font-semibold mb-1">Puede que ya sea cliente (mismo correo o cédula):</p>
        <?php foreach ($parecidos as $p): ?>
        <p><a class="underline font-mono" href="<?= $baseUrl ?>clientes/<?= (int) $p['id_cliente'] ?>"><?= Form::e($p['codigo']) ?></a> — <?= Form::e(trim($p['nombre'] . ' ' . $p['apellido'])) ?></p>
        <?php endforeach; ?>
        <form method="post" action="<?= $baseUrl ?>solicitudes/casillero/<?= $id ?>/resolver" class="mt-2" onsubmit="return confirm('¿Marcar como aprobada sin crear un cliente nuevo?')">
            <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
            <input type="hidden" name="estado" value="aprobada">
            <button type="submit" class="px-3 py-1.5 text-xs font-semibold rounded-md bg-white border border-yellow-400">Ya es cliente: aprobar sin crear otro</button>
        </form>
    </div>
    <?php endif; ?>

    <form method="post" action="<?= $baseUrl ?>solicitudes/casillero/<?= $id ?>" class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
        <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <?= Form::campo('codigo', 'Código de cliente', $valores['codigo'], ['required' => true, 'attrs' => 'maxlength="7"']) ?>
            <?= Form::campo('ruc', 'Cédula / RUC', $valores['ruc']) ?>
            <?= Form::campo('nombre', 'Nombre', $valores['nombre'], ['required' => true]) ?>
            <?= Form::campo('apellido', 'Apellido', $valores['apellido']) ?>
            <?= Form::campo('email', 'Correo', $valores['email'], ['type' => 'email']) ?>
            <?= Form::campo('telefono', 'Teléfono', $valores['telefono']) ?>
        </div>
        <div class="mt-4">
            <?= Form::campo('direccion', 'Dirección', $valores['direccion'], ['type' => 'textarea']) ?>
        </div>
        <div class="mt-6 flex justify-end gap-3">
            <a href="<?= $baseUrl ?>solicitudes/casillero" class="px-4 py-2 text-sm font-medium rounded-md border border-gray-300 text-gray-700">Cancelar</a>
            <button type="submit" class="px-4 py-2 text-sm font-semibold rounded-md bg-green-600 text-white hover:bg-green-700">Aprobar y crear cliente</button>
        </div>
    </form>
    <?php else: ?>
    <a href="<?= $baseUrl ?>solicitudes/casillero" class="text-sm text-inventory hover:underline">&larr; Volver a las solicitudes</a>
    <?php endif; ?>
</div>
<?php include __DIR__ . '/../includes/visor_modal.php'; ?>
