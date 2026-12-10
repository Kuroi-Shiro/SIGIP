# Manual técnico – SIGIP

## 1. Arquitectura

```mermaid
flowchart LR
    U[Navegador] -->|HTTPS| N[Nginx + PHP-FPM]
    M[App móvil / Postman] -->|HTTPS /api + token Sanctum| N
    N --> L[Laravel: rutas web y API]
    L --> DB[(MariaDB)]
    L --> ST[(storage/app/public: imágenes de productos)]
    L -->|dispatch| Q[(Tabla jobs)]
    W[Worker: queue:work] --> Q
    W -->|SMTP| C[Correo al Administrador]
    S[Scheduler: schedule:run cada minuto] -->|entregas:alertar-pendientes| L
    S --> C
```

**Cómo se relacionan:**
- **Web:** Nginx recibe la petición y PHP-FPM ejecuta Laravel. Las vistas son Blade con CSS compilado por Vite. El acceso se controla con Fortify (sesión), el middleware `auth`, `verified` y `admin`.
- **API (`/api`):** responde JSON. `GET /api/catalogo` es público. `POST /api/tokens` entrega un token y `GET /api/entregas/{entrega}` exige ese token (Sanctum).
- **Colas:** cuando un movimiento deja el stock en el mínimo o menos, se encola `EnviarAlertaStockBajo`. El worker lo toma de la tabla `jobs` y envía el correo.
- **Tareas programadas:** cada día a las 08:00 (America/Chihuahua) corre `entregas:alertar-pendientes`, que avisa al Administrador de las entregas pendientes con 30 días o más.
- **Almacenamiento:** las imágenes de productos se guardan en el disco `public` (`storage/app/public/productos`), enlazado con `php artisan storage:link`.
- **Base de datos:** MariaDB guarda datos, sesiones, caché, colas y tokens.

## 2. Matriz de permisos

| Acción | Administrador | Empleado |
| --- | :---: | :---: |
| Iniciar sesión (correo verificado y cuenta activa) | ✔ | ✔ |
| Dashboard | ✔ (estadísticas) | ✔ (vista de inicio del empleado) |
| Usuarios: crear, editar, archivar, eliminar, consultar | ✔ (con restricciones de la sección 2.1) | ✘ (403) |
| Categorías: crear, editar, archivar, eliminar, consultar | ✔ | ✘ (403) |
| Proveedores: crear, editar, archivar, eliminar, consultar | ✔ (con restricciones de la sección 2.1) | ✘ (403) |
| Productos: crear, editar, archivar, eliminar | ✔ (con restricciones de la sección 2.1) | ✘ (403) |
| Productos: consultar y filtrar | ✔ | ✔ |
| Catálogo: ver | ✔ (todos) | ✔ (solo visibles) |
| Catálogo: elegir productos visibles y descargar PDF | ✔ | ✘ (403) |
| Movimientos: registrar y consultar | ✔ (todos) | ✔ (solo los propios) |
| Movimientos: editar y cancelar | ✔ | ✘ (403) |
| Entregas: crear, consultar, editar | ✔ (todas) | ✔ (solo las propias) |
| Entregas: eliminar | ✔ | ✘ (403) |
| Reporte de entregas (PDF) | ✔ (todas) | ✔ (solo las propias) |
| API: catálogo público | ✔ | ✔ (sin token) |
| API: consultar entrega con token | ✔ | ✔ |

### 2.1 Eliminación segura de registros (RF-03, RF-08 y RF-16)

El Administrador puede eliminar definitivamente registros desde la pantalla de detalle de cada módulo, previa confirmación. Los Empleados no tienen permiso para ejecutar estas acciones (HTTP 403). Se conserva la opción de archivar y restaurar como alternativa a la eliminación definitiva.

