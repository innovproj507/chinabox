<?php
use App\Core\Form;
use App\Models\PaqueteModel;
$page_title = $id ? 'Editar Tarifa' : 'Nueva Tarifa'; $page_subtitle = 'Precios y tiempos de tránsito';
$v = fn(string $k) => $valores[$k] ?? '';
$num = fn(string $k, string $label, string $paso = '0.01') =>
    Form::campo($k, $label, $v($k), ['type' => 'number', 'attrs' => 'min="0" step="' . $paso . '"']);
?>
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-tags mr-2 text-inventory"></i><?= $page_title ?></h3>
            <a href="<?= $baseUrl ?>tarifas" class="text-sm text-gray-500 font-medium"><i class="fas fa-arrow-left mr-1"></i> Volver</a>
        </div>
        <form method="POST" action="<?= $baseUrl ?>tarifas/<?= $id ? $id . '/editar' : 'crear' ?>" class="p-6 sm:p-8">
            <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
            <?php include __DIR__ . '/../includes/form_errors.php'; ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <?= Form::campo('nombre', 'Nombre', $v('nombre'), ['required' => true, 'attrs' => 'maxlength="150"']) ?>
                <?= Form::campo('estado', 'Estado', $v('estado'), ['type' => 'select', 'options' => ['activo' => 'Activo', 'inactivo' => 'Inactivo']]) ?>
                <?= Form::campo('pais_origen', 'Origen', $v('pais_origen'), ['type' => 'select', 'options' => PaqueteModel::ORIGENES]) ?>
                <?= Form::campo('transporte', 'Transporte', $v('transporte'), ['type' => 'select', 'options' => PaqueteModel::TRANSPORTES]) ?>
                <?= $num('precio_kg', 'Precio por kg ($)', '0.0001') ?>
                <?= $num('precio_cbm', 'Precio por m³ ($)', '0.0001') ?>
                <?= $num('peso_minimo', 'Peso mínimo (kg)') ?>
                <?= $num('cargo_manejo', 'Cargo por manejo ($)') ?>
                <?= Form::campo('transito_min', 'Tránsito mínimo (días)', $v('transito_min'), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" step="1"']) ?>
                <?= Form::campo('transito_max', 'Tránsito máximo (días)', $v('transito_max'), ['type' => 'number', 'required' => true, 'attrs' => 'min="0" step="1"']) ?>
                <?= $num('recargo_combustible', 'Recargo por combustible (%)') ?>
                <?= $num('tasa_aduana', 'Tasa de aduana (%)') ?>
                <?= $num('tasa_seguro', 'Tasa de seguro (%)', '0.001') ?>
            </div>
            <div class="mt-8 pt-5 border-t border-gray-200 flex justify-end space-x-3">
                <a href="<?= $baseUrl ?>tarifas" class="bg-white py-2 px-4 border border-gray-300 rounded-md text-sm font-medium text-gray-700">Cancelar</a>
                <button type="submit" class="bg-inventory hover:bg-blue-600 py-2 px-4 rounded-md text-sm font-medium text-white">Guardar</button>
            </div>
        </form>
    </div>
</div>
