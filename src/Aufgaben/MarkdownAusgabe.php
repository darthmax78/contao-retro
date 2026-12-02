<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben;

/**
 * Aufgabenstand als Markdown (rg-40) – nur Export.
 *
 * Zeilenformat wie die frühere Projektliste, damit der Stand ohne Nacharbeit
 * dorthin kopiert werden kann. Die ID steht als Kommentar am Zeilenende, damit
 * eine zurückgeschriebene CSV sie wiederfindet.
 */
class MarkdownAusgabe
{
    private const ZEICHEN = [
        'offen' => '⬜',
        'in_arbeit' => '🔄',
        'wartet' => '⏸️',
        'erledigt' => '✅',
        'verworfen' => '❌',
    ];

    public function __construct(private readonly AufgabenRepository $repository)
    {
    }

    public function export(): string
    {
        $offen = [];
        $fertig = [];

        foreach ($this->repository->alle() as $aufgabe) {
            if (\in_array($aufgabe['status'], AufgabenRepository::ABGESCHLOSSEN, true)) {
                $fertig[] = $aufgabe;
            } else {
                $offen[(string) $aufgabe['bereich']][] = $aufgabe;
            }
        }

        ksort($offen);

        $zeilen = [
            '# Aufgaben retro-gaming.at',
            '',
            \sprintf('Stand: %s – Export aus dem Backend (Chronik › Aufgaben).', date('d.m.Y')),
            'Maßgeblich ist das Backend. Änderungen dort oder über den CSV-Import.',
            '',
        ];

        foreach ($offen as $bereich => $liste) {
            $zeilen[] = '## '.('' !== $bereich ? $bereich : 'Ohne Bereich');
            $zeilen[] = '';

            foreach ($liste as $aufgabe) {
                $zeilen[] = $this->zeile($aufgabe);
            }

            $zeilen[] = '';
        }

        if ([] !== $fertig) {
            usort($fertig, static fn (array $a, array $b) => (int) $b['erledigt_am'] <=> (int) $a['erledigt_am']);

            $zeilen[] = '## Abgeschlossen';
            $zeilen[] = '';

            foreach ($fertig as $aufgabe) {
                $zeilen[] = $this->zeile($aufgabe);
            }

            $zeilen[] = '';
        }

        return implode("\n", $zeilen);
    }

    /** @param array<string, mixed> $aufgabe */
    private function zeile(array $aufgabe): string
    {
        $satz = \sprintf(
            '- %s [%s] (%s) %s',
            self::ZEICHEN[$aufgabe['status']] ?? '⬜',
            $aufgabe['prioritaet'],
            $this->datum($aufgabe['erfasst_am']),
            $aufgabe['titel'],
        );

        $zusatz = [];

        if ('' !== (string) $aufgabe['kommentar']) {
            $zusatz[] = (string) $aufgabe['kommentar'];
        }

        if ('wartet' === $aufgabe['status'] && '' !== (string) $aufgabe['warten_grund']) {
            $zusatz[] = 'wartet: '.$aufgabe['warten_grund'];
        }

        if (null !== $aufgabe['frist']) {
            $zusatz[] = 'Frist '.$this->datum($aufgabe['frist']);
        }

        if (null !== $aufgabe['erledigt_am']) {
            $zusatz[] = 'abgeschlossen '.$this->datum($aufgabe['erledigt_am']);

            if ('' !== (string) $aufgabe['bereich']) {
                $zusatz[] = (string) $aufgabe['bereich'];
            }
        }

        if ([] !== $zusatz) {
            $satz .= ' – '.implode(' · ', $zusatz);
        }

        return $satz.' <!-- #'.$aufgabe['id'].' -->';
    }

    private function datum(mixed $zeit): string
    {
        return null === $zeit || '' === (string) $zeit ? '—' : date('d.m.Y', (int) $zeit);
    }
}
