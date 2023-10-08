# swkoeln #

Ein WordPress theme für Schwarz-Weiss Köln.

Basiert auf einer Vorlage, die von SmartLemon entwickelt wurde. 
Diese wurde sukzessive angepasst bzw. weiterentwickelt (siehe Datei CHANGELOG.md).

Um es zu verwenden, müssen mit composer die notwendigen Bibliotheken installiert werden.

> composer install

Aktuell wird timber-2.0.0-rc.1 verwendet. Das kann/muss demnächst in composer.json 
angepasst werden

## TODOs ##

Also see BUGS.md

 - Check (and align) breakpoints
 - Check (and align) font sizes
 - Use preprocessor for CSS
 - Check if "H1" can be switched off in WP Editor


## ACF Namen vs Types vs twig Files ##

Aus historischen Gründen werden für die ACFs Inhaltsbereichen teils merkwürdige interne Namen verwendet,was sich dann auch in den Namen der twig-Files wiederspiegeln:
```
Inhaltsbereich                interner Name
  Text einspaltig               einfachertext
  Text 4-spaltig                4grid
  Text/Bild 2-spalter           historyabschnitt
  Bildbeitrag/link, 1 Bild      einzelnerbeitrag
  Bildbeitrag/link, 2 Bilder    angebot2teiler
  Bildbeitrag/link, 3 Bilder    angebot
  Sportartenblock               sportarten
  Newsblock                     news
  Neuester Beitrag              neuster_beitrag (twig: neusterbeitrag) - TODO: DOES NOT WORK
  Vollbild mit Zahlen           vollbildmitzahlen
  Trainingsübersicht            trainingsplan
  Mannschaftsboxen              mannschaften  
  Terminübersicht               terminuebersicht - TODO: Ungetestet
  Mannschaftenslide             mannschaftenslide - TODO: Wie viele gehen hier?
  FAQ                           faq
  Formulare und Infos           formulareundinfos
  Vorstandsmitglied             vorstandsmitglied   - TODO: eigentlich "mitglieder" - oder sogar: einfach eine Liste mit Bilder, Namen, Rollen
  Sponsoren                     sponsoren - TODO: Heute eine mauell auszuüllende Liste, könnte einfach CPTs nehmen
  Ansprechpartner               ansprechpartner - TODO: Ungetestet
  Downloads                     downloads
  Sponsoreninfo                 sponsoreninfo - TODO: Eigentlich: Mediainfo o.ä.
  Infoboxen                     infoboxen - TODO: Ungetestet
UNBENUTZ bzw. ERSETZT:
  Slidemittext                  slidemittext -> ist ersetzt durch historyabschnitt, da besser implementiert
  Historie Überschrift           historytitle -> ist ersetzt durch einfachertext
```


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
 