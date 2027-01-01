<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

use Contao\StringUtil;

/**
 * Familienstand und Angehörige einer Person (rg-49).
 *
 * Datenschutzregel, und zwar strenger als bei den Lebensdaten: Angehörige sind in aller
 * Regel keine Personen der Zeitgeschichte. Deshalb gibt es hier bewusst KEINE Monats- und
 * Tagesfelder – nur Jahreszahlen. Ein Hochzeitsdatum wie „23. März 1996“ mag belegt sein,
 * auf einer öffentlichen Seite hat es trotzdem nichts verloren, solange der Partner lebt.
 * Die Einschränkung steckt damit in der Datenbank und nicht erst in der Ausgabe: Was nicht
 * gepflegt werden kann, kann auch nicht versehentlich veröffentlicht werden.
 *
 * Die Zeile zum Partner folgt sonst dem Muster der Geräte-Datenbank: zusammengesetzte
 * Anzeige aus Name und Jahren, die der Freitext „partner_text“ überschreibt.
 */
final class Familie
{
    /** @var array<string, string> */
    public const LISTE = [
        'ledig' => 'ledig',
        'verheiratet' => 'verheiratet',
        'partnerschaft' => 'in fester Partnerschaft',
        'geschieden' => 'geschieden',
        'verwitwet' => 'verwitwet',
    ];

    /**
     * Ausgeschriebener Familienstand, leer wenn nicht gepflegt.
     *
     * @param array<string, mixed> $person
     */
    public static function stand(array $person): string
    {
        $stand = trim((string) ($person['familienstand'] ?? ''));

        return self::LISTE[$stand] ?? '';
    }

    /**
     * Zeile zum Partner: „Kari Ann Owen (1996–2004)“, „… (seit 1996)“, „… (bis 2004)“
     * oder nur der Name. Der Freitext gewinnt, wenn er gesetzt ist.
     *
     * @param array<string, mixed> $person
     */
    public static function partnerZeile(array $person): string
    {
        $text = self::text($person['partner_text'] ?? '');

        if ('' !== $text) {
            return $text;
        }

        $name = self::text($person['partner'] ?? '');

        if ('' === $name) {
            return '';
        }

        $von = (int) ($person['partner_seit_jahr'] ?? 0);
        $bis = (int) ($person['partner_bis_jahr'] ?? 0);

        if ($von > 0 && $bis > 0) {
            return sprintf('%s (%d–%d)', $name, $von, $bis);
        }

        if ($von > 0) {
            return sprintf('%s (seit %d)', $name, $von);
        }

        if ($bis > 0) {
            return sprintf('%s (bis %d)', $name, $bis);
        }

        return $name;
    }

    private static function text(mixed $wert): string
    {
        return trim(StringUtil::decodeEntities((string) $wert));
    }
}