| Módulo | Condiciones de eliminación | Efectos sobre los datos |
| --- | --- | --- |
| Usuarios (RF-03) | No puede eliminarse la cuenta propia ni un usuario con movimientos o entregas asociados. | Se elimina la cuenta junto con sus tokens personales, sesiones registradas, solicitudes de restablecimiento de contraseña y passkeys. |
| Productos (RF-08) | No puede eliminarse un producto con movimientos o entregas asociados, independientemente del estado de dichos registros. Si tiene existencias pero no historial, la confirmación advierte de su pérdida. | Se elimina el producto y sus asociaciones con proveedores, sin eliminar a los proveedores. Se intenta eliminar su imagen si está almacenada localmente. |
| Proveedores (RF-16) | Puede eliminarse incluso si tiene productos asociados. | Se eliminan el proveedor y sus asociaciones con productos, conservando los productos y sus existencias. |

**Protección de datos y seguridad:**

- Las rutas de eliminación están protegidas por los middleware de autenticación, verificación de correo y rol de Administrador. Los formularios usan el método `DELETE` y protección CSRF.
- Los controladores comprueban las restricciones de eliminación de usuarios y productos; las claves foráneas protegen el historial de movimientos y entregas. Los botones de eliminación de estos módulos se ocultan cuando el registro no es elegible.
- El Administrador tampoco puede archivar su propia cuenta. La restricción se aplica en la interfaz y en el controlador.
- La eliminación de usuarios y proveedores se realiza mediante transacciones de base de datos; ante una excepción de base de datos, se revierten los cambios y se informa al usuario sin mostrar detalles internos de SQL.
- En productos, primero se elimina el registro de la base de datos y después su imagen local. Si la limpieza del archivo falla, se devuelve una advertencia; las imágenes externas no se intentan eliminar del disco.
- Si existe historial asociado, se debe archivar el registro en lugar de eliminarlo.

**Archivos principales:** `app/Http/Controllers/UsuarioController.php`, `app/Http/Controllers/ProductoController.php`, `app/Http/Controllers/ProveedorController.php` y las vistas de detalle `resources/views/usuarios/show.blade.php`, `resources/views/productos/show.blade.php` y `resources/views/proveedores/show.blade.php`.

**Verificación:** desde `codigo/SIGIP`, ejecutar:

```bash
php artisan test --filter=EliminacionSeguraTest
php artisan test
```

La primera ejecución obtuvo 25 pruebas exitosas y 130 aserciones (incluye 9 pruebas existentes de categorías y 16 nuevas de usuarios, productos y proveedores). La suite completa obtuvo 152 pruebas exitosas y 576 aserciones. También se realizaron comprobaciones manuales en el entorno local: eliminación de registros elegibles, ocultamiento de botones para cuentas propias y registros con historial, y conservación de productos al eliminar su proveedor.

## 3. Entorno y despliegue

### 3.1 Variables de entorno

