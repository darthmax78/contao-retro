<?php

$GLOBALS['TL_LANG']['tl_content']['sa_kicker'] = [
    'Überzeile',
    'Kurze Zeile über der Überschrift im Terminal-Look, z. B. „Lynx · 1989“. Erscheint auch in der Sprungleiste, außer dort ist ein eigener Text gesetzt.',
];

$GLOBALS['TL_LANG']['tl_content']['sa_sprungtext'] = [
    'Text in der Sprungleiste',
    'Optional, kurz halten, z. B. „Lynx“. Leer = Überzeile, ohne Überzeile die Überschrift.',
];

$GLOBALS['TL_LANG']['tl_content']['sa_lead'] = [
    'Einleitung',
    'Optionaler kurzer Text unter der Überschrift. Zeilenumbrüche bleiben erhalten.',
];

$GLOBALS['TL_LANG']['tl_content']['geraet_legend'] = 'Gerät';
$GLOBALS['TL_LANG']['tl_content']['retro_geraet'] = [
    'Gerät',
    'Eintrag aus der Geräte-Datenbank. Unveröffentlichte Geräte erscheinen nur im Backend und in der Vorschau.',
];

$GLOBALS['TL_LANG']['tl_content']['retro_geraete'] = [
    'Geräte',
    'Ein oder mehrere Einträge aus der Geräte-Datenbank. Zubehör: Bei mehreren Geräten steht dabei, wozu ein Teil passt. Spielegalerie: Spiele aller gewählten Geräte.',
];

// Spielegalerie (rg-25)
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_legend'] = 'Galerie';
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_angaben'] = [
    'Angaben unter dem Namen',
    'Am besten zwei auswählen, sie stehen in einer Zeile, getrennt durch „·“.',
];
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_angaben_opt'] = [
    'jahr' => 'Jahr',
    'genre' => 'Genre',
    'publisher' => 'Publisher',
    'entwickler' => 'Entwickler',
    'programmierer' => 'Programmierer',
    'grafiker' => 'Grafiker',
    'musiker' => 'Musiker',
];
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_display'] = [
    'Bildschirm',
    'Screenshots im Look dieses Displays zeigen (auch in der Großansicht). „Original“ zeigt sie, wie sie hochgeladen sind – für Farbspiele.',
];
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_display_opt'] = [
    'dmg' => 'Game Boy (DMG) – gelbgrün',
    'pocket' => 'Game Boy Pocket – grau',
    'light' => 'Game Boy Light – grün beleuchtet',
];
$GLOBALS['TL_LANG']['tl_content']['spielegalerie_max'] = [
    'Höchstens',
    'Anzahl der Spiele (Vorgabe 12). 6, 9 oder 12 füllen das Raster mit 3 Spalten.',
];

// Quellen (rg-24)
$GLOBALS['TL_LANG']['tl_content']['quellen_legend'] = 'Quellen';
$GLOBALS['TL_LANG']['tl_content']['quellen_liste'] = [
    'Quellen',
    'Je Zeile eine Quelle, Reihenfolge = Nummer. Herausgeber oder Titel genügt; Link mit https://, /pfad oder #anker. „Wofür“ z. B. „Modelle, Preise“, „Abgerufen“ z. B. 07.11.2026.',
];
$GLOBALS['TL_LANG']['tl_content']['quellen_herausgeber'] = ['Herausgeber / Website'];
$GLOBALS['TL_LANG']['tl_content']['quellen_titel'] = ['Titel'];
$GLOBALS['TL_LANG']['tl_content']['quellen_url'] = ['Link'];
$GLOBALS['TL_LANG']['tl_content']['quellen_bezug'] = ['Wofür'];
$GLOBALS['TL_LANG']['tl_content']['quellen_abgerufen'] = ['Abgerufen'];
$GLOBALS['TL_LANG']['tl_content']['quellen_kennung'] = [
    'Anker-Kennung',
    'Optional. Leer: Anker quelle-1, quelle-2 … Mit „lynx“: quelle-lynx-1 … – nur nötig, wenn mehrere Quellenblöcke auf einer Seite stehen.',
];

