<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Controller;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Darthmax\RetroBundle\Personen\PersonenLader;
use Darthmax\RetroBundle\Personen\WerkeLader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Werke einer Person (rg-47): Geräte und Spiele aus der Datenbank, an denen sie
 * mitgewirkt hat – je eine Tabelle im „retro-table“-Look.
 *
 * Die Spiele kommen aus zwei Quellen (siehe WerkeLader): der Auswahl im Datensatz der
 * Person und den Freitextfeldern der Spiele. Steht der Name dort, trägt die Zeile die
 * Mitwirkung („Programmierung“, „Grafik“, „Musik“).
 */
#[AsContentElement('retro_person_werke', category: 'texts')]
class PersonWerkeController extends AbstractContentElementController
{
    /**
     * Beschriftung der Gerätetypen. Bewusst hier und nicht über
     * $GLOBALS['TL_LANG']['tl_retro_geraet']['typ_opt']: Die DCA-Sprachdatei ist im
     * Frontend nicht zwingend geladen, und eine leere Zelle wäre schlechter als die
     * kleine Dopplung.
     *
     * @var array<string, string>
     */
    private const TYP = [
        'konsole' => 'Konsole',
        'handheld' => 'Handheld',
        'homecomputer' => 'Homecomputer',
        'pda' => 'PDA',
    ];

    public function __construct(
        private readonly PersonenLader $lader,
        private readonly WerkeLader $werke,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $backend = $this->isBackendScope($request);
        $person = $this->lader->eine((int) $model->retro_person);

        if (null === $person) {
            return new Response();
        }

        $sichtbar = (bool) $person['published'];
        $entwurf = $backend || $this->tokenChecker->isPreviewMode();

        if (!$sichtbar && !$entwurf) {
            return new Response();
        }

        $arten = StringUtil::deserialize($model->person_werke_arten, true);
        $arten = $arten ?: ['geraete', 'spiele'];
        $max = (int) $model->person_werke_max;

        $geraete = \in_array('geraete', $arten, true) ? $this->werke->geraete($person, $entwurf) : [];
        $spiele = \in_array('spiele', $arten, true) ? $this->werke->spiele($person, $entwurf) : [];

        if ($max > 0) {
            $geraete = \array_slice($geraete, 0, $max);
            $spiele = \array_slice($spiele, 0, $max);
        }

        foreach ($geraete as &$geraet) {
            $geraet['typ_text'] = self::TYP[$geraet['typ']] ?? '';
        }

        unset($geraet);

        $this->tagResponse([
            'contao.db.tl_retro_person.'.$person['id'],
            'contao.db.tl_retro_geraet',
            'contao.db.tl_retro_spiel',
        ]);

        if (!$geraete && !$spiele && !$backend) {
            return new Response();
        }

        $template->set('werke_person', trim((string) $person['name']));
        $template->set('werke_geraete', $geraete);
        $template->set('werke_spiele', $spiele);
        $template->set('werke_hinweis', $geraete || $spiele ? '' : 'Für diese Person sind noch keine Geräte oder Spiele verknüpft.');

        return $template->getResponse();
    }
}
