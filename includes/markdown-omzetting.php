<?php
/**
 * De twee rekenkundige stukken van de extra Markdown voor AI-agents (includes/markdown.php): de Accept-header lezen en
 * HTML omzetten naar Markdown. Bewust zonder functies van WordPress, zodat tests/markdown.php ze los kan draaien.
 */

/**
 * Welke versie wil de aanvrager? Volgens RFC 9110 §12.5.1 en https://acceptmarkdown.com/guides/accept-parsing:
 * de hoogste q wint, dan het meest specifieke type (text/markdown boven text/* boven alles), dan wat eerst staat, dan HTML.
 *
 * @param string|null $accept De Accept-header; null of leeg betekent "alles is goed".
 * @return string 'html', 'markdown', of '' als geen van beide aanvaardbaar is (406).
 */
function hlwr_markdown_kies( $accept ) {
	if ( null === $accept || '' === trim( $accept ) ) {
		return 'html';
	}
	$lijst = array();
	foreach ( explode( ',', $accept ) as $plaats => $deel ) {
		$stukken = array_map( 'trim', explode( ';', strtolower( $deel ) ) );
		$type    = array_shift( $stukken );
		if ( '' === $type ) {
			continue;
		}
		$q = 1.0;
		foreach ( $stukken as $stuk ) {
			if ( preg_match( '/^q\s*=\s*([0-9.]+)$/', $stuk, $m ) ) {
				$q = min( 1.0, (float) $m[1] );
			}
		}
		// Staat een type er twee keer in, dan telt de eerste.
		if ( ! isset( $lijst[ $type ] ) ) {
			$lijst[ $type ] = array( $q, -$plaats );
		}
	}

	$scores = array();
	foreach ( array( 'html' => array( 'text/html', 'application/xhtml+xml' ), 'markdown' => array( 'text/markdown' ) ) as $versie => $types ) {
		$score = array( 0.0, 0, 0 );
		foreach ( array_merge( $types, array( 'text/*', '*/*' ) ) as $type ) {
			if ( isset( $lijst[ $type ] ) ) {
				$rang  = '*/*' === $type ? 1 : ( 'text/*' === $type ? 2 : 3 );
				$score = array( $lijst[ $type ][0], $rang, $lijst[ $type ][1] );
				break; // het meest specifieke type beslist, ook met q=0
			}
		}
		$scores[ $versie ] = $score;
	}
	if ( $scores['markdown'][0] > 0 && $scores['markdown'] > $scores['html'] ) {
		return 'markdown';
	}
	return $scores['html'][0] > 0 ? 'html' : '';
}

/**
 * Zet de inhoud van een HTML-pagina om naar Markdown (CommonMark met tabellen van GFM): enkel wat in <main> staat, zonder
 * navigatie, scripts, formulieren, iconen en alles wat voor schermlezers verborgen is.
 *
 * @param string $html Volledige HTML-pagina, in UTF-8.
 * @param string $url  Adres van de pagina, om relatieve links volledig te maken.
 * @return string Markdown, of een lege string als er geen inhoud gevonden is.
 */
function hlwr_html_naar_markdown( $html, $url ) {
	if ( '' === trim( $html ) ) {
		return '';
	}
	$doc = new DOMDocument();
	$oud = libxml_use_internal_errors( true );
	$ok  = $doc->loadHTML( '<?xml encoding="UTF-8">' . $html, LIBXML_NONET );
	libxml_clear_errors();
	libxml_use_internal_errors( $oud );
	if ( ! $ok ) {
		return '';
	}
	$xpath = new DOMXPath( $doc );
	$wortel = $xpath->query( '//main | //*[@role="main"]' )->item( 0 );
	if ( ! $wortel ) {
		$wortel = $xpath->query( '//body' )->item( 0 );
		if ( ! $wortel ) {
			return '';
		}
		// Zonder <main>: de kop en de voet van de site zelf weg, een <header> in een artikel of sectie blijft.
		foreach ( iterator_to_array( $xpath->query( '//header[not(ancestor::article or ancestor::section)] | //footer[not(ancestor::article or ancestor::section)] | //aside' ) ) as $weg ) {
			$weg->parentNode->removeChild( $weg );
		}
	}

	$omzetter = new HLWR_Markdown( $url );
	$markdown = trim( implode( "\n\n", $omzetter->blokken( $wortel ) ) );
	if ( '' === $markdown ) {
		return '';
	}
	if ( 0 === $xpath->query( './/h1', $wortel )->length ) {
		$titel = $xpath->query( '//head/title' )->item( 0 );
		if ( $titel && '' !== trim( $titel->textContent ) ) {
			$markdown = '# ' . $omzetter->inline( $titel ) . "\n\n" . $markdown;
		}
	}
	return $markdown . "\n";
}

