<?php

declare(strict_types=1);

namespace App\Demo\Console;

use App\Demo\Fixtures;
use Archetype\Database\ClientRegistry;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'weather:setup', description: 'Apply SQL migrations and seed an empty station network')]
final class SetupCommand extends Command
{
    public function __construct(
        private readonly \PDO $db,
        private readonly ClientRegistry $clients,
        private readonly Fixtures $fixtures,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->clients->withTransaction(['default'], function () use ($output): void {
            $this->db->exec('SELECT pg_advisory_xact_lock(10032026)');
            $this->db->exec('CREATE TABLE IF NOT EXISTS migrations (name text PRIMARY KEY, applied_at timestamptz DEFAULT now())');
            $applied = $this->db->query('SELECT name FROM migrations')->fetchAll(\PDO::FETCH_COLUMN);
            foreach (glob(dirname(__DIR__, 3) . '/migrations/*.sql') as $file) {
                $name = basename($file);
                if (in_array($name, $applied, true)) {
                    continue;
                }

                $this->db->exec(file_get_contents($file));
                $this->db->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([$name]);
                $output->writeln("Applied $name");
            }

            if (!(int) $this->db->query('SELECT count(*) FROM stations')->fetchColumn()) {
                $this->fixtures->load(new \DateTimeImmutable());
                $output->writeln('Recorded 24 hours of sample observations. The publisher will send their events.');
            }
        });

        return self::SUCCESS;
    }
}
