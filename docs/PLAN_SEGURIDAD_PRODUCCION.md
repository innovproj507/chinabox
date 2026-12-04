# Plan de seguridad — producción (`app.chinabox507.com`)

Basado en una revisión **de solo lectura** del VPS (31.220.53.118, AlmaLinux + Plesk) el 2026-12-04.
**Nada de esto se ha aplicado.** Cada fase pide un visto bueno explícito antes de tocar el servidor.

> Este archivo es de planificación: no debe desplegarse al servidor (con la Fase 2 aplicada quedaría
> inaccesible igualmente, pero no hay razón para subirlo).

## 1. Cómo está montado hoy (hechos verificados)

- `nginx` (Plesk) hace proxy de **todo** a Apache (`127.0.0.1:7081`); Apache aplica el `.htaccess` y PHP 8.2 corre por PHP-FPM como usuario `chinabox`.
- Raíz web = la carpeta del proyecto completa: `/var/www/vhosts/chinabox507.com/app.chinabox507.com/` (no `public/`).
- El `.htaccess` actual solo reescribe a `index.php` lo que **no existe como archivo**; todo archivo existente se sirve tal cual.
- Los assets del sistema se piden como `/public/images/...` (vistas `sidebar.php`, `login.php`).
- `mod_remoteip` está activo con `RemoteIPInternalProxy 127.0.0.1` → `REMOTE_ADDR` en PHP es la IP real del visitante (importante para el límite de intentos y `API_ALLOWED_IPS`).
- MySQL escucha solo en `127.0.0.1`. PHP: `display_errors=Off`, `open_basedir` acotado al vhost. Cookie de sesión del sistema: `Secure; HttpOnly; SameSite=Lax`. `fail2ban` activo (13 jails). Sesiones en `storage/sessions` (299 archivos, todos `600`).

## 2. Hallazgos

| # | Sev. | Hallazgo | Evidencia |
|---|------|----------|-----------|
| H1 | Alta | `get_invoice.php` (script de depuración con acceso a BD) ejecutable desde internet | `GET /get_invoice.php` → 500 (se ejecuta) |
| H2 | Alta | Los `.php` internos se ejecutan directo por URL (`src/…`, `views/login.php`, `vendor/autoload.php`) | 200 con salida vacía / HTML parcial |
| H3 | Media | Archivos de proyecto descargables: `composer.json`, `composer.lock`, `CLAUDE.md`, `.gitignore`, `chinabox.code-workspace`, `vendor/composer/installed.json`, `venv/pyvenv.cfg` | 200 con contenido (revela arquitectura y versiones de dependencias) |
| H4 | Media | `.env` con permisos `644` (legible por otros usuarios del servidor; el servidor aloja ~15 sitios) | `stat` |
| H5 | Media | Se quedaron en la raíz web restos que no deben estar: `venv/` (Python de la migración Django, sin procesos que lo usen), `CLAUDE.md`, `.code-workspace`, `get_invoice.php` | `ls` |
| H6 | Baja | `.env` de producción con `APP_ENV=development` y `DIRECT_PRINT_ENABLED=true` (impresión directa es solo Windows; en Linux no hace nada útil) | `.env` |
| H7 | Baja | `expose_php=On` (cabecera `X-Powered-By: PHP/8.2.36`), `session.use_strict_mode=0` a nivel PHP | `php.ini` del dominio |
| H8 | Baja | Sin cabeceras de seguridad HTTP (HSTS, X-Frame-Options, X-Content-Type-Options, Referrer-Policy) | `curl -I` |
| S1 | Media* | SSH con `PermitRootLogin yes` y `PasswordAuthentication yes` | `sshd -T` |
| S2 | Media* | FTP en claro (puerto 21, xinetd/proftpd) | `ss -ltnp` |
| S3 | Media* | 30 actualizaciones de seguridad pendientes | `dnf updateinfo` |

\* S1–S3 son del **servidor compartido** (afectan a todos los sitios que aloja), no solo a ChinaBox: requieren tu decisión aparte (Fase 5).

## 3. Fases

### Fase 0 — Preparación (sin impacto)

1. Ventana de baja actividad (el sistema factura/imprime en horario de oficina).
2. Respaldo del código y de la BD:
   ```bash
   cd /var/www/vhosts/chinabox507.com
   tar czf /root/backup_chinabox_app_$(date +%F).tgz app.chinabox507.com
   mysqldump --single-transaction chinabox507_fac | gzip > /root/backup_chinabox507_fac_$(date +%F).sql.gz   # con credenciales de root/Plesk
   ```
3. Dejar una sesión SSH abierta mientras se hacen los cambios (por si hay que revertir).

