# PrintFlow API

API REST académica para administrar trabajos de impresión 3D, desarrollada con Laravel 13 y MongoDB.

## Requisitos

- PHP 8.3 o superior con las extensiones `mongodb` y `pdo_mysql`
- Composer 2
- MongoDB Server (datos de trabajos de impresión)
- MySQL Server (usuarios y tablas `oauth_*` de Laravel Passport)

## Instalación

Crea la base de datos y el usuario de MySQL dedicados a Passport (una sola vez):

```sql
CREATE DATABASE printflow_auth CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE printflow_auth_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'printflow_app'@'localhost' IDENTIFIED BY 'tu-password';
GRANT ALL PRIVILEGES ON printflow_auth.* TO 'printflow_app'@'localhost';
GRANT ALL PRIVILEGES ON printflow_auth_testing.* TO 'printflow_app'@'localhost';
```

Configura `DB_MYSQL_HOST`, `DB_MYSQL_PORT`, `DB_MYSQL_DATABASE`, `DB_MYSQL_USERNAME`
y `DB_MYSQL_PASSWORD` en `.env` con esas credenciales, y define una contraseña
robusta en `ADMIN_PASSWORD` (mínimo 12 caracteres, con mayúsculas, minúsculas,
números y símbolos) antes de continuar.

```bash
composer run setup
php artisan passport:keys
php artisan db:seed --class=UserSeeder
php artisan passport:client --password --name="PrintFlow Password Grant"
php artisan serve
```

Guarda el ID y el secreto mostrados por `passport:client`; el secreto sólo se
muestra al crear el cliente y no debe incorporarse al repositorio.

La configuración local predeterminada usa:

```dotenv
DB_CONNECTION=mongodb
DB_URI=mongodb://127.0.0.1:27017
DB_DATABASE=printflow

DB_MYSQL_HOST=127.0.0.1
DB_MYSQL_PORT=3306
DB_MYSQL_DATABASE=printflow_auth
DB_MYSQL_USERNAME=printflow_app
```

## Endpoints

| Método | Ruta | Acción |
| --- | --- | --- |
| `GET` | `/api/v1/health` | Comprueba la aplicación y MongoDB |
| `POST` | `/oauth/token` | Obtiene un token OAuth 2.0 |
| `GET` | `/api/v1/print-jobs` | Lista y pagina los trabajos (requiere token) |
| `POST` | `/api/v1/print-jobs` | Crea un trabajo |
| `GET` | `/api/v1/print-jobs/{id}` | Consulta un trabajo |
| `PUT/PATCH` | `/api/v1/print-jobs/{id}` | Actualiza un trabajo |
| `DELETE` | `/api/v1/print-jobs/{id}` | Elimina un trabajo |

El listado admite los parámetros `status`, `material`, `priority`, `search`, `sort`, `direction` y `per_page`.

Todos los endpoints de `/api/v1/print-jobs` requieren el encabezado
`Authorization: Bearer <token>`. Los tokens de acceso expiran en 60 minutos de
forma predeterminada; el valor puede ajustarse con `PASSPORT_TOKEN_TTL`. La API
limita por defecto cada usuario o dirección IP a 60 solicitudes por minuto,
configurable mediante `API_RATE_LIMIT`.

El token también debe tener el *scope* adecuado: `print-jobs:read` para
`index`/`show`, `print-jobs:write` para `store`/`update`/`destroy`. Si no se
envía `scope` al pedir el token en `/oauth/token`, se otorgan ambos por
defecto. Cada trabajo creado o modificado registra `created_by`/`updated_by`
con el id del usuario autenticado.

Para cargar ocho trabajos de demostración:

```bash
php artisan db:seed
```

## Crear un trabajo

```bash
curl -X POST http://127.0.0.1:8000/api/v1/print-jobs \
  -H 'Accept: application/json' \
  -H 'Authorization: Bearer TU_TOKEN' \
  -H 'Content-Type: application/json' \
  -d '{
    "name": "Engranaje principal",
    "description": "Pieza de reemplazo para el prototipo",
    "model_filename": "engranaje.stl",
    "material": "pla",
    "color": "negro",
    "quantity": 2,
    "priority": "high",
    "estimated_minutes": 180
  }'
```

