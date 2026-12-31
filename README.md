# WP Detox

Van Het Labo. Tot 1.6.0 heette de plugin **Het Labo WP Reset**; de map, de bestandsnaam, de repo
(`het-labo-wp-reset`) en de optie `hlwr_terug_aan` bleven gelijk, zodat bestaande sites gewoon updates krijgen.

Zet WordPress terug tot wat Het Labo nodig heeft. Activeren is genoeg:
standaard staat alles uit. Bij **Instellingen › WP Detox** (sinds 1.6.0; van 1.5.0
tot 1.6.0 een eigen item in het hoofdmenu, dat oude adres stuurt door) staat per onderdeel een schakelaar (aan = uitgeschakeld); zet hem uit om dat
onderdeel terug aan te zetten zoals WordPress het standaard doet. Bewaard
wordt enkel wat terug aan staat (optie `hlwr_terug_aan`), dus een onderdeel
dat in een latere versie bijkomt, staat meteen uit. Uitzondering: de RSS-feeds
blijven standaard aan; wie ze uitschakelt, wordt bewaard in `hlwr_bewust_uit`. Vervangt de plugins **Disable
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

**Beveiliging** (`includes/beveiliging.php`, sinds 1.6.0):

- de thema- en plugin-editor in wp-admin uit, met hetzelfde effect als
  `DISALLOW_FILE_EDIT` (via `map_meta_cap`); installeren en bijwerken blijft;
- applicatiewachtwoorden uit (`wp_is_application_passwords_available`);
- één algemene foutmelding bij een mislukte login in plaats van "onbekende
  gebruikersnaam" of "onjuist wachtwoord"; `wp_login_failed` blijft afgaan, dus
  Wordfence en Limit Login Attempts tellen gewoon mee.

**Snelheid** (`includes/snelheid.php`, sinds 1.6.0):

- Heartbeat niet op de voorkant voor bezoekers, in wp-admin om de 60 seconden;
- geen Gravatar (`show_avatars` uit);
- bij een upload geen formaten `medium_large`, `1536x1536` en `2048x2048`;
- geen voorbeeldbeelden van PDF's;
- hoogstens 5 revisies per bericht (oudere verdwijnen bij de volgende keer
  opslaan);
- de eigen pagina's niet in te sluiten door andere sites (`/embed/` 404, geen
  `/oembed/1.0/embed`); embeds van YouTube en dergelijke blijven werken.

**Admin opruimen** (`includes/admin.php`, sinds 1.6.0):

- dashboardblok *WordPress-evenementen en nieuws* weg;
- welkomstpaneel weg (zonder iets in de gebruikersgegevens te bewaren);
- geen controle van het beheerdersadres om de zes maanden
  (`admin_email_check_interval`);
- geen mail na een geslaagde automatische update van WordPress, plugins of
  thema's; mislukte of kritieke updates mailen nog wel.

**SEO** (`includes/seo.php`, sinds 1.6.0):

- bijlagepagina's sturen door naar het bestand (301), via
  `wp_attachment_pages_enabled` en een eigen doorverwijzing;
- RSS-feeds (staat **standaard aan**): uitgeschakeld stuurt elke feed met een
  301 door naar de gewone pagina en verdwijnen de feedlinks uit de head. Laat
  aan als een nieuwsbrief, podcast of andere site de feed gebruikt.

Zoals elk nieuw onderdeel staan ze na de update meteen uitgeschakeld, ook op
bestaande sites; enkel de feeds blijven aan.

## Extra's (sinds 1.8.0)

Functies die de plugin **toevoegt**. De eerste drie vervangen een aparte plugin. Ze
staan in het tabblad *Extra's*, elk met een schakelaar die standaard **aan** staat
(groen = aan); bewaard wordt enkel wat uit staat (optie `hlwr_extra_uit`).
Uitzondering: *Markdown voor AI-agents* staat standaard **uit** en wordt bewaard in
`hlwr_extra_bewust_aan` als iemand het aanzet. De code staat in `includes/extras.php`
en de bestanden hieronder.

