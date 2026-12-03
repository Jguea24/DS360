# Cine360: backend

Laravel 13. Incluye la API de la app móvil, la web pública y el panel de administración.

| Dirección | Qué es |
| --- | --- |
| `/catalogo` | Web pública con reproductor |
| `/admin` | Panel de administración |
| `/api` | API ([detalle](CATALOG_API.md)) |

## Empezar

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan storage:link
php artisan serve
```

Registra una cuenta en `/registro` y conviértela en administradora con `php artisan catalog:make-admin correo@ejemplo.com`.

## Dónde está cada cosa

- `app/Services/CatalogService.php`: qué se muestra en el catálogo. Lo usan la API y la web.
- `app/Services/CatalogPresenter.php`: qué datos se entregan de cada título.
- `app/Services/MediaStorage.php`: imágenes, subtítulos y videos privados.
- `app/Models/Concerns/`: reglas de publicación y enlaces únicos.
- `app/Http/Controllers/Api`, `Panel` y `Site`: API, panel y web pública.
- `resources/views/components`: piezas reutilizables de las pantallas.
- `public/css` y `public/js`: estilos y comportamiento. No requieren compilación.

## Comprobar los cambios

```sh
php artisan test
vendor/bin/pint --test
```

Despliegue: [DEPLOY_PRODUCTION.md](DEPLOY_PRODUCTION.md).
