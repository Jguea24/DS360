# Publicar el API en grefa.vivirconubuntu.com

La aplicación es Laravel 13 y requiere PHP 8.3 o superior. El dominio debe servir la carpeta `backend/public`; nunca se debe publicar la raíz `backend/`, porque allí están `.env`, el código y otros archivos privados.

## Valores de producción

Usa [`.env.production.example`](.env.production.example) como guía y crea el `.env` directamente en el servidor. No subas claves ni contraseñas al repositorio. Configura una base MySQL/MariaDB persistente del hosting; SQLite local no es apropiado para esta publicación.

En el panel DNS, el registro `A` de `grefa.vivirconubuntu.com` debe apuntar a la IP del hosting, o el `CNAME` al destino que indique el proveedor. Este entorno no pudo resolver el subdominio, por lo que no se pudo confirmar su destino DNS. Activa un certificado SSL para que el servicio responda por HTTPS.

## Despliegue en servidor con SSH

Desde `backend/`, sube el código (sin `vendor/` si se instalarán dependencias en el servidor) y configura el document root del subdominio en `backend/public`. En el servidor:

```sh
composer install --no-dev --optimize-autoloader
cp .env.production.example .env
php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan optimize
```

Edita `.env` antes de ejecutar migraciones: completa credenciales MySQL, confirma `APP_URL`, y agrega los orígenes reales de la aplicación web en `CORS_ALLOWED_ORIGINS` y `SANCTUM_STATEFUL_DOMAINS`. `key:generate` se ejecuta una sola vez; conserva la misma `APP_KEY` en siguientes despliegues para poder leer datos cifrados existentes. Asegura permisos de escritura para `storage/` y `bootstrap/cache/`.

Si ya tenías videos subidos desde el panel, ejecuta una vez `php artisan catalog:secure-videos` para moverlos a la carpeta privada.

Al terminar, `https://grefa.vivirconubuntu.com/up` debe responder `200`. La API está bajo `https://grefa.vivirconubuntu.com/api`, por ejemplo `/api/catalog/home`. Ejecuta `php artisan route:list --path=api` para revisar rutas.

## Hosting compartido sin SSH

Configura el dominio para que su raíz pública apunte a `backend/public`, solicita al proveedor habilitar PHP 8.3 y extensiones requeridas por Laravel (incluyendo PDO MySQL, OpenSSL, Mbstring, Tokenizer, XML, Ctype, JSON, BCMath, Fileinfo). Si el panel no permite cambiar el document root ni ejecutar Composer/comandos Artisan, ese plan no es suficiente para desplegar esta app de forma segura; solicita esas capacidades o usa un VPS/hosting Laravel.

## App Expo

Para la app web o una compilación nativa, define `EXPO_PUBLIC_API_URL_WEB` y/o `EXPO_PUBLIC_API_URL_NATIVE` al valor `https://grefa.vivirconubuntu.com/api` en el entorno de compilación. En Expo, estas variables se incorporan al cliente público; no pongas secretos ahí. Reconstruye la app tras cambiar la URL.

Para la interfaz web autenticada, el origen real del sitio debe estar en `CORS_ALLOWED_ORIGINS`; el host sin esquema ni ruta debe estar en `SANCTUM_STATEFUL_DOMAINS`. Usa cookies seguras en HTTPS. Si el sitio y el API están en el mismo origen no se requiere habilitar otros orígenes.

## Antes de anunciarlo

- `APP_DEBUG=false`, `APP_ENV=production` y HTTPS activo.
- Base de datos remota persistente respaldada, credenciales no predeterminadas.
- Crear/verificar el usuario administrador y asignar el rol con `php artisan catalog:make-admin correo@ejemplo.com`.
- Configurar `TMDB_READ_ACCESS_TOKEN` solo si se habilita importación desde TMDB.
- Probar `/up`, inicio de sesión y los endpoints que usará la app.
- No uses la base de datos SQLite de desarrollo ni copies la `.env` local al hosting.
