<?php declare(strict_types=1);

namespace Yireo\IntegrationTestHelper\Test\Integration\Adminhtml;

/**
 * @magentoAppArea adminhtml
 */
class MuiBackendControllerTestCaseTest extends MuiBackendControllerTestCase
{
    private const UI_COMPONENT = 'cms_page_listing';

    public function testGetUiComponent()
    {
        $uiComponent = $this->getUiComponent(self::UI_COMPONENT);
        $this->assertSame(self::UI_COMPONENT, $uiComponent->getName());
    }

    public function testGetDataFromUiComponentDataProvider()
    {
        $uiComponent = $this->getUiComponent(self::UI_COMPONENT);
        $data = $this->getDataFromUiComponentDataProvider($uiComponent);

        $this->assertIsArray($data);
        $this->assertGreaterThanOrEqual(1, $data['totalRecords']);
    }

    public function testGetMuiRenderData()
    {
        $data = $this->getMuiRenderData(self::UI_COMPONENT);
        $this->assertArrayHasKey('totalRecords', $data);
        $this->assertArrayHasKey('items', $data);
    }

    public function testAssertAclResourceExists()
    {
        $this->assertAclResourceExists('Magento_Cms::page');
    }
}
