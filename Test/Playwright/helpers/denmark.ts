import {Field} from '@loki-checkout/checkout-objects';
import {expect} from '@loki/test';
import type {Locator, Page} from '@playwright/test';

export const labelText = (text: string): RegExp => {
    const escapedText = text.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    return new RegExp('^\\s*' + escapedText + '\\s*\\*?\\s*$');
};

export async function skipIfThemeIsMissing(page, test, theme: string) {
    if (theme.startsWith('Magento/')) {
        return;
    }

    const response = await page.request.post(
        '/loki_functional_tests/index/configure?token=' + encodeURIComponent(process.env.TEST_TOKEN || ''),
        {form: {config: JSON.stringify({theme})}}
    );
    const data = await response.json().catch(() => ({}));
    const errors: string[] = data.result?.theme?.errors ?? [];
    test.skip(errors.some(error => error.includes('not found')), 'Theme "' + theme + '" is not installed');
}

export async function waitForLokiAjax(page: Page, action: () => Promise<void>) {
    const ajaxDone = page.evaluate(() => new Promise(resolve => {
        document.addEventListener('loki-components.ajax.done', resolve, {once: true});
        setTimeout(resolve, 10000);
    }));

    await action();
    await ajaxDone;
}

export async function switchCountry(page: Page, addressType: string, country: string) {
    const countryField = new Field(page, addressType + '.country_id');
    await waitForLokiAjax(page, () => countryField.fill(country));
    await expect(countryField.getLocator()).toHaveValue(country);
}

export function getShippingAsBillingCheckbox(page: Page): Locator {
    return page.locator('#loki-checkout-billing-address-shipping-as-billing-field');
}

export async function expectDanishFields(page: Page, addressType: string) {
    const field = (code: string) => new Field(page, addressType + '.' + code);
    await expect(field('street0').getLabelLocator()).toHaveText(labelText('Street Name'));
    await expect(field('street1').getLabelLocator()).toHaveText(labelText('Housenumber'));
    await expect(field('street2').getLabelLocator()).toHaveText(labelText('Addition'));
    await expect(field('postcode').getLabelLocator()).toHaveText(labelText('Postcode'));
    await expect(field('region').getLabelLocator()).toHaveText(labelText('Region'));
    await expect(field('postcode').getLocator()).toHaveAttribute('placeholder', '1234');
}

export async function expectNoDanishFields(page: Page, addressType: string) {
    const field = (code: string) => new Field(page, addressType + '.' + code);
    await expect(field('street1').getLabelLocator().filter({hasText: labelText('Housenumber')})).toHaveCount(0);
    await expect(field('region').getLabelLocator().filter({hasText: labelText('Region')})).toHaveCount(0);
    await expect(field('postcode').getLocator()).not.toHaveAttribute('placeholder', '1234');
}
