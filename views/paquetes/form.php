<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = $id ? 'Editar Paquete' : 'Nuevo Paquete'; $page_subtitle = 'Datos del envío';
$v = fn(string $k) => $valores[$k] ?? '';
$opcionesSucursal = ['' => '— Sin asignar —'];
foreach ($sucursales as $s) {
    $opcionesSucursal[$s['id_sucursal']] = $s['nombre'] . ($s['estado'] !== 'activo' ? ' (inactiva)' : '');
}
$clienteTexto = $cliente ? $cliente['codigo'] . ' — ' . trim(($cliente['nombre'] ?? '') . ' ' . ($cliente['apellido'] ?? '')) : '';
?>
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-box mr-2 text-inventory"></i><?= $page_title ?></h3>
            <a href="<?= $baseUrl ?>paquetes<?= $id ? '/' . $id : '' ?>" class="text-sm text-gray-500 font-medium"><i class="fas fa-arrow-left mr-1"></i> Volver</a>
        </div>
        <form method="POST" action="<?= $baseUrl ?>paquetes/<?= $id ? $id . '/editar' : 'crear' ?>" class="p-6 sm:p-8">
            <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
            <?php include __DIR__ . '/../includes/form_errors.php'; ?>

            <div class="mb-6 relative">
                <label for="buscar_cliente" class="block text-sm font-medium text-gray-700 mb-1">Cliente <span class="text-red-500">*</span></label>
                <input type="hidden" name="id_cliente" id="id_cliente" value="<?= Form::e($v('id_cliente')) ?>">
                <input type="text" id="buscar_cliente" value="<?= Form::e($clienteTexto) ?>" autocomplete="off" required
                       placeholder="Escriba código, nombre o correo" class="w-full rounded-md border-gray-300 shadow-sm sm:text-sm border p-2">
                <div id="resultados_cliente" class="hidden absolute z-20 w-full bg-white border border-gray-200 rounded-md shadow-lg max-h-64 overflow-y-auto"></div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <?= Form::campo('codigo_tracking', 'Código de tracking', $v('codigo_tracking'), [
                    'required' => (bool) $id, 'attrs' => 'maxlength="30"',
                ] + ($id ? [] : ['help' => 'Déjelo vacío para generarlo automáticamente.'])) ?>
                <?= Form::campo('id_sucursal', 'Sucursal', $v('id_sucursal'), ['type' => 'select', 'options' => $opcionesSucursal]) ?>
                <?= Form::campo('pais_origen', 'Origen', $v('pais_origen'), ['type' => 'select', 'options' => PaqueteModel::ORIGENES]) ?>
                <?= Form::campo('tipo_transporte', 'Transporte', $v('tipo_transporte'), ['type' => 'select', 'options' => PaqueteModel::TRANSPORTES]) ?>
                <?= Form::campo('peso', 'Peso (kg)', $v('peso'), ['type' => 'number', 'attrs' => 'min="0" step="0.001"']) ?>
                <?= Form::campo('volumen', 'Volumen (m³)', $v('volumen'), ['type' => 'number', 'attrs' => 'min="0" step="0.0001"']) ?>
                <?= Form::campo('tipo_mercancia', 'Tipo de mercancía', $v('tipo_mercancia'), ['attrs' => 'maxlength="150"']) ?>
                <?= Form::campo('valor_declarado', 'Valor declarado ($)', $v('valor_declarado'), ['type' => 'number', 'attrs' => 'min="0" step="0.01"']) ?>
                <?= Form::campo('fecha_estimada_llegada', 'Llegada estimada', $v('fecha_estimada_llegada'), ['type' => 'date']) ?>
                <?php if ($id): ?>
                    <?= Form::campo('fecha_llegada', 'Fecha de llegada', $v('fecha_llegada'), ['type' => 'date']) ?>
                <?php else: ?>
                    <?= Form::campo('estado', 'Estado inicial', $v('estado'), ['type' => 'select', 'options' => PaqueteModel::ESTADOS]) ?>
                <?php endif; ?>
                <div class="sm:col-span-2"><?= Form::campo('descripcion', 'Descripción', $v('descripcion'), ['type' => 'textarea']) ?></div>
                <div class="sm:col-span-2"><?= Form::campo('notas', 'Notas del paquete', $v('notas'), ['type' => 'textarea', 'help' => 'La API también entrega este campo a la web: no escriba aquí datos privados.']) ?></div>
                <label class="flex items-center text-sm text-gray-700">
                    <input type="checkbox" name="seguro" value="1" class="mr-2" <?= !empty($valores['seguro']) ? 'checked' : '' ?>> Con seguro
                </label>
            </div>

            <div class="mt-8 pt-5 border-t border-gray-200 flex justify-end space-x-3">
                <a href="<?= $baseUrl ?>paquetes<?= $id ? '/' . $id : '' ?>" class="bg-white py-2 px-4 border border-gray-300 rounded-md text-sm font-medium text-gray-700">Cancelar</a>
                <button type="submit" class="bg-inventory hover:bg-blue-600 py-2 px-4 rounded-md text-sm font-medium text-white">Guardar</button>
            </div>
        </form>
    </div>
</div>

<?php ob_start(); ?>
<script>
(function () {
    const input = document.getElementById('buscar_cliente');
    const idCliente = document.getElementById('id_cliente');
    const caja = document.getElementById('resultados_cliente');
    let temporizador, consulta = 0;

    function mensaje(texto) {
        const d = document.createElement('div');
        d.className = 'px-4 py-3 text-sm text-gray-500';
        d.textContent = texto;
        caja.replaceChildren(d);
        caja.classList.remove('hidden');
    }

    input.addEventListener('input', function () {
        idCliente.value = '';
        clearTimeout(temporizador);
        const q = input.value.trim();
        const actual = ++consulta;
        if (q.length < 2) { caja.classList.add('hidden'); return; }

        temporizador = setTimeout(() => {
            fetch(<?= json_encode($baseUrl . 'buscar-clientes?q=') ?> + encodeURIComponent(q))
                .then(r => r.json())
                .then(clientes => {
                    if (actual !== consulta) return;
                    if (!clientes.length) { mensaje('No se encontraron clientes activos'); return; }
                    caja.replaceChildren(...clientes.map(c => {
                        const item = document.createElement('button');
                        item.type = 'button';
                        item.className = 'block w-full text-left px-4 py-2 text-sm text-gray-700 hover:bg-gray-100';
                        item.textContent = c.codigo + ' — ' + c.nombre + (c.email ? ' (' + c.email + ')' : '');
                        item.addEventListener('click', () => {
                            idCliente.value = c.id;
                            input.value = c.codigo + ' — ' + c.nombre;
                            caja.classList.add('hidden');
                        });
                        return item;
                    }));
                    caja.classList.remove('hidden');
                })
                .catch(() => mensaje('Error al buscar'));
        }, 250);
    });

    document.addEventListener('click', e => {
        if (e.target !== input && !caja.contains(e.target)) caja.classList.add('hidden');
    });
})();
</script>
<?php $extra_js = ob_get_clean(); ?>
