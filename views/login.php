<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - ChinaBox</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { inventory: "#0EA5E9" }
                }
            }
        };
    </script>
</head>
<body class="min-h-screen flex items-center justify-center px-4" style="background: linear-gradient(135deg, #0a1642 0%, #16286b 55%, #0ea5e9 130%);">

<div class="bg-white p-8 rounded-2xl shadow-2xl w-full max-w-md">
    <div class="text-center mb-8">
        <img src="<?= rtrim($_ENV['APP_URL'] ?? '', '/') ?>/public/images/logo_chinabox.png" alt="Logo ChinaBox" class="mx-auto mb-4">
        <p class="text-gray-500 mt-2">Ingresa tus credenciales para continuar</p>
    </div>

    <?php if (!empty($flash_messages)): ?>
        <?php foreach ($flash_messages as $msg): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg relative mb-4 flex items-center" role="alert">
                <i class="fas fa-exclamation-circle mr-2"></i>
                <span class="block sm:inline"><?= $msg['message'] ?></span>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <form method="POST" action="<?= $_ENV['APP_URL'] ?? '/' ?>">
        <div class="mb-4">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="username">Usuario</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 pointer-events-none">
                    <i class="fas fa-user"></i>
                </span>
                <input class="appearance-none border border-gray-300 rounded-lg w-full py-2.5 pl-10 pr-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-inventory/30 focus:border-inventory" id="username" name="username" type="text" placeholder="Usuario" autocomplete="username" autofocus required>
            </div>
        </div>

        <div class="mb-6">
            <label class="block text-gray-700 text-sm font-bold mb-2" for="password">Contraseña</label>
            <div class="relative">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 pointer-events-none">
                    <i class="fas fa-lock"></i>
                </span>
                <input class="appearance-none border border-gray-300 rounded-lg w-full py-2.5 pl-10 pr-10 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-inventory/30 focus:border-inventory" id="password" name="password" type="password" placeholder="Contraseña" autocomplete="current-password" required>
                <button type="button" id="toggle-password" class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-inventory focus:outline-none" title="Mostrar/ocultar contraseña" aria-label="Mostrar u ocultar contraseña">
                    <i class="fas fa-eye"></i>
                </button>
            </div>
        </div>

        <button class="bg-inventory hover:bg-blue-600 w-full text-white font-bold py-2.5 px-4 rounded-lg focus:outline-none transition duration-200 flex items-center justify-center" type="submit">
            <i class="fas fa-right-to-bracket mr-2"></i> Iniciar Sesión
        </button>
    </form>
</div>

<script>
    document.getElementById('toggle-password').addEventListener('click', function () {
        const input = document.getElementById('password');
        const icon = this.querySelector('i');
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
    });
</script>

</body>
</html>
