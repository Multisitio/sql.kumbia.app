<?php

require dirname(__DIR__) . '/vendor/autoload.php';

use KumbiaSQL\PdoAdapter;
use KumbiaSQL\Record;

final class Partida extends Record
{
	protected const TABLE = 'partidas';
}

$pdo = new PDO('sqlite::memory:');
$pdo->exec("CREATE TABLE partidas (
	id INTEGER PRIMARY KEY,
	nombre TEXT NOT NULL,
	estado TEXT NOT NULL DEFAULT 'abierta'
)");
Partida::connect(new PdoAdapter($pdo));

// [create]
$partida = Partida::add(['nombre' => 'Afueras']);
$id = $partida->col('id');
echo $partida->col('estado'), PHP_EOL; // abierta

// [read]
$encontrada = Partida::row($id);
echo $encontrada->col('nombre'), PHP_EOL; // Afueras

$abiertas = Partida::where('estado', 'abierta');
$primera = $abiertas->orderBy('id')->row();
$pagina = $abiertas->orderBy('id')->limit(20, 0)->all();

// [update]
$partida->upd(['estado' => 'cerrada']);
echo $partida->col('estado'), PHP_EOL; // cerrada

// [scalar]
$nombre = Partida::where('id', $id)->col('nombre');
echo $nombre, PHP_EOL; // Afueras

// [delete]
var_export($partida->del()); // true
echo PHP_EOL;
var_export(Partida::row($id)); // NULL
echo PHP_EOL;

// [count]
$total = Partida::where('estado', 'cerrada')->count();
echo $total, PHP_EOL;
