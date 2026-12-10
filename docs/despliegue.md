# Despliegue seguro en un VPS o hosting

Lista para montar Bienestapp. Después de configurar el `.env` del servidor, corre
`php artisan seguridad:verificar`: termina con error mientras quede algún punto crítico.

## 1. Servidor

- PHP 8.3+ con las extensiones habituales de Laravel, MySQL/MariaDB, Nginx o Apache y Node solo para compilar.
- HTTPS obligatorio (Let's Encrypt o el que ofrezca el proveedor). La app envía HSTS cuando la conexión es segura.
- Que el servidor web apunte a `public/` (nunca a la raíz del proyecto, para no exponer `.env`).
- Detrás de un proxy (Nginx, Cloudflare, balanceador): `TRUSTED_PROXIES` con sus IPs, o `*` si solo el proxy llega al servidor.
- Firewall: solo 80/443 y SSH (idealmente con llave). La base de datos no debe aceptar conexiones desde internet.

## 2. `.env` de producción

Parte de `.env.example` y cambia: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://...`, `LOG_LEVEL=warning`,
base de datos propia (usuario con permisos solo sobre esa base), `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`,
`OTP_PEPPER` y `APP_KEY` nuevos (`php artisan key:generate`; no reutilices los de desarrollo), `PANEL_REGISTRO_ABIERTO=false`,
`ACCESO_DEMO=false`. El `.env` nunca se sube al repositorio (el `.gitignore` ya excluye `.env`, `.env.*` y `.env copy`).
Si alguna vez estuvo en un lugar compartido, rota sus claves.

## 3. Correo (verificación y contraseñas)

1. Configura un SMTP real (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`).
   Usa un remitente de tu dominio (`MAIL_FROM_ADDRESS`) y configura SPF y DKIM en el DNS para evitar el spam.
   Con Namecheap Private Email: `MAIL_HOST=mail.privateemail.com`, `MAIL_PORT=465`, `MAIL_SCHEME=smtps`,
   `MAIL_USERNAME` y `MAIL_FROM_ADDRESS` con el mismo buzón (`informaciones@raentech.cl`). La contraseña va solo en el `.env` del servidor.
   DNS en Cloudflare: MX `mx1`/`mx2.privateemail.com`, SPF `include:spf.privateemail.com`, DKIM `privateemail._domainkey` y DMARC (`p=none` al empezar).
2. Prueba: `php artisan correo:probar tu@correo.cl`.
3. Los correos de verificación y de «elegir contraseña» ya salen en español (`AppServiceProvider`).
   Los enlaces vencen: verificación 60 min (`auth.verification.expire`), contraseña según `config/auth.php`.

## 4. Cuentas

- El registro público (`/register`) no existe; responde 404. Tampoco hay passkeys: se entra con correo y contraseña.
- **Roles:** `administrador` (gestiona cuentas y catálogos; no tiene ficha profesional, así que no ve casos ni datos clínicos),
  supervisor (profesional con `es_supervisor`) y profesional.
- **Primera cuenta:** `php artisan panel:crear-administrador correo@dominio.cl "Nombre Apellido"`. Solo funciona mientras no
  exista ningún administrador y envía el enlace para elegir la contraseña.
- **Gestión de cuentas:** el administrador usa Panel > Usuarios (crear con invitación por correo, desactivar y reactivar, dar o
  quitar supervisor, restablecer el 2FA, reenviar el enlace) y Panel > Auditoría (quién hizo qué y cuándo, tabla `auditoria_cuentas`).
  El sistema no deja desactivar la propia cuenta ni al último administrador activo.
- **Acceso excepcional a casos:** el administrador no ve casos por defecto. Desde su dashboard puede abrir un acceso de solo
  lectura indicando un motivo (mínimo 20 caracteres); dura `PANEL_ACCESO_EXCEPCIONAL_MINUTOS` (60 por defecto), se puede terminar
  antes y no se abre otro mientras haya uno vigente. Quedan en la auditoría la apertura, cada caso consultado y el cierre. Las
  notas, llamadas, orientaciones e identidad siguen reservadas al profesional asignado, y el registro por persona no se incluye.
- **2FA obligatorio** para administradores y supervisores: hasta confirmarlo, el panel los redirige a Ajustes > Seguridad.
- Una cuenta con `desactivado_at` no puede iniciar sesión, y si estaba conectada se le cierra la sesión.
- Crea cada profesional con:
  `php artisan panel:crear-profesional correo@dominio.cl "Nombre Apellido" --registro-sis=XXXX [--supervisor] [--cupo=10]`.
- Crea cada empresa o escuela con `php artisan organizacion:crear "Nombre" empresa|escuela` y entrega su código de invitación a las personas.
  Se envía un correo para que elija su contraseña; usar ese enlace también verifica el correo.
- Una ficha **sin validar** (`validado_at` vacío; opción `--sin-validar`) no ve casos, turnos ni métricas: el sistema la trata
  como cuenta sin ficha.
- En el servidor corre solo `php artisan migrate --force` y, la primera vez, `php artisan db:seed --force`: en producción
  carga **solo los catálogos**. Nunca se crean cuentas demo (`@example.com`).
- Pide a los supervisores activar la autenticación en dos pasos (Configuración → Seguridad).

## 5. Tareas y colas

- Cron cada minuto: `* * * * * cd /ruta && php artisan schedule:run >> /dev/null 2>&1`.
- Worker de colas bajo Supervisor o systemd: `php artisan queue:work --tries=3`.
- Tras cada despliegue: `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`,
  `php artisan config:cache route:cache view:cache`.

## 6. App móvil

La app móvil (`bienestapp-movil`) ingresa y se registra con un código que llega **por correo** (ya no hay SMS): el correo queda
validado cuando la persona escribe ese código. Eso exige un SMTP real y el worker de colas (sección 5): sin worker los códigos no salen.

- El registro pide además nombre, RUT (con dígito verificador) y teléfono, todos obligatorios.
- Compila la app con `EXPO_PUBLIC_API_URL=https://tu-dominio/api/v1`; en producción no existe el acceso de demostración.
- Publica backend y app juntos: la política de privacidad está en la versión 1.3 (`config('privacidad.version')` y `POLITICA_VERSION`)
  y el registro rechaza una versión distinta.

## 7. Qué protege el sistema hoy

- Cabeceras de seguridad (`CabecerasDeSeguridad`): sin iframes, sin adivinar tipos, HSTS por HTTPS.
- HTTPS forzado en todos los enlaces en producción; contraseñas de 12+ caracteres, con símbolos y no filtradas.
- Límite de 5 intentos por minuto en el login y límites propios en los códigos de acceso.
- Dependencias sin avisos de seguridad (`composer audit`, revisado el 3 de diciembre de 2026). Repite la revisión antes de cada despliegue.

## 8. Después

Copias de seguridad cifradas de la base (y prueba de restauración), monitoreo de errores y de la URL `/up`, y revisión
periódica de `composer audit` y `npm audit`.

## 9. Paso a paso en un VPS con Ubuntu 24.04 (ej. DonWeb 2 vCPU / 2 GB)

Reemplaza `raentech.cl` y `IP_DEL_SERVIDOR` por tus datos. Los comandos van en el servidor, salvo los marcados «en tu equipo».
Nunca pegues contraseñas, llaves privadas ni el `.env` en chats ni en el repositorio.

### 9.1 Acceso y usuario sin root

```bash
ssh root@IP_DEL_SERVIDOR
adduser deploy && usermod -aG sudo deploy
```

En tu equipo: `ssh-copy-id deploy@IP_DEL_SERVIDOR`. Entra como `deploy` y, ya con llave funcionando, desactiva la contraseña
y el acceso de root por SSH en `/etc/ssh/sshd_config` (`PasswordAuthentication no`, `PermitRootLogin no`) y `sudo systemctl restart ssh`.

### 9.2 Sistema, firewall y swap (2 GB de RAM van justos sin swap)

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y ufw fail2ban unattended-upgrades git unzip
sudo ufw allow OpenSSH && sudo ufw allow 80 && sudo ufw allow 443 && sudo ufw enable
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
```

### 9.3 Nginx, PHP 8.4, MySQL y Composer

Una dependencia pide PHP 8.4.1 o superior; Ubuntu 24.04 trae 8.3, por eso se usa el repositorio de Ondřej Surý.

```bash
sudo add-apt-repository -y ppa:ondrej/php && sudo apt update
sudo apt install -y nginx mysql-server supervisor certbot python3-certbot-nginx \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-mbstring php8.4-xml php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath php8.4-gd
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
sudo mysql_secure_installation
```

Base de datos y usuario con permisos solo sobre esa base (la contraseña la eliges tú; no la compartas):

```sql
CREATE DATABASE db_bienestapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'bienestapp'@'localhost' IDENTIFIED BY 'UNA-CLAVE-LARGA';
GRANT ALL ON db_bienestapp.* TO 'bienestapp'@'localhost';
```

MySQL escucha solo en localhost (`bind-address = 127.0.0.1`, que es el valor por defecto): no abras el 3306 en el firewall.

### 9.4 Código

El frontend se compila **en tu equipo** (el servidor de 2 GB no necesita Node):

```bash
npm ci && npm run build        # en tu equipo
```

En el servidor, con el código en `/var/www/bienestapp` (por `git clone` de un repositorio privado o `rsync`; si usas `rsync`,
incluye `public/build` y excluye `.env`, `node_modules` y `vendor`):

```bash
sudo mkdir -p /var/www/bienestapp && sudo chown deploy:www-data /var/www/bienestapp
cd /var/www/bienestapp
composer install --no-dev --optimize-autoloader
cp .env.example .env && php artisan key:generate
```

Edita `.env` según la sección 2 (`APP_URL=https://raentech.cl`, base de datos, `OTP_PEPPER`, correo de la sección 3). Después:

```bash
sudo chown -R deploy:www-data storage bootstrap/cache && sudo chmod -R ug+rwX storage bootstrap/cache
php artisan migrate --force && php artisan db:seed --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan correo:probar tu@correo.cl
php artisan seguridad:verificar
```

### 9.5 Nginx

Archivo `/etc/nginx/sites-available/bienestapp` (activarlo con `ln -s` en `sites-enabled`, quitar `default` y `sudo nginx -t && sudo systemctl reload nginx`):

```nginx
server {
    listen 80;
    server_name raentech.cl www.raentech.cl;
    root /var/www/bienestapp/public;
    index index.php;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
    }
    location ~ /\.(?!well-known).* { deny all; }
}
```

### 9.6 DNS en Cloudflare y HTTPS

En Cloudflare agrega un registro `A` para `@` y otro para `www` apuntando a la IP del servidor (primero en **DNS only**). No toques los
MX, SPF, DKIM ni DMARC del correo. Cuando resuelva (`dig raentech.cl +short`):

```bash
sudo certbot --nginx -d raentech.cl -d www.raentech.cl
```

Si luego activas el proxy de Cloudflare (nube naranja), usa el modo SSL **Full (strict)** y define `TRUSTED_PROXIES` (sección 1).

### 9.7 Worker de colas y scheduler

`/etc/supervisor/conf.d/bienestapp-worker.conf`:

```ini
[program:bienestapp-worker]
command=php /var/www/bienestapp/artisan queue:work --tries=3 --max-time=3600
user=deploy
autostart=true
autorestart=true
stopwaitsecs=3600
```

```bash
sudo supervisorctl reread && sudo supervisorctl update
crontab -e   # * * * * * cd /var/www/bienestapp && php artisan schedule:run >> /dev/null 2>&1
```

### 9.8 Comprobación final

- `https://raentech.cl/up` responde 200 y la política se ve en la portada.
- `php artisan seguridad:verificar` termina sin puntos críticos.
- Un registro real desde la app móvil recibe el código por correo (el worker debe estar activo: `sudo supervisorctl status`).
- Crea el primer profesional con `php artisan panel:crear-profesional` (sección 4).
- Programa copias de seguridad cifradas de la base (`mysqldump`) y prueba restaurarlas una vez.

### 9.9 Cada actualización

```bash
cd /var/www/bienestapp && git pull          # o rsync desde tu equipo con public/build ya compilado
composer install --no-dev --optimize-autoloader
php artisan migrate --force && php artisan config:cache route:cache view:cache
sudo supervisorctl restart bienestapp-worker
```
