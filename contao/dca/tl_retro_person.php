<?php

use Contao\DataContainer;
use Contao\DC_Table;
use Darthmax\RetroBundle\Personen\Familie;
use Darthmax\RetroBundle\Personen\Laender;
use Darthmax\RetroBundle\Personen\Rollen;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;

/*
 * Persönlichkeiten des Retro-Gaming (rg-46): Spieleentwickler, Hardware-Entwickler,
 * Gründer und Manager, Szene und Presse.
 *
 * Lebensstatus wird NICHT gepflegt, sondern aus dem Sterbejahr abgeleitet (Lebensdaten::status()):
 * kein Sterbejahr = lebt. Nur für wirklich unklare Fälle gibt es den Haken „Status unbekannt“.
 *
 * Datumsregel wie in der Geräte-Datenbank: Jahr, Monat, Tag plus Freitext; unbekannte Teile
 * bleiben leer, der Freitext überschreibt die Anzeige.
 *
 * Umgang mit lebenden Personen: nur das Geburtsjahr pflegen, keinen vollen Geburtstag und
 * keinen Wohnort. Die Ausgabe schneidet Monat und Tag bei Lebenden ohnehin ab. Quelle ist Pflicht.
 *
 * Familie (rg-49): Angehörige sind meist keine Personen der Zeitgeschichte. Deshalb gibt es
 * dort nur Jahreszahlen und keine vollen Daten – auch dann nicht, wenn die Quelle sie nennt.
 */
