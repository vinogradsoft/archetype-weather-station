<?php

declare(strict_types=1);

namespace App\Persistence;

use App\Alerting\Entity\Alert\{Alert, AlertMapper};
use App\Alerting\Entity\FrostWatch\{FrostWatch, FrostWatchMapper};
use App\Observations\Entity\Reading\{Reading, ReadingMapper};
use App\Observations\Entity\Station\{Station, StationMapper};
use Archetype\Database\{ClientRegistry, PdoClient, PgSqlPdoAccess};
use Archetype\Mapper\{MapperRegistry, SessionContext, UnitOfWork};

final readonly class Database
{
    public function __construct(private PgSqlPdoAccess $access) {}

    public function connection(): \PDO
    {
        return new \PDO(
            $this->access->getDsn(),
            $this->access->getUsername(),
            $this->access->getPassword(),
            $this->access->getOptions(),
        );
    }

    public function clients(\PDO $connection, SqlTrace $trace): ClientRegistry
    {
        $db = new PdoClient($this->access, logger: $trace, pdoFactory: static fn() => $connection);
        $clients = new ClientRegistry();
        $clients->register('default', static fn() => $db);

        return $clients;
    }

    public function unitOfWork(
        ClientRegistry $clients,
        SessionContext $context,
        StationMapper $stations,
        ReadingMapper $readings,
        FrostWatchMapper $watches,
        AlertMapper $alerts,
    ): UnitOfWork {
        $mappers = new MapperRegistry([
            Station::class => $stations,
            Reading::class => $readings,
            FrostWatch::class => $watches,
            Alert::class => $alerts,
        ], $context);

        return new UnitOfWork($mappers, $clients->get('default')->getTransactionManager());
    }
}
