<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Teilt die Aufgabenliste im Backend in zwei Bereiche (rg-44).
 *
 * Chronik › Aufgaben zeigt nur, was noch läuft; Chronik › Aufgaben-Archiv zeigt
 * das Abgeschlossene. Beide arbeiten auf derselben Tabelle – es wird nichts
 * verschoben und nichts kopiert, nur gefiltert. Eine zweite Tabelle wäre genau
 * die doppelte Datenhaltung, vor der das Konzept warnt, und der Aufgabenblock
 * im Beitrag muss weiterhin beides sehen: was damals offen war und was seither
 * abgeschlossen wurde.
 *
 * Aus demselben Grund ändert sich am Frontend nichts: Der Filter hängt am
 * Backend-Modul, nicht an den Daten.
 */
class AufgabenArchivListener
{
    public const MODUL = 'retro_aufgaben';
    public const MODUL_ARCHIV = 'retro_aufgaben_archiv';

    private const ABGESCHLOSSEN = ['erledigt', 'verworfen'];

    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    #[AsCallback(table: 'tl_retro_aufgabe', target: 'config.onload')]
    public function listeTeilen(DataContainer|null $dc = null): void
    {
        $dca = &$GLOBALS['TL_DCA']['tl_retro_aufgabe'];
        $request = $this->requestStack->getCurrentRequest();
        $modul = (string) ($request?->query->get('do') ?? '');

        if (self::MODUL_ARCHIV === $modul) {
            $this->archiv($dca);

            return;
        }

        if (self::MODUL === $modul) {
            $this->laufend($dca);
        }
    }

    /**
     * Laufende Liste: alles außer erledigt und verworfen.
     *
     * @param array<string, mixed> $dca
     */
    private function laufend(array &$dca): void
    {
        $dca['list']['sorting']['filter'][] = ['status NOT IN (?, ?)', ...self::ABGESCHLOSSEN];
    }

    /**
     * Archiv: nach Abschlussmonat gruppiert, das Jüngste zuerst. Neu anlegen
     * und importieren gehört in die laufende Liste, nicht hierher.
     *
     * @param array<string, mixed> $dca
     */
    private function archiv(array &$dca): void
    {
        $dca['list']['sorting']['filter'][] = ['status IN (?, ?)', ...self::ABGESCHLOSSEN];
        $dca['list']['sorting']['fields'] = ['erledigt_am DESC', 'titel'];
        $dca['list']['sorting']['flag'] = DataContainer::SORT_MONTH_DESC;
        $dca['list']['sorting']['panelLayout'] = 'filter;search,limit';
        $dca['list']['label']['fields'] = ['titel', 'erledigt_am', 'status', 'bereich'];

        // Kein „Neue Aufgabe“ und kein Import im Archiv.
        $dca['config']['closed'] = true;
        $dca['config']['notCreatable'] = true;
        $dca['list']['global_operations'] = [];
    }
}
