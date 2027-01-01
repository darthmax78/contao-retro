<?php

use Darthmax\RetroBundle\Personen\Familie;
use Darthmax\RetroBundle\Personen\Laender;
use Darthmax\RetroBundle\Personen\Rollen;

// Persönlichkeiten (rg-46)

$GLOBALS['TL_LANG']['tl_retro_person']['person_legend'] = 'Person';
$GLOBALS['TL_LANG']['tl_retro_person']['leben_legend'] = 'Lebensdaten';
$GLOBALS['TL_LANG']['tl_retro_person']['wirken_legend'] = 'Wirken';
$GLOBALS['TL_LANG']['tl_retro_person']['familie_legend'] = 'Familie';
$GLOBALS['TL_LANG']['tl_retro_person']['verbindung_legend'] = 'Verbindungen';
$GLOBALS['TL_LANG']['tl_retro_person']['bild_legend'] = 'Porträt';
$GLOBALS['TL_LANG']['tl_retro_person']['text_legend'] = 'Text';
$GLOBALS['TL_LANG']['tl_retro_person']['artikel_legend'] = 'Artikel';
$GLOBALS['TL_LANG']['tl_retro_person']['quelle_legend'] = 'Quellen';
$GLOBALS['TL_LANG']['tl_retro_person']['publish_legend'] = 'Veröffentlichung';

