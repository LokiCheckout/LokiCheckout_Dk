<?php
declare(strict_types=1);

namespace LokiCheckout\Dk\Test\Integration\Layout;

use Loki\Components\Component\ComponentRegistry;
use Loki\Components\Util\Controller\LayoutLoader;
use Loki\Components\Validator\Validator;
use LokiCheckout\Dk\Test\Integration\ObjectManagerTrait;
use LokiCheckout\Core\Config\Config;
use LokiCheckout\Core\ViewModel\CheckoutState;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Framework\DataObject;
use Magento\Framework\View\Element\AbstractBlock;
use Magento\Framework\View\LayoutInterface;
use Magento\Quote\Api\CartRepositoryInterface;
use Magento\Quote\Model\Quote;
use Magento\Quote\Test\Fixture\GuestCart as GuestCartFixture;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\Config as ConfigFixture;
use Magento\TestFramework\Fixture\DataFixture;
use Magento\TestFramework\Fixture\DataFixtureStorageManager;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

#[DataFixture(GuestCartFixture::class, as: 'cart')]
#[AppArea('frontend')]
class DanishAddressFieldsTest extends TestCase
{
    use ObjectManagerTrait;

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testDanishFieldsWithDefaultSkin(): void
    {
        $layout = $this->getLayout('DK', 'DK');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertDanishFields($layout, $addressType);
            $this->assertHouseNumberAndAdditionSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'onestep', 'store', 'default')]
    public function testDanishFieldsWithOnestepSkin(): void
    {
        $layout = $this->getLayout('DK', 'DK');
        foreach (['shipping', 'billing'] as $addressType) {
            $this->assertDanishFields($layout, $addressType);
            $this->assertHouseNumberAndAdditionNotSideBySide($layout, $addressType);
        }
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithDanishBillingAddress(): void
    {
        $layout = $this->getLayout('DE', 'DK');
        $this->assertDanishFields($layout, 'billing');
        $this->assertHouseNumberAndAdditionSideBySide($layout, 'billing');
        $this->assertNotDanishFields($layout, 'shipping');
        $this->assertHouseNumberAndAdditionNotSideBySide($layout, 'shipping');
        $this->assertGridNames($layout, 'denmark', 'billing', 'shipping');
    }

    #[ConfigFixture('loki_checkout/general/theme', 'default', 'store', 'default')]
    public function testMixedCountriesWithDanishShippingAddress(): void
    {
        $layout = $this->getLayout('DK', 'DE');
        $this->assertDanishFields($layout, 'shipping');
        $this->assertHouseNumberAndAdditionSideBySide($layout, 'shipping');
        $this->assertNotDanishFields($layout, 'billing');
        $this->assertHouseNumberAndAdditionNotSideBySide($layout, 'billing');
        $this->assertGridNames($layout, 'denmark', 'shipping', 'billing');
    }

    #[TestWith(['shipping', 'DK', 'DE'])]
    #[TestWith(['billing', 'DE', 'DK'])]
    public function testDanishPostcodeValidation(
        string $addressType,
        string $shippingCountry,
        string $billingCountry
    ): void {
        $layout = $this->getLayout($shippingCountry, $billingCountry);
        $block = $this->getBlock($layout, $addressType, 'postcode');
        $component = $this->get(ComponentRegistry::class)->getComponentFromBlock($block);
        $validator = $this->get(Validator::class);

        $this->assertTrue($validator->validate($component, '1234'));
        $this->assertTrue($validator->validate($component, '0123'));
        foreach (['123', '12345', '12A4', '<b>1</b>'] as $postcode) {
            $this->assertFalse($validator->validate($component, $postcode), $addressType.': '.$postcode);
        }
    }

    private function assertDanishFields(LayoutInterface $layout, string $addressType): void
    {
        foreach ($this->getExpectedLabels() as $field => $expectedLabel) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals($expectedLabel, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertEquals('1234', $postcode->getPlaceholder());
        $this->assertEquals('9999', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertNotDanishFields(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1' => 'Housenumber', 'street2' => 'Addition', 'region' => 'Region'] as $field => $label) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals($label, (string)$block->getFieldLabel(), $block->getNameInLayout());
        }

        $postcode = $this->getBlock($layout, $addressType, 'postcode');
        $this->assertNotEquals('1234', (string)$postcode->getPlaceholder());
        $this->assertNotEquals('9999', $postcode->getFieldAttributes()['x-mask'] ?? null);
    }

    private function assertHouseNumberAndAdditionSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertEquals(6, (int)$block->getColSpan(), $block->getNameInLayout().' col_span');
            $this->assertEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertHouseNumberAndAdditionNotSideBySide(LayoutInterface $layout, string $addressType): void
    {
        foreach (['street1', 'street2'] as $field) {
            $block = $this->getBlock($layout, $addressType, $field);
            $this->assertNotEquals(3, (int)$block->getMdColSpan(), $block->getNameInLayout().' md_col_span');
        }
    }

    private function assertGridNames(
        LayoutInterface $layout,
        string $gridName,
        string $matchingAddressType,
        string $otherAddressType
    ): void {
        $config = $this->get(Config::class);
        $matchingForm = $layout->getBlock('loki-checkout.'.$matchingAddressType.'.address.form');
        $otherForm = $layout->getBlock('loki-checkout.'.$otherAddressType.'.address.form');
        $this->assertInstanceOf(AbstractBlock::class, $matchingForm);
        $this->assertInstanceOf(AbstractBlock::class, $otherForm);
        $this->assertEquals($gridName, $config->getGrid($matchingForm)->getName());
        $this->assertNotEquals($gridName, $config->getGrid($otherForm)->getName());
    }

    /**
     * @return array<string, string>
     */
    private function getExpectedLabels(): array
    {
        return [
            'street0' => 'Street Name',
            'street1' => 'Housenumber',
            'street2' => 'Addition',
            'postcode' => 'Postcode',
            'region' => 'Region',
        ];
    }

    private function getBlock(LayoutInterface $layout, string $addressType, string $field): AbstractBlock
    {
        $blockName = 'loki-checkout.'.$addressType.'.address.'.$field;
        $block = $layout->getBlock($blockName);
        $this->assertInstanceOf(AbstractBlock::class, $block, $blockName);

        return $block;
    }

    private function getLayout(string $shippingCountryId, string $billingCountryId): LayoutInterface
    {
        $fixture = $this->get(DataFixtureStorageManager::class)->getStorage()->get('cart');
        $this->assertInstanceOf(DataObject::class, $fixture);

        $cart = $this->get(CartRepositoryInterface::class)->get((int)$fixture->getId());
        $this->assertInstanceOf(Quote::class, $cart);
        $cart->getShippingAddress()->setCountryId($shippingCountryId);
        $cart->getBillingAddress()->setCountryId($billingCountryId);

        $checkoutState = $this->get(CheckoutState::class);
        $checkoutState->setQuote($cart);
        $quoteId = $cart->getId();
        $this->assertIsNumeric($quoteId);
        $checkoutState->setQuoteId((int)$quoteId);
        $this->get(CheckoutSession::class)->replaceQuote($cart);

        return $this->get(LayoutLoader::class)->load(['checkout_index_index'], [], true);
    }
}
