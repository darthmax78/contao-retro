<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben\Command;

use Darthmax\RetroBundle\Aufgaben\AufgabenCsv;
use Darthmax\RetroBundle\Aufgaben\AufgabenImport;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'retro:aufgaben:import',
    description: 'Liest Aufgaben aus einer CSV-Datei – legt an und ändert, löscht nie.',
)]
class AufgabenImportCommand extends Command
{
    public function __construct(
        private readonly AufgabenCsv $csv,
        private readonly AufgabenImport $import,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('datei', InputArgument::REQUIRED, 'CSV-Datei mit Kopfzeile')
            ->addOption('probelauf', 'p', InputOption::VALUE_NONE, 'nur prüfen, nichts schreiben')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stil = new SymfonyStyle($input, $output);
        $datei = (string) $input->getArgument('datei');

        if (!is_readable($datei)) {
            $stil->error(\sprintf('%s ist nicht lesbar.', $datei));

            return Command::FAILURE;
        }

        $gelesen = $this->csv->lesen((string) file_get_contents($datei));

        foreach ($gelesen['hinweise'] as $hinweis) {
            $stil->note($hinweis);
        }

        if ([] !== $gelesen['fehler']) {
            $stil->error($gelesen['fehler']);

            return Command::FAILURE;
        }

        $probelauf = (bool) $input->getOption('probelauf');
        $bericht = $this->import->ausfuehren($gelesen['zeilen'], $probelauf);

        $stil->title($probelauf ? 'Probelauf – nichts geschrieben' : 'Import');

        foreach ($bericht['zeilen'] as $zeile) {
            if ('unveraendert' === $zeile['aktion']) {
                continue;
            }

            $stil->writeln(\sprintf(
                '  Zeile %d  %-13s %s%s',
                $zeile['zeile'],
                $zeile['aktion'],
                $zeile['titel'],
                [] !== $zeile['hinweise'] ? '  ('.implode(' · ', $zeile['hinweise']).')' : '',
            ));
        }

        $stil->newLine();
        $stil->writeln(\sprintf(
            '  %d neu, %d geändert, %d unverändert, %d abgewiesen',
            $bericht['neu'],
            $bericht['aktualisiert'],
            $bericht['unveraendert'],
            $bericht['fehler'],
        ));
        $stil->newLine();

        if ($bericht['fehler'] > 0) {
            $stil->warning('Abgewiesene Zeilen wurden nicht übernommen – der Rest schon.');
        }

        return Command::SUCCESS;
    }
}
