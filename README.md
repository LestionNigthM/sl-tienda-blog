# Blog de la tienda LYS (Second Life)

Blog sencillo en PHP para la tienda LYS: vitrina automática de productos del
Marketplace de Second Life, blog con entradas y comentarios moderados, y panel
de administración.

## Diseño

El aspecto es el de lysstore.net: tipografías Playfair Display (titulares)
y Jost (texto), paleta crema y dorado con secciones negras, y modo oscuro
automático según el sistema. La página principal incluye la sección del
calendario "LYS 12 Days of Christmas" (13–24 de diciembre de 2026) con sus
fotos en `assets/advent-*.jpg` y las de los regalos que son productos
(`assets/lys0005.jpg`, `lys0006.jpg`, `lys0007.jpg`).

> Ojo: `setup.sh` es el generador original del proyecto y todavía genera el
> diseño viejo. No lo corras sobre esta versión (se niega a sobrescribir
> salvo con `--force`); si lo corres con `--force`, restaura el diseño viejo.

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
   ID del Marketplace (los que no estén ahí muestran `L$ ---`). También
   puedes editarlos desde el panel: **Precios** en el menú del admin
   (`admin/precios.php`), sin tocar el archivo a mano.
5. En `cuerpos.json` van los cuerpos que admite cada producto, por su ID del
   Marketplace (el mismo de `precios.json`): si un producto está ahí, esos
   datos mandan sobre lo que el scraper detecta solo del título. Con
   `"universal": true` el producto aparece en todos los filtros de cuerpo
   (diademas, peluches). Si editas el archivo, el caché se invalida solo.
   También puedes editarlo con casillas desde el panel: **Cuerpos** en el
   menú del admin (`admin/cuerpos.php`), sin tocar el archivo a mano.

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
- `cuerpos.json` — cuerpos verificados por producto (filtro por cuerpo)
- `precios.json` — precios manuales por ID del Marketplace
- `sl-products.php` — lo mismo vía RSS (alternativo)
- `admin/` — panel: entradas, comentarios, login, editor de cuerpos y precios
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
