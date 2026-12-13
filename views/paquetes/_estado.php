<?php
// Etiqueta de estado de un paquete. Requiere $estado.
$color = ['entregado' => 'bg-green-100 text-green-800', 'cancelado' => 'bg-red-100 text-red-800',
          'recibido' => 'bg-blue-50 text-blue-600', 'en_bodega' => 'bg-blue-50 text-blue-600'][$estado] ?? 'bg-yellow-100 text-yellow-800';
?>
<span class="px-2 py-1 inline-flex text-xs font-semibold rounded-full whitespace-nowrap <?= $color ?>"><?= \App\Core\Form::e(\App\Models\PaqueteModel::ESTADOS[$estado] ?? $estado) ?></span>
