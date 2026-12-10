import json
import re
from html import escape, unescape
from pathlib import Path
from urllib.parse import urljoin

from pygments import lex
from pygments.lexers import PhpLexer
from pygments.token import Keyword, Name, String

from method_reference import load_methods, method_page

root = Path(__file__).parent
kind = {Keyword: 'keyword', String: 'string', Name: 'name'}

def highlight(source, inline):
	return ''.join(
		f'<span data-token="{name}">{escape(value, quote=False)}</span>' if name else escape(value, quote=False)
		for token, value in lex(source, PhpLexer(startinline=inline))
		for name in [next((name for group, name in kind.items() if token in group), None)]
	)

def url(slug):
	return f'/contents/{slug}.html' if slug else '/'

pages = json.loads((root / 'pages.json').read_text(encoding='utf-8'))
template = (root / 'index.template.html').read_text(encoding='utf-8')
example = (root / 'example.php').read_text(encoding='utf-8')
setup, *parts = re.split(r'^// \[([a-z]+)\]\n', example, flags=re.M)
snippets = dict(zip(parts[::2], parts[1::2]))
schema_example = (root / 'example-schema.php').read_text(encoding='utf-8')
_, *schema_parts = re.split(r'^// \[([a-z]+)\]\n', schema_example, flags=re.M)
snippets.update(zip(schema_parts[::2], schema_parts[1::2]))
snippets['database'] = """$schema = new Schema($admin);
$schema->addDb('kumbia_ejemplo');
print_r($schema->dbs());
$schema->altDb('kumbia_ejemplo', 'utf8mb4_bin');
$schema->delDb('kumbia_ejemplo');
"""
snippets['setup'] = setup
snippets['quickstart'] = setup.rstrip() + "\n\necho Partida::add(['nombre' => 'Afueras'])->col('nombre'), PHP_EOL;\n"
site = 'https://sql.kumbia.app'

(root / 'contents').mkdir(exist_ok=True)

pattern = r'<code id="api-([A-Za-z]+)"'
groups = {key: re.findall(pattern, content) for key, _, content in pages}
order = [method for group in groups.values() for method in group]
methods = load_methods(root, order)

def method_url(method):
	return url(method)

def nav_link(label, href, mark, active):
	current = ' aria-current="page"' if active else ''
	return f'<a href="{href}"{current}><span aria-hidden="true">{mark}</span> {escape(label)}</a>'

def navigation(slug, current_method=None):
	items = []
	for key, label, _ in pages:
		selected = key == slug
		if not key or not groups[key]:
			items.append('<li>' + nav_link(label, url(key), '⮞', selected and current_method is None) + '</li>')
			if not key:
				items.append('<li>' + nav_link('Empieza en 2 minutos', '/#empieza', '⮞', False) + '</li>')
				for method in groups[key]:
					items.append('<li>' + nav_link(method + '()', method_url(method), '✦', method == current_method) + '</li>')
			continue
		current = ' aria-current="page"' if selected and current_method is None else ''
		expanded = 'true' if selected else 'false'
		hidden = '' if selected else ' hidden'
		items.append(f'<li><a href="{url(key)}" aria-expanded="{expanded}" aria-controls="family-{key}"{current}><span aria-hidden="true">⮞</span> {escape(label)}</a><ul id="family-{key}"{hidden}>')
		for method in groups[key]:
			items.append('<li>' + nav_link(method + '()', method_url(method), '✦', method == current_method) + '</li>')
		items.append('</ul></li>')
	return '\n'.join(items)

def publish(path, title, nav, body):
	page = template.replace('%%TITLE%%', escape(title)).replace('%%NAV%%', nav).replace('%%CONTENT%%', body)
	(root / path).write_text(page, encoding='utf-8', newline='\n')

def code_block(source, inline=True):
	return '<code data-language="php">' + highlight(source.rstrip() + '\n', inline) + '</code>'

for slug, title, body in pages:
	body = re.sub(
		r'(<code id="api-([A-Za-z]+)">)(.*?)(</code>)',
		lambda m: f'{m[1]}<a href="{method_url(m[2])}">{m[3]}</a>{m[4]}',
		body,
	)
	body = re.sub(
		r'%%([a-z]+)%%',
		lambda m: code_block(snippets[m[1]], m[1] not in {'setup', 'quickstart'}),
		body,
	)
	publish(url(slug).lstrip('/') if slug else 'index.html', title, navigation(slug), body)

