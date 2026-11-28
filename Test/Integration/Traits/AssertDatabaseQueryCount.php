<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Traits;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\DB\Adapter\AdapterInterface;

trait AssertDatabaseQueryCount
{
    private ?bool $databaseQueryProfilerWasEnabled = null;

    public function getDatabaseQueryCount()
    {
        $row = $this->getDatabaseConnection()->fetchRow('SHOW GLOBAL STATUS LIKE "Queries"');
        return (int)$row['Value'];
    }

    public function startDatabaseQueryCount(): void
    {
        $profiler = $this->getDatabaseConnection()->getProfiler();
        $this->databaseQueryProfilerWasEnabled = $profiler->getEnabled();
        $profiler->setEnabled(true);
        $profiler->clear();
    }

    public function assertDatabaseQueryCount(int $queryCount)
    {
        if ($this->databaseQueryProfilerWasEnabled === null) {
            $this->assertSame($queryCount + 1, $this->getDatabaseQueryCount());
            return;
        }

        $profiler = $this->getDatabaseConnection()->getProfiler();
        $actualQueryCount = $profiler->getTotalNumQueries();
        $profiler->setEnabled($this->databaseQueryProfilerWasEnabled);
        $this->databaseQueryProfilerWasEnabled = null;

        $this->assertSame($queryCount, $actualQueryCount, 'Unexpected number of database queries');
    }

    private function getDatabaseConnection(): AdapterInterface
    {
        return ObjectManager::getInstance()->get(ResourceConnection::class)->getConnection();
    }
}
