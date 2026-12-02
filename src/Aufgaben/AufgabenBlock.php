<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

/**
 * Baut die Blöcke des Aufgabenblocks (rg-41). Reine Logik ohne Datenbank.
 *
 * Reihenfolge: überfällig, offen, abgeschlossen. Signalfarben tragen nur die
 * Blöcke, die noch Handlung brauchen; Abgeschlossenes bleibt neutral.
 *
 * Alles Zeitabhängige wird gegen den Stichtag gerechnet, nie gegen heute –
 * sonst wäre die Stichtagslogik durch die Hintertür doch wieder live und ein
 * Beitrag vom 15. November meldete in einem Jahr „Frist verstrichen“, obwohl
 * damals nichts verstrichen war.
 *
 * Eine Aufgabe, die überfällig und wartend ist, bleibt im roten Block und trägt
 * dort die Marke „wartet“ – sonst verschwindet die schlimmste Kategorie in der
 * mildesten.
 */
final class AufgabenBlock
{
    private const TAG = 86400;

    /**
     * @param list<array<string, mixed>> $offene        aus AufgabenRepository::offeneAmStichtag
     * @param list<array<string, mixed>> $abgeschlossen erledigt und/oder verworfen im Fenster
     *
     * @return array{
     *     ueberfaellig: list<array{prioritaet: string, titel: string, zeilen: list<array<string, mixed>>}>,
     *     offen: list<array{titel: string, zeilen: list<array<string, mixed>>}>,
     *     abgeschlossen: list<array<string, mixed>>,
     *     leer: bool
     * }
     */
    public static function baue(
        array $offene,
        array $abgeschlossen,
        int $stichtag,
        bool $gruppieren = true,
        bool $marken = true,
    ): array {
        // Tagesende: die Uhrzeit eines Beitrags soll keine Rolle spielen.
        $grenze = (int) strtotime('tomorrow -1 second', $stichtag);

        $ueberfaellig = [];
        $offen = [];

        foreach ($offene as $aufgabe) {
            $zeile = self::zeile($aufgabe, $grenze, $marken);

            if ($zeile['ueberfaellig']) {
                $ueberfaellig[] = $zeile;
            } else {
                $offen[] = $zeile;
            }
        }

        return [
            'ueberfaellig' => self::nachPrioritaet($ueberfaellig),
            'offen' => self::nachBereich($offen, $gruppieren),
            'abgeschlossen' => array_map(
                static fn (array $a) => self::zeile($a, $grenze, $marken),
                $abgeschlossen,
            ),
            'leer' => [] === $ueberfaellig && [] === $offen && [] === $abgeschlossen,
        ];
    }

    /**
     * @param array<string, mixed> $aufgabe
     *
     * @return array<string, mixed>
     */
    private static function zeile(array $aufgabe, int $grenze, bool $marken): array
    {
        $erfasst = null !== $aufgabe['erfasst_am'] ? (int) $aufgabe['erfasst_am'] : null;
        $frist = null !== $aufgabe['frist'] ? (int) $aufgabe['frist'] : null;
        $erledigt = null !== $aufgabe['erledigt_am'] ? (int) $aufgabe['erledigt_am'] : null;

        $ueberfaellig = null !== $frist && $frist <= $grenze;

        return [
            'id' => (int) $aufgabe['id'],
            'titel' => (string) $aufgabe['titel'],
            'kommentar' => (string) $aufgabe['kommentar'],
            'bereich' => (string) $aufgabe['bereich'],
            'prioritaet' => (string) $aufgabe['prioritaet'],
            'status' => (string) $aufgabe['status'],
            'warten_grund' => (string) $aufgabe['warten_grund'],
            'ueberfaellig' => $ueberfaellig,
            'frist' => $frist,
            'frist_tage' => $ueberfaellig ? self::tage($grenze, $frist) : null,
            'erfasst_am' => $erfasst,
            'liegt_tage' => $marken && null !== $erfasst ? self::tage($grenze, $erfasst) : null,
            'erledigt_am' => $erledigt,
            'marken' => $marken,
        ];
    }

    /** Angefangene Tage zählen nicht: die Grenze ist das Tagesende. */
    private static function tage(int $grenze, int $zeit): int
    {
        return (int) floor(($grenze - $zeit) / self::TAG);
    }

    /**
     * Überschrift je Priorität, darin die längste Überschreitung zuerst. Der
     * Bereich steht als Marke an der Zeile statt als dritte Ebene – dieselbe
     * Information, eine Ebene flacher und damit im Beitrag noch lesbar.
     *
     * @param list<array<string, mixed>> $zeilen
     *
     * @return list<array{prioritaet: string, titel: string, zeilen: list<array<string, mixed>>}>
     */
    private static function nachPrioritaet(array $zeilen): array
    {
        $namen = ['H' => 'Priorität hoch', 'M' => 'Priorität mittel', 'N' => 'Priorität niedrig'];
        $gruppen = [];

        foreach (['H', 'M', 'N'] as $prio) {
            $treffer = array_values(array_filter($zeilen, static fn (array $z) => $prio === $z['prioritaet']));

            if ([] === $treffer) {
                continue;
            }

            usort($treffer, static fn (array $a, array $b) => ($a['frist'] ?? 0) <=> ($b['frist'] ?? 0));

            $gruppen[] = ['prioritaet' => $prio, 'titel' => $namen[$prio], 'zeilen' => $treffer];
        }

        return $gruppen;
    }

    /**
     * @param list<array<string, mixed>> $zeilen
     *
     * @return list<array{titel: string, zeilen: list<array<string, mixed>>}>
     */
    private static function nachBereich(array $zeilen, bool $gruppieren): array
    {
        if (!$gruppieren) {
            return [] === $zeilen ? [] : [['titel' => '', 'zeilen' => $zeilen]];
        }

        $gruppen = [];

        foreach ($zeilen as $zeile) {
            $gruppen[$zeile['bereich']][] = $zeile;
        }

        ksort($gruppen);

        // Der leere Bereich sortiert sich sonst vor alle anderen.
        if (\array_key_exists('', $gruppen)) {
            $ohne = $gruppen[''];
            unset($gruppen['']);
            $gruppen['__ohne__'] = $ohne;
        }

        $aus = [];

        foreach ($gruppen as $bereich => $liste) {
            $aus[] = [
                'titel' => '__ohne__' === $bereich ? 'Ohne Bereich' : (string) $bereich,
                'zeilen' => $liste,
            ];
        }

        return $aus;
    }
}
