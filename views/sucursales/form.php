<?php
use App\Core\Form;
$page_title = $id ? 'Editar Sucursal' : 'Nueva Sucursal'; $page_subtitle = 'Datos de la sucursal';
$v = fn(string $k) => $valores[$k] ?? '';
$txt = fn(string $k, string $label, int $max, bool $req = false) =>
    Form::campo($k, $label, $v($k), ['required' => $req, 'attrs' => 'maxlength="' . $max . '"']);
?>
<div class="max-w-3xl mx-auto px-4 py-8">
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gray-50 flex justify-between items-center">
            <h3 class="text-lg font-bold text-gray-800"><i class="fas fa-store mr-2 text-inventory"></i><?= $page_title ?></h3>
            <a href="<?= $baseUrl ?>sucursales" class="text-sm text-gray-500 font-medium"><i class="fas fa-arrow-left mr-1"></i> Volver</a>
        </div>
        <form method="POST" action="<?= $baseUrl ?>sucursales/<?= $id ? $id . '/editar' : 'crear' ?>" class="p-6 sm:p-8">
            <input type="hidden" name="_token" value="<?= Form::e($token) ?>">
            <?php include __DIR__ . '/../includes/form_errors.php'; ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <?= $txt('nombre', 'Nombre', 150, true) ?>
                <?= Form::campo('estado', 'Estado', $v('estado'), ['type' => 'select', 'options' => ['activo' => 'Activo (visible en la web)', 'inactivo' => 'Inactivo']]) ?>
                <?= $txt('pais', 'País', 100, true) ?>
                <?= $txt('ciudad', 'Ciudad', 100, true) ?>
                <div class="sm:col-span-2"><?= $txt('direccion', 'Dirección', 300, true) ?></div>
                <?= $txt('telefono', 'Teléfono', 50) ?>
                <?= Form::campo('email', 'Correo', $v('email'), ['type' => 'email', 'attrs' => 'maxlength="180"']) ?>
                <?= $txt('encargado', 'Encargado', 150) ?>
                <?= $txt('horario', 'Horario', 150) ?>
                <?= Form::campo('latitud', 'Latitud', $v('latitud'), ['type' => 'number', 'attrs' => 'min="-90" max="90" step="any"']) ?>
                <?= Form::campo('longitud', 'Longitud', $v('longitud'), ['type' => 'number', 'attrs' => 'min="-180" max="180" step="any"']) ?>
            </div>
            <div class="mt-8 pt-5 border-t border-gray-200 flex justify-end space-x-3">
                <a href="<?= $baseUrl ?>sucursales" class="bg-white py-2 px-4 border border-gray-300 rounded-md text-sm font-medium text-gray-700">Cancelar</a>
                <button type="submit" class="bg-inventory hover:bg-blue-600 py-2 px-4 rounded-md text-sm font-medium text-white">Guardar</button>
            </div>
        </form>
    </div>
</div>
