<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Controller;

use Contao\ContentModel;
use Contao\CoreBundle\Controller\ContentElement\AbstractContentElementController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsContentElement;
use Contao\CoreBundle\Image\Studio\Studio;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\PageModel;
use Contao\StringUtil;
use Darthmax\RetroBundle\Personen\Lebensdaten;
use Darthmax\RetroBundle\Personen\Laender;
use Darthmax\RetroBundle\Personen\PersonenLader;
use Darthmax\RetroBundle\Personen\Rollen;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Persönlichkeiten (rg-46): Übersicht über die Menschen hinter den Geräten und Spielen,
 * als Kachelraster aus tl_retro_person.
 *
 * Je Kachel: Porträt (oder Silhouette der Rolle), Name, Lebensdaten mit Alter, die Zeile
 * „bekannt für“, eine Statusmarke und in der Ecke die Flagge des Geburtslands. Der Status
 * steht in keiner Spalte, sondern folgt aus dem Sterbejahr (Lebensdaten::status()).
 *
 * Alter: bei Lebenden das heutige, bei Verstorbenen das Sterbealter. Weil das Alter der
 * Lebenden mit der Zeit wächst, ist es nur so frisch wie der Seiten-Cache – nach einem
 * Geburtstag steht die alte Zahl dort, bis die Seite neu erzeugt wird.
 *
 * Die Filterleiste im Frontend ist reine Zugabe (public/js/personen.js): ohne Skript
 * bleiben alle Kacheln sichtbar, die der Redakteur im Element ausgewählt hat.
 */
#[AsContentElement('retro_personen', category: 'links')]
class PersonenController extends AbstractContentElementController
{
    /** Porträt: quadratisch zugeschnitten, doppelte Anzeigegröße für scharfe Bildschirme */
    private const PORTRAET_GROESSE = [320, 320, 'crop'];

    public function __construct(
        private readonly PersonenLader $lader,
        private readonly Studio $studio,
        private readonly ContentUrlGenerator $urlGenerator,
        private readonly TokenChecker $tokenChecker,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ContentModel $model, Request $request): Response
    {
        $backend = $this->isBackendScope($request);
        $entwurf = $backend || $this->tokenChecker->isPreviewMode();

        $rollen = Rollen::sauber(StringUtil::deserialize($model->personen_rollen, true));
        $status = array_values(array_intersect(
            array_keys(Lebensdaten::STATUS),
            StringUtil::deserialize($model->personen_status, true),
        ));

        $this->tagResponse(['contao.db.tl_retro_person']);

        $personen = $this->lader->liste(
            $rollen,
            $status,
            (string) ($model->personen_sortierung ?: 'name'),
            (int) $model->personen_max,
            $entwurf,
        );

        if (!$personen && !$backend) {
            return new Response();
        }

        $kacheln = array_map(fn (array $p): array => $this->kachel($p), $personen);

        $template->set('rp_kacheln', $kacheln);
        $template->set('rp_filter', (bool) $model->personen_filter && \count($kacheln) > 3);
        $template->set('rp_rollen', $this->vorhandeneRollen($kacheln));
        $template->set('rp_status', $this->vorhandeneStatus($kacheln));
        $template->set('rp_anzahl', \count($kacheln));
        $template->set('rp_hinweis', $kacheln ? '' : 'Zu dieser Auswahl gibt es noch keine veröffentlichten Personen.');
        $template->set('rp_skript', $this->skript());

        return $template->getResponse();
    }

    /**
     * @param array<string, mixed> $person
     *
     * @return array<string, mixed>
     */
    private function kachel(array $person): array
    {
        $rollen = Rollen::sauber(StringUtil::deserialize($person['rollen'], true));
        $name = self::text($person['name']);

        return [
            'name' => $name,
            'spitzname' => self::text($person['spitzname'] ?? ''),
            'lebensdaten' => Lebensdaten::zeile($person),
            'alter' => Lebensdaten::alter($person),
            'status' => Lebensdaten::status($person),
            'status_text' => Lebensdaten::STATUS[Lebensdaten::status($person)],
            'bekannt_fuer' => self::text($person['bekannt_fuer'] ?? ''),
            'rollen' => $rollen,
            'rollen_namen' => Rollen::namen($rollen),
            'portraet' => $this->portraet($person),
            'silhouette' => sprintf('/bundles/darthmaxretro/icons/%s.svg', Rollen::silhouette($rollen)),
            'land' => Laender::name((string) ($person['land'] ?? '')),
            'flagge' => Laender::flagge((string) ($person['land'] ?? '')),
            'land_kuerzel' => Laender::kuerzel((string) ($person['land'] ?? '')),
            'href' => $this->ziel($person),
            'entwurf' => !$person['published'],
            // Suchtext der Filterleiste: Name, Spitzname, „bekannt für“ und die Rollen
            'suche' => mb_strtolower(implode(' ', array_filter([
                $name,
                self::text($person['spitzname'] ?? ''),
                self::text($person['bekannt_fuer'] ?? ''),
                implode(' ', Rollen::namen($rollen)),
            ]))),
        ];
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

    /** Seite aus dem Seitenbaum, sonst die Adresse, sonst keine Verlinkung. */
    private function ziel(array $person): string
    {
        $seite = (int) ($person['artikel'] ?? 0);

        if ($seite > 0) {
            try {
                $modell = PageModel::findByPk($seite);

                if (null !== $modell) {
                    return $this->urlGenerator->generate($modell);
                }
            } catch (\Throwable) {
                // Seite gelöscht oder ohne Route: Kachel bleibt ohne Link
            }
        }

        $url = self::text($person['artikel_url'] ?? '');

        return preg_match('~^(https?://|/|\{\{)~i', $url) ? $url : '';
    }

    /**
     * Nur die Rollen, die in den gezeigten Kacheln wirklich vorkommen.
     *
     * @param list<array<string, mixed>> $kacheln
     *
     * @return array<string, string>
     */
    private function vorhandeneRollen(array $kacheln): array
    {
        $vorhanden = [];

        foreach ($kacheln as $kachel) {
            foreach ($kachel['rollen'] as $rolle) {
                $vorhanden[$rolle] = Rollen::LISTE[$rolle];
            }
        }

        return array_intersect_key(Rollen::LISTE, $vorhanden);
    }

    /**
     * @param list<array<string, mixed>> $kacheln
     *
     * @return array<string, string>
     */
    private function vorhandeneStatus(array $kacheln): array
    {
        $vorhanden = array_column($kacheln, 'status');

        return array_intersect_key(Lebensdaten::STATUS, array_flip($vorhanden));
    }

    private function skript(): string
    {
        $datei = \dirname(__DIR__, 2).'/public/js/personen.js';

        return sprintf('/bundles/darthmaxretro/js/personen.js?v=%d', is_file($datei) ? filemtime($datei) : 0);
    }

    private static function text(mixed $wert): string
    {
        return trim(StringUtil::decodeEntities((string) $wert));
    }
}
