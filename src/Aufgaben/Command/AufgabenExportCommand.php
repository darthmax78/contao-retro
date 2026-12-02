<?php

declare(strict_types=1);

namespace Darthmax\RetroBundle\Aufgaben\Command;

use Darthmax\RetroBundle\Aufgaben\AufgabenCsv;
use Darthmax\RetroBundle\Aufgaben\AufgabenRepository;
use Darthmax\RetroBundle\Aufgaben\MarkdownAusgabe;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'retro:aufgaben:export',
    description: 'Schreibt die Aufgaben als CSV (Austausch) oder Markdown (nur lesen).',
)]
class AufgabenExportCommand extends Command
{
    public function __construct(
        private readonly AufgabenRepository $repository,
        private readonly AufgabenCsv $csv,
        private readonly MarkdownAusgabe $markdown,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('datei', InputArgument::OPTIONAL, 'Zieldatei; ohne Angabe auf die Ausgabe')
            ->addOption('format', 'f', InputOption::VALUE_REQUIRED, 'csv oder md', 'csv')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $stil = new SymfonyStyle($input, $output);
        $format = strtolower((string) $input->getOption('format'));

        if (!\in_array($format, ['csv', 'md'], true)) {
            $stil->error('Format muss csv oder md sein.');

            return Command::INVALID;
        }

        $inhalt = 'csv' === $format
            ? $this->csv->schreiben($this->repository->alle())
            : $this->markdown->export();

        $datei = $input->getArgument('datei');

        if (null === $datei) {
            $output->write($inhalt);

            return Command::SUCCESS;
        }

        if (false === file_put_contents((string) $datei, $inhalt)) {
            $stil->error(\sprintf('%s konnte nicht geschrieben werden.', $datei));

            return Command::FAILURE;
        }

        $stil->success(\sprintf('%s geschrieben (%d Byte).', $datei, \strlen($inhalt)));

        return Command::SUCCESS;
    }
}
