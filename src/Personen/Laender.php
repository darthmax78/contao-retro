<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

/**
 * Länderliste für das Geburtsland einer Person (rg-46).
 *
 * Bewusst eine eigene, kurze Liste statt aller rund 250 Staaten: Sie deckt ab, woher die
 * Menschen dieser Branche kommen, und zu jedem Eintrag gibt es entweder eine Flagge im
 * Bundle (public/flags/<code>.svg) oder einen sauberen Rückfall.
 *
 * Erweitern: SVG aus flag-icons (4:3) nach public/flags/ legen, Zeile hier eintragen – fertig.
 * Ohne Datei zeigt die Kachel das Kürzel im LCD-Schild, der Eintrag funktioniert trotzdem.
 *
 * Historische Staaten stehen bewusst mit drin: Alexei Paschitnow wurde in der Sowjetunion
 * geboren, nicht in Russland. Flaggen gibt es dafür in keinem gepflegten Satz, deshalb
 * tragen sie das Kürzel (SU, DD, CS, YU). Die Kürzel folgen ISO 3166-3.
 */
final class Laender
{
    /** @var array<string, string> Kürzel => deutscher Name */
    public const LISTE = [
        'at' => 'Österreich',
        'de' => 'Deutschland',
        'ch' => 'Schweiz',
        'be' => 'Belgien',
        'nl' => 'Niederlande',
        'lu' => 'Luxemburg',
        'fr' => 'Frankreich',
        'it' => 'Italien',
        'es' => 'Spanien',
        'pt' => 'Portugal',
        'gb' => 'Vereinigtes Königreich',
        'ie' => 'Irland',
        'dk' => 'Dänemark',
        'se' => 'Schweden',
        'no' => 'Norwegen',
        'fi' => 'Finnland',
        'is' => 'Island',
        'pl' => 'Polen',
        'cz' => 'Tschechien',
        'sk' => 'Slowakei',
        'hu' => 'Ungarn',
        'ro' => 'Rumänien',
        'bg' => 'Bulgarien',
        'gr' => 'Griechenland',
        'tr' => 'Türkei',
        'ua' => 'Ukraine',
        'ru' => 'Russland',
        'il' => 'Israel',
        'in' => 'Indien',
        'cn' => 'China',
        'hk' => 'Hongkong',
        'tw' => 'Taiwan',
        'jp' => 'Japan',
        'kr' => 'Südkorea',
        'sg' => 'Singapur',
        'au' => 'Australien',
        'nz' => 'Neuseeland',
        'us' => 'USA',
        'ca' => 'Kanada',
        'mx' => 'Mexiko',
        'br' => 'Brasilien',
        'ar' => 'Argentinien',
        'za' => 'Südafrika',
        // Historische Staaten – ohne Flaggendatei, die Kachel zeigt das Kürzel
        'su' => 'Sowjetunion',
        'dd' => 'DDR',
        'cs' => 'Tschechoslowakei',
        'yu' => 'Jugoslawien',
    ];

    /** @var list<string> Kürzel ohne Flaggendatei im Bundle */
    public const OHNE_FLAGGE = ['su', 'dd', 'cs', 'yu'];

    public static function name(string $code): string
    {
        return self::LISTE[strtolower($code)] ?? '';
    }

    /** Pfad zur Flagge, leer wenn es für dieses Land keine Datei gibt. */
    public static function flagge(string $code): string
    {
        $code = strtolower($code);

        if (!isset(self::LISTE[$code]) || \in_array($code, self::OHNE_FLAGGE, true)) {
            return '';
        }

        return sprintf('/bundles/darthmaxretro/flags/%s.svg', $code);
    }

    /** Kürzel für das Schild, wenn keine Flagge da ist: „SU“, „DDR“. */
    public static function kuerzel(string $code): string
    {
        $code = strtolower($code);

        return 'dd' === $code ? 'DDR' : strtoupper($code);
    }
}
