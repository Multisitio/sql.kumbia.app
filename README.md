# KumbiaSQL

A small PHP 8.1+ library for database access and schema operations, independent of KumbiaPHP.
Tested with SQLite (3.39.2) and MariaDB (10.4.32). MySQL shares the MariaDB PDO adapter but has not been verified end to end; PostgreSQL is planned.

- [Documentation](https://sql.kumbia.app/)
- [Download](https://sql.kumbia.app/kumbiasql.zip)

PHP must have PDO enabled. Enable `pdo_sqlite` for the SQLite examples or `pdo_mysql` to connect to MariaDB/MySQL.

From this checkout, run `composer install` and `composer test`. The examples in
`docs/example.php` and `docs/example-schema.php` use SQLite in memory. Preview the
docs with `php -S 127.0.0.1:8080 -t docs`; see [the docs README](docs/README.md)
for build instructions.

This repository starts at the source of the documented KumbiaSQL release. It does
not include the older SQLite console or its archived databases.

License: [WTFPL](LICENSE).
