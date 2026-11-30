import {Field} from '@loki-checkout/checkout-objects';
import {setupCheckout} from '@loki/setup-checkout';
import {expect, test} from '@loki/test';
import dkConfig, {THEMES, withTheme} from './config/config';
import {expectDanishFields, expectNoDanishFields, labelText, skipIfThemeIsMissing, switchCountry} from './helpers/denmark';

for (const theme of THEMES) {
    test.describe(`country-switch (${theme})`, function () {
        test.beforeEach(async function ({page}) {
            await skipIfThemeIsMissing(page, test, theme);
        });

        test('should show Danish labels and placeholders only for Denmark', async function ({page, context}) {
            await setupCheckout(page, context, withTheme(dkConfig, theme));

            const postcodeField = new Field(page, 'shipping.postcode');
            const regionField = new Field(page, 'shipping.region');

            for (let round = 0; round < 2; round++) {
                await switchCountry(page, 'shipping', 'DK');
                await expectDanishFields(page, 'shipping');

                await switchCountry(page, 'shipping', 'US');
                await expectNoDanishFields(page, 'shipping');
                await expect(postcodeField.getLabelLocator()).toHaveText(labelText('Zip/Postal Code'));
                await expect(regionField.getLabelLocator()).toHaveText(labelText('State/Province'));
                await expect(postcodeField.getLocator()).not.toHaveAttribute('placeholder', /.+/);
            }
        });
    });
}
