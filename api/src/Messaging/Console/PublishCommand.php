<?php

declare(strict_types=1);

namespace App\Messaging\Console;

use App\Messaging\Publisher;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'weather:publish', description: 'Relay committed observations to RabbitMQ')]
final class PublishCommand extends Command
{
    public function __construct(private readonly Publisher $publisher)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        while (true) {
            if (!$this->publisher->publishNext()) {
                usleep(250_000);
            }
        }
    }
}
