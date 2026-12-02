<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;

/**
 * Bereichsauswahl im Aufgabenblock (rg-41).
 *
 * Die Optionen entstehen aus den bereits vergebenen Bereichen. Eine
 * Nachschlagetabelle wäre hier nur Verwaltungsaufwand: Ein Bereich entsteht,
 * indem man ihn an einer Aufgabe hinschreibt.
 */
class AufgabenElementListener
{
    public function __construct(private readonly AufgabenRepository $repository)
    {
    }

    /** @return list<string> */
    #[AsCallback(table: 'tl_content', target: 'fields.aufgaben_bereiche.options')]
    public function bereiche(): array
    {
        return $this->repository->bereiche();
    }
}