/**
 * Loopt door een DOM-boom en schrijft Markdown.
 */
class HLWR_Markdown {

	const WEG   = array( 'script', 'style', 'noscript', 'template', 'svg', 'canvas', 'nav', 'form', 'button', 'input', 'select', 'textarea', 'dialog', 'object', 'embed', 'link', 'meta', 'title' );
	const BLOK  = array( 'address', 'article', 'aside', 'blockquote', 'center', 'dd', 'details', 'div', 'dl', 'dt', 'fieldset', 'figcaption', 'figure', 'footer', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'header', 'hr', 'li', 'main', 'ol', 'p', 'pre', 'section', 'summary', 'table', 'ul' );

	/** @var string */
	private $url;

	/** @var string Schema en host, bijvoorbeeld https://www.voorbeeld.be */
	private $oorsprong;

	/** @param string $url Adres van de pagina. */
	public function __construct( $url ) {
		$this->url       = preg_replace( '/#.*$/s', '', $url );
		$this->oorsprong = preg_match( '#^https?://[^/?]+#i', $url, $m ) ? $m[0] : '';
	}

	/**
	 * De inhoud van een element als losse blokken.
	 *
	 * @param DOMNode $ouder Element.
	 * @return string[]
	 */
	public function blokken( $ouder ) {
		$uit   = array();
		$tekst = '';
		foreach ( $ouder->childNodes as $kind ) {
			if ( ! $this->heeft_blok( $kind ) ) {
				$tekst = $this->plak( $tekst, $this->inline_knoop( $kind ) );
				continue;
			}
			if ( $this->weg( $kind ) ) {
				continue;
			}
			$this->alinea( $uit, $tekst );
			$tekst = '';
			$uit   = array_merge( $uit, $this->blok( $kind ) );
		}
		$this->alinea( $uit, $tekst );
		return $uit;
	}

	/**
	 * De inhoud van een element op één regel.
	 *
	 * @param DOMNode $knoop Element.
	 * @return string
	 */
	public function inline( $knoop ) {
		return trim( preg_replace( '/(?:\\\\\n|\s)+/', ' ', $this->inline_kinderen( $knoop ) ) );
	}

	/** Voegt de verzamelde tekst als alinea toe. */
	private function alinea( array &$uit, $tekst ) {
		$tekst = preg_replace( '/[ \t]*\\\\\n\s*/', "\\\\\n", preg_replace( '/[ \t]+/', ' ', $tekst ) );
		$tekst = trim( preg_replace( '/^(?:\\\\\n|\s)+|(?:\\\\\n|\s)+$/', '', $tekst ) );
		if ( '' !== $tekst ) {
			// Een regel die toevallig als kop, lijst, citaat of lijn begint, blijft gewone tekst.
			$tekst = preg_replace( '/^(#{1,6}(?=\s|$)|[-+](?=\s|$)|>|=+$|-{3,}$|~{3})/m', '\\\\$1', $tekst );
			$uit[] = preg_replace( '/^(\d{1,9})([.)])(?=\s|$)/m', '$1\\\\$2', $tekst );
		}
	}

