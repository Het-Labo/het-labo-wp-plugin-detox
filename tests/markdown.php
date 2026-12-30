<?php
/**
 * Test voor includes/markdown-omzetting.php, zonder WordPress: php tests/markdown.php
 */

require __DIR__ . '/../includes/markdown-omzetting.php';

$fouten = 0;
$aantal = 0;

function gelijk( $wat, $verwacht, $kreeg ) {
	global $fouten, $aantal;
	$aantal++;
	if ( $verwacht !== $kreeg ) {
		$fouten++;
		echo "FOUT  $wat\n  verwacht: " . json_encode( $verwacht, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n  kreeg:    " . json_encode( $kreeg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) . "\n";
	}
}

// De testreeks van https://acceptmarkdown.com/guides/accept-parsing, daarna eigen gevallen.
foreach ( array(
	array( 'text/markdown', 'markdown' ),
	array( 'text/markdown, text/html;q=0.8', 'markdown' ),
	array( 'text/markdown, text/html, */*', 'markdown' ),
	array( 'text/markdown, */*', 'markdown' ),
	array( '*/*, text/markdown', 'markdown' ),
	array( 'text/*, text/markdown', 'markdown' ),
	array( '*/*, text/html', 'html' ),
	array( 'text/html, text/markdown', 'html' ),
	array( 'text/html;q=1.0, text/markdown;q=0.5', 'html' ),
	array( 'text/html', 'html' ),
	array( 'text/markdown;q=0, text/html', 'html' ),
	array( null, 'html' ),
	array( '*/*', 'html' ),
	array( 'text/*', 'html' ),
	array( '', 'html' ),
	array( 'text/markdown;q=0', '' ),
	array( 'text/markdown;q=0, */*', 'html' ),
	array( 'text/html;q=0, */*', 'markdown' ),
	array( 'text/html;q=0, text/markdown;q=0', '' ),
	array( 'application/pdf', '' ),
	array( 'application/xhtml+xml', 'html' ),
	array( 'TEXT/Markdown ; Q=1 , text/html ; q=0.9', 'markdown' ),
	array( 'text/markdown; charset=utf-8; variant=GFM', 'markdown' ),
	array( 'text/markdownx, text/html', 'html' ),
	array( 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8', 'html' ),
	array( 'image/avif,image/webp,image/*,*/*;q=0.8', 'html' ),
) as $geval ) {
	gelijk( 'Accept: ' . var_export( $geval[0], true ), $geval[1], hlwr_markdown_kies( $geval[0] ) );
}

function md( $main ) {
	return hlwr_html_naar_markdown( "<!DOCTYPE html><html><head><title>T</title></head><body><header>KOP</header><main><h1>H</h1>$main</main><footer>VOET</footer></body></html>", 'https://x.be/a/b/?p=1' );
}

foreach ( array(
	'accenten en entiteiten'  => array( '<p>Eén &amp; tweeën – kmo&#8217;s €</p>', 'Eén & tweeën – kmo’s €' ),
	'koppen'                  => array( '<h2>A <b>b</b></h2><h3> </h3><h6>C #</h6>', "## A **b**\n\n###### C \\#" ),
	'spaties rond vet'        => array( '<p>a<strong> b </strong>c <em>d</em><b></b></p>', 'a **b** c *d*' ),
	'vet binnen vet'          => array( '<p><b>a <strong>b</strong></b></p>', 'a **b**' ),
	'links absoluut'          => array( '<p><a href="/k/">1</a> <a href="#z">2</a> <a href="c">3</a> <a href="//y.be/(q) r">4</a> <a href="?s=1">5</a></p>', '[1](https://x.be/k/) [2](https://x.be/a/b/?p=1#z) [3](https://x.be/a/b/c) [4](https://y.be/%28q%29%20r) [5](https://x.be/a/b/?s=1)' ),
	'link zonder doel'        => array( '<p><a href="javascript:alert(1)">a</a> <a>b</a> <a href="#">c</a> <a href="/x"></a></p>', 'a b c' ),
	'link met aria-label'     => array( '<p><a href="/in" aria-label="LinkedIn"><svg><path/></svg></a><a href="/x">X</a></p>', '[LinkedIn](https://x.be/in) [X](https://x.be/x)' ),
	'kaart met kop'           => array( '<a href="/c"><article><h3>Case</h3><p>uitleg</p></article></a>', "### [Case](https://x.be/c)\n\nuitleg" ),
	'kaart zonder kop'        => array( '<a href="/c"><div>Een</div><div>twee</div></a>', '[Een twee](https://x.be/c)' ),
	'lijsten'                 => array( '<ul><li>a<ul><li>b</li></ul></li><li>c</li></ul><ol start="3"><li>d</li><li>e</li></ol>', "- a\n  - b\n- c\n\n3. d\n4. e" ),
	'lijst met alineas'       => array( '<ol><li><p>a</p><p>b</p></li><li>c</li></ol>', "1. a\n\n   b\n\n2. c" ),
	'citaat'                  => array( '<blockquote><p>a</p><p>b</p></blockquote>', "> a\n>\n> b" ),
	'code'                    => array( "<p><code>a`b</code></p><pre><code class=\"language-php\">\$a = '*';\n  b();\n</code></pre>", "``a`b``\n\n```php\n\$a = '*';\n  b();\n```" ),
	'tabel'                   => array( '<table><thead><tr><th>A</th><th>B</th></tr></thead><tbody><tr><td>1|2</td><td><p>x</p></td></tr></tbody></table>', "| A | B |\n| --- | --- |\n| 1\\|2 | x |" ),
	'tabel zonder kop'        => array( '<table><tr><td>1</td><td>2</td></tr></table>', "|  |  |\n| --- | --- |\n| 1 | 2 |" ),
	'beeld'                   => array( '<p><img src="/i.png" alt="Een [foto]"><img src="/d.png" alt=""><img src="data:x" data-src="/l.png" alt="L"></p>', '![Een \\[foto\\]](https://x.be/i.png) ![L](https://x.be/l.png)' ),
	'regeleinde'              => array( '<p>a<br> b<br></p>', "a\\\nb" ),
	'ontsnappen'              => array( '<p>*a* _b_ c_d `e` &lt;script&gt; [f]</p><p># g</p><p>1. h</p><p>- i</p>', "\\*a\\* \\_b\\_ c_d \\`e\\` \\<script> \\[f\\]\n\n\\# g\n\n1\\. h\n\n\\- i" ),
	'weggelaten'              => array( '<script>var a = "</p>";</script><style>x{}</style><nav>n</nav><form><input value="v"><label>l</label></form><p hidden>h</p><span aria-hidden="true">→</span><p>ok</p>', 'ok' ),
	'details'                 => array( '<details><summary><h3>Vraag?</h3></summary><div><p>Antwoord.</p></div></details>', "### Vraag?\n\nAntwoord." ),
) as $wat => $geval ) {
	gelijk( $wat, "# H\n\n" . $geval[1] . "\n", md( $geval[0] ) );
}

gelijk( 'zonder h1 komt de titel erboven', "# Titel & co\n\na\n", hlwr_html_naar_markdown( '<html><head><title>Titel &amp; co</title></head><body><main><p>a</p></main></body></html>', 'https://x.be/' ) );
gelijk( 'zonder main', "# a\n\nintro\n", hlwr_html_naar_markdown( '<body><header>k</header><article><header><h1>a</h1></header><p>intro</p></article><aside>z</aside><footer>v</footer></body>', 'https://x.be/' ) );
gelijk( 'lege pagina', '', hlwr_html_naar_markdown( '', 'https://x.be/' ) );
gelijk( 'main zonder inhoud', '', hlwr_html_naar_markdown( '<body><main><script>1</script></main></body>', 'https://x.be/' ) );
gelijk( 'relatieve link vanaf de homepage', "# H\n\n[a](https://x.be/b)\n", hlwr_html_naar_markdown( '<main><h1>H</h1><a href="b">a</a></main>', 'https://x.be/' ) );

echo $fouten ? "$fouten van $aantal fout\n" : "Alle $aantal tests goed\n";
exit( $fouten ? 1 : 0 );
