# Blog de la tienda LYS (Second Life)

Blog sencillo en PHP para la tienda LYS: vitrina automática de productos del
Marketplace de Second Life, blog con entradas y comentarios moderados, y panel
de administración.

## Requisitos

- PHP 8 o superior
- Extensiones de PHP: `sqlite3` (PDO), `curl`, `mbstring`, `iconv`
- Un servidor web (Apache o Nginx) con permiso de escritura en las carpetas
  `cache/`, `datos/` y `uploads/`

## Instalación

1. Sube todos los archivos a la carpeta pública de tu hosting.
2. Dale permiso de escritura (775) a las carpetas `cache/`, `datos/` y `uploads/`.
   El blog crea solo la base de datos `datos/blog.sqlite` al primer uso.
3. Entra al panel de administración en `tu-sitio.com/admin/login.php`
   (usuario: `admin`) y cambia la contraseña con los pasos de abajo.
4. En `precios.json` puedes poner los precios manuales de los productos por su
   ID del Marketplace (los que no estén ahí muestran `L$ ---`).

## Cambiar la contraseña del admin

La contraseña **no** se guarda en texto plano: en `config.php` solo va su hash.
Para generar uno nuevo, corre en el servidor:

```bash
php -r "echo password_hash('tu-nueva-clave-larga', PASSWORD_DEFAULT), PHP_EOL;"
```

Copia el hash que imprime (empieza por `$2y$`) y ponlo en `config.php`:

```php
define('ADMIN_PASS_HASH', '$2y$10$...el hash completo...');
```

Guarda el archivo y entra con la clave nueva. No compartas ni subas a GitHub
la clave en texto plano, solo el hash.

## Estructura

- `index.php` — vitrina de productos del Marketplace
- `blog.php` y `post.php` — blog y entradas con comentarios
- `get-products.php` — trae los productos del Marketplace (con caché)
- `sl-products.php` — lo mismo vía RSS (alternativo)
- `admin/` — panel: entradas, comentarios, login
- `includes/db.php` — base de datos SQLite
- `assets/style.css` — estilos
- `datos/` — base de datos (protegida, no accesible por web)
- `cache/` — caché de productos (protegida, no accesible por web)
- `uploads/` — imágenes de las entradas (sin ejecución de PHP)

## Seguridad

- La base de datos y la caché están protegidas con `.htaccess`
  (`Require all denied`): no se pueden descargar por internet.
- El panel usa token CSRF en todos los formularios y el borrado de entradas
  solo funciona por POST.
- El login se bloquea 15 minutos después de 5 intentos fallidos.
- Las contraseñas se guardan con hash bcrypt, nunca en texto plano.
