<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Controller;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Darthmax\RetroBundle\Personen\Laender;
use Darthmax\RetroBundle\Personen\Lebensdaten;
use Darthmax\RetroBundle\Personen\PersonenLader;
use Darthmax\RetroBundle\Personen\PersonSteckbriefBauer;
use Darthmax\RetroBundle\Personen\Rollen;
use Darthmax\RetroBundle\Steckbrief\SteckbriefBauer;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Steckbrief einer Person aus der Personen-Datenbank (rg-47), im Look von
 * „retro-table steckbrief“ – dieselbe Optik wie der Geräte-Steckbrief.
 *
 * Für die Spaltenaufteilung wird SteckbriefBauer::spalten() mitbenutzt; die Logik ist
 * dieselbe und soll nicht zweimal existieren.
 *
 * Unveröffentlichte Personen erscheinen nur im Backend und in der Vorschau.
 */
#[AsContentElement('retro_person', category: 'texts')]
class PersonSteckbriefController extends AbstractContentElementController
{
    private const PORTRAET_GROESSE = [360, 360, 'crop'];

    public function __construct(
        private readonly PersonenLader $lader,
        private readonly PersonSteckbriefBauer $bauer,
        private readonly SteckbriefBauer $spaltenBauer,
        private readonly Studio $studio,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $person = $this->lader->eine((int) $model->retro_person);

        if (null === $person) {
            return new Response();
        }

        $sichtbar = (bool) $person['published'];

        if (!$sichtbar && !$this->isBackendScope($request) && !$this->tokenChecker->isPreviewMode()) {
            return new Response();
        }

        $tags = ['contao.db.tl_retro_person.'.$person['id']];

        foreach (StringUtil::deserialize($person['firmen'], true) as $firma) {
            $tags[] = 'contao.db.tl_retro_firma.'.(int) $firma;
        }

        $this->tagResponse($tags);

        // Eine im Element eingetragene Überschrift ersetzt den automatischen Titel.
        $headline = StringUtil::deserialize($model->headline, true);
        $eigenerTitel = trim((string) ($headline['value'] ?? ''));
        $tag = (string) ($headline['unit'] ?? '');
        $kopf = $this->bauer->kopf($person);

        $gruppen = $this->bauer->baue($person, (bool) $model->person_quellen);

        $template->set('person_kicker', $kopf['kicker']);
        $template->set('person_titel', '' !== $eigenerTitel ? $eigenerTitel : $kopf['titel']);
        $template->set('person_tag', \in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6'], true) ? $tag : 'h3');
        $template->set('person_nummern', $kopf['nummern']);
        $template->set('person_spalten', $this->spaltenBauer->spalten($gruppen));
        $template->set('person_status', Lebensdaten::status($person));
        $template->set('person_status_text', Lebensdaten::STATUS[Lebensdaten::status($person)]);
        $template->set('person_land', Laender::name((string) ($person['land'] ?? '')));
        $template->set('person_flagge', Laender::flagge((string) ($person['land'] ?? '')));
        $template->set('person_land_kuerzel', Laender::kuerzel((string) ($person['land'] ?? '')));
        $template->set('person_entwurf', !$sichtbar);

        if ($model->person_portraet) {
            $template->set('person_bild', $this->portraet($person));
            $template->set('person_silhouette', sprintf(
                '/bundles/darthmaxretro/icons/%s.svg',
                Rollen::silhouette(StringUtil::deserialize($person['rollen'], true)),
            ));
            $template->set('person_lizenz', trim((string) ($person['portraet_lizenz'] ?? '')));
        } else {
            $template->set('person_bild', null);
            $template->set('person_silhouette', '');
            $template->set('person_lizenz', '');
        }

        return $template->getResponse();
    }

    private function portraet(array $person): mixed
    {
        if (empty($person['portraet'])) {
            return null;
        }

        return $this->studio
            ->createFigureBuilder()
            ->fromUuid(StringUtil::binToUuid($person['portraet']))
            ->setSize(self::PORTRAET_GROESSE)
            ->buildIfResourceExists()
        ;
    }
}