	/** @return string[] */
	private function blok( DOMElement $el ) {
		$naam = strtolower( $el->nodeName );
		switch ( $naam ) {
			case 'h1':
			case 'h2':
			case 'h3':
			case 'h4':
			case 'h5':
			case 'h6':
				$tekst = $this->inline( $el );
				return '' === $tekst ? array() : array( str_repeat( '#', (int) $naam[1] ) . ' ' . preg_replace( '/(#+)$/', '\\\\$1', $tekst ) );

			case 'hr':
				return array( '---' );

			case 'pre':
				$code = trim( str_replace( "\r", '', $el->textContent ), "\n" );
				if ( '' === trim( $code ) ) {
					return array();
				}
				$taal = '';
				foreach ( array_merge( array( $el ), iterator_to_array( $el->getElementsByTagName( 'code' ) ) ) as $drager ) {
					if ( preg_match( '/\blang(?:uage)?-([\w+#-]+)/', $drager->getAttribute( 'class' ), $m ) ) {
						$taal = $m[1];
					}
				}
				$hek = $this->hek( $code, 3 );
				return array( $hek . $taal . "\n" . $code . "\n" . $hek );

			case 'ul':
			case 'ol':
				return $this->lijst( $el, 'ol' === $naam );

			case 'blockquote':
				$inhoud = implode( "\n\n", $this->blokken( $el ) );
				return '' === $inhoud ? array() : array( preg_replace( '/^> $/m', '>', preg_replace( '/^/m', '> ', $inhoud ) ) );

			case 'table':
				return $this->tabel( $el );

			case 'dt':
				$tekst = $this->inline( $el );
				return '' === $tekst ? array() : array( '**' . str_replace( '**', '', $tekst ) . '**' );

			case 'a':
				return $this->blok_link( $el );
		}
		return $this->blokken( $el );
	}

	/** Een link rond hele blokken (een kaart): de kop erin wordt de link, zonder kop alle tekst samen. */
	private function blok_link( DOMElement $el ) {
		$doel = $this->adres( $el->getAttribute( 'href' ) );
		if ( '' === $doel ) {
			return $this->blokken( $el );
		}
		$blokken = $this->blokken( $el );
		foreach ( $blokken as $i => $blok ) {
			if ( preg_match( '/^(#{1,6}) ([^\n]+)$/', $blok, $m ) && false === strpos( $m[2], '](' ) ) {
				$blokken[ $i ] = $m[1] . ' [' . $m[2] . '](' . $doel . ')';
				return $blokken;
			}
		}
		$tekst = $this->inline( $el );
		return '' === $tekst ? array() : array( '[' . $tekst . '](' . $doel . ')' );
	}

	/** @return string[] */
	private function lijst( DOMElement $el, $genummerd ) {
		$nummer = $genummerd && is_numeric( $el->getAttribute( 'start' ) ) ? max( 0, (int) $el->getAttribute( 'start' ) ) : 1;
		$items  = array();
		$ruim   = false;
		foreach ( $el->childNodes as $li ) {
			if ( ! $li instanceof DOMElement || $this->weg( $li ) ) {
				continue;
			}
			$blokken = 'li' === strtolower( $li->nodeName ) ? $this->blokken( $li ) : $this->blok( $li );
			if ( ! $blokken ) {
				continue;
			}
			$teken = $genummerd ? $nummer++ . '. ' : '- ';
			// Een tekst met enkel een lijst eronder blijft compact, meerdere alinea's krijgen witregels.
			$compact = 2 === count( $blokken ) && preg_match( '/^(?:- |\d+\. )/', $blokken[1] );
			$ruim    = $ruim || ( count( $blokken ) > 1 && ! $compact );
			$inhoud  = implode( $compact ? "\n" : "\n\n", $blokken );
			$items[] = $teken . preg_replace( '/\n(?!\n)/', "\n" . str_repeat( ' ', strlen( $teken ) ), $inhoud );
		}
		return $items ? array( implode( $ruim ? "\n\n" : "\n", $items ) ) : array();
	}

