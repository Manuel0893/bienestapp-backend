# Bienestapp

Seguimiento de bienestar para personas trabajadoras en Chile, desarrollado por **Raen Tech**.
Contacto: informaciones@raentech.cl

> Versión preliminar, en etapa de pruebas.

Las personas hacen un check-in diario desde una app móvil. Un motor de triaje con reglas fijas
clasifica cada situación en verde, amarillo o rojo. Los casos amarillos y rojos llegan a un panel web,
donde el **profesional designado**, según corresponda, los toma, registra el acompañamiento y
deriva. Las decisiones y diligencias corresponden a la **institución de prevención** (ACHS, Mutual
de Seguridad CChC o IST), que cuenta con sus propios recursos clínicos.

Este repositorio contiene el backend (API para la app móvil) y el panel web. La app móvil
(Expo) vive en un repositorio aparte: `bienestapp-movil`.

## Tecnologías

- **Backend:** Laravel 13, PHP 8.3 o superior (en producción 8.4).
- **Panel web:** Inertia v3 + React 19 + TypeScript + Tailwind, empaquetado con Vite.
- **Base de datos:** MySQL en producción; SQLite en desarrollo local.
- **Autenticación:** Fortify (correo y contraseña; 2FA obligatorio para administradores y supervisores) para el panel; código de un solo
  uso por correo para la app móvil.
- **Pruebas:** Pest. **Estilo:** Laravel Pint (PHP) y Vite+ (`vp check`) para el frontend.

## Puesta en marcha local

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite      # base local (DB_CONNECTION=sqlite en .env.example)
php artisan migrate --seed
npm install
composer run dev                    # servidor, cola y Vite
```

El `.env` local es ficticio. **Nunca copies el `.env` de producción a tu equipo ni lo subas al
repositorio.** Con los datos de ejemplo, el panel acepta `profesional1@example.com` con la
contraseña indicada en `database/seeders/UserSeeder.php`.

### Comandos útiles

| Qué                              | Comando                                                                                  |
| -------------------------------- | ---------------------------------------------------------------------------------------- |
| Pruebas                          | `php artisan test --compact`                                                             |
| Formato PHP                      | `vendor/bin/pint --dirty`                                                                |
| Formato y lint del frontend      | `npm run check:fix`                                                                      |
| Tipos de TypeScript              | `npm run types:check`                                                                    |
| Compilar el frontend             | `npm run build`                                                                          |
| Crear el primer administrador    | `php artisan panel:crear-administrador correo "Nombre"`                                  |
| Crear un profesional             | `php artisan panel:crear-profesional correo "Nombre" --registro-sis=XXXX [--supervisor]` |
| Crear una organización           | `php artisan organizacion:crear`                                                         |
| Revisar la seguridad del entorno | `php artisan seguridad:verificar`                                                        |

Si cambias el frontend y no lo ves reflejado, ejecuta `npm run dev` o `npm run build`: los
archivos compilados viven en `public/build`.

## Convenciones del proyecto

- Tablas y columnas en español; todo modelo declara `protected $table`.
- Estados como enums de PHP respaldados por string, en `app/Enums`.
- Controladores delgados (`Api` para la app móvil, `Panel` para el dashboard); la lógica va en
  `app/Services`.
- `identidades` (nombre, RUT, teléfono) se mantiene separada de `app_users` y solo se une por
  `codigo_interno`. No hay relación Eloquent entre ambas.
- Datos sensibles cifrados con el cast `encrypted`.
- Nunca se usan datos reales de personas en seeders, factories ni pruebas.

## Estructura del proyecto

```text
bienest-app/
|-- app/
|   |-- Actions/
|   |   `-- Fortify/              # Alta de usuarios y reseteo de contraseña
|   |-- Concerns/                 # Reglas de validación reutilizables
|   |-- Console/
|   |   `-- Commands/             # Comandos artisan (crear profesional, purgas, verificación)
|   |-- Contracts/                # Interfaces (p. ej. ProveedorIa)
|   |-- Enums/                    # Estados y catálogos (NivelCaso, EstadoCheckIn, ...)
|   |-- Http/
|   |   |-- Controllers/
|   |   |   |-- Api/              # Endpoints de la app móvil
|   |   |   |-- Panel/            # Controladores del dashboard
|   |   |   `-- Settings/         # Perfil y seguridad de la cuenta
|   |   |-- Middleware/
|   |   |-- Requests/             # Validación (Api, Panel, Settings)
|   |   `-- Resources/            # Formato de las respuestas JSON
|   |-- Jobs/                     # Trabajos en cola
|   |-- Mail/                     # Correos (código de acceso)
|   |-- Models/                   # Modelos Eloquent
|   |-- Policies/                 # Autorización (casos, turnos, orientaciones)
|   |-- Providers/
|   |-- Rules/                    # Reglas propias (RUT chileno)
|   `-- Services/                 # Lógica de negocio
|       |-- TriajeService.php     # Reglas verde / amarillo / rojo
|       |-- CasoService.php       # Casos, notas, derivaciones
|       |-- RegistroPanelService.php
|       `-- Ia/                   # Anonimizador y proveedores de IA (apagada en el piloto)
|-- bootstrap/
|-- config/                       # Incluye seguimiento.php (umbrales del triaje), panel.php, piloto.php
|-- database/
|   |-- factories/
|   |-- migrations/
|   `-- seeders/                  # Catálogos y datos de demostración ficticios
|-- docs/                         # Documentación (despliegue, API móvil, política de privacidad, QA)
|   |-- diagramas/                # Diagramas de arquitectura y de clases
|   `-- docx/                     # Versiones Word de los documentos
|-- lang/                         # Traducciones (es)
|-- public/                       # Punto de entrada web y frontend compilado (build/)
|-- resources/
|   |-- js/
|   |   |-- components/           # Componentes de React (casos, dashboard, ui/)
|   |   |-- hooks/                # Hooks reutilizables
|   |   |-- layouts/              # Estructuras de página (app, auth, settings)
|   |   |-- lib/                  # Utilidades, estados de check-in, política de privacidad
|   |   |-- pages/                # Páginas de Inertia
|   |   |   |-- auth/             # Inicio de sesión, 2FA, recuperación
|   |   |   |-- panel/
|   |   |   |   |-- casos/        # Lista y detalle de casos
|   |   |   |   |-- metricas/
|   |   |   |   |-- registro/     # Registro semanal por persona
|   |   |   |   `-- turnos/
|   |   |   |-- settings/         # Perfil, seguridad, apariencia
|   |   |   |-- dashboard.tsx
|   |   |   `-- welcome.tsx       # Portada pública
|   |   |-- types/                # Tipos de TypeScript
|   |   `-- app.tsx
|   `-- views/                    # Plantilla base y correos (Blade)
|-- routes/
|   |-- api.php                   # API de la app móvil
|   |-- web.php                   # Panel web
|   |-- settings.php
|   `-- console.php               # Tareas programadas
|-- storage/
|-- tests/
|   |-- Feature/                  # Pruebas de API, panel, servicios y seguridad
|   `-- Unit/
|-- .env.example                  # Plantilla de variables de entorno (sin secretos)
|-- composer.json
|-- package.json
`-- vite.config.ts
```

