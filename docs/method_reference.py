"""Render reference content from the published API, without choosing its URLs."""

import json
import re
from html import escape


def load_methods(root, order):
	entries = json.loads((root / 'methods.json').read_text(encoding='utf-8'))
	if set(entries) != set(order) or len(set(order)) != len(order):
		raise ValueError('Each documented verb must have exactly one reference entry.')
	signatures = {name: [] for name in order}
	for owner in ('Record', 'Query', 'Schema', 'TableSchema'):
		source = (root.parent / 'src' / (owner + '.php')).read_text(encoding='utf-8')
		for static, method, parameters, returns in re.findall(
			r'public (static )?function (\w+)\(([^()\n]*)\): ([?\w|]+)', source
		):
			if method in signatures:
				signatures[method].append(
					f'{owner}{"::" if static else "->"}{method}({parameters}): {returns}'
				)
	for method, entry in entries.items():
		if not signatures[method] or not set(entry['see']) <= entries.keys():
			raise ValueError(f'Invalid reference for {method}.')
		keys = {arg for signature in signatures[method] for arg in re.findall(r'\$(\w+)', signature)}
		if keys != entry['params'].keys():
			raise ValueError(f'Parameter documentation does not match {method}: {keys}.')
		entry['signatures'] = signatures[method]
	return entries


def method_page(method, entry, highlight, example_setup, related, previous, following):
	def php(source):
		return '<code data-language="php">' + highlight(source.rstrip() + '\n', True) + '</code>'

	def link(label, href):
		return f'<a href="{escape(href, quote=True)}">{escape(label)}</a>'

	name = escape(method) + '()'
	html = [
		f'<h1><span aria-hidden="true">👉</span> {name}</h1>',
		f'<p>{escape(entry["description"])}</p>',
		'<h2 id="firma">Firma</h2>',
		php('\n'.join(entry['signatures'])),
		'<h2 id="parametros">Parámetros</h2>',
	]
	if entry['params']:
		html += ['<dl>', *(
			f'<dt><code>&#36;{escape(param)}</code></dt><dd>{escape(description)}</dd>'
			for param, description in entry['params'].items()
		), '</dl>']
	else:
		html.append('<p>No recibe parámetros.</p>')
	html += [
		'<h2 id="retorno">Valor devuelto</h2>',
		f'<p>{escape(entry["returns"])}</p>',
		'<h2 id="notas">Errores y notas</h2>',
		f'<p>{escape(entry["notes"])}</p>',
		'<h2 id="ejemplo">Ejemplo <span aria-hidden="true">👇</span></h2>',
		example_setup,
		php(entry['example']),
		'<h2 id="relacionados">Véase también</h2>',
		'<ul>',
		*(f'<li>{link(label + "()", href)}</li>' for label, href in related),
		'</ul>',
	]
	links = []
	if previous:
		links.append(link('‹ ' + previous[0] + '()', previous[1]))
	if following:
		links.append(link(following[0] + '() ›', following[1]))
	if links:
		html += ['<hr>', '<p>' + ' · '.join(links) + '</p>']
	return '\n'.join(html)