| Extra | Vervangt | Bestand |
|---|---|---|
| Menu herschikken | Admin Menu Editor | `includes/menu.php`, `assets/menu.js` |
| Volgorde slepen | Simple Custom Post Order | `includes/volgorde.php`, `assets/volgorde.js` |
| Dupliceren | Duplicate Page | `includes/dupliceren.php` |
| Markdown voor AI-agents (standaard uit) | – | `includes/markdown.php`, `includes/markdown-omzetting.php` |

Zolang de oude plugin nog actief is, houdt de extra zich stil (het tabblad zegt
*Wacht op …*): twee plugins die hetzelfde doen, zitten elkaar in de weg.

**Menu herschikken.** Op *Extra's › Menu aanpassen* (`?page=het-labo-wp-reset&scherm=menu`)
sleep je de hoofdmenu's en de items eronder in volgorde, zet je een item in een
ander menu of in het hoofdmenu, geef je een eigen naam, verberg je items en zet je
scheidingslijnen. Sinds 1.8.2 staan de items onder een hoofdmenu dichtgeklapt (pijltje per menu, plus
*Alles openklappen* en *Alles dichtklappen*), zodat een hoofdmenu verslepen niet over lange lijsten moet; een item
naar een ander menu slepen kan enkel in een menu dat open staat. Niet: eigen links, iconen en rechten per rol. De plugin raakt de
registratie van de menu's niet aan: pas net voor WordPress het menu tekent (filter
`submenu_file`), zet ze de items in de gevraagde volgorde, dus rechten en adressen
blijven die van WordPress. Verbergen is enkel weglaten uit het menu. Het item van
WP Detox zelf en het menu erboven zijn niet te verbergen. Een plugin die later
bijkomt, verschijnt vanzelf: een hoofdmenu onderaan, een item achteraan in zijn
eigen menu. Opslag: de optie `hlwr_menu`.

**Volgorde slepen.** In elk lijstscherm van inhoud sleep je de rijen aan de greep in
de eerste kolom (sinds 1.8.1; in 1.8.0 was de hele rij de greep): berichten,
pagina's en eigen berichttypes, categorieën, tags en eigen taxonomieën. Er valt
niets te kiezen: aan is aan voor alles, behalve media en de types van ACF en
WooCommerce (filters `hlwr_inhoudstypes` en `hlwr_inhoudstaxonomieen`). De
volgorde staat op dezelfde plek als bij Simple Custom Post Order (`menu_order`
in `wp_posts`, de kolom `term_order` in `wp_terms`), dus een bestaande volgorde
blijft. Een lijst volgt de gesleepte volgorde pas vanaf de eerste keer dat
iemand erin sleept (optie `hlwr_volgorde`); tot dan blijven berichten op datum
staan. Vanaf dan volgt ook de voorkant waar het thema zelf geen sortering kiest,
komt een nieuw item bovenaan en volgen de links vorige/volgende de lijst. Voor
één query de gewone sortering: `'hlwr_geen_volgorde' => true`. Slepen kan niet
bij zoeken of bij een sortering op een kolom.

**Dupliceren.** Een link *Dupliceren* bij elk item in de lijstschermen, in het
vak Publiceren en in de adminbalk, voor wie het item mag bewerken. De kopie is
een concept met "(kopie)" achter de titel en neemt de inhoud, alle velden (ACF,
secties, SEO, uitgelichte afbeelding, template) en de termen over; je komt meteen
in het bewerkscherm. Met Polylang blijft de kopie in dezelfde taal, zonder
koppeling met de vertalingen van het origineel.

