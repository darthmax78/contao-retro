<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;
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
        $this->ausschliessen($dca, AufgabenRepository::ABGESCHLOSSEN);
    }

    /**
     * Archiv: nach Abschlussmonat gruppiert, das Jüngste zuerst. Neu anlegen
     * und importieren gehört in die laufende Liste, nicht hierher.
     *
     * @param array<string, mixed> $dca
     */
    private function archiv(array &$dca): void
    {
        $this->ausschliessen($dca, AufgabenRepository::OFFEN);
        $dca['list']['sorting']['fields'] = ['erledigt_am DESC', 'titel'];
        $dca['list']['sorting']['flag'] = DataContainer::SORT_MONTH_DESC;
        $dca['list']['sorting']['panelLayout'] = 'filter;search,limit';
        $dca['list']['label']['fields'] = ['titel', 'erledigt_am', 'status', 'bereich'];

        // Kein „Neue Aufgabe“ und kein Import im Archiv.
        $dca['config']['closed'] = true;
        $dca['config']['notCreatable'] = true;
        $dca['list']['global_operations'] = [];
    }

    /**
     * Ein Filtereintrag je Status, und jeder mit genau einem Platzhalter.
     *
     * Contao bindet pro Eintrag nur einen Wert (`[['status=?', 'active']]`);
     * ein `status NOT IN (?, ?)` hätte zwei Token und einen Wert und bricht mit
     * „number of bound variables does not match number of tokens“ ab. Mehrere
     * Einträge werden mit UND verknüpft – der Ausschluss der jeweils anderen
     * Statuswerte ergibt deshalb genau die gewünschte Menge.
     *
     * @param array<string, mixed> $dca
     * @param list<string>         $status
     */
    private function ausschliessen(array &$dca, array $status): void
    {
        foreach ($status as $wert) {
            $dca['list']['sorting']['filter'][] = ['status!=?', $wert];
        }
    }
}
