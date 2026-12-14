# BuildCost

API REST para administrar proyectos de construcción y sus partidas presupuestarias. La API está hecha con Laravel, usa SQLite por defecto y protege sus operaciones con tokens de Laravel Sanctum.

## Requisitos

- PHP **8.4.1 o superior** y extensiones PDO SQLite, Mbstring, OpenSSL, Tokenizer, XML, Ctype y Fileinfo.
- Composer 2.
- Git para clonar el proyecto.

Comprueba que la terminal use la versión correcta de PHP:

```powershell
php -v
composer --version
```

## Instalación en Windows

Desde PowerShell, clona el repositorio y entra a su carpeta:

```powershell
git clone https://github.com/ASUSS-star/proyecto-buildcost.git
cd buildcost-erp
composer install
Copy-Item .env.example .env
php artisan key:generate
if (-not (Test-Path database\database.sqlite)) {
    New-Item -ItemType File -Path database\database.sqlite | Out-Null
}
php artisan migrate --seed
```

`migrate --seed` crea las tablas y agrega los registros de demostración. Para volver a crear toda la base desde cero (esto **borra los datos locales**):

```powershell
php artisan migrate:fresh --seed
```

Inicia el servidor:

```powershell
php artisan serve
```

La API queda disponible en `http://127.0.0.1:8000/api`.

## Datos de demostración

Al ejecutar los seeders se crea:

- Usuario: `demo@buildcost.test`
- Contraseña: `password`
- Proyecto `BC-2026-001` con partidas de materiales, mano de obra y permisos.
- Proyecto `BC-2026-002` con partidas de equipo e instalación.

La cuenta es únicamente para desarrollo local; cambia sus credenciales antes de cualquier despliegue.

## Autenticación

Registra un usuario o inicia sesión para obtener un token. Ejemplo de inicio de sesión con `curl.exe`:

```powershell
curl.exe -X POST http://127.0.0.1:8000/api/login `
  -H "Content-Type: application/json" `
  -H "Accept: application/json" `
  -d "{\"email\":\"demo@buildcost.test\",\"password\":\"password\"}"
```

Envía el valor `token` de la respuesta en las rutas protegidas:

```text
Authorization: Bearer <TOKEN>
Accept: application/json
```

Para registrar una cuenta, envía `name`, `email`, `password` y `password_confirmation` a `POST /api/register`. Las contraseñas deben tener al menos 8 caracteres.

## Rutas

| Método | Ruta | Función | Acceso |
| --- | --- | --- | --- |
| `POST` | `/api/register` | Crear cuenta y emitir token | Público |
| `POST` | `/api/login` | Iniciar sesión y emitir token | Público (5 intentos por minuto) |
| `POST` | `/api/logout` | Revocar el token actual | Token |
| `GET` | `/api/user` | Consultar la cuenta autenticada | Token |
| `GET` | `/api/projects` | Listar proyectos (15 por página) | Token |
| `POST` | `/api/projects` | Crear proyecto | Token |
| `GET` | `/api/projects/{project}` | Consultar proyecto y partidas | Token |
| `PUT`, `PATCH` | `/api/projects/{project}` | Actualizar proyecto | Token |
| `DELETE` | `/api/projects/{project}` | Eliminar proyecto y sus partidas | Token |
| `GET` | `/api/projects/{project}/budget-items` | Listar partidas (15 por página) | Token |
| `POST` | `/api/projects/{project}/budget-items` | Agregar partida al proyecto | Token |
| `GET` | `/api/projects/{project}/budget-items/{budgetItemId}` | Consultar partida | Token |
| `PUT`, `PATCH` | `/api/projects/{project}/budget-items/{budgetItemId}` | Actualizar partida | Token |
| `DELETE` | `/api/projects/{project}/budget-items/{budgetItemId}` | Eliminar partida | Token |

Los códigos de proyecto son únicos. Una partida requiere `code`, `name` y `allocated_amount`; el código no se puede repetir dentro del mismo proyecto. Las fechas deben enviarse como `YYYY-MM-DD`; si se proporciona `end_date`, no puede ser anterior a `start_date`. Los estados permitidos son `PLANNING`, `ACTIVE`, `ON_HOLD`, `COMPLETED` y `CANCELLED`.

### Ejemplo: crear proyecto

```json
{
  "code": "BC-2026-003",
  "name": "Ampliación de oficinas",
  "description": "Construcción de dos salas nuevas",
  "start_date": "2026-12-15",
  "end_date": "2027-04-30",
  "status": "PLANNING",
  "total_budget": 125000
}
```

### Ejemplo: agregar partida

```json
{
  "code": "MAT-001",
  "name": "Concreto y acero",
  "allocated_amount": 28000
}
```

Las respuestas de validación usan HTTP `422`; las solicitudes sin token válido reciben `401`; los recursos inexistentes reciben `404`. Los proyectos se comparten entre las cuentas autenticadas de esta versión.

## Pruebas

Ejecuta la suite con:

```powershell
php artisan test
```

Las pruebas usan una base SQLite temporal y verifican autenticación, CRUD, validación, relación/cascada de partidas y datos de demostración.
