# Documentación de KumbiaSQL

Edita el texto y el orden del menú en `pages.json`, la estructura común en `index.template.html` y el ejemplo en `example.php`. Ejecuta `python docs/build.py` desde la raíz para regenerar las páginas. Pygments solo se usa al generar el HTML.

Vista local: `php -S 127.0.0.1:8080 -t docs`. Ejemplo: `composer install` y `php docs/example.php` en la raíz.

API de esquema: ejecuta `php docs/example-schema.php` tras instalar el autoloader con Composer. El ejemplo solo usa SQLite en memoria.

Las pruebas de Record y Schema usan SQLite en memoria con `composer test`. Para repetir Schema en MariaDB, inicia una instancia local desechable y carga `KUMBIA_TEST_PORT`, `KUMBIA_TEST_PASSWORD` y `KUMBIA_TEST_DATADIR` apuntando solo a esa instancia; ejecuta `php tests/schema.php`. El test compara el directorio real del servidor antes de crear su base ficticia. Verifica el alta con recarga correcta o fallida y que el punto de guardado no confirma ni deshace el trabajo del llamador.

Para preparar la descarga desde un commit limpio:

```sh
git -c core.autocrlf=false archive --format=zip --prefix=kumbiasql/ -o kumbiasql.zip HEAD -- README.md LICENSE composer.json src tests docs/README.md docs/example.php docs/example-schema.php
```

Descomprime el ZIP en una carpeta nueva, ejecuta `composer validate --strict`, `composer install`, `composer test` y los dos ejemplos. Publica el ZIP solo si su contenido coincide con el commit revisado.
