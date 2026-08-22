# PrintFlow API

API REST académica para administrar trabajos de impresión 3D, desarrollada con Laravel 13 y MongoDB.

## Requisitos

- PHP 8.3 o superior con la extensión `mongodb`
- Composer 2
- MongoDB Server

## Instalación

```bash
composer run setup
php artisan passport:keys
php artisan passport:client --password --name="PrintFlow Password Grant"
php artisan serve
```

Antes de crear el usuario administrador, define una contraseña robusta en
`ADMIN_PASSWORD` (mínimo 12 caracteres, con mayúsculas, minúsculas, números y
símbolos) y ejecuta:

```bash
php artisan db:seed --class=UserSeeder
```

Guarda el ID y el secreto mostrados por `passport:client`; el secreto sólo se
muestra al crear el cliente y no debe incorporarse al repositorio.

La configuración local predeterminada usa:

```dotenv
DB_CONNECTION=mongodb
DB_URI=mongodb://127.0.0.1:27017
DB_DATABASE=printflow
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

## Pruebas

Las pruebas usan la base aislada `printflow_testing` y limpian la colección de trabajos antes y después de cada prueba.

```bash
php artisan test
./vendor/bin/pint --test
composer audit --locked
```

La migración MongoDB crea la colección `print_jobs` y sus índices para estado, material, prioridad y fecha límite.