| Variable | Uso |
| --- | --- |
| `APP_NAME` | Nombre del sistema |
| `APP_ENV` | `production` en el servidor |
| `APP_KEY` | Clave de cifrado (`php artisan key:generate`) |
| `APP_DEBUG` | `false` en el servidor |
| `APP_URL` | URL pública con HTTPS |
| `APP_LOCALE` | `es` |
| `DB_CONNECTION`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Conexión a MariaDB |
| `SESSION_DRIVER`, `CACHE_STORE`, `QUEUE_CONNECTION` | `database` en los tres |
| `FILESYSTEM_DISK` | Disco por defecto |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION`, `MAIL_FROM_ADDRESS` | Envío de correo por SMTP |

### 3.2 Plataforma elegida

Servidor virtual en AWS usando EC2 con instancia t3.small de 2 GB de memoria y 20 GB de almacenamiento, con openSUSE Leap 16.1, Nginx, PHP-FPM 8.4^ y MariaDB. Se eligió porque repite lo visto en la práctica de despliegue, permite mantener el worker de colas y el scheduler en ejecución, guarda los archivos subidos en disco y las cuentas nuevas reciben créditos. El HTTPS se hace con un subdominio de DuckDNS y certbot, con IP elástica y solo los puertos 80 y 443 abiertos (el 22 solo para nuestra IP). El servidor necesita SELinux en modo permisivo. 

sigip.duckdns.org

### 3.3 Procedimiento de despliegue

1. Instalar PHP 8.4 con las extensiones de Laravel, Composer, Nginx y MariaDB. Node.js no se instala en el servidor.
2. Configurar SELinux en modo permisivo: `sudo setenforce 0` y `SELINUX=permissive` en `/etc/selinux/config`.
3. Crear la base de datos y el usuario en MariaDB.
4. Clonar el repositorio en `/srv/www/sigip` y entrar a `codigo/SIGIP`.
5. Instalar dependencias:
   ```bash
   composer install --optimize-autoloader --no-scripts
   sudo -u wwwrun php artisan package:discover --ansi
   ```
   Se instalan también las dependencias de desarrollo porque los seeders usan factories (Faker).
6. Compilar los estilos en la computadora de desarrollo (`npm run build`) y copiar `public/build` al servidor con `scp`.
7. Copiar `.env.example` a `.env` y llenar las variables de la sección 3.1.
8. Asignar permisos: el proyecto pertenece a `ec2-user`, y `storage` y `bootstrap/cache` pertenecen a `wwwrun`:
   ```bash
   sudo chown -R ec2-user:www /srv/www/sigip
   sudo chown -R wwwrun:www storage bootstrap/cache
   sudo chmod -R 775 storage bootstrap/cache
   ```
9. Generar la clave y preparar la base:
   ```bash
   php artisan key:generate
   php artisan storage:link
   sudo -u wwwrun php artisan migrate --seed --force
   ```
10. Configurar PHP-FPM (usuario `wwwrun`, socket `/run/php-fpm/php-fpm.sock`) y Nginx con la raíz en `codigo/SIGIP/public`.
11. Activar HTTPS con Certbot (`sudo certbot --nginx -d sigip.duckdns.org`).
12. Optimizar:
    ```bash
    sudo -u wwwrun php artisan config:cache
    sudo -u wwwrun php artisan route:cache
    sudo -u wwwrun php artisan view:cache
    ```
13. Verificar con `APP_ENV=production` y `APP_DEBUG=false`.

### 3.4 Worker de colas y scheduler en ejecución

**Worker (systemd)**, archivo `/etc/systemd/system/sigip-worker.service`:
```ini
[Unit]
Description=Worker de colas SIGIP
After=network.target mariadb.service

[Service]
User=wwwrun
Restart=always
WorkingDirectory=/srv/www/sigip/codigo/SIGIP
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3

[Install]
WantedBy=multi-user.target
```
```bash
sudo systemctl enable --now sigip-worker
```
Después de cada despliegue: `sudo systemctl restart sigip-worker`.

**Scheduler (cron)**, con `crontab -u wwwrun -e`:
```cron
* * * * * cd /srv/www/sigip/codigo/SIGIP && php artisan schedule:run >> /dev/null 2>&1
```

Nota: El worker y el scheduler corren con el usuario `wwwrun`, el mismo que usa PHP-FPM, para evitar conflictos de permisos en `storage`

### 3.5 Actualizar el servidor

Con el servidor ya publicado, los cambios se hacen en el repositorio y se aplican con:

```bash
cd /srv/www/sigip/codigo/SIGIP
git pull
composer install --optimize-autoloader --no-scripts
sudo -u wwwrun php artisan package:discover --ansi
sudo -u wwwrun php artisan migrate --force
sudo -u wwwrun php artisan config:cache
sudo -u wwwrun php artisan route:cache
sudo -u wwwrun php artisan view:cache
sudo systemctl restart sigip-worker
```

| Qué cambió | Qué hacer |
| --- | --- |
| Código, vistas o rutas | Los comandos anteriores |
| CSS o JavaScript | `npm run build` en la computadora de desarrollo y copiar `public/build` con `scp` |
| `.env` | Editarlo, correr `config:cache` y reiniciar el worker |
| Nginx | `sudo nginx -t` y `sudo systemctl reload nginx` |
| PHP-FPM | `sudo systemctl restart php-fpm` |
| Servicio del worker | `sudo systemctl daemon-reload` y reiniciarlo |
| API | Exportar `openapi.json` en la computadora de desarrollo y subirlo a Git |

No se debe usar `migrate:fresh` en el servidor con datos reales.