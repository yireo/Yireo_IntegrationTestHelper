<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Check;

use Cm_Cache_Backend_Redis;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Check\RedisCheck;
use Yireo\IntegrationTestHelper\Utilities\CurrentInstallConfig;

class RedisCheckTest extends TestCase
{
    public function testCheckRedisConnectionReturnsFalseForUnreachableServer(): void
    {
        if (!class_exists(Cm_Cache_Backend_Redis::class)) {
            $this->markTestSkipped('Package colinmollenhour/cache-backend-redis is not installed');
        }

        $currentInstallConfig = $this->createMock(CurrentInstallConfig::class);
        $currentInstallConfig->method('getValues')->willReturn([
            'cache-backend-redis-server' => '127.0.0.1',
            'cache-backend-redis-port' => '1',
            'cache-backend-redis-db' => '0',
        ]);

        $this->assertFalse((new RedisCheck($currentInstallConfig))->checkRedisConnection());
    }
}
