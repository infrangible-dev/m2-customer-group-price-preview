<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CustomerGroupPricePreview\Test\Unit\Model;

use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Product as ProductHelper;
use Infrangible\CustomerGroupPricePreview\Model\Offer;
use Infrangible\CustomerGroupPricePreview\Model\OfferCollector;
use Infrangible\CustomerGroupPricePreview\Model\OfferFactory;
use Infrangible\CustomerGroupPricePreview\Model\ProductOffers;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests which offers count for a product.
 *
 * There are offers of the products 20 and 30, the product 20 has the SKU "member".
 */
class ProductOffersTest extends TestCase
{
    /**
     * A connection in the product replaces the other offers.
     *
     * @param mixed $customerGroupId
     * @param string|null $sku
     * @param array $expected customer groups and products
     * @param bool $isCollected whether the other offers are read
     *
     * @phpstan-param array<int, array{int, int|null}> $expected
     *
     * @dataProvider getConnections
     * @return void
     */
    #[DataProvider('getConnections')]
    public function testOffers(mixed $customerGroupId, ?string $sku, array $expected, bool $isCollected): void
    {
        $offerCollector = $this->createMock(OfferCollector::class);
        $offerCollector->expects($isCollected ? $this->once() : $this->never())->method('getOffers')
            ->willReturn([new Offer(2, 20), new Offer(3, 30)]);

        $offerFactory = $this->createStub(OfferFactory::class);
        $offerFactory->method('create')->willReturnCallback(static fn (array $data): Offer => new Offer(...$data));

        $emptyProduct = $this->createStub(Product::class);
        $emptyProduct->method('getIdBySku')->willReturnCallback(
            static fn (string $productSku): string|false => $productSku === 'member' ? '20' : false
        );

        $productHelper = $this->createStub(ProductHelper::class);
        $productHelper->method('newProduct')->willReturn($emptyProduct);

        $product = $this->createStub(Product::class);
        $product->method('getData')->willReturnCallback(
            static fn (string $key): mixed => $key === ProductOffers::ATTRIBUTE_GROUP ? $customerGroupId : $sku
        );

        $offers = (new ProductOffers($offerCollector, $offerFactory, $productHelper, new Variables()))
            ->getOffers($product, 1);

        $this->assertSame(
            $expected,
            array_map(static fn (Offer $offer): array => [$offer->customerGroupId, $offer->productId], $offers)
        );
    }

    /**
     * Returns the values of the product with the expected offers.
     *
     * @return array<string, array{mixed, string|null, array<int, array{int, int|null}>, bool}>
     */
    public static function getConnections(): array
    {
        return [
            'nothing selected'       => [null, null, [[2, 20], [3, 30]], true],
            'group and product'      => ['5', 'member', [[5, 20]], false],
            'only group'             => ['5', '', [[5, null]], false],
            'only product'           => ['', ' member ', [[2, 20]], true],
            'product does not exist' => ['5', 'deleted', [], false]
        ];
    }
}
