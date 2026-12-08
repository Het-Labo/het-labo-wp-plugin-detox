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

Een release maken: versie verhogen in de kop en in `HLWR_VERSION`
(`het-labo-wp-reset.php`), committen, dan `git tag -a vX.Y.Z -m vX.Y.Z` en
`git push --follow-tags`. De GitHub Action kijkt na of de tag op `main` staat, controleert de syntaxis op
PHP 7.4 en de versie, bouwt
`het-labo-wp-reset.zip` en publiceert de release.