// Zitat (rg-17)
$GLOBALS['TL_LANG']['tl_content']['zitat_legend'] = 'Zitat';
$GLOBALS['TL_LANG']['tl_content']['nachweis_legend'] = 'Nachweis';
$GLOBALS['TL_LANG']['tl_content']['zitat_text'] = [
    'Zitat',
    'Der Originalwortlaut ohne Anführungszeichen. Jede Zeile wird ein eigener Absatz.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_sprache'] = [
    'Sprache des Zitats',
    'Sprachkürzel, wenn das Zitat nicht deutsch ist, z. B. „en“. Damit lesen Screenreader es richtig vor.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_uebersetzung'] = [
    'Übersetzung',
    'Optional. Erscheint kursiv unter dem Original.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_name'] = [
    'Name',
    'Wer das gesagt hat, z. B. „Dave Needle“.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_zusatz'] = [
    'Zusatz',
    'Lebensdaten oder Rolle, z. B. „(1947 – 2016), Lynx-Mitentwickler“.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_quelle_text'] = [
    'Linktext der Quelle',
    'z. B. „Quelle [1]“. Leer = „Quelle“.',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_bild_legend'] = 'Porträt';
$GLOBALS['TL_LANG']['tl_content']['zitat_bild'] = [
    'Porträtfoto',
    'Optional. Erscheint mit abgerundeten Ecken über dem Namen. Ohne Bildgröße wird es quadratisch zugeschnitten (144 × 144 px, angezeigt mit 72 px).',
];
$GLOBALS['TL_LANG']['tl_content']['zitat_quelle_url'] = [
    'Link zur Quelle',
    'Anker im Quellenblock (z. B. „#quelle-lynx-1“), Seite oder Webadresse. Leer = kein Link.',
];

// Kacheln (rg-20)
$GLOBALS['TL_LANG']['tl_content']['kachel_legend'] = 'Kachel';
$GLOBALS['TL_LANG']['tl_content']['kachel_ziel_legend'] = 'Ziel';
$GLOBALS['TL_LANG']['tl_content']['kachel_bild_legend'] = 'Bild';
$GLOBALS['TL_LANG']['tl_content']['kachel_marke'] = [
    'Marke',
    'Kurze Beschriftung oben, z. B. „Lynx (1989)“.',
];
$GLOBALS['TL_LANG']['tl_content']['kachel_linktext'] = [
    'Linktext',
    'Text unten, z. B. „Der Atari Lynx“. Der Pfeil kommt automatisch.',
];
$GLOBALS['TL_LANG']['tl_content']['kachel_abschnitt'] = [
    'Abschnitt auf dieser Seite',
    'Sprung zu einem Abschnittstitel im selben Artikel. Hat Vorrang vor „Link“.',
];
$GLOBALS['TL_LANG']['tl_content']['kachel_url'] = [
    'Link',
    'Andere Seite oder Webadresse, falls kein Abschnitt gewählt ist. Ohne Ziel ist die Kachel nicht klickbar.',
];
$GLOBALS['TL_LANG']['tl_content']['kachel_bild'] = [
    'Bild',
    'z. B. die Strichzeichnung. Ohne Bildgröße höchstens 600 × 400 px, Seitenverhältnis bleibt.',
];

// Timeline (rg-27)
$GLOBALS['TL_LANG']['tl_content']['timeline_legend'] = 'Timeline';
$GLOBALS['TL_LANG']['tl_content']['timeline_mehr_legend'] = 'Link zur ganzen Geschichte';
$GLOBALS['TL_LANG']['tl_content']['timeline_einleitung'] = [
    'Einleitung',
    'Optionaler Satz unter der Überschrift.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_archive'] = [
    'Nachrichtenarchive',
    'News aus diesen Archiven, sofern „In der Timeline zeigen“ angehakt ist. Keine Auswahl = alle Archive. Einträge aus Retro-Datenbank › Timeline erscheinen immer.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_reihenfolge'] = [
    'Reihenfolge',
    'Chronologisch für die Geschichtsseite, neueste zuerst z. B. für die News-Übersicht.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_reihenfolge_opt'] = [
    'asc' => 'Chronologisch (älteste zuerst)',
    'desc' => 'Neueste zuerst',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_max'] = [
    'Anzahl',
    'Höchstens so viele Einträge (Pausen und Jahreszahlen zählen nicht). 0 = alle.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_pause_monate'] = [
    'Pause ab Monaten',
    'Liegen zwischen zwei Einträgen so viele Monate, erscheint automatisch eine Pause. 0 = keine automatischen Pausen.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_kompakt'] = [
    'Kompakt',
    'Nur Datum, Titel und Link – ohne Text, Tags und Legende.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_mehr_url'] = [
    'Link',
    'z. B. die Seite „Die Geschichte von retro-gaming.at“. Ersetzt am Ende „Fortsetzung folgt“.',
];
$GLOBALS['TL_LANG']['tl_content']['timeline_mehr_text'] = [
    'Linktext',
    'Leer = „Die ganze Geschichte“.',
];

// Spielestatistik (rg-30)
$GLOBALS['TL_LANG']['tl_content']['statistik_legend'] = 'Statistik';
$GLOBALS['TL_LANG']['tl_content']['statistik_bloecke'] = [
    'Blöcke',
    'Was die Statistik zeigt. Die Reihenfolge ist fest: Kennzahlen, dann Jahre und Genres nebeneinander, darunter die Publisher.',
];
$GLOBALS['TL_LANG']['tl_content']['statistik_bloecke_opt'] = [
    'kennzahlen' => 'Kennzahlen (Anzahl, Zeitraum, Publisher, Modulgrößen)',
    'jahre' => 'Spiele pro Jahr',
    'genres' => 'Genres',
    'firmen' => 'Häufigste Publisher',
];
$GLOBALS['TL_LANG']['tl_content']['statistik_status'] = [
    'Mitzählen',
    'Welche Spiele gezählt bzw. gelistet werden (Feld „Status“ am Spiel). Vorgabe: nur offiziell erschienene. Statistik und Liste zeigen darunter, was gezählt wurde.',
];
$GLOBALS['TL_LANG']['tl_content']['statistik_genres_max'] = [
    'Genres anzeigen',
    'Die häufigsten Genres (Vorgabe 6), der Rest steht zusammengefasst als „Weitere“ darunter.',
];
$GLOBALS['TL_LANG']['tl_content']['statistik_status_opt'] = \Darthmax\RetroBundle\Spiele\Status::LISTE;

// Spieleliste (rg-31)
$GLOBALS['TL_LANG']['tl_content']['spieleliste_legend'] = 'Spieleliste';
$GLOBALS['TL_LANG']['tl_content']['spieleliste_spalten'] = [
    'Spalten',
    'Der Name steht immer in der ersten Spalte. Auf dem Handy erscheint jedes Spiel als Karte mit diesen Angaben.',
];
$GLOBALS['TL_LANG']['tl_content']['spieleliste_spalten_opt'] = \Darthmax\RetroBundle\Controller\SpielelisteController::SPALTEN;
$GLOBALS['TL_LANG']['tl_content']['spieleliste_suche'] = [
    'Suchfeld anzeigen',
    'Feld über der Tabelle, das die Liste beim Tippen filtert (Name, Firmen, Genre, Jahr).',
];

// Aufgabenblock (rg-41)
$GLOBALS['TL_LANG']['tl_content']['aufgaben_legend'] = 'Aufgabenblock';
$GLOBALS['TL_LANG']['tl_content']['aufgaben_zeitraum'] = ['Zeitraum', 'Im Beitrag „automatisch“ – Stichtag ist dann das Datum des Beitrags.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_stichtag'] = ['Stichtag', 'Welcher Stand gezeigt wird: was an diesem Tag offen war.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_seit'] = ['Erledigtes seit', 'Beginn des Fensters für abgeschlossene Aufgaben. Leer = keine abgeschlossenen zeigen.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_tage'] = ['Erledigtes der letzten … Tage', 'Nur im Modus „laufend“.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_bloecke'] = ['Blöcke', 'Überfällige Aufgaben stehen immer im Block „offen“ voran.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_bereiche'] = ['Bereiche', 'Keine Auswahl = alle Bereiche.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_gruppieren'] = ['Nach Bereich gruppieren', 'Gilt für den Block „offen“. Überfällige sind immer nach Priorität gruppiert.'];
$GLOBALS['TL_LANG']['tl_content']['aufgaben_marken'] = ['Marken zeigen', '„liegt seit X Tagen“ und die Dauer einer verstrichenen Frist.'];

$GLOBALS['TL_LANG']['tl_content']['aufgaben_zeitraum_opt'] = [
    'auto' => 'automatisch (Datum des Beitrags)',
    'stichtag' => 'fester Stichtag',
    'laufend' => 'laufend (aktueller Stand)',
];

$GLOBALS['TL_LANG']['tl_content']['aufgaben_bloecke_opt'] = [
    'offen' => 'offen (mit überfälligen)',
    'erledigt' => 'erledigt',
    'verworfen' => 'verworfen',
];

// Persönlichkeiten (rg-46)
$GLOBALS['TL_LANG']['tl_content']['personen_legend'] = 'Persönlichkeiten';
$GLOBALS['TL_LANG']['tl_content']['personen_rollen'] = [
    'Rollen',
    'Nichts angehakt heißt: alle Rollen zeigen.',
];
$GLOBALS['TL_LANG']['tl_content']['personen_rollen_opt'] = \Darthmax\RetroBundle\Personen\Rollen::LISTE;
$GLOBALS['TL_LANG']['tl_content']['personen_status'] = [
    'Lebensstatus',
    'Nichts angehakt heißt: lebende und verstorbene Personen zeigen.',
];
$GLOBALS['TL_LANG']['tl_content']['personen_status_opt'] = \Darthmax\RetroBundle\Personen\Lebensdaten::STATUS;
$GLOBALS['TL_LANG']['tl_content']['personen_sortierung'] = [
    'Reihenfolge',
    'Nach Nachname, nach Geburtsjahr oder nach der Sortierzahl aus dem Datensatz.',
];
$GLOBALS['TL_LANG']['tl_content']['personen_sortierung_opt'] = [
    'name' => 'nach Nachname',
    'geburt' => 'nach Geburtsjahr',
    'sortierung' => 'nach eigener Sortierzahl',
];
$GLOBALS['TL_LANG']['tl_content']['personen_max'] = [
    'Höchstzahl',
    '0 zeigt alle Personen der Auswahl.',
];
$GLOBALS['TL_LANG']['tl_content']['personen_filter'] = [
    'Filterleiste zeigen',
    'Suchfeld sowie Auswahl nach Rolle und Status über dem Raster. Erscheint ab vier Kacheln.',
];

// Steckbrief Person und Werke der Person (rg-47)
$GLOBALS['TL_LANG']['tl_content']['retro_person'] = [
    'Person',
    'Der Datensatz aus Retro-Datenbank › Persönlichkeiten.',
];
$GLOBALS['TL_LANG']['tl_content']['person_portraet'] = [
    'Porträt zeigen',
    'Bild aus dem Datensatz neben dem Steckbrief. Ohne Bild erscheint die Silhouette der Rolle.',
];
$GLOBALS['TL_LANG']['tl_content']['person_quellen'] = [
    'Quellen zeigen',
    'Hängt die Quellen aus dem Datensatz als eigene Gruppe an den Steckbrief.',
];
$GLOBALS['TL_LANG']['tl_content']['person_werke_arten'] = [
    'Was zeigen',
    'Nichts angehakt heißt: Geräte und Spiele zeigen.',
];
$GLOBALS['TL_LANG']['tl_content']['person_werke_arten_opt'] = [
    'geraete' => 'Geräte',
    'spiele' => 'Spiele',
];
$GLOBALS['TL_LANG']['tl_content']['person_werke_max'] = [
    'Höchstzahl je Tabelle',
    '0 zeigt alles.',
];
