import {test, LUMA_THEME} from './lib/integration-test-helper';
import {defineIntegrationTestHelperTests} from './lib/integration-test-helper-tests';

test.describe('Integration Test Helper (Luma)', function () {
    defineIntegrationTestHelperTests(LUMA_THEME);
});