### Fase 1 — Limpieza y permisos (riesgo ~nulo, resuelve H1 en parte, H4, H5)

```bash
cd /var/www/vhosts/chinabox507.com/app.chinabox507.com
mkdir -p /root/chinabox_retirado_$(date +%F)
# Mover (no borrar) lo que no debe estar en la raíz web:
mv get_invoice.php CLAUDE.md chinabox.code-workspace venv /root/chinabox_retirado_$(date +%F)/
chown chinabox:psacln .env && chmod 600 .env
chmod 700 storage/sessions
```
- Si `.env` pasa a `600`, PHP-FPM (usuario `chinabox`) lo sigue leyendo. Verificar que el login funciona.
- `get_invoice.php` es un script local de depuración (`php get_invoice.php`); no se usa en producción.

### Fase 2 — `.htaccess` de lista blanca (resuelve H1, H2, H3)

Idea: **solo `/public/` y `/.well-known/` se sirven como archivos**; todo lo demás, exista o no, lo resuelve el enrutador (`index.php`), que responde 404 a lo desconocido. Así no se puede alcanzar `src/`, `views/`, `vendor/`, `composer.*`, etc., aunque alguien los deje en la carpeta.

`/var/www/vhosts/chinabox507.com/app.chinabox507.com/.htaccess` (reemplaza al actual):
```apache
Options -Indexes -MultiViews
ServerSignature Off

# Defensa en profundidad: nunca servir estos tipos aunque la reescritura fallara
<FilesMatch "(^\.|\.(env|sql|md|lock|json|log|bak|phpbk|ini|cfg|workspace|ya?ml|sh)$)">
    Require all denied
</FilesMatch>

RewriteEngine On

# Todo lo que NO esté bajo /public/ o /.well-known/ lo atiende el enrutador
RewriteCond %{REQUEST_URI} !^/(public|\.well-known)/
RewriteRule ^(?!index\.php$) index.php [QSA,L]

# Bajo /public/ o /.well-known/: servir el archivo si existe; si no, al enrutador (404 de la app)
RewriteCond %{REQUEST_FILENAME} !-f
RewriteCond %{REQUEST_FILENAME} !-d
RewriteRule ^ index.php [QSA,L]
```
Y `public/.htaccess` (los assets nunca deben ejecutar PHP):
```apache
<FilesMatch "\.php$">
    Require all denied
</FilesMatch>
```
**Aplicación:** `cp .htaccess .htaccess.bak` → escribir el nuevo → probar de inmediato (sección 4). Un error de sintaxis en `.htaccess` da 500 a todo el sistema, por eso el respaldo y la sesión SSH abierta.

**Rollback:** `cp .htaccess.bak .htaccess` (efecto inmediato, sin reiniciar nada).

> `.htaccess` no se puede probar en local (Laragon aquí usa nginx). Se prueba directamente en producción con el checklist de la sección 4.

### Fase 3 — Configuración de la app y PHP (H6, H7, H8)

1. `.env` de producción: `APP_ENV=production` (el código hoy no lo lee, es solo coherencia) y `DIRECT_PRINT_ENABLED=false`.
   - **Confirmar contigo** antes: ¿alguien imprime desde el servidor? En Linux el flujo `SumatraPDF.exe` no puede funcionar.
2. Plesk → *Dominios → app.chinabox507.com → Ajustes de PHP*: `expose_php = Off`.
3. Cambio de código (local, desplegar después): en `src/Core/Session.php` añadir `ini_set('session.use_strict_mode', '1');` junto a los otros `ini_set`.
4. Cabeceras de seguridad (se añaden al `.htaccess` con `mod_headers`, si está activo; verificar con `httpd -M | grep headers`):
   ```apache
   <IfModule mod_headers.c>
       Header always set X-Content-Type-Options "nosniff"
       Header always set X-Frame-Options "SAMEORIGIN"
       Header always set Referrer-Policy "strict-origin-when-cross-origin"
       Header always set Strict-Transport-Security "max-age=31536000"
   </IfModule>
   ```
   No se añade CSP todavía: las vistas cargan scripts de `cdn.tailwindcss.com`, `cdnjs` y `jsdelivr` y tienen JS inline; una CSP estricta las rompería. Queda como mejora posterior.
   `HSTS` solo si el sitio se va a servir siempre por HTTPS (ya es así).

### Fase 4 — Desplegar la API (cambio de esquema en producción)

Solo después de las Fases 1–3 (para que la API nueva no quede expuesta por los mismos huecos).

