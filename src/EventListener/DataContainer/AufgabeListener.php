<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;

/**
 * Trägt Erfassungs- und Abschlussdatum selbst nach (rg-40), damit Abhaken ein
 * Klick bleibt und kein eigener Knopf nötig ist.
 */
class AufgabeListener
{
    public function __construct(private readonly AufgabenRepository $repository)
    {
    }

    #[AsCallback(table: 'tl_retro_aufgabe', target: 'config.onsubmit')]
    public function datenNachtragen(DataContainer $dc): void
    {
        if ($dc->id) {
            $this->repository->datenNachtragen((int) $dc->id);
        }
    }
}
