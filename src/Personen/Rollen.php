<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

/**
 * Rollen einer Person (rg-46). Schlüssel steht in der Datenbank, Wert ist die Beschriftung.
 *
 * Eine Person kann mehrere Rollen haben (Jay Miner: Hardware; Chris Hülsbeck: Musiker und
 * Programmierer). SILHOUETTE nennt je Rolle die Platzhalter-Grafik unter public/icons/,
 * die eingesetzt wird, solange es kein frei lizenziertes Porträt gibt. Maßgeblich ist die
 * erste Rolle der Person in der Reihenfolge dieser Liste.
 */
final class Rollen
{
    /** @var array<string, string> */
    public const LISTE = [
        'entwickler' => 'Spieleentwickler',
        'grafiker' => 'Grafiker',
        'musiker' => 'Musiker',
        'hardware' => 'Hardware-Entwickler',
        'gruender' => 'Gründer & Manager',
        'presse' => 'Szene & Presse',
    ];

    /** @var array<string, string> Dateiname unter public/icons/ (ohne Endung) */
    public const SILHOUETTE = [
        'entwickler' => 'person-entwickler',
        'grafiker' => 'person-grafiker',
        'musiker' => 'person-musiker',
        'hardware' => 'person-hardware',
        'gruender' => 'person-gruender',
        'presse' => 'person-presse',
    ];

    public const VORGABE = 'entwickler';

    /**
     * Nur bekannte Rollen, in der Reihenfolge dieser Liste.
     *
     * @param list<string> $rollen
     *
     * @return list<string>
     */
    public static function sauber(array $rollen): array
    {
        return array_values(array_intersect(array_keys(self::LISTE), $rollen));
    }

    /**
     * Beschriftungen zu den Schlüsseln.
     *
     * @param list<string> $rollen
     *
     * @return list<string>
     */
    public static function namen(array $rollen): array
    {
        return array_values(array_map(static fn (string $r): string => self::LISTE[$r], self::sauber($rollen)));
    }

    /** Silhouette der ersten bekannten Rolle, sonst die der Vorgabe. */
    public static function silhouette(array $rollen): string
    {
        $erste = self::sauber($rollen)[0] ?? self::VORGABE;

        return self::SILHOUETTE[$erste];
    }
}