	/** @return string[] */
	private function tabel( DOMElement $el ) {
		$rijen = array();
		$breed = 0;
		$kop   = false;
		foreach ( $el->getElementsByTagName( 'tr' ) as $tr ) {
			$cellen = array();
			$enkel_th = true;
			foreach ( $tr->childNodes as $cel ) {
				if ( $cel instanceof DOMElement && in_array( strtolower( $cel->nodeName ), array( 'td', 'th' ), true ) ) {
					$cellen[] = str_replace( '|', '\\|', $this->inline( $cel ) );
					$enkel_th = $enkel_th && 'th' === strtolower( $cel->nodeName );
				}
			}
			if ( $cellen && '' !== implode( '', $cellen ) ) {
				$kop     = $rijen ? $kop : $enkel_th;
				$rijen[] = $cellen;
				$breed   = max( $breed, count( $cellen ) );
			}
		}
		if ( ! $rijen ) {
			return array();
		}
		if ( ! $kop ) {
			array_unshift( $rijen, array() ); // GFM kent geen tabel zonder kop
		}
		$regels = array();
		foreach ( $rijen as $i => $cellen ) {
			$regels[] = '| ' . implode( ' | ', array_pad( $cellen, $breed, '' ) ) . ' |';
			if ( 0 === $i ) {
				$regels[] = '|' . str_repeat( ' --- |', $breed );
			}
		}
		$bijschrift = $el->getElementsByTagName( 'caption' )->item( 0 );
		$bijschrift = $bijschrift ? $this->inline( $bijschrift ) : '';
		return array_merge( '' === $bijschrift ? array() : array( $bijschrift ), array( implode( "\n", $regels ) ) );
	}

	/** @return string */
	private function inline_kinderen( $knoop ) {
		$uit = '';
		foreach ( $knoop->childNodes as $kind ) {
			$stuk = $this->inline_knoop( $kind );
			$uit  = $this->is_blok( $kind ) ? $uit . ' ' . $stuk . ' ' : $this->plak( $uit, $stuk );
		}
		return $uit;
	}

	/** @return string */
	private function inline_knoop( $knoop ) {
		if ( $knoop instanceof DOMText ) { // ook CDATA
			return $this->tekst( $knoop->data );
		}
		if ( ! $knoop instanceof DOMElement || $this->weg( $knoop ) ) {
			return '';
		}
		switch ( strtolower( $knoop->nodeName ) ) {
			case 'br':
				return "\\\n";

			case 'b':
			case 'strong':
				return $this->omring( $knoop, '**' );

			case 'i':
			case 'em':
				return $this->omring( $knoop, '*' );

			case 'code':
			case 'kbd':
			case 'samp':
				$code = trim( preg_replace( '/\s+/', ' ', $knoop->textContent ) );
				if ( '' === $code ) {
					return '';
				}
				$hek = $this->hek( $code, 1 );
				$wit = '`' === $code[0] || '`' === substr( $code, -1 ) ? ' ' : '';
				return $hek . $wit . $code . $wit . $hek;

			case 'img':
				$alt = trim( preg_replace( '/\s+/', ' ', $this->tekst( $knoop->getAttribute( 'alt' ) ) ) );
				$bron = $knoop->getAttribute( 'src' );
				if ( '' === $bron || 0 === strpos( $bron, 'data:' ) ) {
					$bron = $knoop->getAttribute( 'data-src' ); // beeld dat een script later laadt
				}
				$bron = $this->adres( $bron );
				return '' === $alt || '' === $bron ? '' : '![' . $alt . '](' . $bron . ')';

			case 'iframe':
			case 'video':
			case 'audio':
				$bron = $knoop->getAttribute( 'src' );
				$bron = $this->adres( '' !== $bron && 'about:blank' !== $bron ? $bron : $knoop->getAttribute( 'data-src' ) );
				$titel = trim( $this->tekst( $knoop->getAttribute( 'title' ) ) );
				return '' === $bron || '' === $titel ? '' : '[' . $titel . '](' . $bron . ')';

			case 'a':
				$tekst = $this->inline( $knoop );
				if ( '' === $tekst ) {
					$tekst = trim( $this->tekst( $knoop->getAttribute( 'aria-label' ) ) );
				}
				$doel = $this->adres( $knoop->getAttribute( 'href' ) );
				return '' === $tekst || '' === $doel ? $tekst : '[' . $tekst . '](' . $doel . ')';
		}
		return $this->inline_kinderen( $knoop );
	}

