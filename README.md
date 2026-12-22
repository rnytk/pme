# PME Kato-Ki R.L.

Plataforma PME Gerencial con autenticación Microsoft Entra ID (OIDC + PKCE + `client_assertion`).

## Estructura del proyecto

- `public/`: **única raíz pública (`DocumentRoot`)**. Contiene `index.php` (redirige `/` a `/auth/index.php`), `.htaccess` y `auth/` (`index.php`, `callback.php`, `produccion.php`).
- `PME_privado/`: código privado, configuración, almacenamiento de evidencias y módulo Entra ID. Nunca debe quedar expuesto como `DocumentRoot`.
- `database/`: migraciones automáticas (`migrate.php` y `migrations/`) y scripts SQL originales (`PME_4_0_*.sql`, `QA79_opcional.sql`).
- `.env.example`: plantilla de variables de entorno (copiar a `.env` en cada servidor/entorno).

## Despliegue en servidor (Windows / Linux)

1. Clonar el repositorio y configurar el VirtualHost (Apache/Nginx/Laragon) apuntando `DocumentRoot` a `<ruta-del-proyecto>/public`.
2. Instalar dependencias PHP en `PME_privado/entra`:
   ```bash
   cd PME_privado/entra
   composer install --no-dev --optimize-autoloader
   ```
3. Copiar `.env.example` a `.env` en la raíz del proyecto y completar credenciales y URL pública (`APP_ENV=production`, `APP_URL=https://tu-dominio.com`, `PME_ALLOWED_IPS=*` para acceso desde internet o lista de IPs para red interna, `DB_*`, `ENTRA_TENANT_ID`, `ENTRA_CLIENT_ID`). Si defines `APP_URL`, el sistema deriva automáticamente el host permitido, la exigencia de HTTPS y `ENTRA_REDIRECT_URI` (`<APP_URL>/auth/callback.php`).
4. Ejecutar las migraciones de base de datos (crea la tabla `pme_migraciones` y aplica únicamente las pendientes):
   ```bash
   php database/migrate.php
   ```
   Puedes consultar el estado en cualquier momento con `php database/migrate.php --status`.
5. Colocar las credenciales de Entra ID (`pme-entra-public.cer` y `pme-entra-key.pem`) en `PME_privado/entra/` (o en la ruta indicada por `ENTRA_CERT_PATH` y `ENTRA_KEY_PATH`).
6. Para actualizaciones futuras basta con ejecutar `git pull` y `php database/migrate.php`; `.env`, certificados y `evidencias*` están excluidos en `.gitignore`.

## Ejecución en local (Laravel Herd / Laragon)

1. Herd detecta automáticamente la carpeta `public/` (accesible en `http://pme.test/auth/index.php`).
2. En `.env` local configura:
   ```ini
   APP_ENV=local
   PME_ALLOWED_HOST=pme.test,localhost,127.0.0.1
   PME_REQUIRE_HTTPS=false
   DB_HOST=127.0.0.1
   DB_DATABASE=nombre_bd
   DB_USERNAME=tu_usuario
   DB_PASSWORD=tu_password
   ```
3. Crear la base de datos en MySQL 8.4+ y ejecutar las migraciones desde la raíz del proyecto:
   ```bash
   php database/migrate.php
   ```
4. Nota sobre Microsoft Entra ID: el inicio de sesión con Microsoft redirige al `ENTRA_REDIRECT_URI` configurado en `.env` y registrado en Azure App Registration.