## Despliegue y seguridad

Ver [`docs/despliegue.md`](docs/despliegue.md). En producción corren Nginx, PHP-FPM, MySQL, un
worker de colas bajo Supervisor y el planificador (`schedule:run`) por cron. Variables importantes
del `.env`:

- `APP_ENV=production` y `APP_DEBUG=false`.
- `ACCESO_DEMO=false` (el acceso de demostración debe estar apagado).
- El administrador no ve casos salvo con un acceso excepcional de solo lectura, abierto con un motivo y por tiempo limitado.
- El administrador gestiona las cuentas desde Panel > Usuarios (con auditoría en Panel > Auditoría).
- Las cuentas se crean con `panel:crear-administrador` (la primera) y `panel:crear-profesional`; no hay registro público.

## Documentación

| Documento                                                    | Contenido                                      |
| ------------------------------------------------------------ | ---------------------------------------------- |
| [`docs/despliegue.md`](docs/despliegue.md)                   | Servidor, seguridad y verificación del entorno |
| [`docs/panel-dashboard.md`](docs/panel-dashboard.md)         | Funcionamiento del panel y reglas de triaje    |
| [`docs/api-movil.md`](docs/api-movil.md)                     | API que consume la app móvil                   |
| [`docs/politica-privacidad.md`](docs/politica-privacidad.md) | Política de privacidad (versión preliminar)    |
| [`docs/arquitectura-comun.md`](docs/arquitectura-comun.md)   | Arquitectura general                           |
| [`docs/pruebas-qa.md`](docs/pruebas-qa.md)                   | Casos de prueba                                |

## Licencia

MIT. © Raen Tech.
