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
| Usuarios: crear, editar, archivar, eliminar, consultar | ✔ | ✘ (403) |
| Categorías: crear, editar, archivar, eliminar, consultar | ✔ | ✘ (403) |
| Proveedores: crear, editar, archivar, eliminar, consultar | ✔ | ✘ (403) |
| Productos: crear, editar, archivar, eliminar | ✔ | ✘ (403) |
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

Servidor virtual en AWS EC2 con openSUSE Leap, Nginx, PHP-FPM 8.4 y MariaDB. Se eligió porque repite lo visto en la práctica de despliegue, permite mantener el worker de colas y el scheduler en ejecución, guarda los archivos subidos en disco y las cuentas nuevas reciben créditos. El HTTPS se hace con un subdominio de DuckDNS y certbot, con IP elástica y solo los puertos 80 y 443 abiertos (el 22 solo para nuestra IP).

### 3.3 Procedimiento de despliegue

1. Instalar PHP 8.4 con las extensiones de Laravel, Composer, Node.js y npm, Nginx y MariaDB.
2. Clonar el repositorio y entrar a la carpeta `codigo/SIGIP`.
3. Instalar dependencias:
   ```bash
   composer install --optimize-autoloader
   ```
   Se instalan también las dependencias de desarrollo porque los seeders usan factories (Faker).
   Los estilos se compilan con `npm run build` en la computadora de desarrollo y la carpeta `public/build` se copia al servidor con `scp`, porque la instancia tiene poca memoria.
4. Crear la base de datos y el usuario en MariaDB.
5. Copiar `.env.example` a `.env` y llenar las variables de la sección 3.1.
6. Generar la clave y preparar la base:
   ```bash
   php artisan key:generate
   php artisan migrate --seed --force
   php artisan storage:link
   ```
7. Dar permisos de escritura al usuario del servidor web sobre `storage` y `bootstrap/cache`.
8. Optimizar:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
9. Configurar SELinux en modo permisivo: `sudo setenforce 0` y `SELINUX=permissive` en `/etc/selinux/config`, porque el modo estricto bloquea a Nginx y PHP-FPM sin etiquetas adicionales.
10. Configurar Nginx con la raíz en `codigo/SIGIP/public` y activar HTTPS.
11. Verificar con `APP_ENV=production` y `APP_DEBUG=false`.

### 3.4 Worker de colas y scheduler en ejecución

**Worker (systemd)**, archivo `/etc/systemd/system/sigip-worker.service`:
```ini
[Unit]
Description=Worker de colas SIGIP
After=network.target mariadb.service

[Service]
User=wwwrun
Restart=always
WorkingDirectory=/ruta/al/proyecto/codigo/SIGIP
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3

[Install]
WantedBy=multi-user.target
```
```bash
sudo systemctl enable --now sigip-worker
```
Después de cada despliegue: `php artisan queue:restart`.

**Scheduler (cron)**, con `crontab -u wwwrun -e`:
```cron
* * * * * cd /ruta/al/proyecto/codigo/SIGIP && php artisan schedule:run >> /dev/null 2>&1
```

Nota: si el usuario de systemd o cron cambia, ajustar `User=` y la tabla de permisos de `storage`.
