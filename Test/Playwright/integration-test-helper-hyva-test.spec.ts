import {test, HYVA_THEME} from './lib/integration-test-helper';
import {defineIntegrationTestHelperTests} from './lib/integration-test-helper-tests';

test.describe('Integration Test Helper (Hyva)', function () {
    defineIntegrationTestHelperTests(HYVA_THEME);
});
