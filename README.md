# swkoeln #

Ein WordPress theme für Schwarz-Weiss Köln.

Basiert auf einer Vorlage, die von SmartLemon entwickelt wurde. 
Diese wurde sukzessive angepasst bzw. weiterentwickelt (siehe Datei CHANGELOG.md).

Um es zu verwenden, müssen mit composer die notwendigen Bibliotheken installiert werden.

> composer install

Aktuell wird timber-2.3.1 verwendet.

## Newsletter-Sicherheitsprüfung ##

Die Anmeldung im Footer erfolgt in zwei Schritten: Name, E-Mail und Einwilligung
eingeben, dann ALTCHA abschließen und „Jetzt anmelden“ wählen. Erst der letzte
POST darf AcyMailing erreichen. Double-Opt-in bleibt bestehen.

ALTCHA wird lokal ausgeliefert (`js/vendor/altcha`, Version 3.5.0); die
Serverbibliothek wird mit `composer install` installiert. Kein externer Dienst
und kein zusätzlicher API-Schlüssel sind nötig. Die Signaturschlüssel werden aus
den WordPress-Salts abgeleitet. HTTPS und JavaScript sind erforderlich.

Challenges laufen nach zehn Minuten ab und sind nur einmal verwendbar.
Nicht verwendete Tickets werden täglich durch WP-Cron entfernt; WP-Cron muss
daher regelmäßig ausgeführt werden. `admin-ajax.php?action=swk_nl_altcha` darf
nicht gecacht werden. Bei strikter CSP müssen die Widget-Styles und `blob:`-Worker
erlaubt sein. Nach dem Deployment den Seiten-/Asset-Cache leeren.

Test ohne WordPress oder E-Mail-Versand: `php tests/newsletter-altcha.php`.
Zusätzlich auf einer HTTPS-Testseite prüfen:

- Ohne gültige Angaben/Einwilligung ist Schritt zwei nicht erreichbar.
- Vor der ALTCHA-Prüfung und dem abschließenden Absenden wird keine E-Mail versendet.
- Mit gültiger Prüfung wird eine Double-Opt-in-E-Mail angefordert.
- Fehlende, manipulierte, abgelaufene und wiederverwendete Proofs werden abgelehnt.
- Bestätigungs- und Abmeldelinks funktionieren weiterhin ohne ALTCHA.

ALTCHA ist keine Prüfung der E-Mail-Inhaberschaft und kein Rate-Limit. Gegen
gezielte Wiederholungen mit jeweils neu gelösten Challenges sind zusätzlich
E-Mail-Cooldowns bzw. serverseitige Rate-Limits sinnvoll.

## TODOs ##

Also see BUGS.md

 - Check (and align) breakpoints
 - Check (and align) font sizes
 - Use preprocessor for CSS
 - Check if "H1" can be switched off in WP Editor


## ACF Namen vs Types vs twig Files ##

Aus historischen Gründen werden für die ACFs Inhaltsbereichen teils merkwürdige 
interne Namen verwendet, was sich auch in den Namen der twig-Files wiederspiegelt:


|Inhaltsbereich              |Page/News   |Interner Name        |
|----------------------------|------------|---------------------|
|**Seiten/Pages**
|Text einspaltig             |Page        |`einfachertext`      |
|Text 4-spaltig              |Page        |`4grid`              |
|Text/Bild 2-Spalter         |Page        |`historyabschnitt`   |
|Bildbeitrag/Link, 1 Bild    |Page        |`einzelnerbeitrag`   |
|Bildbeitrag/Link, 2 Bilder  |Page        |`angebot2teiler`     |
|Bildbeitrag/Link, 3 Bilder  |Page        |`angebot`            |
|Sportartenblock             |Page        |`sportarten`         |
|Newsblock                   |Page        |`news`               |
|Vollbild mit Zahlen         |Page        |`vollbildmitzahlen`  |
|Trainingsübersicht          |Page        |`trainingsplan`      |
|Manschaftsboxen             |Page        |`mannschaften`       |
|Neuester Beitrag            |BROKEN      |`neuester_beitrag`   |
|Terminübersicht             |Page / unused |`terminuebersicht`   |
|Mannschaftenslide           |Page        |`mannschaftenslide`  |
|FAQ                         |Page        |`faq`                |
|Formulare und Infos         |Page        |`formulareundinfos`  |
|Vorstandsmitglied           |Page        |`vorstandsmitglied`  |
|Ansprechpartner             |Page / unused |`ansprechpartner`  |
|Downloads                   |Page        |`downloads`  |
|Sponsoreninfo               |Page        |`sponsoreninfo`  |
|Infoboxen                   |Page / unused |`infoboxen`  |
|**Beiträge/News**
|Normaler Text               |News        |`normal_text`        |
|Bilder Slide                |News        |`bilderslide`        |
|Links Bild mit Text rechts  |News        |`linksbildtext`      |

### Klärungsbedarf ###
- `neuester_beitrag` -  twig: `neusterbeitrag` - does not work?
- `terminuebersicht` - ungenutzt/ungetestet
- `mannschaftenslide` - wie viele gehen hier? 
- `vorstandsmitglied` - eigentlich "nur" `mitglieder` oder `person`(?)
- `sponsoren` - heute eine manuell auszufüllende Liste, könnte CPTs nehmen
- `ansprechpartner` - ungenutzt/ungetestet
- `sponsoreninfo` - eigentlich: "Mediakontakt"
- `infoboxen` - ungenutzt/ungetestet
- `slidemittext` - war ähnlich zu `historyabschnitt`, aber schlechter, durch letzteres ersetzt (trotz des doofen Namens)
- `historytitle` - war identisch mit und wurde ersetzt durch `einfachertext`


## Settings/Daten ##

Folgende Bilder sind im Code aktuell "hart verdrahtet":

/images/logo.png
 - base.twig and footer.twig
/images/hole-in-the-goal-net.png
 - 404.twig
/images/sprite.svg
 - with appendices like #twitter-dark or #arrow-right-black
 - various buttons etc.
/images/arrow-left|right.svg
 - pagination.twig - used at all?
/images/pattern.svg
 - as background in some designs
/images/news-?.png
 - hardcoded in tennisnews.twig - unclear if used?!
/images/{hockey,tennis,lacrosse}.png
/images/{hockey,tennis,lacrosse}-icon.svg
 - for sportarten.twig box
/icons/** 
 - various favicons
 

## Ablauf beim Request 

Es wird zunächst die index.php von Wordpress geladen. Diese übergibt dann die 
Kontrolle gemäß der [Template Hierachy](https://developer.wordpress.org/themes/classic-themes/basics/template-hierarchy/) an die entsprechenden Files im Template:

| Seite        | Zweck  |
|--------------|--------|
| archive.php  | Archivseite - hier unbenutzt      |
| author.php   | Autorseite - hier unbenutzt       |
| index.php    | The loop, aktuell nicht verwendet |
| page.php     | Seite, Standard bei swkoeln       |
| single.php   | Einzelbeitrag                     |

### page.php

Lädt den aktuellen Post (also: die aktuelle Seite), sowie alle letzten Posts (Beiträge)
