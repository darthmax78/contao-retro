<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

/**
 * Lebensdaten und Lebensstatus einer Person (rg-46).
 *
 * Der Status wird nicht von Hand gesetzt, sondern aus dem Sterbedatum abgeleitet:
 * kein Sterbejahr = lebt. Nur wenn wirklich nichts bekannt ist, setzt die Pflege den
 * Haken „Status unbekannt“ – der gewinnt dann über die Ableitung.
 *
 * Datumsregel wie in der Geräte-Datenbank: Jahr, Monat, Tag plus Freitext; unbekannte
 * Teile bleiben leer, der Freitext überschreibt die Anzeige. Bei lebenden Personen wird
 * bewusst nur das Jahr ausgegeben, auch wenn Monat und Tag gepflegt sind (Datenschutz).
 *
 * Alter (rg-46): bei Lebenden das heutige Alter, bei Verstorbenen das Sterbealter – nie ein
 * fiktives „wäre heute …“. Gerechnet wird nur mit vollständigen Datumsangaben; aus einer
 * bloßen Jahreszahl ließe sich das Alter nur auf ein Jahr genau raten, und eine geratene
 * Zahl ist schlechter als keine. Intern darf dafür das volle Geburtsdatum benutzt werden,
 * auch wenn die Anzeige bei Lebenden nur das Jahr zeigt.
 */
final class Lebensdaten
{
    public const LEBT = 'lebt';
    public const VERSTORBEN = 'verstorben';
    public const UNBEKANNT = 'unbekannt';

    /** @var array<string, string> */
    public const STATUS = [
        self::LEBT => 'lebt',
        self::VERSTORBEN => 'verstorben',
        self::UNBEKANNT => 'unbekannt',
    ];

    /**
     * @param array<string, mixed> $person
     */
    public static function status(array $person): string
    {
        if (!empty($person['status_unbekannt'])) {
            return self::UNBEKANNT;
        }

        return (int) ($person['tod_jahr'] ?? 0) > 0 ? self::VERSTORBEN : self::LEBT;
    }

    /**
     * Zeile für die Kachel: „* 1943“, „* 1943 † 2011“, „† 2011“ oder leer.
     *
     * In der Kachel stehen bewusst nur Jahreszahlen – volle Daten machen die Zeile dreizeilig
     * und gehören in den Steckbrief (rg-46). Dafür gibt es $volleDaten; bei Lebenden bleibt es
     * auch dann beim Jahr (Datenschutz).
     *
     * @param array<string, mixed> $person
     */
    public static function zeile(array $person, bool $volleDaten = false): string
    {
        $tot = self::VERSTORBEN === self::status($person);
        $geboren = self::teil($person, 'geburt', !($volleDaten && $tot));
        $gestorben = $tot ? self::teil($person, 'tod', !$volleDaten) : '';

        // Geschütztes Leerzeichen: Stern und Kreuz sollen nie allein am Zeilenende stehen
        $stuecke = [];

        if ('' !== $geboren) {
            $stuecke[] = "*\u{00A0}".$geboren;
        }

        if ('' !== $gestorben) {
            $stuecke[] = "†\u{00A0}".$gestorben;
        }

        return implode(' ', $stuecke);
    }

    /**
     * Ein einzelnes Datum als Text, für den Steckbrief (rg-47).
     *
     * Dasselbe Format wie in zeile(), aber ohne Stern und Kreuz – damit niemand die
     * fertige Zeile wieder zerlegen muss. „tod“ liefert nur bei Verstorbenen etwas.
     *
     * @param array<string, mixed> $person
     */
    public static function datumText(array $person, string $feld, bool $volleDaten = false): string
    {
        if (!\in_array($feld, ['geburt', 'tod'], true)) {
            return '';
        }

        $tot = self::VERSTORBEN === self::status($person);

        if ('tod' === $feld && !$tot) {
            return '';
        }

        return self::teil($person, $feld, !($volleDaten && $tot));
    }

    /**
     * Ein Datum als Text. $nurJahr schneidet Monat und Tag ab (lebende Personen).
     *
     * @param array<string, mixed> $person
     */
    private static function teil(array $person, string $feld, bool $nurJahr): string
    {
        $text = trim((string) ($person[$feld.'_text'] ?? ''));

        if ('' !== $text) {
            return $text;
        }

        $jahr = (int) ($person[$feld.'_jahr'] ?? 0);

        if ($jahr <= 0) {
            return '';
        }

        $monat = (int) ($person[$feld.'_monat'] ?? 0);
        $tag = (int) ($person[$feld.'_tag'] ?? 0);

        if ($nurJahr || $monat < 1 || $monat > 12) {
            return (string) $jahr;
        }

        if ($tag < 1 || $tag > 31) {
            return sprintf('%02d.%d', $monat, $jahr);
        }

        return sprintf('%02d.%02d.%d', $tag, $monat, $jahr);
    }

    /**
     * Alter in Jahren oder null, wenn es sich nicht sicher berechnen lässt.
     *
     * Lebende: Alter heute. Verstorbene: Alter beim Tod. Unbekannter Status: null.
     * Freitext im Datum heißt „ungenau“ und schaltet die Rechnung ab.
     *
     * @param array<string, mixed> $person
     */
    public static function alter(array $person, ?\DateTimeImmutable $heute = null): ?int
    {
        $status = self::status($person);

        if (self::UNBEKANNT === $status) {
            return null;
        }

        $geburt = self::datum($person, 'geburt');

        if (null === $geburt) {
            return null;
        }

        if (self::VERSTORBEN === $status) {
            $tod = self::datum($person, 'tod');

            if (null === $tod || $tod < $geburt) {
                return null;
            }

            return (int) $geburt->diff($tod)->y;
        }

        $heute ??= new \DateTimeImmutable('today');

        if ($heute < $geburt) {
            return null;
        }

        return (int) $geburt->diff($heute)->y;
    }

    /**
     * Vollständiges Datum oder null. Freitext oder fehlende Teile ergeben null.
     *
     * @param array<string, mixed> $person
     */
    private static function datum(array $person, string $feld): ?\DateTimeImmutable
    {
        if ('' !== trim((string) ($person[$feld.'_text'] ?? ''))) {
            return null;
        }

        $jahr = (int) ($person[$feld.'_jahr'] ?? 0);
        $monat = (int) ($person[$feld.'_monat'] ?? 0);
        $tag = (int) ($person[$feld.'_tag'] ?? 0);

        if ($jahr <= 0 || !checkdate($monat, $tag, $jahr)) {
            return null;
        }

        return (new \DateTimeImmutable())->setDate($jahr, $monat, $tag)->setTime(0, 0);
    }
}