sqlite_setup = setup.rstrip().replace(
	'Partida::connect(new PdoAdapter($pdo));',
	'$adapter = new PdoAdapter($pdo);\nPartida::connect($adapter);',
)
sqlite_setup += """
$schema = new \\KumbiaSQL\\Schema($adapter);
Partida::add(['id' => 1, 'nombre' => 'Afueras']);
"""
maria_setup = """<?php
require dirname(__DIR__) . '/vendor/autoload.php';

use KumbiaSQL\\PdoAdapter;
use KumbiaSQL\\Schema;

// Solo una instancia de pruebas, nunca una base compartida.
$pdo = new PDO(getenv('KUMBIA_SQL_DSN'), getenv('KUMBIA_SQL_USER'), getenv('KUMBIA_SQL_PASSWORD'));
$schema = new Schema(new PdoAdapter($pdo));
"""
server_methods = {'modCol', 'addDb', 'altDb', 'delDb'}

def setup_for(method):
	if method == 'modCol':
		return maria_setup + "$schema->addTable('partidas', ['estado' => 'string']);\n"
	if method in {'altDb', 'delDb'}:
		return maria_setup + "$schema->addDb('kumbia_ejemplo');\n"
	return maria_setup if method == 'addDb' else sqlite_setup

def example_setup(method):
	help_text = ('Usa una instancia desechable de MariaDB/MySQL. Configura las tres variables de entorno con una conexión de pruebas.'
		if method in server_methods else 'El ejemplo usa SQLite en memoria; no toca tus datos.')
	return (f'<p>{help_text} Tras ejecutar <code>composer install</code>, guarda la preparación como <code>docs/prueba.php</code>, pega el ejemplo debajo y ejecuta <code>php docs/prueba.php</code>.</p>'
		+ '<details><summary>Preparación del ejemplo</summary>'
		+ code_block(setup_for(method), False) + '</details>')

for index, method in enumerate(order):
	entry = methods[method]
	parent = next(key for key, group in groups.items() if method in group)
	previous = order[index - 1] if index else None
	following = order[index + 1] if index + 1 < len(order) else None
	body = method_page(method, entry, highlight, example_setup(method),
		[(other, method_url(other)) for other in entry['see']],
		(previous, method_url(previous)) if previous else None,
		(following, method_url(following)) if following else None)
	publish(method_url(method).lstrip('/'), method + '()', navigation(parent, method), body)


def markdown(body):
	body = re.sub(r'<span aria-hidden="true">.*?</span> ?', '', body)
	body = re.sub(r'<h([12])(?: [^>]*)?>(.*?)</h[12]>', lambda m: '#' * (int(m[1]) + 1) + ' ' + m[2], body)
	body = re.sub(r'<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>', lambda m: f'[{m[2]}]({urljoin(site, m[1])})', body)
	body = re.sub(r'<code(?: [^>]*)?>(.*?)</code>', r'`\1`', body)
	body = re.sub(r'<li>(.*?)</li>', r'- \1', body)
	body = re.sub(r'<[^>]+>', '', body)
	body = '\n'.join(line.rstrip() for line in body.splitlines())
	return re.sub(r'%%([a-z]+)%%', lambda m: '\n```php\n' + snippets[m[1]].strip() + '\n```', unescape(body))

reference = ['# KumbiaSQL', 'Referencia de la biblioteca. PHP 8.1 o posterior.',
	'Punto de entrada: [Empieza en 2 minutos](https://sql.kumbia.app/#empieza).']
for _, _, body in pages:
	reference.append(markdown(body))
reference.append('## Referencia por método')
for method in order:
	entry = methods[method]
	signatures = '\n'.join(entry['signatures'])
	params = '\n'.join(f'- `{name}`: {value}' for name, value in entry['params'].items())
	see = ', '.join(f'[{other}()]({site}{method_url(other)})' for other in entry['see'])
	reference.extend([
		f'### [{method}()]({site}{method_url(method)})',
		entry['description'],
		'```php\n' + signatures + '\n```',
		'**Parámetros:**\n\n' + (params or 'No recibe parámetros.'),
		'**Valor devuelto:** ' + entry['returns'],
		'**Errores y notas:** ' + entry['notes'],
		'**Ejemplo:**\n\n```php\n' + entry['example'] + '\n```',
		'**Véase también:** ' + see,
	])
(root / 'reference.md').write_text('\n\n'.join(reference) + '\n', encoding='utf-8', newline='\n')

locations = '\n'.join(f'\t<url><loc>{site}{url(slug)}</loc></url>' for slug in [key for key, _, _ in pages] + order)
(root / 'sitemap.xml').write_text(
	'<?xml version="1.0" encoding="UTF-8"?>\n<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">\n'
	+ locations + '\n</urlset>\n', encoding='utf-8', newline='\n')
(root / 'robots.txt').write_text(f'User-agent: *\nSitemap: {site}/sitemap.xml\n', encoding='utf-8', newline='\n')
