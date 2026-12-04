<?php
namespace App\Controllers\Api;

use App\Core\Auth;

class AuthApiController extends ApiBase
{
    /**
     * POST /api/auth/login  {username, password}
     * Valida staff contra auth_user (hash Django pbkdf2_sha256).
     * `username` acepta el usuario o el correo (la web envía el correo).
     */
    public function login()
    {
        $b = $this->body();
        $this->required($b, ['username', 'password']);
        $login = trim((string) $b['username']);
        $this->bloquearSiExcedido('staff', $login);

        $users = $this->fetchAllRows(
            "SELECT id, username, first_name, last_name, email, password, is_staff, is_superuser
               FROM auth_user
              WHERE is_active = 1 AND (username = :u OR (email <> '' AND email = :e))",
            [':u' => $login, ':e' => $login]
        );

        foreach ($users as $user) {
            if (Auth::verifyDjangoPassword((string) $b['password'], $user['password'])) {
                $this->limpiarFallos('staff', $login);
                $this->db->prepare("UPDATE auth_user SET last_login = NOW(6) WHERE id = ?")->execute([$user['id']]);
                $this->send([
                    'id'           => (int) $user['id'],
                    'username'     => $user['username'],
                    'nombre'       => trim($user['first_name'] . ' ' . $user['last_name']),
                    'email'        => $user['email'],
                    'is_staff'     => (bool) $user['is_staff'],
                    'is_superuser' => (bool) $user['is_superuser'],
                    // Rol en la web: superusuario → admin, staff → operator, resto → sin acceso al panel.
                    'rol'          => $user['is_superuser'] ? 'admin' : ($user['is_staff'] ? 'operator' : null),
                ]);
            }
        }

        $this->registrarFallo('staff', $login);
        $this->error(401, 'Credenciales incorrectas');
    }
}
