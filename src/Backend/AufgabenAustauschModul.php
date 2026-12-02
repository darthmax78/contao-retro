<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Backend;

use Contao\BackendUser;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\ResponseException;
use Contao\DataContainer;
use Contao\System;
use Darthmax\RetroBundle\Aufgaben\AufgabenCsv;
use Darthmax\RetroBundle\Aufgaben\AufgabenImport;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;
use Darthmax\RetroBundle\Aufgaben\MarkdownAusgabe;
use Psr\Container\ContainerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Response;

/**
 * Austausch der Aufgabenliste (rg-40), aufgerufen über die Schaltflächen in der
 * Liste (do=retro_aufgaben&key=csv_import / csv_export / md_export).
 *
 * Import wie beim Spiele-Import: Datei hochladen → Probelauf mit Bericht →
 * „Jetzt importieren“ schickt denselben Inhalt (Base64 im Formular) noch einmal
 * und schreibt. Nichts wird ohne Probelauf geschrieben.
 */
class AufgabenAustauschModul
{
    private const MAX_BYTES = 2 * 1024 * 1024;

    public function csvExport(): string
    {
        $this->zugriffPruefen();
        $container = System::getContainer();

        $inhalt = (new AufgabenCsv())->schreiben($this->repository($container)->alle());

        $this->ausliefern($inhalt, 'text/csv; charset=UTF-8', 'csv');
    }

    public function mdExport(): string
    {
        $this->zugriffPruefen();

        $this->ausliefern(
            (new MarkdownAusgabe($this->repository(System::getContainer())))->export(),
            'text/markdown; charset=UTF-8',
            'md',
        );
    }

    public function csvImport(DataContainer $dc): string
    {
        $this->zugriffPruefen();
        $container = System::getContainer();

        $request = $container->get('request_stack')->getCurrentRequest();
        $zurueck = preg_replace('/&(amp;)?key=csv_import/', '', (string) $request->getRequestUri());

        $daten = [
            'zurueck' => $zurueck,
            'request_token' => $container->get('contao.csrf.token_manager')->getDefaultTokenValue(),
            'fehler' => [],
            'hinweise' => [],
            'bericht' => null,
            'probelauf' => true,
            'inhalt' => '',
            'dateiname' => '',
        ];

        if ($request->isMethod('POST') && 'retro_aufgaben_import' === $request->request->get('FORM_SUBMIT')) {
            $probelauf = 'importieren' !== $request->request->get('schritt');
            $inhalt = null;
            $datei = $request->files->get('csv');

            if ($datei instanceof UploadedFile && $datei->isValid()) {
                if ($datei->getSize() > self::MAX_BYTES) {
                    $daten['fehler'][] = 'Die Datei ist größer als 2 MB.';
                } else {
                    $inhalt = (string) file_get_contents($datei->getPathname());
                    $daten['dateiname'] = $datei->getClientOriginalName();
                    $probelauf = true; // Neue Datei: immer zuerst Probelauf
                }
            } elseif ('' !== (string) $request->request->get('inhalt')) {
                $inhalt = base64_decode((string) $request->request->get('inhalt'), true);
                $daten['dateiname'] = (string) $request->request->get('dateiname');

                if (false === $inhalt) {
                    $inhalt = null;
                    $daten['fehler'][] = 'Der Inhalt aus dem Probelauf ist beschädigt. Bitte die Datei noch einmal hochladen.';
                }
            } else {
                $daten['fehler'][] = 'Bitte eine CSV-Datei auswählen.';
            }

            if (null !== $inhalt) {
                $gelesen = (new AufgabenCsv())->lesen($inhalt);
                $daten['fehler'] = [...$daten['fehler'], ...$gelesen['fehler']];
                $daten['hinweise'] = $gelesen['hinweise'];

                if (!$gelesen['fehler']) {
                    try {
                        $import = new AufgabenImport(
                            $container->get('database_connection'),
                            $this->repository($container),
                        );
                        $daten['bericht'] = $import->ausfuehren($gelesen['zeilen'], $probelauf);
                        $daten['probelauf'] = $probelauf;
                        $daten['inhalt'] = $probelauf ? base64_encode($inhalt) : '';
                    } catch (\Throwable $e) {
                        $daten['fehler'][] = 'Import abgebrochen, nichts gespeichert: '.$e->getMessage();
                    }
                }
            }
        }

        return $container->get('twig')->render('@Contao/backend/retro_aufgaben_import.html.twig', $daten);
    }

    private function repository(ContainerInterface $container): AufgabenRepository
    {
        return new AufgabenRepository($container->get('database_connection'));
    }

    private function zugriffPruefen(): void
    {
        $user = BackendUser::getInstance();

        if (!$user->isAdmin && !$user->hasAccess('retro_aufgaben', 'modules')) {
            throw new AccessDeniedException('Kein Zugriff auf die Aufgabenliste.');
        }
    }

    private function ausliefern(string $inhalt, string $typ, string $endung): never
    {
        throw new ResponseException(new Response($inhalt, Response::HTTP_OK, [
            'Content-Type' => $typ,
            'Content-Disposition' => \sprintf('attachment; filename="aufgaben-%s.%s"', date('Ymd'), $endung),
        ]));
    }
}
