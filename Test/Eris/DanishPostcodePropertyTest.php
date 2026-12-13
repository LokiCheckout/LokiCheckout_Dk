<?php
declare(strict_types=1);

namespace LokiCheckout\Dk\Test\Eris;

use Eris\Generators;
use Eris\TestTrait;
use Magento\Framework\Component\ComponentRegistrar;
use PHPUnit\Framework\TestCase;
use SimpleXMLElement;

final class DanishPostcodePropertyTest extends TestCase
{
    use TestTrait;

    public function testDanishMasksMatchTheServerPostcodePattern(): void
    {
        $directory = (new ComponentRegistrar())->getPath(ComponentRegistrar::MODULE, 'Magento_Directory');
        $xml = simplexml_load_file($directory.'/etc/zip_codes.xml');
        self::assertInstanceOf(SimpleXMLElement::class, $xml);
        $patterns = $xml->xpath('//zip[@countryCode="DK"]/codes/code[@active="true"]');
        self::assertIsArray($patterns);
        self::assertCount(1, $patterns);
        $pattern = '/'.$patterns[0].'/';

        foreach (['shipping', 'billing'] as $type) {
            $file = dirname(__DIR__, 2).'/view/frontend/layout/loki_checkout_'.$type.'_address_country_dk.xml';
            $layout = simplexml_load_file($file);
            self::assertInstanceOf(SimpleXMLElement::class, $layout);
            $masks = $layout->xpath('//referenceBlock[@name="loki-checkout.'.$type.'.address.postcode"]'
                .'/arguments/argument[@name="field_attributes"]/item[@name="x-mask"]');
            self::assertIsArray($masks);
            self::assertCount(1, $masks);
            $mask = (string)$masks[0];

            $this->forAll(Generators::choose(0, 9999))->then(function (int $number) use ($mask, $pattern): void {
                $postcode = sprintf('%04d', $number);
                self::assertSame($mask, strtr($postcode, '0123456789', '9999999999'));
                self::assertMatchesRegularExpression($pattern, $postcode);
                self::assertDoesNotMatchRegularExpression($pattern, substr($postcode, 1));
                self::assertDoesNotMatchRegularExpression($pattern, $postcode.'0');
            });
        }
    }
}
