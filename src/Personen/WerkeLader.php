<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Personen;

use Contao\StringUtil;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;

/**
 * Geräte und Spiele einer Person für das Element „Werke der Person“ (rg-47).
 *
 * Zwei Quellen, zusammengeführt:
 *   1. die Felder `geraete` und `spiele` der Person – von Hand gepflegt,
 *   2. Spiele, in deren Feldern `programmierer`, `grafiker` oder `musiker` der Name
 *      der Person steht. Diese Felder sind bis heute Freitext (siehe Spiele-CSV);
 *      verglichen wird deshalb auf **vollständige Namensgleichheit** eines
 *      Komma-Eintrags, nicht auf Teilzeichenketten – sonst fände „Chris Hülsbeck“
 *      auch einen „Chris Hülsbeck jr.“, und „Miner“ jeden zweiten Namen.
 *
 * Mit rg-48 werden diese Felder auf echte Verknüpfungen umgestellt; dann fällt
 * Punkt 2 weg und die Mitwirkung kommt aus der Verknüpfung selbst.
 */
final class WerkeLader
{
    /** @var array<string, string> Spaltenname => Beschriftung der Mitwirkung */
    private const MITWIRKUNG = [
        'programmierer' => 'Programmierung',
        'grafiker' => 'Grafik',
        'musiker' => 'Musik',
    ];

    public function __construct(private readonly Connection $db)
    {
    }

    /**
     * @param array<string, mixed> $person
     *
     * @return list<array{id: int, name: string, typ: string, jahr: int|null, published: bool}>
     */
    public function geraete(array $person, bool $auchUnveroeffentlicht = false): array
    {
        $ids = $this->ids($person['geraete'] ?? null);

        if (!$ids) {
            return [];
        }

        $geraete = $this->db->fetchAllAssociative(
            'SELECT g.id, g.name, g.typ, g.published, MIN(NULLIF(r.jahr, 0)) AS jahr
               FROM tl_retro_geraet g
               LEFT JOIN tl_retro_release r ON r.pid = g.id
              WHERE g.id IN (?)
              GROUP BY g.id, g.name, g.typ, g.published',
            [$ids],
            [ArrayParameterType::INTEGER],
        );

        $liste = [];

        foreach ($geraete as $g) {
            if (!$g['published'] && !$auchUnveroeffentlicht) {
                continue;
            }

            $liste[] = [
                'id' => (int) $g['id'],
                'name' => (string) $g['name'],
                'typ' => (string) $g['typ'],
                'jahr' => null !== $g['jahr'] ? (int) $g['jahr'] : null,
                'published' => (bool) $g['published'],
            ];
        }

        $this->nachJahr($liste);

        return $liste;
    }

    /**
     * @param array<string, mixed> $person
     *
     * @return list<array{id: int, name: string, geraet: string, jahr: int|null, mitwirkung: list<string>, published: bool}>
     */
    public function spiele(array $person, bool $auchUnveroeffentlicht = false): array
    {
        $namen = $this->namen($person);
        $ids = $this->ids($person['spiele'] ?? null);

        $wo = [];
        $werte = [];
        $typen = [];

        if ($ids) {
            $wo[] = 's.id IN (:ids)';
            $werte['ids'] = $ids;
            $typen['ids'] = ArrayParameterType::INTEGER;
        }

        foreach (array_values($namen) as $i => $name) {
            foreach (array_keys(self::MITWIRKUNG) as $feld) {
                $wo[] = sprintf('s.%s LIKE :name%s_%s', $feld, $i, $feld);
                $werte['name'.$i.'_'.$feld] = '%'.$name.'%';
            }
        }

        if (!$wo) {
            return [];
        }

        $spiele = $this->db->fetchAllAssociative(
            'SELECT s.id, s.name, s.jahr, s.published, s.programmierer, s.grafiker, s.musiker,
                    g.name AS geraet_name
               FROM tl_retro_spiel s
               LEFT JOIN tl_retro_geraet g ON g.id = s.geraet
              WHERE '.implode(' OR ', $wo),
            $werte,
            $typen,
        );

        $liste = [];

        foreach ($spiele as $s) {
            if (!$s['published'] && !$auchUnveroeffentlicht) {
                continue;
            }

            $mitwirkung = [];

            foreach (self::MITWIRKUNG as $feld => $beschriftung) {
                if ($this->genannt((string) $s[$feld], $namen)) {
                    $mitwirkung[] = $beschriftung;
                }
            }

            // Von Hand verknüpfte Spiele ohne Namenstreffer bleiben drin, nur ohne Mitwirkung
            $liste[] = [
                'id' => (int) $s['id'],
                'name' => (string) $s['name'],
                'geraet' => (string) ($s['geraet_name'] ?? ''),
                'jahr' => (int) $s['jahr'] ?: null,
                'mitwirkung' => $mitwirkung,
                'published' => (bool) $s['published'],
            ];
        }

        $this->nachJahr($liste);

        return $liste;
    }

    /**
     * Schreibweisen, unter denen die Person in den Freitextfeldern stehen kann.
     *
     * @param array<string, mixed> $person
     *
     * @return list<string>
     */
    private function namen(array $person): array
    {
        $namen = [trim((string) $person['name'])];
        $voll = trim(trim((string) ($person['vorname'] ?? '')).' '.trim((string) ($person['nachname'] ?? '')));

        if ('' !== $voll) {
            $namen[] = $voll;
        }

        return array_values(array_unique(array_filter($namen, static fn (string $n): bool => '' !== $n)));
    }

    /**
     * Steht einer der Namen als eigener Komma-Eintrag in dem Feld?
     *
     * @param list<string> $namen
     */
    private function genannt(string $feld, array $namen): bool
    {
        $eintraege = array_map(
            static fn (string $e): string => mb_strtolower(trim($e)),
            explode(',', StringUtil::decodeEntities($feld)),
        );

        foreach ($namen as $name) {
            if (\in_array(mb_strtolower($name), $eintraege, true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<int> */
    private function ids(mixed $wert): array
    {
        return array_values(array_filter(array_map('intval', StringUtil::deserialize($wert, true))));
    }

    /** Älteste zuerst, Werke ohne Jahr ans Ende, bei gleichem Jahr nach Name. */
    private function nachJahr(array &$liste): void
    {
        usort($liste, static function (array $a, array $b): int {
            $ja = $a['jahr'] ?? PHP_INT_MAX;
            $jb = $b['jahr'] ?? PHP_INT_MAX;

            return $ja !== $jb ? $ja <=> $jb : strnatcasecmp($a['name'], $b['name']);
        });
    }
}
