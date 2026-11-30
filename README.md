# API Sanitaria — Servicio Público de Salud (Laravel)

API RESTful sin sesiones desarrollada en **Laravel 13** que simula la gestión de datos médicos, constantes biométricas e historial clínico de un servicio público de salud, protegida mediante tokens personalizados en base de datos y control de acceso por roles (`paciente` y `medico`).

---

## Requisitos

- **PHP** >= 8.3
- **Composer**
- **SQLite** (configurado por defecto) o MySQL/PostgreSQL
- **Postman** para ejecutar la colección y el entorno incluidos

---

## Instalación y puesta en marcha

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

La API quedará disponible en `http://127.0.0.1:8000`.

---

## Usuarios de prueba (Seeder)

El comando `php artisan migrate:fresh --seed` ejecuta `MedicalServiceSeeder`, creando médicos, pacientes con datos biométricos, entradas de historial médico y tokens iniciales de demostración:

| Rol | Nombre | Email | Contraseña | Datos biométricos iniciales |
| --- | --- | --- | --- | --- |
| `medico` | Dra. Elena Martínez | `medico@salud.es` | `password123` | — |
| `medico` | Dr. Alejandro Ruiz | `medico2@salud.es` | `password123` | — |
| `paciente` | Carlos García López | `paciente1@salud.es` | `password123` | 78.50 kg, 176.00 cm, Alergias: *Penicilina, polen de gramíneas* |
| `paciente` | Lucía Fernández Gómez | `paciente2@salud.es` | `password123` | 62.30 kg, 165.00 cm, Alergias: *Ibuprofeno, frutos secos* |

---

## Autenticación y Middlewares (Sin sesiones)

1. **Middleware de Token (`auth.token` — `AuthenticateApiToken`)**:
   - Comprueba el envío de un token válido en la petición tanto por **cabecera** (`Authorization: Bearer <token>` o `X-API-Token: <token>`) como por **parámetro** (`?token=<token>` o `api_token`).
   - Si falta o no es válido, devuelve HTTP `401` en JSON unificado.
2. **Middleware de Rol (`role.doctor` — `EnsureUserIsDoctor`)**:
   - Restringe las rutas de gestión médica exclusivamente a usuarios con rol `medico`.
   - Si accede un `paciente`, devuelve HTTP `403` en JSON unificado.

---

## Estructura de respuesta JSON unificada

Todas las respuestas (éxito y error) usan bloques `try/catch` y devuelven siempre la misma estructura:

```json
{
  "success": true,
  "message": "Descripción del resultado de la operación.",
  "data": {}
}
```

---

## Endpoints (`routes/api.php`)

### Públicos
| Método | Endpoint | Descripción |
| --- | --- | --- |
| `POST` | `/api/register` | Registro de usuario (`name`, `email`, `password`, `role` opcional, `weight`, `height`, `allergies`) |
| `POST` | `/api/login` | Validación de credenciales y generación de token único en `api_tokens` |

### Paciente (requiere token)
| Método | Endpoint | Descripción |
| --- | --- | --- |
| `GET` | `/api/patient/profile` | Consultar sus propios datos médicos, biométricos e historial completo |
| `GET` | `/api/patient/history` | Consultar únicamente las entradas de su historial médico |
| `PUT/PATCH` | `/api/patient/biometrics` | Actualizar su peso (`weight`) y/o altura (`height`) |
| `POST` | `/api/logout` | Revocar el token activo |

### Médico (requiere token + rol `medico`)
| Método | Endpoint | Descripción |
| --- | --- | --- |
| `GET` | `/api/doctor/patients` | Listar todos los pacientes registrados |
| `GET` | `/api/doctor/patients/{patient}` | Consultar la ficha completa e historial clínico de un paciente |
| `POST` | `/api/doctor/patients/{patient}/records` | Añadir una nueva entrada (`date`, `diagnosis`, `treatment`, `notes`) al historial de un paciente |
| `PUT/PATCH` | `/api/doctor/patients/{patient}/allergies` | Modificar las alergias (`allergies`) de un paciente |

---

## Workspace / Colección de Postman

En el directorio `postman/` se incluyen los archivos listos para importar en un **Workspace de Postman**:

- `postman/API_Sanitaria.postman_collection.json`: **18 llamadas organizadas en 5 carpetas** (Públicos, Paciente, Médico, Errores 401/403/404/422 y Logout) con tests integrados y scripts automáticos que actualizan `{{patient_token}}`, `{{doctor_token}}` y `{{patient_id}}` al hacer Login.
- `postman/API_Sanitaria.postman_environment.json`: Entorno configurado con `base_url = http://127.0.0.1:8000` y tokens iniciales del Seeder para que cualquier petición funcione también de forma individual desde el primer momento.

### Cómo usar en Postman
1. Arranca el servidor con `php artisan migrate:fresh --seed` y `php artisan serve`.
2. En Postman, crea o abre un Workspace y pulsa **Import** seleccionando la carpeta `postman/` (o ambos archivos JSON).
3. Selecciona el entorno **API Sanitaria - Local** en la esquina superior derecha.
4. Ejecuta las peticiones individualmente o mediante **Run collection** para verificar las 18 llamadas automáticamente.

---

## Tests automatizados

```bash
php artisan test
```
