<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration;

use Magento\Framework\Module\ModuleList;
use Magento\GraphQl\Service\GraphQlRequest;

/**
 * @magentoAppArea graphql
 */
class GraphQlTestCaseTest extends GraphQlTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (!class_exists(GraphQlRequest::class) || !$this->om()->get(ModuleList::class)->has('Magento_StoreGraphQl')) {
            $this->markTestSkipped('GraphQL is not available');
        }
    }

    public function testGetGraphQlQueryData()
    {
        $data = $this->getGraphQlQueryData('{ storeConfig { store_code } }');
        $this->assertGraphQlDataHasData('storeConfig.store_code', $data);
        $this->assertSame('default', $data['data']['storeConfig']['store_code']);
    }

    public function testGetGraphQlQueryDataWithError()
    {
        $data = $this->getGraphQlQueryData('{ storeConfig { yireo_does_not_exist } }');
        $this->assertGraphQlDataHasError('yireo_does_not_exist', $data);
    }
}
