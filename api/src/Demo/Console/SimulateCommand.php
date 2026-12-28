<?php

declare(strict_types=1);

namespace App\Demo\Console;

use App\Demo\Simulator;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'weather:simulate', description: 'Run the selected weather scenarios')]
final class SimulateCommand extends Command
{
    public function __construct(private readonly Simulator $simulator)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('once', null, InputOption::VALUE_NONE, 'Process at most one due sensor');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        do {
            if (!$this->simulator->tick()) {
                usleep(500_000);
            }
        } while (!$input->getOption('once'));

        return self::SUCCESS;
    }
}