$GLOBALS['TL_DCA']['tl_retro_person'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => true,
        'markAsCopy' => 'name',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'tstamp' => 'index',
                'name' => 'index',
                'nachname,vorname' => 'index',
                'published' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTABLE,
            'fields' => ['nachname', 'vorname', 'name'],
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'panelLayout' => 'filter;sort,search,limit',
            'defaultSearchField' => 'name',
        ],
        'label' => [
            'fields' => ['name', 'rollen', 'geburt_jahr', 'tod_jahr', 'published'],
            'showColumns' => true,
        ],
    ],
    'palettes' => [
        'default' => '{person_legend},name,vorname,nachname,spitzname,sortierung;'
            .'{leben_legend},geburt_jahr,geburt_monat,geburt_tag,geburt_text,geburtsort,land,'
            .'tod_jahr,tod_monat,tod_tag,tod_text,status_unbekannt;'
            .'{familie_legend},familienstand,partner,partner_seit_jahr,partner_bis_jahr,partner_text,kinder,eltern;'
            .'{wirken_legend},rollen,bekannt_fuer,firmen,aktiv_von,aktiv_bis;'
            .'{verbindung_legend},geraete,spiele;'
            .'{bild_legend},portraet,portraet_lizenz;'
            .'{text_legend},teaser;'
            .'{artikel_legend},artikel,artikel_url;'
            .'{quelle_legend},quellen;'
            .'{publish_legend},published',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],

        // Anzeigename, so wie die Person bekannt ist („Yu Suzuki“, „Jay Miner“)
        'name' => [
            'inputType' => 'text',
            'search' => true,
            'sorting' => true,
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval' => ['mandatory' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'vorname' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        // Für die Sortierung der Übersicht: fehlt der Nachname, sortiert sie nach „name“
        'nachname' => [
            'inputType' => 'text',
            'search' => true,
            'sorting' => true,
            'flag' => DataContainer::SORT_INITIAL_LETTER_ASC,
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'spitzname' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'sortierung' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'nospace' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],

        // Geburt
        'geburt_jahr' => [
            'inputType' => 'text',
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'natural', 'minval' => 1800, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w25 clr'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'geburt_monat' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1, 'maxval' => 12, 'nospace' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'geburt_tag' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1, 'maxval' => 31, 'nospace' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'geburt_text' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 64, 'tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'geburtsort' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        // Geburtsland: steuert die Flagge in der Ecke der Kachel (Laender::flagge()).
        // Historische Staaten (Sowjetunion, DDR …) stehen mit in der Liste, zeigen aber das Kürzel.
        'land' => [
            'inputType' => 'select',
            'filter' => true,
            'sorting' => true,
            'options' => array_keys(Laender::LISTE),
            'reference' => &$GLOBALS['TL_LANG']['tl_retro_person']['land_opt'],
            'eval' => ['chosen' => true, 'includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 2, 'default' => ''],
        ],

        // Tod – gesetztes Jahr schaltet den Status auf „verstorben“
        'tod_jahr' => [
            'inputType' => 'text',
            'filter' => true,
            'sorting' => true,
            'eval' => ['rgxp' => 'natural', 'minval' => 1800, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w25 clr'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'tod_monat' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1, 'maxval' => 12, 'nospace' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'tod_tag' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1, 'maxval' => 31, 'nospace' => true, 'tl_class' => 'w25'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'tod_text' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 64, 'tl_class' => 'w25'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'status_unbekannt' => [
            'inputType' => 'checkbox',
            'filter' => true,
            'eval' => ['tl_class' => 'w50 m12 clr'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],

        // Familie (rg-49) – bewusst nur Jahreszahlen, siehe Familie::class
        'familienstand' => [
            'inputType' => 'select',
            'filter' => true,
            'options' => array_keys(Familie::LISTE),
            'reference' => &$GLOBALS['TL_LANG']['tl_retro_person']['familienstand_opt'],
            'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => ''],
        ],
        'partner' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'partner_seit_jahr' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1800, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'partner_bis_jahr' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1800, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'partner_text' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'kinder' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'eltern' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],

        // Wirken
        'rollen' => [
            'inputType' => 'checkbox',
            'filter' => true,
            'options' => array_keys(Rollen::LISTE),
            'reference' => &$GLOBALS['TL_LANG']['tl_retro_person']['rollen_opt'],
            'eval' => ['multiple' => true, 'mandatory' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
        ],
        'bekannt_fuer' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 128, 'tl_class' => 'long clr'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'firmen' => [
            'inputType' => 'select',
            'filter' => true,
            'foreignKey' => 'tl_retro_firma.name',
            'eval' => ['multiple' => true, 'chosen' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
            'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
        ],
        'aktiv_von' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1900, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w50 clr'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],
        'aktiv_bis' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'minval' => 1900, 'maxval' => 2100, 'nospace' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'smallint', 'unsigned' => true, 'notnull' => false],
        ],

        // Verbindungen – ausgewertet vom Element „Werke der Person“ (rg-46)
        'geraete' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_retro_geraet.name',
            'eval' => ['multiple' => true, 'chosen' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
            'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
        ],
        'spiele' => [
            'inputType' => 'select',
            'foreignKey' => 'tl_retro_spiel.name',
            'eval' => ['multiple' => true, 'chosen' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
            'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
        ],

        // Porträt: nur mit geklärter Lizenz. Ohne Bild zeigt die Kachel die Silhouette der Rolle.
        'portraet' => [
            'inputType' => 'fileTree',
            'eval' => [
                'filesOnly' => true,
                'fieldType' => 'radio',
                'extensions' => '%contao.image.valid_extensions%',
                'tl_class' => 'clr',
            ],
            'sql' => ['type' => 'binary', 'length' => 16, 'fixed' => true, 'notnull' => false],
        ],
        'portraet_lizenz' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],

        'teaser' => [
            'inputType' => 'textarea',
            'search' => true,
            'eval' => ['maxlength' => 400, 'rows' => 3, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],

        // Ziel der Kachel: Seite im Seitenbaum, sonst die URL
        'artikel' => [
            'inputType' => 'pageTree',
            'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy', 'table' => 'tl_page'],
        ],
        'artikel_url' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'url', 'decodeEntities' => true, 'maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],

        // Pflicht: je Person mindestens eine belastbare Quelle, eine je Zeile
        'quellen' => [
            'inputType' => 'textarea',
            'eval' => ['mandatory' => true, 'rows' => 4, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],

        'published' => [
            'toggle' => true,
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['doNotCopy' => true],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
    ],
];
