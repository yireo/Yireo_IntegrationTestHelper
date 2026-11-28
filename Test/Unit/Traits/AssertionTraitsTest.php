<?php
declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Unit\Traits;

use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\AssertNonEmptyValueInArray;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GraphQl\AssertGraphQlDataHasData;
use Yireo\IntegrationTestHelper\Test\Integration\Traits\GraphQl\AssertGraphQlDataHasError;

class AssertionTraitsTest extends TestCase
{
    use AssertGraphQlDataHasData;
    use AssertGraphQlDataHasError;
    use AssertNonEmptyValueInArray;

    public function testAssertGraphQlDataHasData(): void
    {
        $this->assertGraphQlDataHasData('storeConfig.store_code', ['data' => ['storeConfig' => ['store_code' => 'default']]]);
    }

    public function testAssertGraphQlDataHasDataFailsForMissingPath(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertGraphQlDataHasData('storeConfig.store_name', ['data' => ['storeConfig' => ['store_code' => 'default']]]);
    }

    public function testAssertGraphQlDataHasDataFailsForEmptyValue(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertGraphQlDataHasData('storeConfig', ['data' => ['storeConfig' => []]]);
    }

    public function testAssertGraphQlDataHasError(): void
    {
        $this->assertGraphQlDataHasError('Syntax Error', ['errors' => [['message' => 'Syntax Error: Unexpected Name']]]);
    }

    public function testAssertGraphQlDataHasErrorFailsWithoutErrors(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertGraphQlDataHasError('Syntax Error', ['data' => []]);
    }

    public function testAssertGraphQlDataHasErrorFailsForOtherMessage(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertGraphQlDataHasError('Syntax Error', ['errors' => [['message' => 'Internal server error']]]);
    }

    public function testAssertNonEmptyValueInArray(): void
    {
        $this->assertNonEmptyValueInArray('foo', ['foo' => 'bar']);
    }

    public function testAssertNonEmptyValueInArrayFailsForMissingKey(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertNonEmptyValueInArray('foo', ['bar' => 'baz']);
    }

    public function testAssertNonEmptyValueInArrayFailsForEmptyValue(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->assertNonEmptyValueInArray('foo', ['foo' => '']);
    }
}
