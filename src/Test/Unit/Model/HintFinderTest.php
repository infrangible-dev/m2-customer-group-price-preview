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
use Infrangible\CustomerGroupPricePreview\Model\Hint;
use Infrangible\CustomerGroupPricePreview\Model\HintFactory;
use Infrangible\CustomerGroupPricePreview\Model\HintFinder;
use Infrangible\CustomerGroupPricePreview\Model\Offer;
use Infrangible\CustomerGroupPricePreview\Model\Price;
use Infrangible\CustomerGroupPricePreview\Model\ProductOffers;
use Infrangible\CustomerGroupPricePreview\Model\ResourceModel\GroupPrices;
use Magento\Catalog\Model\Product;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Tests finding the offers with a lower price.
 *
 * The visitor is in the group 1 and pays 100, the product of the page has the ID 10.
 */
class HintFinderTest extends TestCase
{
    /**
     * Only offers with a lower price and an available product are shown, one for each customer group.
     *
     * @param Offer[] $offers
     * @param int $limit
     * @param array $expected customer groups with the ID of the product
     * @param bool $isLowestPriceFirst
     *
     * @phpstan-param array<int, int|null> $expected
     *
     * @dataProvider getOffers
     * @return void
     */
    #[DataProvider('getOffers')]
    public function testHints(array $offers, int $limit, array $expected, bool $isLowestPriceFirst = false): void
    {
        $productOffers = $this->createStub(ProductOffers::class);
        $productOffers->method('getOffers')->willReturn($offers);

        $prices = [1 => 100.0, 2 => 80.0, 3 => 70.0, 4 => 100.0, 5 => 120.0];

        $groupPrices = $this->createStub(GroupPrices::class);
        $groupPrices->method('getPrice')->willReturnCallback(
            static fn (int $productId, int $groupId): ?Price => array_key_exists($groupId, $prices) ?
                new Price($prices[ $groupId ], $prices[ $groupId ]) : null
        );

        $hintFactory = $this->createStub(HintFactory::class);
        $hintFactory->method('create')->willReturnCallback(static fn (array $data): Hint => new Hint(...$data));

        $productHelper = $this->createStub(ProductHelper::class);
        $productHelper->method('loadProduct')->willReturnCallback($this->getProduct(...));

        $hints = (new HintFinder($productOffers, $groupPrices, $hintFactory, $productHelper, new Variables()))
            ->getHints($this->getProduct(10), 1, 1, 1, $limit, $isLowestPriceFirst);

        $result = [];

        foreach ($hints as $hint) {
            $result[ $hint->offer->customerGroupId ] = $hint->offer->productId;
        }

        $this->assertSame($expected, $result);
    }

    /**
     * Returns offers with the expected customer groups and products.
     *
     * @return array<string, array{0: Offer[], 1: int, 2: array<int, int|null>, 3?: bool}>
     */
    public static function getOffers(): array
    {
        return [
            'lower price'               => [[new Offer(2, 20)], 1, [2 => 20]],
            'without product'           => [[new Offer(2, null)], 1, [2 => null]],
            'same price'                => [[new Offer(4, 20)], 1, []],
            'higher price'              => [[new Offer(5, 20)], 1, []],
            'group without price'       => [[new Offer(6, 20)], 1, []],
            'group of the visitor'      => [[new Offer(1, 20)], 1, []],
            'only for other groups'     => [[new Offer(2, 20, '', [7])], 1, []],
            'also for the group'        => [[new Offer(2, 20, '', [1, 7])], 1, [2 => 20]],
            'the product itself'        => [[new Offer(2, 10)], 1, []],
            'product not available'     => [[new Offer(2, 99), new Offer(2, 20)], 1, [2 => 20]],
            'first one within limit'    => [[new Offer(2, 20), new Offer(3, 30)], 1, [2 => 20]],
            'several groups'            => [[new Offer(2, 20), new Offer(3, 30)], 5, [2 => 20, 3 => 30]],
            'group with two products'   => [[new Offer(2, 20), new Offer(2, 30)], 5, [2 => 20]],
            'disabled with the limit 0' => [[new Offer(2, 20)], 0, []],
            'lowest price first'        => [[new Offer(2, 20), new Offer(3, 30)], 1, [3 => 30], true],
            'lowest price available'    => [[new Offer(2, 20), new Offer(3, 99)], 1, [2 => 20], true],
            'all, lowest price first'   => [
                [new Offer(4, 40), new Offer(2, 20), new Offer(3, 30)],
                5,
                [3 => 30, 2 => 20],
                true
            ]
        ];
    }

    /**
     * Returns a product, which is not available with the ID 99.
     *
     * @param int $productId
     *
     * @return Product
     */
    private function getProduct(int $productId): Product
    {
        $product = $this->createStub(Product::class);

        $product->method('getId')->willReturn($productId);
        $product->method('isVisibleInSiteVisibility')->willReturn(true);
        $product->method('isSalable')->willReturn($productId !== 99);
        $product->method('getStoreIds')->willReturn(['1']);

        return $product;
    }
}