1. Respaldo de BD (Fase 0, paso 2) **inmediatamente antes**.
2. Aplicar **una sola vez**, en este orden: `database/001_api_tables.sql`, `database/002_api_seguridad.sql`.
   - `001` hace `ALTER TABLE tbl_clientes ADD COLUMN password_hash` (no destructivo; es nullable).
   - Los `.sql` no deben quedar en la raíz web tras aplicarlos (la Fase 2 ya los bloquea, pero retirarlos igual).
3. Subir el código (`src/Controllers/Api/`, `src/routes.php`, `src/Core/{Auth,Router}.php`, `index.php`). Excluir `database/`, `docs/`, `CLAUDE.md`, `.env`.
4. `.env` de producción: añadir `CHINABOX_API_KEY=` con una llave **nueva** (`openssl rand -hex 24`; la de local no se reutiliza) y, **después de verificar `REMOTE_ADDR`**, `API_ALLOWED_IPS=<IP del servidor de la web>`.
   - Verificación previa de `REMOTE_ADDR`: hacer un login fallido a `/api/auth/login` **sin** campo `ip` y comprobar en `tbl_api_intentos.ip` que aparece la IP real (no `127.0.0.1`).
5. La web que consuma la API debe usar `https://app.chinabox507.com/api` y la misma llave. El `ApiClient` ya se niega a usar `http://` fuera de local.
6. Pendiente de definir: la web de producción (`47.253.85.46`, Laravel) es otra aplicación; hasta tener acceso a su código no se sabe qué endpoints espera. La API actual está diseñada para `web_chinabox`.

### Fase 5 — Servidor compartido (decisión tuya; afecta a otros sitios)

| Ítem | Acción propuesta | Riesgo de hacerlo |
|------|------------------|-------------------|
| S1 SSH | Tras confirmar que entras con llave desde tu equipo: `PermitRootLogin prohibit-password` y `PasswordAuthentication no` en `/etc/ssh/sshd_config`; `sshd -t` y recargar sin cerrar la sesión actual | Quedarte fuera si la llave falla (mitigación: sesión abierta + probar una segunda conexión antes de cerrar) |
| S2 FTP | Pasar a SFTP o FTPS y cerrar el 21 si nadie lo usa | Algún sitio/cliente que suba por FTP dejaría de poder hacerlo |
| S3 Actualizaciones | `dnf update --security` en ventana de mantenimiento, con snapshot | Reinicio de servicios; afecta a todos los sitios |

## 4. Checklist de verificación (tras cada fase)

Resultado esperado después de las Fases 1–2 (`curl -sk -o /dev/null -w "%{http_code}"`):

| URL | Esperado |
|-----|----------|
| `/` (login) | 200 |
| `/dashboard` sin sesión | 302 → `/` |
| `/public/images/logo_chinabox.png` | 200 |
| `/composer.json`, `/composer.lock`, `/.gitignore`, `/CLAUDE.md` | 404 (o 403) |
| `/get_invoice.php`, `/src/Core/Auth.php`, `/views/login.php`, `/vendor/autoload.php` | 404 |
| `/venv/pyvenv.cfg`, `/vendor/composer/installed.json` | 404 |
| `/.env`, `/storage/sessions/`, `/.git/config` | 403 o 404 |
| `/public/` (listado) | 403 o 404 |
| `/.well-known/acme-challenge/x` | 404 (no 500); renovación de certificado Plesk intacta |

Funcional: iniciar sesión, listar facturas, abrir el PDF de una factura y exportar Excel (los tres flujos que más tocan rutas y archivos).

Cabeceras (Fase 3): `curl -skI https://app.chinabox507.com/` debe mostrar las cuatro cabeceras y ya no `X-Powered-By`.

## 5. Rollback

- Fase 1: `mv` de vuelta desde `/root/chinabox_retirado_<fecha>/`; `chmod 644 .env` si algo no leyera la configuración.
- Fases 2–3: `cp .htaccess.bak .htaccess`.
- Fase 4: restaurar `mysqldump` (el `ALTER` y las tablas nuevas no afectan a las existentes) y volver al código anterior desde `backup_chinabox_app_<fecha>.tgz`.

## 6. Lo que necesito de ti

1. **Visto bueno por fase** (propongo ejecutar 0 → 1 → 2 → 3 en una misma ventana corta y dejar 4 y 5 para después).
2. ¿Se imprime desde el servidor (`DIRECT_PRINT_ENABLED`)? Si no, lo apago.
3. ¿Quién más sube archivos por FTP a este servidor? (decide S2).
4. Para la Fase 4: acceso al código de la web de `47.253.85.46` (SSH o una copia) para ajustar los endpoints a lo que realmente usa.
