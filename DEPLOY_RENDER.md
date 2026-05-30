# Despliegue en Render

## 1. Arquitectura

Este proyecto se despliega en Render con una arquitectura simple:

- PostgreSQL administrado por Render.
- Backend Laravel 12 como `Web Service` usando Docker.
- Frontend React + Vite como `Static Site`.

La carpeta `DB/` es solo respaldo local y no forma parte del despliegue.

## 2. Servicios requeridos en Render

Debes crear o sincronizar estos tres recursos:

- Base de datos PostgreSQL.
- Servicio backend API.
- Sitio frontend web.

Nombres sugeridos:

- Base de datos: `si1-cup-ficct-db`
- Backend: `si1-cup-ficct-api`
- Frontend: `si1-cup-ficct-web`

## 3. Variables de entorno del backend

Configura estas variables en Render para el servicio Laravel:

- `APP_NAME`
- `APP_ENV`
- `APP_KEY`
- `APP_DEBUG`
- `APP_URL`
- `FRONTEND_URL`
- `DB_CONNECTION`
- `DB_HOST`
- `DB_PORT`
- `DB_DATABASE`
- `DB_USERNAME`
- `DB_PASSWORD`
- `SESSION_DRIVER`
- `CACHE_STORE`
- `QUEUE_CONNECTION`
- `RUN_CUP_INSTALL_DB`
- `RUN_CUP_CREATE_ADMIN`

Valores recomendados:

```env
APP_NAME="CUP FICCT"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://your-backend-service.onrender.com
FRONTEND_URL=https://your-frontend-site.onrender.com
DB_CONNECTION=pgsql
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
RUN_CUP_INSTALL_DB=false
RUN_CUP_CREATE_ADMIN=false
```

No coloques credenciales reales en archivos versionados.

## 4. Generar APP_KEY

Genera la llave localmente:

```bash
cd backend
php artisan key:generate --show
```

Copia el valor generado y pégalo en la variable `APP_KEY` del servicio backend en Render.

## 5. Primera instalación de base de datos

La instalación de la base está controlada manualmente para evitar daños sobre PostgreSQL en producción.

- Usa `RUN_CUP_INSTALL_DB=true` solo en el primer despliegue, o cuando quieras ejecutar manualmente `php artisan cup:install-db`.
- Después de instalar la base, vuelve a dejar `RUN_CUP_INSTALL_DB=false`.
- No uses `--fresh` en producción salvo que realmente quieras reiniciar toda la base de datos.

Importante:

- El contenedor **no** ejecuta `cup:install-db --fresh` automáticamente.
- El contenedor **no** recrea la base en cada deploy.

## 6. Creación de administrador

La creación del administrador también es manual:

- Usa `RUN_CUP_CREATE_ADMIN=true` solo una vez si necesitas crear el admin inicial.
- Después vuelve a `RUN_CUP_CREATE_ADMIN=false`.

## 7. Variable de entorno del frontend

Para el `Static Site`, configura:

```env
VITE_API_BASE_URL=https://your-backend-service.onrender.com/api
```

## 8. Reescritura de rutas del sitio estático

React necesita reescritura SPA para que rutas como `/dashboard` y `/preinscripcion` funcionen al refrescar.

Regla requerida:

- Source: `/*`
- Destination: `/index.html`
- Action: `Rewrite`

Si usas `render.yaml`, esta regla ya queda declarada. Si haces el despliegue manual, agrégala en el Dashboard de Render.

## 9. Prueba local antes del despliegue

Backend:

```bash
cd backend
composer install
php artisan config:clear
php artisan route:list
```

Frontend:

```bash
cd frontend
npm install
npm run build
```

## 10. Pasos manuales en Render

1. Crea la base PostgreSQL.
2. Crea el backend como `Web Service` con Docker y `rootDir` en `backend`.
3. Configura las variables de entorno del backend.
4. Crea el frontend como `Static Site` con `rootDir` en `frontend`.
5. Configura `VITE_API_BASE_URL`.
6. Agrega la regla de rewrite `/* -> /index.html` si no usas el Blueprint.
7. Despliega.

## 11. Uso de render.yaml

El repositorio incluye `render.yaml` con:

- Base de datos PostgreSQL.
- Backend Docker.
- Frontend Static Site.
- Variables enlazadas desde la base de datos de Render.
- Rewrite SPA para el frontend.

Si algún valor del Blueprint no se ajusta a tu cuenta o plan de Render, puedes crear los servicios manualmente desde el Dashboard usando este documento como referencia.

## 12. Advertencias

- No hagas commit de `backend/.env` ni `frontend/.env`.
- No hagas commit de contraseñas de base de datos.
- No ejecutes `--fresh` sobre la base de producción.
- No dejes `APP_DEBUG=true` en producción.