$GLOBALS['TL_LANG']['tl_retro_person']['name'] = ['Name', 'So, wie die Person bekannt ist – zum Beispiel „Jay Miner“ oder „Yu Suzuki“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['vorname'] = ['Vorname', 'Nur für die Sortierung und den Steckbrief.'];
$GLOBALS['TL_LANG']['tl_retro_person']['nachname'] = ['Nachname', 'Die Übersicht sortiert danach. Bleibt das Feld leer, sortiert sie nach dem Namen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['spitzname'] = ['Spitzname', 'Zum Beispiel „The Father of the Amiga“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['sortierung'] = ['Sortierzahl', 'Nur für die Einstellung „eigene Reihenfolge“ im Element. 0 steht am Ende.'];

$GLOBALS['TL_LANG']['tl_retro_person']['geburt_jahr'] = ['Geburtsjahr', 'Bei lebenden Personen bitte nur das Jahr pflegen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['geburt_monat'] = ['Geburtsmonat', 'Unbekannt? Feld leer lassen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['geburt_tag'] = ['Geburtstag', 'Unbekannt? Feld leer lassen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['geburt_text'] = ['Geburt als Text', 'Überschreibt die Anzeige, zum Beispiel „um 1947“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['geburtsort'] = ['Geburtsort', 'Bei lebenden Personen nur, wenn die Person ihn selbst öffentlich gemacht hat.'];
$GLOBALS['TL_LANG']['tl_retro_person']['land'] = ['Geburtsland', 'Erscheint als Flagge in der Ecke der Kachel. Für historische Staaten wie die Sowjetunion zeigt die Kachel das Kürzel.'];
$GLOBALS['TL_LANG']['tl_retro_person']['land_opt'] = Laender::LISTE;

$GLOBALS['TL_LANG']['tl_retro_person']['tod_jahr'] = ['Sterbejahr', 'Ein Eintrag hier setzt den Status auf „verstorben“ – die Kachel bekommt die Amber-Marke.'];
$GLOBALS['TL_LANG']['tl_retro_person']['tod_monat'] = ['Sterbemonat', 'Unbekannt? Feld leer lassen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['tod_tag'] = ['Sterbetag', 'Unbekannt? Feld leer lassen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['tod_text'] = ['Tod als Text', 'Überschreibt die Anzeige, zum Beispiel „1994 oder 1995“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['status_unbekannt'] = ['Status unbekannt', 'Nur setzen, wenn wirklich nicht belegbar ist, ob die Person noch lebt. Die Kachel zeigt dann eine graue Marke.'];

// Familie (rg-49) – nur Jahre, keine vollen Daten, auch wenn die Quelle sie nennt
$GLOBALS['TL_LANG']['tl_retro_person']['familienstand'] = ['Familienstand', 'Bei Verstorbenen der Stand zum Todeszeitpunkt. Nicht belegt? Leer lassen.'];
$GLOBALS['TL_LANG']['tl_retro_person']['familienstand_opt'] = Familie::LISTE;
$GLOBALS['TL_LANG']['tl_retro_person']['partner'] = ['Partnerin oder Partner', 'Nur mit Beleg – und nur, wenn die Verbindung öffentlich bekannt ist.'];
$GLOBALS['TL_LANG']['tl_retro_person']['partner_seit_jahr'] = ['Verbunden ab', 'Nur das Jahr. Ein volles Hochzeitsdatum gehört nicht auf die Seite, solange der Partner lebt.'];
$GLOBALS['TL_LANG']['tl_retro_person']['partner_bis_jahr'] = ['Verbunden bis', 'Leer lassen, wenn die Verbindung bis zum Tod oder bis heute bestand.'];
$GLOBALS['TL_LANG']['tl_retro_person']['partner_text'] = ['Partner als Text', 'Überschreibt die Anzeige, zum Beispiel „Kari Ann Owen (1996 bis zu seinem Tod)“ oder „zweimal verheiratet“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['kinder'] = ['Kinder', 'Anzahl oder Namen, zum Beispiel „zwei Kinder“. Namen lebender Kinder nur, wenn sie selbst öffentlich bekannt sind.'];
$GLOBALS['TL_LANG']['tl_retro_person']['eltern'] = ['Eltern', 'Nur, wenn die Herkunft Teil der Geschichte ist, zum Beispiel „Forrest und Ann Warner; einziges Kind“.'];

$GLOBALS['TL_LANG']['tl_retro_person']['rollen'] = ['Rollen', 'Mehrfachauswahl. Die erste gewählte Rolle bestimmt die Silhouette, wenn kein Porträt hinterlegt ist.'];
$GLOBALS['TL_LANG']['tl_retro_person']['rollen_opt'] = Rollen::LISTE;
$GLOBALS['TL_LANG']['tl_retro_person']['bekannt_fuer'] = ['Bekannt für', 'Eine kurze Zeile für die Kachel, zum Beispiel „Schöpfer von Tetris“.'];
$GLOBALS['TL_LANG']['tl_retro_person']['firmen'] = ['Firmen', 'Stationen aus dem Firmen-Katalog, in der Reihenfolge der Auswahl.'];
$GLOBALS['TL_LANG']['tl_retro_person']['aktiv_von'] = ['Aktiv ab', 'Jahr, ab dem die Person in der Branche gearbeitet hat.'];
$GLOBALS['TL_LANG']['tl_retro_person']['aktiv_bis'] = ['Aktiv bis', 'Leer lassen, solange die Person noch aktiv ist.'];

$GLOBALS['TL_LANG']['tl_retro_person']['geraete'] = ['Geräte', 'Geräte, an denen die Person mitgewirkt hat.'];
$GLOBALS['TL_LANG']['tl_retro_person']['spiele'] = ['Spiele', 'Spiele, an denen die Person mitgewirkt hat.'];

$GLOBALS['TL_LANG']['tl_retro_person']['portraet'] = ['Porträt', 'Nur Bilder mit geklärter Lizenz. Ohne Bild zeigt die Kachel die Silhouette der Rolle.'];
$GLOBALS['TL_LANG']['tl_retro_person']['portraet_lizenz'] = ['Lizenz des Porträts', 'Urheber und Lizenz, zum Beispiel „Foto: … / Wikimedia Commons, CC BY-SA 4.0“.'];

$GLOBALS['TL_LANG']['tl_retro_person']['teaser'] = ['Teaser', 'Ein bis zwei Sätze für die Großansicht und spätere Listen.'];

$GLOBALS['TL_LANG']['tl_retro_person']['artikel'] = ['Seite', 'Ziel der Kachel – die Seite mit dem ausführlichen Artikel über die Person.'];
$GLOBALS['TL_LANG']['tl_retro_person']['artikel_url'] = ['Adresse', 'Wird nur verwendet, wenn keine Seite gewählt ist.'];

$GLOBALS['TL_LANG']['tl_retro_person']['quellen'] = ['Quellen', 'Pflichtfeld, eine Quelle je Zeile. Bei Angaben über lebende Personen besonders sorgfältig belegen.'];

$GLOBALS['TL_LANG']['tl_retro_person']['published'] = ['Veröffentlicht', 'Nur veröffentlichte Personen erscheinen in der Übersicht.'];

$GLOBALS['TL_LANG']['tl_retro_person']['new'] = ['Neue Person', 'Eine neue Person anlegen'];
$GLOBALS['TL_LANG']['tl_retro_person']['edit'] = ['Person bearbeiten', 'Person ID %s bearbeiten'];
$GLOBALS['TL_LANG']['tl_retro_person']['copy'] = ['Person kopieren', 'Person ID %s kopieren'];
$GLOBALS['TL_LANG']['tl_retro_person']['delete'] = ['Person löschen', 'Person ID %s löschen'];
$GLOBALS['TL_LANG']['tl_retro_person']['show'] = ['Person ansehen', 'Einzelheiten der Person ID %s'];
$GLOBALS['TL_LANG']['tl_retro_person']['toggle'] = ['Person veröffentlichen', 'Person ID %s veröffentlichen oder verbergen'];
