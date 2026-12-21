<?php

use Contao\DataContainer;
use Contao\DC_Table;

/*
 * Aufgaben der Seite (rg-40). Gepflegt im Backend, ausgelesen vom Aufgabenblock (rg-41).
 *
 * Ein Beitrag darf sich nicht rückwirkend ändern: Der Aufgabenblock rekonstruiert
 * jeden vergangenen Zustand aus „Erfasst am“ und „Abgeschlossen am“, statt den
 * Beitrag einzufrieren. Daran hängen zwei Regeln:
 *   1. Aufgaben werden nie gelöscht, sondern auf „verworfen“ gesetzt (mit Datum).
 *   2. Daten werden nicht zurückdatiert.
 * Deshalb gibt es hier bewusst KEIN Feld „published“ und keine Lösch-Operation:
 * beides würde eine Aufgabe auch aus allen alten Beiträgen entfernen.
 *
 * Sortierung der laufenden Liste (rg-45): nach Bereich, darin nach Erfassungsdatum,
 * das Älteste zuerst – so stehen die Liegenbleiber oben. Die Priorität sortiert nur
 * noch innerhalb desselben Tages; sie braucht kein ORDER BY FIELD, weil H, M, N schon
 * alphabetisch richtig stehen (hoch < mittel < niedrig). Gruppiert wird nach dem vollen
 * Bereichswert, dafür ist SORT_ASC nötig; SORT_INITIAL_LETTER_ASC nimmt nur den ersten
 * Buchstaben. Das Archiv sortiert abweichend (AufgabenArchivListener).
 */
$GLOBALS['TL_DCA']['tl_retro_aufgabe'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'enableVersioning' => true,
        'markAsCopy' => 'titel',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'tstamp' => 'index',
                'bereich' => 'index',
                'status' => 'index',
                'erfasst_am' => 'index',
                'erledigt_am' => 'index',
            ],
        ],
    ],
    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['bereich', 'erfasst_am', 'prioritaet', 'titel'],
            'flag' => DataContainer::SORT_ASC,
            'panelLayout' => 'filter;sort,search,limit',
            'defaultSearchField' => 'titel',
        ],
        'label' => [
            'fields' => ['titel', 'prioritaet', 'status', 'erfasst_am', 'frist'],
            'showColumns' => true,
        ],
        'global_operations' => [
            'csv_import' => [
                'href' => 'key=csv_import',
                'class' => 'header_css_import',
                'icon' => 'theme_import.svg',
            ],
            'csv_export' => [
                'href' => 'key=csv_export',
                'icon' => 'theme_export.svg',
            ],
            'md_export' => [
                'href' => 'key=md_export',
                'icon' => 'theme_export.svg',
            ],
        ],
        'operations' => [
            'edit' => ['href' => 'act=edit', 'icon' => 'edit.svg'],
            'copy' => ['href' => 'act=copy', 'icon' => 'copy.svg'],
            'show' => ['href' => 'act=show', 'icon' => 'show.svg'],
        ],
    ],
    'palettes' => [
        '__selector__' => ['status'],
        'default' => '{aufgabe_legend},titel,kommentar,bereich;'
            .'{einordnung_legend},prioritaet,status;'
            .'{datum_legend},erfasst_am,erledigt_am,frist',
    ],
    'subpalettes' => [
        'status_wartet' => 'warten_grund',
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'titel' => [
            'inputType' => 'text',
            'search' => true,
            'sorting' => true,
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'kommentar' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'bereich' => [
            // Freier Text mit Absicht: Ein Bereich entsteht, indem man ihn hier
            // hinschreibt. Die Auswahl im Element kommt aus den vergebenen Werten
            // (AufgabenRepository::bereiche). Eine Nachschlagetabelle wäre hier
            // nur Verwaltungsaufwand.
            'inputType' => 'text',
            'search' => true,
            'filter' => true,
            'sorting' => true,
            'eval' => ['maxlength' => 64, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
        'prioritaet' => [
            'inputType' => 'select',
            'filter' => true,
            'sorting' => true,
            'default' => 'M',
            'options' => ['H', 'M', 'N'],
            'reference' => &$GLOBALS['TL_LANG']['tl_retro_aufgabe']['prioritaet_opt'],
            'eval' => ['tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 1, 'fixed' => true, 'default' => 'M'],
        ],
        'status' => [
            'inputType' => 'select',
            'filter' => true,
            'sorting' => true,
            'default' => 'offen',
            'options' => ['offen', 'in_arbeit', 'wartet', 'erledigt', 'verworfen'],
            'reference' => &$GLOBALS['TL_LANG']['tl_retro_aufgabe']['status_opt'],
            'eval' => ['submitOnChange' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => 'offen'],
        ],
        'warten_grund' => [
            'inputType' => 'text',
            'search' => true,
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'erfasst_am' => [
            'inputType' => 'text',
            'sorting' => true,
            'flag' => DataContainer::SORT_DAY_DESC,
            'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
        'erledigt_am' => [
            'inputType' => 'text',
            'sorting' => true,
            'flag' => DataContainer::SORT_DAY_DESC,
            'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
        'frist' => [
            'inputType' => 'text',
            'sorting' => true,
            'flag' => DataContainer::SORT_DAY_ASC,
            'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'notnull' => false],
        ],
    ],
];