**Markdown voor AI-agents** (sinds 1.9.0, standaard uit). Wie een pagina opvraagt met
`Accept: text/markdown`, krijgt op hetzelfde adres enkel de inhoud, als Markdown
([acceptmarkdown.com](https://acceptmarkdown.com/), RFC 9110 en RFC 7763). Browsers en
zoekmachines vragen daar niet om en krijgen dezelfde HTML als voorheen.

- De Markdown komt uit `<main>` van de pagina zoals het thema ze tekent, dus ook uit
  secties en ACF-velden. Navigatie, formulieren, scripts en alles met `hidden` of
  `aria-hidden="true"` vallen weg. Heeft een thema geen `<main>`, dan telt de body
  zonder kop en voet.
- Beide versies krijgen `Vary: Accept`. **Een paginacache** (plugin, hosting of CDN) die
  daar geen rekening mee houdt, geeft een agent toch de HTML: kijk dat na voor je de
  extra aanzet.
- De Markdown krijgt bewaartijd 0 (sinds 1.9.1). Anders geeft een `.htaccess` met
  `ExpiresDefault` haar vaak een maand mee, omdat `text/markdown` er niet in staat.
- Een 404 blijft een 404, met een korte uitleg en links naar de homepage, de sitemap en
  `llms.txt` (als ze bestaan; filter `hlwr_markdown_404_links`).
- Wie noch HTML noch Markdown aanvaardt, krijgt een 406. Zonder `Accept` of met `*/*`
  komt gewoon de HTML.
- Feeds, `robots.txt`, sitemaps, de REST API en doorverwijzingen veranderen niet.

Nakijken: `curl -sS -L -i -H 'Accept: text/markdown' https://www.voorbeeld.be/`.

### Overstappen van de drie oude plugins

De volgorde is belangrijk, want de oude plugins wissen hun instellingen als je
ze verwijdert, en Simple Custom Post Order wist dan ook de volgorde van alle
termen:

1. Werk WP Detox bij naar 1.8.0 of later en **open één keer wp-admin**. Daarbij
   neemt de plugin het menu van Admin Menu Editor over (optie `ws_menu_editor`),
   de aangevinkte types van Simple Custom Post Order (`scporder_options`), en zet
   ze de vlag `scporder_term_order_owner` op `foreign`, zodat de kolom
   `term_order` blijft bij het verwijderen.
2. Deactiveer de drie oude plugins. De extra's nemen het meteen over; kijk het
   menu na op *Extra's › Menu aanpassen*.
3. Verwijder de oude plugins.

Uit Admin Menu Editor gaan niet mee: eigen links, gewijzigde iconen en adressen,
en rechten per rol.

## Het scherm (sinds 1.5.0, onder Instellingen sinds 1.6.0)

Sinds 1.7.0 staan de groepen verdeeld over vier tabbladen: *Inhoud en editor*
(Reacties, Editor, Media), *Voorkant en snelheid* (Frontend en head, Snelheid),
*Beveiliging* (Beveiliging, XML-RPC, Gebruikersnamen) en *Beheer en SEO* (Admin
opruimen, SEO); een groep die nergens ingedeeld is, komt in *Overige*. Alle
tabbladen zitten in hetzelfde formulier, dus *Wijzigingen opslaan* bewaart alles,
en na het opslaan kom je terug op hetzelfde tabblad (`?tab=`). Zonder JavaScript
werken de tabbladen als gewone links.

Eén kaart per groep, met per onderdeel een schakelaar: rood = uitgeschakeld,
grijs = terug aan, met dan het gele label *Staat aan (WordPress)* erbij (sinds
1.5.1; het groene label *Uitgeschakeld* is weg). Onderaan staat de gewone knop
*Wijzigingen opslaan*; wie wegklikt met wijzigingen die nog niet opgeslagen
zijn, krijgt de waarschuwing van de browser. De tellers en de knoppen om alles
in één keer uit of aan te zetten zijn sinds 1.6.0 weg. Onderdelen met een
mogelijk nadeel dragen een gele waarschuwing (onder meer XML-RPC, SVG-uploads,
de styles van blokken, applicatiewachtwoorden en de feeds). Het scherm werkt ook zonder JavaScript en met het toetsenbord; de code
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

## Tests

`php tests/markdown.php` test het lezen van `Accept` en het omzetten van HTML, zonder
WordPress; de release-Action draait dit ook. `tests/wordpress.sh` zet een tijdelijke
WordPress op (SQLite, geen databank nodig) en kijkt de antwoorden en headers na.

## Een release maken

Versie verhogen in de kop en in `HLWR_VERSION`
(`het-labo-wp-reset.php`), committen, dan `git tag -a vX.Y.Z -m vX.Y.Z` en
`git push --follow-tags`. De GitHub Action kijkt na of de tag op `main` staat, controleert de syntaxis op
PHP 7.4 en de versie, bouwt
`het-labo-wp-reset.zip` en publiceert de release.
