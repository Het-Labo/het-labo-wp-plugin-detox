# Het Labo WP Reset

Zet WordPress terug tot wat Het Labo nodig heeft. Activeren is genoeg:
standaard staat alles uit. Onder **Het Labo WP Reset** in het hoofdmenu van
wp-admin (sinds 1.5.0; vroeger onder Instellingen, het oude adres stuurt door)
staat per onderdeel een schakelaar (aan = uitgeschakeld); zet hem uit om dat
onderdeel terug aan te zetten zoals WordPress het standaard doet. Bewaard
wordt enkel wat terug aan staat (optie `hlwr_terug_aan`), dus een onderdeel
dat in een latere versie bijkomt, staat meteen uit. Vervangt de plugins **Disable
Comments** en **Disable Gutenberg** en het blok *Opruimen* dat vroeger in
`functions/thema.php` van het thema stond.

## Wat de plugin doet

**Reacties uit** (`includes/reacties.php`), zoals Disable Comments met
*Overal uitschakelen*:

- geen ondersteuning voor reacties en trackbacks op eender welk berichttype;
  reacties en pings altijd gesloten, nooit getoond of geteld;
- leeg reactiesjabloon voor thema's die `comments_template()` aanroepen, geen
  script `comment-reply`;
- reactiefeeds weg uit de `<head>`, de feed zelf geeft 403;
- geen `X-Pingback`-header, geen pingback- of reactiemethodes in XML-RPC,
  geen route `/wp/v2/comments` in de REST API;
- admin: menu *Reacties* en *Instellingen › Discussie* weg en rechtstreeks
  403, de vakken *Reacties* en *Discussie* op het bewerkscherm weg, widget en
  dashboardblok *Recente reacties* weg, reactietellers verborgen, ballonnetje
  in de adminbalk weg.

Bestaande reacties blijven in de database staan; de plugin wist niets.

**Klassieke editor** (`includes/editor.php`), zoals Disable Gutenberg met de
standaardinstellingen: klassieke editor voor alle berichttypes, klassieke
widgets, de melding over de privacyverklaring onder de titel, en de
Safari 18-oplossing uit Classic Editor.

**Opruimen** (`includes/opruimen.php`):

- styles van blokken, theme.json en `wp-components` (en `dashicons` voor wie
  niet ingelogd is) weg op de frontend, ook global styles, de SVG-filters en
  `core-block-supports`;
- emoji-script en -CSS weg op de frontend, in embeds en in de admin, ook in
  feeds, e-mails en TinyMCE, en de dns-prefetch naar `s.w.org`;
- uit `wp_head()`: feedlinks, RSD, wlwmanifest, REST- en oEmbed-links,
  shortlink, generator en de auto-sizes-CSS;
- jQuery zonder `jquery-migrate` op de frontend.

**Media** (`includes/media.php`):

- grote uploads (meer dan 2560 px) niet verkleinen;
- SVG-uploads voor beheerders (`manage_options`), met CSS zodat SVG's in de
  mediabibliotheek zichtbaar zijn. Andere gebruikers mogen geen SVG opladen:
  een SVG kan JavaScript bevatten.

**XML-RPC** (`includes/xmlrpc.php`), zoals Disable XML-RPC in Admin Site Enhancements:

- `xmlrpc.php` geeft een 403, er zijn geen XML-RPC-methodes en geen
  `X-Pingback`-header;
- de WordPress-app en Jetpack gebruiken XML-RPC: heeft een site die nodig, zet het
  onderdeel dan terug aan.

**REST API** (`includes/rest.php`), zoals ASE's "REST API beperken", maar enkel voor de gebruikers:

- `/wp/v2/users` en `/wp/v2/users/<id>` bestaan enkel voor ingelogde gebruikers; een
  bezoeker krijgt `rest_no_route` en ziet dus geen namen of slugs (bij veel sites de
  inlognaam van een beheerder);
- de rest van de REST API blijft open (Contact Form 7, Rank Math, …), de blokeditor
  werkt gewoon.

**Gebruikersnamen** (`includes/gebruikers.php`, sinds 1.5.0), de aanvulling op de
afgesloten gebruikerslijst in de REST API:

- `/?author=1` geeft een bezoeker een 404 in plaats van de doorverwijzing naar
  `/author/<gebruikersnaam>/`;
- de sitemap van WordPress (`/wp-sitemap.xml`) somt geen gebruikers meer op;
- de auteurspagina's zelf blijven werken.

## Het scherm (sinds 1.5.0)

Eén kaart per groep, met per onderdeel een schakelaar: rood = uitgeschakeld,
grijs = terug aan, met dan het gele label *Staat aan (WordPress)* erbij (sinds
1.5.1; het groene label *Uitgeschakeld* is weg). Bovenaan
en per groep staat hoeveel onderdelen uitgeschakeld zijn, met knoppen om alles
in één keer uit of terug aan te zetten. De bewaarbalk blijft onderaan in beeld
en meldt hoeveel wijzigingen nog niet bewaard zijn. Drie onderdelen dragen een
waarschuwing: XML-RPC (de WordPress-app en Jetpack), SVG-uploads (worden niet
opgeschoond) en de styles van blokken (ook die van WooCommerce-blokken vallen
weg). Het scherm werkt ook zonder JavaScript en met het toetsenbord; de code
staat in `includes/instellingen.php`.

Plugin Update Checker laadt sinds 1.5.0 enkel nog in wp-admin, WP-Cron en
WP-CLI, en enkel met een token. Bij het verwijderen van de plugin ruimt
`uninstall.php` de eigen instelling op.

## Overstappen op een site

1. Installeer en activeer deze plugin.
2. Deactiveer en verwijder **Disable Comments** en **Disable Gutenberg**
   (hun `uninstall.php` wist enkel hun eigen instellingen).
3. Haal het blok *Opruimen* en het blok *Uploads* (big_image_size_threshold,
   SVG) uit het thema, als ze daar nog staan.

## Updates

Via Plugin Update Checker (`vendor/`) uit de privé-repo: een nieuwe release
verschijnt binnen het uur bij Dashboard › Updates (meteen: Plugins ›
*Controleer op nieuwe versies*). Elke site heeft daarvoor in `wp-config.php`
een GitHub-token met enkel leesrecht op de repo's van Het Labo:

```php
define( 'HETLABO_GITHUB_TOKEN', '…' );
```

Een release maken: versie verhogen in de kop en in `HLWR_VERSION`
(`het-labo-wp-reset.php`), committen, dan `git tag -a vX.Y.Z -m vX.Y.Z` en
`git push --follow-tags`. De GitHub Action kijkt na of de tag op `main` staat, controleert de syntaxis op
PHP 7.4 en de versie, bouwt
`het-labo-wp-reset.zip` en publiceert de release.
