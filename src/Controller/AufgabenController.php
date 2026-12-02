<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Controller;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\StringUtil;
use Darthmax\RetroBundle\Aufgaben\AufgabenBlock;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;
use Darthmax\RetroBundle\Aufgaben\StichtagLader;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aufgabenblock (rg-41): was offen ist und was seit dem letzten Bericht
 * abgeschlossen wurde – aus Chronik › Aufgaben.
 *
 * Im Modus „auto“ genügt es, das Element in den Beitrag zu stellen: Stichtag ist
 * das Datum des Beitrags, voriger Stichtag der letzte Beitrag desselben Archivs
 * mit Aufgabenblock. Außerhalb eines Beitrags verhält sich das Element wie
 * „laufend“ (aktueller Stand, für eine eigene Seite „Was ist offen“).
 *
 * Ob eine Liste leer ist, entscheidet der Controller und gibt es als eigene
 * Variable mit: {% set %} in einer Twig-Schleife wirkt nicht darüber hinaus.
 */
#[AsContentElement('retro_aufgaben', category: 'texts')]
class AufgabenController extends AbstractContentElementController
{
    public function __construct(
        private readonly AufgabenRepository $repository,
        private readonly StichtagLader $stichtagLader,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $backend = $this->isBackendScope($request);
        $vorschau = $backend || $this->tokenChecker->isPreviewMode();

        $bloecke = StringUtil::deserialize($model->aufgaben_bloecke, true);
        $bloecke = [] !== $bloecke ? array_map('strval', $bloecke) : ['offen', 'erledigt'];
        $bereiche = array_values(array_filter(array_map(
            'strval',
            StringUtil::deserialize($model->aufgaben_bereiche, true),
        )));

        $this->tagResponse(['contao.db.tl_retro_aufgabe', 'contao.db.tl_news']);

        [$stichtag, $voriger, $modus] = $this->stichtage($model, $vorschau);

        $offene = \in_array('offen', $bloecke, true)
            ? $this->repository->offeneAmStichtag($stichtag, $bereiche)
            : [];

        $abgeschlossen = [];

        foreach (['erledigt', 'verworfen'] as $status) {
            if (\in_array($status, $bloecke, true)) {
                $abgeschlossen = [
                    ...$abgeschlossen,
                    ...$this->repository->abgeschlossenImFenster($voriger, $stichtag, $status, $bereiche),
                ];
            }
        }

        usort(
            $abgeschlossen,
            static fn (array $a, array $b) => (int) $a['erledigt_am'] <=> (int) $b['erledigt_am'],
        );

        $daten = AufgabenBlock::baue(
            $offene,
            $abgeschlossen,
            $stichtag,
            (bool) $model->aufgaben_gruppieren,
            (bool) $model->aufgaben_marken,
        );

        // Ein leerer Block gehört nicht in den Beitrag; im Backend bleibt er
        // sichtbar, sonst wäre das Element dort nicht zu finden.
        if ($daten['leer'] && !$backend) {
            return new Response();
        }

        $template->set('aufgaben_ueberfaellig', $daten['ueberfaellig']);
        $template->set('aufgaben_offen', $daten['offen']);
        $template->set('aufgaben_abgeschlossen', $daten['abgeschlossen']);
        $template->set('aufgaben_hat_ueberfaellig', [] !== $daten['ueberfaellig']);
        $template->set('aufgaben_hat_offen', [] !== $daten['offen']);
        $template->set('aufgaben_hat_abgeschlossen', [] !== $daten['abgeschlossen']);
        $template->set('aufgaben_leer', $daten['leer']);
        $template->set('aufgaben_modus', $modus);
        $template->set('aufgaben_stichtag', $stichtag);
        $template->set('aufgaben_voriger_stichtag', $voriger);
        $template->set('aufgaben_gruppiert', (bool) $model->aufgaben_gruppieren);

        return $template->getResponse();
    }

    /**
     * @return array{0: int, 1: int|null, 2: string}
     */
    private function stichtage(ContentModel $model, bool $vorschau): array
    {
        $modus = (string) ($model->aufgaben_zeitraum ?: 'auto');

        if ('stichtag' === $modus) {
            $stichtag = (int) $model->aufgaben_stichtag ?: $this->repository->heute();
            $seit = (int) $model->aufgaben_seit;

            return [$stichtag, $seit > 0 ? $seit : null, 'stichtag'];
        }

        if ('auto' === $modus) {
            $beitrag = $this->stichtagLader->beitragZuElement((int) $model->id);

            if (null !== $beitrag) {
                return [
                    $beitrag['date'],
                    $this->stichtagLader->vorigerStichtag(
                        $beitrag['pid'],
                        $beitrag['date'],
                        $beitrag['id'],
                        $vorschau,
                    ),
                    'auto',
                ];
            }
            // Außerhalb eines Beitrags wie „laufend“.
        }

        $tage = (int) $model->aufgaben_tage ?: 14;
        $heute = $this->repository->heute();

        return [$heute, (int) strtotime(\sprintf('-%d days', $tage), $heute), 'laufend'];
    }
}
