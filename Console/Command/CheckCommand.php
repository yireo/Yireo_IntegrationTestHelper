<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Console\Command;

use RuntimeException;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Yireo\IntegrationTestHelper\Check\RedisCheck;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\ConstantNotFound;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\FileNotFound;
use Yireo\IntegrationTestHelper\Exception\IntegrationTesting\PhpUnitFile\InvalidContent;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;
use Yireo\IntegrationTestHelper\Check\DbCheck;
use Yireo\IntegrationTestHelper\Utilities\IntegrationTesting\PhpUnitFile\Constant;
use Yireo\IntegrationTestHelper\Check\SearchEngineCheck;

class CheckCommand extends Command
{
    private Constant $constant;
    private CurrentInstallConfig $currentInstallConfig;
    private DbCheck $dbCheck;
    private SearchEngineCheck $searchEngineCheck;
    private RedisCheck $redisCheck;

    /**
     * @param Constant $constant
     * @param CurrentInstallConfig $currentInstallConfig
     * @param DbCheck $dbCheck
     * @param SearchEngineCheck $searchEngineCheck
     * @param RedisCheck $redisCheck
     * @param string|null $name
     */
    public function __construct(
        Constant $constant,
        CurrentInstallConfig $currentInstallConfig,
        DbCheck $dbCheck,
        SearchEngineCheck $searchEngineCheck,
        RedisCheck $redisCheck,
        ?string $name = null
    ) {
        parent::__construct($name);
        $this->constant = $constant;
        $this->currentInstallConfig = $currentInstallConfig;
        $this->dbCheck = $dbCheck;
        $this->searchEngineCheck = $searchEngineCheck;
        $this->redisCheck = $redisCheck;
    }

    /**
     * @return void
     */
    protected function configure(): void
    {
        $this->setName('integration_tests:check')
            ->setDescription('Perform a simple check before running integration tests')
            ->addOption('show-secrets', null, InputOption::VALUE_NONE, 'Show secrets like the DB password');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $table = new Table($output);
        $table->setHeaders(['Setting', 'Value']);
        $table->addRow(['TESTS_CLEANUP', $this->getConstantValue('TESTS_CLEANUP')]);
        $table->addRow(['TESTS_MAGENTO_MODE', $this->getConstantValue('TESTS_MAGENTO_MODE')]);
        $table->addRow(['DB host', $this->getInstallConfigValue('db-host')]);

        $table->addRow(['DB username', $this->getInstallConfigValue('db-user')]);
        $table->addRow([
            'DB password',
            $this->getSecret(
                $this->getInstallConfigValue('db-password'),
                (bool)$input->getOption('show-secrets')
            )
        ]);
        $table->addRow(['DB name', $this->getInstallConfigValue('db-name')]);
        $table->addRow(['DB reachable', $this->getReachable(fn() => $this->dbCheck->checkDbConnection())]);

        $table->addRow(['ES host', $this->getInstallConfigValue('elasticsearch-host')]);
        $table->addRow(['ES port', $this->getInstallConfigValue('elasticsearch-port')]);
        $table->addRow([
            'ES reachable',
            $this->getReachable(fn() => $this->searchEngineCheck->checkSearchEngineConnection())
        ]);

        $table->addRow(['Redis host', $this->getInstallConfigValue('cache-backend-redis-server')]);
        $table->addRow(['Redis port', $this->getInstallConfigValue('cache-backend-redis-port')]);
        $table->addRow(['Redis reachable', $this->getReachable(fn() => $this->redisCheck->checkRedisConnection())]);
        $table->render();

        return Command::SUCCESS;
    }

    private function getConstantValue(string $name): string
    {
        try {
            return $this->constant->getValue($name);
        } catch (FileNotFound|ConstantNotFound|InvalidContent $exception) {
            return '(not found: ' . $exception->getMessage() . ')';
        }
    }

    private function getInstallConfigValue(string $key): string
    {
        try {
            return (string)$this->currentInstallConfig->getValue($key);
        } catch (RuntimeException $exception) {
            return '(not found: ' . $exception->getMessage() . ')';
        }
    }

    private function getSecret(string $value, bool $showSecrets): string
    {
        if ($value === '') {
            return '(empty)';
        }

        return $showSecrets ? $value : '********';
    }

    private function getReachable(callable $check): string
    {
        try {
            return $check() ? 'Yes' : 'No';
        } catch (RuntimeException $exception) {
            return 'No';
        }
    }
}
