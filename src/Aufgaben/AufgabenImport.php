<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

use Doctrine\DBAL\Connection;

/**
 * Schreibt gelesene CSV-Zeilen in tl_retro_aufgabe (rg-40).
 *
 * Drei Dinge macht der Import bewusst nicht:
 *   - Zeilen, die in der Datei fehlen, werden nicht gelöscht. Eine gelöschte
 *     Aufgabe verschwände sonst auch aus allen alten Beiträgen.
 *   - Ein früheres „Erfasst am“ wird nicht übernommen, sondern abgewiesen:
 *     Rückdatieren schreibt vergangene Beiträge um.
 *   - IDs werden nie neu vergeben. Eine unbekannte ID ist ein Fehler, keine
 *     neue Aufgabe – sonst zeigt die Zuordnung einer späteren Ausbaustufe ins Leere.
 */
class AufgabenImport
{
    public function __construct(
        private readonly Connection $connection,
        private readonly AufgabenRepository $repository,
    ) {
    }

    /**
     * @param list<array{zeile: int, werte: array<string, string>}> $zeilen
     *
     * @return array{neu: int, aktualisiert: int, unveraendert: int, fehler: int, zeilen: list<array{zeile: int, titel: string, aktion: string, hinweise: list<string>}>}
     */
    public function ausfuehren(array $zeilen, bool $probelauf = true): array
    {
        $bericht = ['neu' => 0, 'aktualisiert' => 0, 'unveraendert' => 0, 'fehler' => 0, 'zeilen' => []];

        foreach ($zeilen as $eintrag) {
            $ergebnis = $this->zeile($eintrag['werte'], $probelauf);

            ++$bericht[$ergebnis['aktion']];
            $bericht['zeilen'][] = [
                'zeile' => $eintrag['zeile'],
                'titel' => $eintrag['werte']['titel'] ?? '',
                'aktion' => $ergebnis['aktion'],
                'hinweise' => $ergebnis['hinweise'],
            ];
        }

        return $bericht;
    }

    /**
     * @param array<string, string> $werte
     *
     * @return array{aktion: string, hinweise: list<string>}
     */
    private function zeile(array $werte, bool $probelauf): array
    {
        $hinweise = [];

        $status = AufgabenCsv::statusNach($werte['status'] ?? '');

        if (null === $status) {
            return ['aktion' => 'fehler', 'hinweise' => [\sprintf('unbekannter Status „%s“', $werte['status'])]];
        }

        $prioritaet = AufgabenCsv::prioritaetNach($werte['prioritaet'] ?? '');

        if (null === $prioritaet) {
            return ['aktion' => 'fehler', 'hinweise' => [\sprintf('unbekannte Priorität „%s“', $werte['prioritaet'])]];
        }

        $datum = [];

        foreach (['erfasst_am', 'erledigt_am', 'frist'] as $feld) {
            $zeit = AufgabenCsv::datumNach($werte[$feld] ?? '');

            if (false === $zeit) {
                return ['aktion' => 'fehler', 'hinweise' => [\sprintf('%s: „%s“ ist kein Datum', $feld, $werte[$feld])]];
            }

            $datum[$feld] = $zeit;
        }

        if ('wartet' === $status && '' === ($werte['warten_grund'] ?? '')) {
            $hinweise[] = 'wartet ohne Grund';
        }

        $neu = [
            'titel' => mb_substr($werte['titel'], 0, 255),
            'kommentar' => mb_substr($werte['kommentar'] ?? '', 0, 255),
            'bereich' => mb_substr($werte['bereich'] ?? '', 0, 64),
            'prioritaet' => $prioritaet,
            'status' => $status,
            'warten_grund' => mb_substr($werte['warten_grund'] ?? '', 0, 255),
            'erfasst_am' => $datum['erfasst_am'],
            'erledigt_am' => $datum['erledigt_am'],
            'frist' => $datum['frist'],
        ];

        $id = (int) ($werte['id'] ?? 0);
        $alt = $id > 0 ? $this->repository->einzeln($id) : false;

        if ($id > 0 && false === $alt) {
            return ['aktion' => 'fehler', 'hinweise' => [\sprintf('ID %d gibt es nicht – IDs werden nicht neu vergeben', $id)]];
        }

        if (false === $alt) {
            if (null === $neu['erfasst_am']) {
                $neu['erfasst_am'] = $this->repository->heute();
                $hinweise[] = 'erfasst am heute';
            }

            if (\in_array($status, AufgabenRepository::ABGESCHLOSSEN, true) && null === $neu['erledigt_am']) {
                $neu['erledigt_am'] = $this->repository->heute();
                $hinweise[] = 'abgeschlossen am heute';
            }

            if (!$probelauf) {
                $this->connection->insert('tl_retro_aufgabe', [...$neu, 'tstamp' => time()]);
            }

            return ['aktion' => 'neu', 'hinweise' => $hinweise];
        }

        if (null !== $neu['erfasst_am'] && null !== $alt['erfasst_am']
            && $neu['erfasst_am'] < (int) $alt['erfasst_am']
        ) {
            return ['aktion' => 'fehler', 'hinweise' => [\sprintf(
                'ID %d soll von %s auf %s zurückdatiert werden',
                $id,
                AufgabenCsv::datumAus($alt['erfasst_am']),
                AufgabenCsv::datumAus($neu['erfasst_am']),
            )]];
        }

        if (null === $neu['erfasst_am']) {
            $neu['erfasst_am'] = null === $alt['erfasst_am'] ? null : (int) $alt['erfasst_am'];
        }

        $geaendert = [];

        foreach ($neu as $feld => $wert) {
            $vorher = $alt[$feld];
            $gleich = null === $wert || null === $vorher
                ? $this->leergleich($wert, $vorher)
                : (string) $wert === (string) $vorher;

            if (!$gleich) {
                $geaendert[] = $feld;
            }
        }

        if ([] === $geaendert) {
            return ['aktion' => 'unveraendert', 'hinweise' => $hinweise];
        }

        if (!$probelauf) {
            $this->connection->update('tl_retro_aufgabe', [...$neu, 'tstamp' => time()], ['id' => $id]);
        }

        return ['aktion' => 'aktualisiert', 'hinweise' => [...$hinweise, 'ändert: '.implode(', ', $geaendert)]];
    }

    private function leergleich(mixed $neu, mixed $alt): bool
    {
        return (null === $neu ? '' : (string) $neu) === (null === $alt ? '' : (string) $alt);
    }
}