	/** Vet of cursief, met de spaties buiten de tekens: "** vet **" is geen geldige Markdown. */
	private function omring( $knoop, $teken ) {
		$tekst = $this->inline_kinderen( $knoop );
		$kern  = $this->inline( $knoop );
		if ( '' === $kern || false !== strpos( $kern, $teken ) ) {
			return $tekst; // leeg, of al vet binnen vet
		}
		return ( preg_match( '/^\s/', $tekst ) ? ' ' : '' ) . $teken . $kern . $teken . ( preg_match( '/\s$/', $tekst ) ? ' ' : '' );
	}

	/** Plakt twee stukken aan elkaar, met een spatie tussen twee links of beelden die in de HTML tegen elkaar staan. */
	private function plak( $links, $rechts ) {
		return $links . ( preg_match( '/\]\([^)\s]*\)$/', $links ) && preg_match( '/^!?\[/', $rechts ) ? ' ' : '' ) . $rechts;
	}

	/** Gewone tekst, met de tekens die in Markdown iets betekenen ontsnapt. */
	private function tekst( $tekst ) {
		$tekst = preg_replace( '/[\s\x{00A0}]+/u', ' ', $tekst );
		$tekst = preg_replace( '/([\\\\`*\[\]<])/', '\\\\$1', $tekst );
		return preg_replace( '/(?<![\p{L}\p{N}])_|_(?![\p{L}\p{N}])/u', '\\\\_', $tekst );
	}

	/** Een rij backticks die langer is dan elke rij in de code. */
	private function hek( $code, $minstens ) {
		preg_match_all( '/`+/', $code, $m );
		return str_repeat( '`', max( $minstens, $m[0] ? max( array_map( 'strlen', $m[0] ) ) + 1 : 0 ) );
	}

	/** Een volledig adres, of een lege string voor een adres dat buiten de browser niets betekent. */
	private function adres( $adres ) {
		$adres = trim( $adres );
		if ( '' === $adres || '#' === $adres ) {
			return '';
		}
		if ( preg_match( '/^([a-z][a-z0-9+.-]*):/i', $adres, $m ) ) {
			if ( ! in_array( strtolower( $m[1] ), array( 'http', 'https', 'mailto', 'tel' ), true ) ) {
				return '';
			}
		} elseif ( 0 === strpos( $adres, '//' ) ) {
			$adres = ( 0 === stripos( $this->url, 'http:' ) ? 'http:' : 'https:' ) . $adres;
		} elseif ( '/' === $adres[0] ) {
			$adres = $this->oorsprong . $adres;
		} elseif ( '#' === $adres[0] ) {
			$adres = $this->url . $adres;
		} else {
			$pad   = preg_replace( '/\?.*$/s', '', $this->url );
			$adres = '?' === $adres[0] ? $pad . $adres : preg_replace( '#(?<=[^/:]/)[^/]*$#', '', $pad ) . $adres;
		}
		return strtr( $adres, array( ' ' => '%20', '(' => '%28', ')' => '%29', '<' => '%3C', '>' => '%3E', "\n" => '', "\r" => '', "\t" => '' ) );
	}

	/** Hoort dit element niet in de Markdown? */
	private function weg( $knoop ) {
		return $knoop instanceof DOMElement && (
			in_array( strtolower( $knoop->nodeName ), self::WEG, true )
			|| $knoop->hasAttribute( 'hidden' )
			|| 'true' === $knoop->getAttribute( 'aria-hidden' )
		);
	}

	/** @return bool */
	private function is_blok( $knoop ) {
		return $knoop instanceof DOMElement && in_array( strtolower( $knoop->nodeName ), self::BLOK, true );
	}

	/** Is dit een blok, of een inline element met een blok erin (een link rond een kaart)? */
	private function heeft_blok( $knoop ) {
		if ( ! $knoop instanceof DOMElement || $this->is_blok( $knoop ) ) {
			return $knoop instanceof DOMElement;
		}
		foreach ( $knoop->childNodes as $kind ) {
			if ( $kind instanceof DOMElement && ! $this->weg( $kind ) && $this->heeft_blok( $kind ) ) {
				return true;
			}
		}
		return false;
	}
}