### Valores admitidos

- `model_filename`: archivo `.stl`, `.obj` o `.3mf`
- `material`: `pla`, `abs`, `petg`, `tpu` o `resin`
- `priority`: `low`, `normal`, `high` o `urgent`
- `status`: `pending`, `printing`, `completed`, `failed` o `cancelled`
- `quantity`: entre 1 y 100

Al cambiar el estado a `printing` o `completed`, la API registra automáticamente `started_at` o `completed_at`.

## Postman

La colección en `postman/` ya está reconfigurada para Passport:

1. Importa `PrintFlow-API.postman_collection.json` y el entorno
   `PrintFlow-Local.postman_environment.json`.
2. En el entorno, completa `clientId`, `clientSecret` (los que te dio
   `passport:client`) y `adminPassword` (tu `ADMIN_PASSWORD`). Estos campos
   quedan vacíos en el repositorio a propósito: nunca subas tus valores reales.
3. Ejecuta primero **"Auth - Obtener Token (Password Grant)"**: guarda
   `accessToken`/`refreshToken` en el entorno automáticamente. El resto de las
   peticiones heredan `Authorization: Bearer {{accessToken}}` desde la
   configuración de autenticación de la colección, así que no hay que tocar
   cada request.
4. Corre el resto de la colección (Create, List, Show, Update, Delete, Show
   After Delete) con el Collection Runner; todas deben pasar sus tests. La
   petición **"Print Jobs - Create Sin Token (401)"** confirma que sin
   `Authorization` la API rechaza la llamada.

Si el token expira (por defecto a los `PASSPORT_TOKEN_TTL` minutos), vuelve a
correr la petición de "Auth" para renovarlo.

## Pruebas

Las pruebas usan la base aislada `printflow_testing` y limpian la colección de trabajos antes y después de cada prueba.

```bash
php artisan test
./vendor/bin/pint --test
composer audit --locked
```

La migración MongoDB crea la colección `print_jobs` y sus índices para estado, material, prioridad y fecha límite.

## Seguridad y operación

**Rotación de credenciales.** El `ADMIN_PASSWORD` y el `client_secret` de
Passport solo se muestran una vez y viven en `.env`/MySQL, nunca en el
repositorio. Si un secreto se comparte por error (chat, captura de pantalla,
etc.), revócalo de inmediato:

```bash
php artisan tinker --execute="App\Models\Passport\Client::where('name', 'PrintFlow Password Grant')->delete();"
php artisan passport:client --password --name="PrintFlow Password Grant"
```

y actualiza `ADMIN_PASSWORD` en `.env` seguido de `php artisan db:seed --class=UserSeeder`.

**Password grant vs. Authorization Code + PKCE.** Esta API usa el grant type
`password` de OAuth2: el cliente envía usuario y contraseña directamente a
`/oauth/token`. Es razonable aquí porque el único cliente es de primera parte
y de confianza (Postman, `curl`, u otro backend nuestro). Si en el futuro un
frontend web o móvil de terceros necesita autenticarse, ese flujo no es
recomendable (expone la contraseña al cliente y está deprecado en OAuth 2.1);
en ese caso conviene migrar ese cliente a Authorization Code + PKCE, que
Passport soporta sin quitar el cliente `password` existente.

**Dos motores de base de datos.** MongoDB guarda los trabajos de impresión y
MySQL guarda usuarios y tablas `oauth_*` de Passport, porque Passport
necesita un esquema relacional. Esto implica mantener y respaldar dos
sistemas en producción:

```bash
mongodump --uri="$DB_URI" --db="$DB_DATABASE" --out=backup/mongo
mysqldump -u "$DB_MYSQL_USERNAME" -p "$DB_MYSQL_DATABASE" > backup/mysql/printflow_auth.sql
```

Si el proyecto crece y ya no depende de Passport en su forma actual, vale la
pena reevaluar si conviene consolidar en un solo motor.
