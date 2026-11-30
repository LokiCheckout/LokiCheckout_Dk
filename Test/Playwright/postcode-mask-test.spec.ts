import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import dkConfig, {THEMES, withTheme} from './config/config';
import {skipIfThemeIsMissing, switchCountry} from './helpers/denmark';

for (const theme of THEMES) {
    test.describe(`postcode-mask (${theme})`, function () {
        test('should allow only 4 digits in the Danish postcode', async function ({page, context}) {
            await skipIfThemeIsMissing(page, test, theme);
            await setupCheckout(page, context, withTheme(dkConfig, theme));
            await switchCountry(page, 'shipping', 'DK');

            const postcodeField = new Field(page, 'shipping.postcode');
            await postcodeField.getLocator().clear();
            await postcodeField.getLocator().pressSequentially('1234AB56');
            await expect(postcodeField.getLocator()).toHaveValue('1234');
        });
    });
}
