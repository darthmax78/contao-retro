<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Spiele;

/**
 * Kuratierung eines Spiels (rg-50). Schlüssel = gespeicherter Wert, Text = Anzeige.
 *
 * Hintergrund: Ab DOS und Homecomputer ist der Bestand nicht mehr vollständig erfassbar –
 * es gibt schlicht zu viele Spiele. Statt Vollständigkeit vorzutäuschen sagt dieses Feld,
 * WARUM gerade dieses Spiel in der Datenbank steht. Es ist damit keine Sortierhilfe,
 * sondern eine redaktionelle Aussage, und darf bewusst leer bleiben.
 *
 * Mehrfachauswahl: Ein Spiel kann Klassiker und Meilenstein zugleich sein. Ein vergessener
 * Diamant ist per Definition kein Klassiker – das prüft aber niemand technisch nach,
 * das bleibt eine Frage der Redaktion.
 *
 * KUERZEL liefert die zwei Zeichen für den Badge. Bewusst Text und nicht nur Farbe:
 * Die Marke muss auch in Schwarzweiß und für Farbenblinde lesbar bleiben – gleiches
 * Vorgehen wie bei der Statusmarke der Personen (rg-46) und im Aufgabenblock (rg-41).
 */
final class Bedeutung
{
    public const KLASSIKER = 'klassiker';
    public const MEILENSTEIN = 'meilenstein';
    public const DIAMANT = 'diamant';

    /** @var array<string, string> */
    public const LISTE = [
        self::KLASSIKER => 'Klassiker',
        self::MEILENSTEIN => 'Meilenstein',
        self::DIAMANT => 'Vergessener Diamant',
    ];

    /** Kürzel im Badge – zwei Zeichen, damit die Marke in jeder Kachelbreite passt. */
    public const KUERZEL = [
        self::KLASSIKER => 'KL',
        self::MEILENSTEIN => 'ME',
        self::DIAMANT => 'VD',
    ];

    /** Satz für den Titel des Badges, erklärt die Marke beim Überfahren. */
    public const ERKLAERUNG = [
        self::KLASSIKER => 'Klassiker – kennt jeder, der dabei war',
        self::MEILENSTEIN => 'Meilenstein – hat etwas zum ersten Mal gemacht',
        self::DIAMANT => 'Vergessener Diamant – gut und zu Unrecht untergegangen',
    ];

    private const ANDERE = [
        'classic' => self::KLASSIKER, 'kult' => self::KLASSIKER, 'cult' => self::KLASSIKER,
        'milestone' => self::MEILENSTEIN, 'wegbereiter' => self::MEILENSTEIN, 'pionier' => self::MEILENSTEIN,
        'diamant' => self::DIAMANT, 'diamond' => self::DIAMANT, 'geheimtipp' => self::DIAMANT,
        'hiddengem' => self::DIAMANT, 'gem' => self::DIAMANT, 'vergessen' => self::DIAMANT,
    ];

    /** Schlüssel zu einer Eingabe aus der CSV, null wenn unbekannt. */
    public static function erkennen(string $eingabe): ?string
    {
        $norm = self::normal($eingabe);

        if ('' === $norm) {
            return null;
        }

        foreach (self::LISTE as $schluessel => $text) {
            if ($norm === self::normal($schluessel) || $norm === self::normal($text)) {
                return $schluessel;
            }
        }

        return self::ANDERE[$norm] ?? null;
    }

    /**
     * Badges zu den gespeicherten Werten, in der Reihenfolge der LISTE – nicht in der
     * Reihenfolge der Auswahl. Sonst stünde derselbe Satz Marken je nach Pflege anders herum.
     *
     * @param list<string>|array<int|string, mixed> $werte
     *
     * @return list<array{schluessel: string, kuerzel: string, text: string, titel: string}>
     */
    public static function badges(array $werte): array
    {
        $gewaehlt = array_map(static fn (mixed $w): string => (string) $w, array_values($werte));
        $badges = [];

        foreach (self::LISTE as $schluessel => $text) {
            if (\in_array($schluessel, $gewaehlt, true)) {
                $badges[] = [
                    'schluessel' => $schluessel,
                    'kuerzel' => self::KUERZEL[$schluessel],
                    'text' => $text,
                    'titel' => self::ERKLAERUNG[$schluessel],
                ];
            }
        }

        return $badges;
    }

    private static function normal(string $s): string
    {
        $s = mb_strtolower(strtr($s, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue']));

        return (string) preg_replace('/[^a-z0-9]/', '', $s);
    }
}
