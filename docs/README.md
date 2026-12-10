# Documentación de KumbiaSQL

Edita el texto y el orden del menú en `pages.json`, la estructura común en `index.template.html` y el ejemplo en `example.php`. Ejecuta `python docs/build.py` desde la raíz para regenerar las páginas. Pygments solo se usa al generar el HTML.

Vista local: `php -S 127.0.0.1:8080 -t docs`. Ejemplo: `composer install` y `php docs/example.php` en la raíz.

API de esquema: ejecuta `php docs/example-schema.php` tras instalar el autoloader con Composer. El ejemplo solo usa SQLite en memoria.
