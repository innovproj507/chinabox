<?php if (!empty($errores)): ?>
<div class="p-4 mb-6 text-sm bg-red-100 text-red-800 border border-red-200 rounded-lg" role="alert">
    <?php foreach ($errores as $error): ?>
        <p><i class="fas fa-exclamation-circle mr-2"></i><?= \App\Core\Form::e($error) ?></p>
    <?php endforeach; ?>
</div>
<?php endif; ?>
