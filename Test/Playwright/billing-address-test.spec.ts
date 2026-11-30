import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import {billingConfig, THEMES, withTheme} from './config/config';
import {
    expectDanishFields,
    expectNoDanishFields,
    getShippingAsBillingCheckbox,
    skipIfThemeIsMissing,
    switchCountry,
    waitForLokiAjax,
} from './helpers/denmark';

for (const theme of THEMES) {
    test.describe(`billing-address (${theme})`, function () {
        test('should apply Danish fields to the billing address only', async function ({page, context}) {
            await skipIfThemeIsMissing(page, test, theme);
            await setupCheckout(page, context, withTheme(billingConfig, theme));
            await switchCountry(page, 'shipping', 'US');

            const checkbox = getShippingAsBillingCheckbox(page);
            await expect(checkbox).toBeChecked();
            await waitForLokiAjax(page, () => checkbox.uncheck());
            await expect(new Field(page, 'billing.country_id').getLocator()).toBeVisible();

            await switchCountry(page, 'billing', 'DK');
            await expectDanishFields(page, 'billing');
            await expectNoDanishFields(page, 'shipping');

            const postcodeField = new Field(page, 'billing.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('2100AB9');
            await expect(postcodeField.getLocator()).toHaveValue('2100');
        });
    });
}
