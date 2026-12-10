<?php
declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Schema;

// [tables]
$schema = new Schema(new PdoAdapter(new PDO('sqlite::memory:')));
$schema->addTable('partidas', ['id' => 'integer', 'nombre' => 'text'], 'id');
print_r($schema->tables());
$mesas = $schema->table('partidas')->renTable('mesas');

// [columns]
$mesas->addCol('plazas', [
	'type' => 'integer', 'nullable' => false, 'default' => 4, 'check' => ['>=', 1],
]);
$mesas->renCol('plazas', 'aforo');
print_r($mesas->cols());

// [indexes]
$indice = $mesas->addIndex(['nombre'], unique: true);
print_r($mesas->indexes());
$mesas->delIndex($indice);

// [cleanup]
$mesas->delCol('aforo');
$mesas->delTable();
