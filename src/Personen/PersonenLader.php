<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Lädt Personen für das Element „Persönlichkeiten“ (rg-46).
 *
 * Gefiltert wird in der Datenbank nur nach dem, was dort sauber geht (veröffentlicht,
 * Rollen über FIND_IN_SET). Der Lebensstatus steckt nicht als Spalte in der Tabelle,
 * sondern folgt aus dem Sterbejahr – er wird deshalb in PHP geprüft (Lebensdaten::status()).
 */
final class PersonenLader
{
    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param list<string> $rollen     leer = alle
     * @param list<string> $status     Schlüssel aus Lebensdaten::STATUS, leer = alle
     * @param string       $sortierung name | geburt | sortierung
     *
     * @return list<array<string, mixed>>
     */
    public function liste(array $rollen, array $status, string $sortierung = 'name', int $max = 0, bool $auchUnveroeffentlicht = false): array
    {
        $sql = 'SELECT p.* FROM tl_retro_person p';
        $wo = $auchUnveroeffentlicht ? [] : ['p.published = 1'];
        $werte = [];
        $typen = [];

        $rollen = Rollen::sauber($rollen);

        if ($rollen && \count($rollen) < \count(Rollen::LISTE)) {
            // rollen steht serialisiert in der Spalte – LIKE auf den Schlüssel in Anführungszeichen
            $teile = [];

            foreach ($rollen as $i => $rolle) {
                $teile[] = 'p.rollen LIKE :rolle'.$i;
                $werte['rolle'.$i] = '%"'.$rolle.'"%';
            }

            $wo[] = '('.implode(' OR ', $teile).')';
        }

        if ($wo) {
            $sql .= ' WHERE '.implode(' AND ', $wo);
        }

        $personen = $this->db->fetchAllAssociative($sql, $werte, $typen);

        $status = array_values(array_intersect(array_keys(Lebensdaten::STATUS), $status));

        if ($status && \count($status) < \count(Lebensdaten::STATUS)) {
            $personen = array_values(array_filter(
                $personen,
                static fn (array $p): bool => \in_array(Lebensdaten::status($p), $status, true),
            ));
        }

        $this->sortieren($personen, $sortierung);

        if ($max > 0) {
            $personen = \array_slice($personen, 0, $max);
        }

        return $personen;
    }

    /**
     * Eine Person samt Firmennamen – für den Steckbrief (rg-46).
     *
     * @return array<string, mixed>|null
     */
    public function eine(int $id): ?array
    {
        $person = $this->db->fetchAssociative('SELECT * FROM tl_retro_person WHERE id = ?', [$id]);

        return false === $person ? null : $person;
    }

    /**
     * Namen der Firmen einer Person, in der gespeicherten Reihenfolge.
     *
     * @param list<int> $ids
     *
     * @return list<string>
     */
    public function firmenNamen(array $ids): array
    {
        $ids = array_values(array_filter(array_map('intval', $ids)));

        if (!$ids) {
            return [];
        }

        $namen = $this->db->fetchAllKeyValue(
            'SELECT id, name FROM tl_retro_firma WHERE id IN (?)',
            [$ids],
            [ArrayParameterType::INTEGER],
        );

        $sortiert = [];

        foreach ($ids as $id) {
            if (isset($namen[$id])) {
                $sortiert[] = (string) $namen[$id];
            }
        }

        return $sortiert;
    }

    /**
     * Nachname zuerst, natürliche Reihenfolge ohne Groß/Klein; nach Geburtsjahr aufsteigend,
     * Unbekanntes ans Ende; nach eigener Sortierzahl (0 zuletzt), dann Name.
     *
     * @param list<array<string, mixed>> $personen
     */
    private function sortieren(array &$personen, string $sortierung): void
    {
        $name = static function (array $p): string {
            $nach = trim((string) ($p['nachname'] ?? ''));

            return '' !== $nach ? $nach.' '.trim((string) ($p['vorname'] ?? '')) : (string) $p['name'];
        };

        usort($personen, static function (array $a, array $b) use ($sortierung, $name): int {
            if ('geburt' === $sortierung) {
                $ja = (int) $a['geburt_jahr'] ?: PHP_INT_MAX;
                $jb = (int) $b['geburt_jahr'] ?: PHP_INT_MAX;

                if ($ja !== $jb) {
                    return $ja <=> $jb;
                }
            }

            if ('sortierung' === $sortierung) {
                $sa = (int) $a['sortierung'] ?: PHP_INT_MAX;
                $sb = (int) $b['sortierung'] ?: PHP_INT_MAX;

                if ($sa !== $sb) {
                    return $sa <=> $sb;
                }
            }

            return strnatcasecmp($name($a), $name($b));
        });
    }
}
